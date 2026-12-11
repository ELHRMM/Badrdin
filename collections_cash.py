"""Cash collection ledger, separate from revenue recognition. Amounts in piastres."""
def migrate(c):
 from payments import migrate as migrate_payments
 migrate_payments(c)
 c.execute('CREATE TABLE IF NOT EXISTS cash_collections(oid INTEGER PRIMARY KEY REFERENCES orders(id), branch INTEGER NOT NULL, courier INTEGER REFERENCES couriers(id), amount INTEGER NOT NULL CHECK(amount>=0), actor TEXT NOT NULL, collected TEXT DEFAULT CURRENT_TIMESTAMP, settled TEXT, settled_by TEXT)')

def collect(c, oid, branch, actor, via_courier):
 o=c.execute('SELECT * FROM orders WHERE id=? AND branch=?',(oid,branch)).fetchone()
 if not o or o['status']!='تم التسليم' or o['channel']!='online' or o['total']<0: raise ValueError('طلب غير صالح للتحصيل')
 if c.execute("SELECT 1 FROM transfer_payments WHERE oid=?",(oid,)).fetchone(): raise ValueError("الطلب تحويل إلكتروني")
 courier=None
 if via_courier:
  d=c.execute('SELECT x.courier FROM dispatch x JOIN couriers d ON d.id=x.courier WHERE x.oid=? AND d.branch=?',(oid,branch)).fetchone()
  if not d or o['fulfillment']=='pickup': raise ValueError('لا يوجد مندوب صالح')
  courier=d[0]
 if c.execute('SELECT 1 FROM cash_collections WHERE oid=?',(oid,)).fetchone(): raise ValueError('تم تسجيل التحصيل بالفعل')
 c.execute('INSERT INTO cash_collections(oid,branch,courier,amount,actor) VALUES(?,?,?,?,?)',(oid,branch,courier,o['total'],actor))

def settle(c,oid,branch,actor):
 if c.execute('UPDATE cash_collections SET settled=CURRENT_TIMESTAMP,settled_by=? WHERE oid=? AND branch=? AND courier IS NOT NULL AND settled IS NULL',(actor,oid,branch)).rowcount!=1: raise ValueError('لا توجد عهدة مفتوحة لهذا الطلب')

def install(app,db,page):
 from flask import request,session,abort,redirect
 from audit import record
 with db() as c: migrate(c)
 @app.route('/collections',methods=['GET','POST'])
 def collections():
  if not session.get('admin') or session.get('role') not in ('owner','manager'): abort(403)
  b=(request.form if request.method=='POST' else request.args).get('b',1,type=int)
  if b not in (1,2): abort(400)
  with db() as c:
   if request.method=='POST':
    c.execute('BEGIN IMMEDIATE'); oid=request.form.get('oid',type=int); action=request.form.get('action'); actor=session.get('username') or 'owner'
    try:
     if action in ('direct','courier'): collect(c,oid,b,actor,action=='courier')
     elif action=='settle': settle(c,oid,b,actor)
     else: abort(400)
    except ValueError as e: abort(409,str(e))
    record(c,actor,b,'cash_'+action,oid,{})
    return redirect('/collections?b='+str(b))
   rows=c.execute("SELECT o.id,o.total,x.oid AS paid,x.courier,x.settled,d.name AS courier_name FROM orders o LEFT JOIN cash_collections x ON x.oid=o.id LEFT JOIN couriers d ON d.id=x.courier WHERE o.branch=? AND o.channel='online' AND o.status='تم التسليم' AND NOT EXISTS(SELECT 1 FROM transfer_payments p WHERE p.oid=o.id) ORDER BY o.id DESC",(b,)).fetchall()
   balances=c.execute('SELECT d.name,SUM(x.amount) AS amount FROM cash_collections x JOIN couriers d ON d.id=x.courier WHERE x.branch=? AND x.settled IS NULL GROUP BY d.id',(b,)).fetchall()
  return page('''<h1>التحصيل النقدي — {{branches[b]}}</h1>{% if session.role=='owner' %}<a href="?b=1">التجمع</a> | <a href="?b=2">المعادي</a>{% endif %}<h2>عهدة المندوبين</h2>{% for d in balances %}<p>{{d.name}} — {{money(d.amount)}}</p>{% endfor %}<h2>الطلبات المسلمة</h2>{% for o in rows %}<form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="oid" value="{{o.id}}">#{{o.id}} — {{money(o.total)}} {% if o.paid is none %}<button name="action" value="direct">تحصيل بالفرع</button><button name="action" value="courier">تحصيل لدى المندوب</button>{% elif o.courier and not o.settled %}عهدة {{o.courier_name}} <button name="action" value="settle">استلام العهدة</button>{% else %}تم التحصيل{% endif %}</form>{% endfor %}''',b=b,rows=rows,balances=balances)
