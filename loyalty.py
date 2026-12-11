import re

def init(c):
 from returns import migrate
 migrate(c)
 c.execute('CREATE TABLE IF NOT EXISTS coupons(code TEXT PRIMARY KEY, branch INTEGER NOT NULL, percent INTEGER NOT NULL, minimum INTEGER NOT NULL, limit_count INTEGER NOT NULL, active INTEGER NOT NULL DEFAULT 1)')
 c.execute('CREATE TABLE IF NOT EXISTS coupon_uses(oid INTEGER PRIMARY KEY, code TEXT NOT NULL, discount INTEGER NOT NULL)')

def quote(c, code, branch, subtotal):
 code=code.strip().upper()
 if not code:return 0
 r=c.execute('SELECT branch,percent,minimum,limit_count,active FROM coupons WHERE code=?',(code,)).fetchone()
 if not r or not r[4] or r[0] not in (0,branch) or subtotal<r[2]:raise ValueError('الكوبون غير متاح لهذا الطلب')
 used=c.execute("SELECT COUNT(*) FROM coupon_uses u JOIN orders o ON o.id=u.oid WHERE u.code=? AND o.status!='ملغي'",(code,)).fetchone()[0]
 if used>=r[3]:raise ValueError('انتهى عدد استخدامات الكوبون')
 return subtotal*r[1]//100

def customers(c,b):
 return c.execute("SELECT phone,MAX(name) AS name,COUNT(*) AS orders,SUM(total-COALESCE((SELECT SUM(amount) FROM refunds WHERE oid=orders.id),0)) AS spent,SUM(total-COALESCE((SELECT SUM(amount) FROM refunds WHERE oid=orders.id),0))/1000 AS points FROM orders WHERE channel='online' AND status='تم التسليم' AND phone!='' AND (branch=? OR ?=0) GROUP BY phone ORDER BY spent DESC",(b,b)).fetchall()

def install(app,db,page):
 from flask import request,session,abort,redirect
 with db() as c:init(c)
 @app.route('/marketing',methods=['GET','POST'])
 def marketing():
  if not session.get('admin') or session.get('role')!='owner':abort(403)
  b=request.args.get('b',0,type=int)
  if b not in (0,1,2):abort(400)
  with db() as c:
   if request.method=='POST':
    code=request.form.get('code','').strip().upper()
    if not re.fullmatch('[A-Z0-9_-]{3,24}',code):abort(400)
    if request.form.get('action')=='disable':c.execute('UPDATE coupons SET active=0 WHERE code=?',(code,))
    else:
     p=request.form.get('percent',type=int); m=request.form.get('minimum',type=int); l=request.form.get('limit_count',type=int); scope=request.form.get('branch',type=int)
     if p is None or not 1<=p<=90 or m is None or not 0<=m<=100000000 or l is None or not 1<=l<=1000000 or scope not in (0,1,2):abort(400)
     if c.execute('SELECT 1 FROM coupons WHERE code=?',(code,)).fetchone():abort(409,'الكود موجود بالفعل')
     c.execute('INSERT INTO coupons VALUES(?,?,?,?,?,1)',(code,scope,p,m,l))
    return redirect('/marketing?b='+str(b))
   coupons=c.execute('SELECT * FROM coupons WHERE branch=0 OR branch=? OR ?=0',(b,b)).fetchall(); rows=customers(c,b)
  return page('''<h1>العملاء والعروض</h1><a href="?b=0">الكل</a> | <a href="?b=1">التجمع</a> | <a href="?b=2">المعادي</a><form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input name="code" required placeholder="كود الخصم"><input name="percent" type="number" min="1" max="90" required placeholder="نسبة الخصم"><input name="minimum" type="number" min="0" required placeholder="الحد الأدنى بالقرش"><input name="limit_count" type="number" min="1" required placeholder="عدد الاستخدامات"><select name="branch"><option value="0">الفرعين</option><option value="1">التجمع</option><option value="2">المعادي</option></select><button>إنشاء كوبون</button></form>{% for c in coupons %}<form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="code" value="{{c.code}}">{{c.code}} — {{c.percent}}% — {{'نشط' if c.active else 'معطل'}}<button name="action" value="disable">تعطيل</button></form>{% endfor %}<h2>إنفاق العملاء حسب رقم الهاتف</h2><p>الإنفاق بعد المرتجعات. رصيد نقاط العميل متاح من حسابه.</p>{% for r in rows %}<div class="card">{{r.name}} — {{r.phone}} — {{r.orders}} طلب — {{money(r.spent)}}</div>{% endfor %}''',coupons=coupons,rows=rows)
