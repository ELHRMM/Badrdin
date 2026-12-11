"""Branch returns and manual payout ledger. Money is stored in piastres."""
from flask import abort, redirect, request, session
from secrets import token_hex
from audit import record


def migrate(c):
    c.executescript("""
        CREATE TABLE IF NOT EXISTS refunds(
          id INTEGER PRIMARY KEY, oid INTEGER NOT NULL REFERENCES orders(id),
          branch INTEGER NOT NULL, pid INTEGER REFERENCES products(id),
          grams INTEGER NOT NULL DEFAULT 0, restocked INTEGER NOT NULL DEFAULT 0,
          goods INTEGER NOT NULL DEFAULT 0, fee INTEGER NOT NULL DEFAULT 0,
          points INTEGER NOT NULL DEFAULT 0, recovered_cost INTEGER NOT NULL DEFAULT 0,
          amount INTEGER NOT NULL CHECK(amount>=0), reason TEXT NOT NULL,
          actor TEXT NOT NULL, created TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
          paid TEXT, paid_by TEXT, reference TEXT, request_key TEXT UNIQUE);
        CREATE TABLE IF NOT EXISTS return_requests(
          id INTEGER PRIMARY KEY, oid INTEGER NOT NULL REFERENCES orders(id),
          pid INTEGER NOT NULL REFERENCES products(id), grams INTEGER NOT NULL CHECK(grams>0),
          reason TEXT NOT NULL, state TEXT NOT NULL DEFAULT 'قيد المراجعة',
          created TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE UNIQUE INDEX IF NOT EXISTS pending_request ON return_requests(oid,pid) WHERE state='قيد المراجعة';
        CREATE INDEX IF NOT EXISTS refunds_order ON refunds(oid,pid);
        CREATE INDEX IF NOT EXISTS refunds_branch ON refunds(branch,created);
        CREATE UNIQUE INDEX IF NOT EXISTS cancelled_refund ON refunds(oid) WHERE pid IS NULL;
    """)


def cancelled_payment(c, order, actor):
    paid = c.execute('SELECT confirmed FROM transfer_payments WHERE oid=?',
                     (order['id'],)).fetchone()
    if paid and paid[0]:
        c.execute("""INSERT INTO refunds(oid,branch,amount,reason,actor)
                     VALUES(?,?,?,'إلغاء تحويل مؤكد',?)""",
                  (order['id'], order['branch'], order['total'], actor))


def lines(c, oid):
    return c.execute("""SELECT i.pid,p.name,i.grams,i.amount,i.cost,
                     COALESCE((SELECT SUM(r.grams) FROM refunds r
                       WHERE r.oid=i.oid AND r.pid=i.pid),0) AS returned
                     FROM items i JOIN products p ON p.id=i.pid
                     WHERE i.oid=? ORDER BY i.pid""", (oid,)).fetchall()


def accept(c, branch, oid, pid, grams, restock, reason, key, actor, review_id=None):
    if not key or len(key)>80 or not reason or len(reason)>250 or not grams or grams<1:
        raise ValueError('راجع الوزن وسبب المرتجع')
    old = c.execute('SELECT * FROM refunds WHERE request_key=?', (key,)).fetchone()
    if old:
        if (old['branch'],old['oid'],old['pid'],old['grams'],old['restocked'],old['reason']) == (branch,oid,pid,grams,restock,reason):
            return old['id']
        raise ValueError('تم استخدام رقم العملية')
    pending=c.execute("SELECT id FROM return_requests WHERE oid=? AND pid=? AND state='قيد المراجعة'",(oid,pid)).fetchone()
    if pending and pending['id']!=review_id:
        raise ValueError('راجع طلب العميل المفتوح لهذا الصنف أولاً')
    order = c.execute("SELECT * FROM orders WHERE id=? AND branch=? AND status='تم التسليم'", (oid,branch)).fetchone()
    if not order:
        raise ValueError('الطلب غير مؤهل للمرتجع')
    if order['channel']=='online' and order['total']>0:
        paid = c.execute("""SELECT 1 FROM transfer_payments WHERE oid=? AND confirmed IS NOT NULL
                            UNION ALL SELECT 1 FROM cash_collections WHERE oid=?""",(oid,oid)).fetchone()
        if not paid:
            raise ValueError('سجل تحصيل الطلب أولاً')
    rows = lines(c,oid)
    line = next((r for r in rows if r['pid']==pid),None)
    if not line or grams>line['grams']-line['returned']:
        raise ValueError('الوزن أكبر من المتبقي')
    gross = sum(r['amount'] for r in rows)
    before = sum(r['amount'] for r in rows if r['pid']<pid)
    end = line['returned']+grams
    def portion(total):
        if not gross:
            return 0
        share = (before+line['amount'])*total//gross - before*total//gross
        return share*end//line['grams'] - share*line['returned']//line['grams']
    goods = portion(order['total']-order['delivery_fee'])
    used = c.execute('SELECT points FROM point_uses WHERE oid=?',(oid,)).fetchone()
    points = portion(used[0]) if used else 0
    complete = sum(r['grams']-r['returned'] for r in rows)==grams
    fee = order['delivery_fee'] if complete else 0
    recovered = 0
    if restock:
        if not c.execute('UPDATE stock SET grams=grams+? WHERE branch=? AND pid=?',(grams,branch,pid)).rowcount:
            raise ValueError('تعذر تحديث المخزون')
        cost = line['cost'] or 0
        recovered = cost*end//line['grams'] - cost*line['returned']//line['grams']
    rid = c.execute("""INSERT INTO refunds(oid,branch,pid,grams,restocked,goods,fee,points,
        recovered_cost,amount,reason,actor,request_key) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)""",
        (oid,branch,pid,grams,restock,goods,fee,points,recovered,goods+fee,reason,actor,key)).lastrowid
    record(c,actor,branch,'return',oid,{'refund':rid,'grams':grams,'amount':goods+fee})
    return rid


def pay(c, branch, rid, reference, actor):
    if not reference or len(reference)>120:
        raise ValueError('أدخل مرجع إيصال الصرف أو التحويل')
    row = c.execute('SELECT oid FROM refunds WHERE branch=? AND id=?',(branch,rid)).fetchone()
    if not row or not c.execute("""UPDATE refunds SET paid=CURRENT_TIMESTAMP,paid_by=?,reference=?
                            WHERE id=? AND paid IS NULL AND amount>0""",(actor,reference,rid)).rowcount:
        raise ValueError('لا يوجد مبلغ مستحق للصرف')
    record(c,actor,branch,'refund_paid',row[0],{'refund':rid})


def install(app, db, page):
    with db() as c:
        migrate(c)
        c.execute("""INSERT OR IGNORE INTO refunds(oid,branch,amount,reason,actor)
            SELECT o.id,o.branch,o.total,'إلغاء تحويل مؤكد','migration' FROM orders o
            JOIN transfer_payments p ON p.oid=o.id WHERE o.status='ملغي' AND p.confirmed IS NOT NULL""")
    @app.post('/track/<key>/return')
    def request_return(key):
        data=request.form
        grams=data.get('grams',type=int)
        reason=data.get('reason','').strip()
        pid=data.get('pid',type=int)
        with db() as c:
            c.execute('BEGIN IMMEDIATE')
            order=c.execute("SELECT id FROM orders WHERE token=? AND channel='online' AND status='تم التسليم'",(key,)).fetchone()
            if not order: abort(404)
            item=next((r for r in lines(c,order['id']) if r['pid']==pid),None)
            if not item or not grams or not 0<grams<=item['grams']-item['returned'] or not 0<len(reason)<=250:
                abort(400)
            if c.execute("SELECT 1 FROM return_requests WHERE oid=? AND pid=? AND state='قيد المراجعة'",(order['id'],pid)).fetchone():
                abort(409,'يوجد طلب قيد المراجعة لهذا الصنف')
            c.execute('INSERT INTO return_requests(oid,pid,grams,reason) VALUES(?,?,?,?)',(order['id'],pid,grams,reason))
        return redirect('/track/'+key)

    @app.route('/returns',methods=['GET','POST'])
    def returns():
        if not session.get('admin') or session.get('role') not in ('manager','owner'):
            abort(403)
        data = request.form if request.method=='POST' else request.args
        branch = data.get('b',1,type=int)
        if branch not in (1,2):
            abort(400)
        oid = data.get('oid',type=int)
        with db() as c:
            if request.method=='POST':
                c.execute('BEGIN IMMEDIATE')
                actor = session.get('username') or 'owner'
                try:
                    if data.get('action')=='accept':
                        accept(c,branch,oid,data.get('pid',type=int),data.get('grams',type=int),
                               int(data.get('restock')=='1'),data.get('reason','').strip(),data.get('key'),actor)
                    elif data.get('action') in ('approve','reject'):
                        row=c.execute("""SELECT q.* FROM return_requests q JOIN orders o ON o.id=q.oid
                            WHERE q.id=? AND q.oid=? AND o.branch=? AND q.state='قيد المراجعة'""",(data.get('qid',type=int),oid,branch)).fetchone()
                        if not row: abort(409)
                        approved=data['action']=='approve'
                        if approved:
                            accept(c,branch,oid,row['pid'],row['grams'],int(data.get('restock')=='1'),row['reason'],'review-'+str(row['id']),actor,review_id=row['id'])
                        state='مقبول' if approved else 'مرفوض'
                        c.execute('UPDATE return_requests SET state=? WHERE id=?',(state,row['id']))
                        record(c,actor,branch,'return_review',oid,{'request':row['id'],'state':state})
                    elif data.get('action')=='pay':
                        pay(c,branch,data.get('rid',type=int),data.get('reference','').strip(),actor)
                    else:
                        abort(400)
                except ValueError as exc:
                    abort(409,str(exc))
                return redirect(f'/returns?b={branch}&oid={oid or ""}')
            order = c.execute('SELECT * FROM orders WHERE branch=? AND id=?',(branch,oid)).fetchone()
            if oid and not order:
                abort(404)
            items = lines(c,oid) if order else []
            pending=c.execute("""SELECT q.*,p.name FROM return_requests q JOIN orders o ON o.id=q.oid
                JOIN products p ON p.id=q.pid WHERE o.branch=? AND q.state='قيد المراجعة'
                AND (? IS NULL OR q.oid=?) ORDER BY q.id LIMIT 200""",(branch,oid,oid)).fetchall()
            history = c.execute("""SELECT r.*,COALESCE(p.method,'cash') AS method FROM refunds r
                       LEFT JOIN transfer_payments p ON p.oid=r.oid WHERE r.branch=?
                       AND (? IS NULL OR r.oid=?) ORDER BY (r.paid IS NULL AND r.amount>0) DESC,r.id DESC LIMIT 200""",
                       (branch,oid,oid)).fetchall()
        from payments import METHODS
        return page('{% include "returns.html" %}',b=branch,order=order,items=items,
                    pending=pending,history=history,new_key=token_hex,methods=METHODS)
