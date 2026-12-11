def migrate(c):
 c.executescript('''CREATE TABLE IF NOT EXISTS couriers(id INTEGER PRIMARY KEY,branch INTEGER NOT NULL CHECK(branch IN (1,2)),name TEXT NOT NULL,phone TEXT NOT NULL,active INTEGER NOT NULL DEFAULT 1 CHECK(active IN (0,1))); CREATE TABLE IF NOT EXISTS dispatch(oid INTEGER PRIMARY KEY REFERENCES orders(id),courier INTEGER NOT NULL REFERENCES couriers(id),assigned TEXT DEFAULT CURRENT_TIMESTAMP);''')
def assign(c,oid,courier):
 o=c.execute('SELECT branch,status,channel FROM orders WHERE id=?',(oid,)).fetchone(); d=c.execute('SELECT branch,active FROM couriers WHERE id=?',(courier,)).fetchone()
 if not o or not d or o[0]!=d[0] or not d[1] or o[1] not in ('جديد','تجهيز','توصيل') or o[2]!='online': raise ValueError('لا يمكن إسناد الطلب لهذا المندوب')
 c.execute('INSERT INTO dispatch(oid,courier) VALUES(?,?) ON CONFLICT(oid) DO UPDATE SET courier=excluded.courier,assigned=CURRENT_TIMESTAMP',(oid,courier))
def install_delivery(app,db,page):
 from flask import request,session,abort,redirect
 import re
 with db() as c: migrate(c)
 @app.route('/delivery',methods=['GET','POST'])
 def delivery():
  if not session.get('admin'): abort(403)
  b=(request.form if request.method=='POST' else request.args).get('b',1,type=int)
  if b not in (1,2): abort(400)
  with db() as c:
   if request.method=='POST':
    c.execute('BEGIN IMMEDIATE'); action=request.form.get('action')
    if action=='add':
     n=request.form.get('name','').strip(); p=request.form.get('phone','').strip()
     if not n or len(n)>100 or not re.fullmatch(r'01[0125]\d{8}',p): abort(400)
     c.execute('INSERT INTO couriers(branch,name,phone) VALUES(?,?,?)',(b,n,p))
    elif action=='assign':
     oid=request.form.get('oid',type=int); cid=request.form.get('courier',type=int)
     if not c.execute("SELECT 1 FROM orders WHERE id=? AND branch=? AND COALESCE(fulfillment,'')!='pickup'",(oid,b)).fetchone(): abort(404)
     try: assign(c,oid,cid)
     except ValueError as e: abort(409,str(e))
    else: abort(400)
    return redirect('/delivery?b='+str(b))
   ds=c.execute('SELECT * FROM couriers WHERE branch=? AND active=1',(b,)).fetchall(); orders=c.execute("SELECT o.*,d.name AS courier FROM orders o LEFT JOIN dispatch x ON x.oid=o.id LEFT JOIN couriers d ON d.id=x.courier WHERE o.branch=? AND o.channel='online' AND COALESCE(o.fulfillment,'')!='pickup' ORDER BY o.id DESC",(b,)).fetchall()
  return page('''<h1>إدارة التوصيل — {{branches[b]}}</h1>{% if session.role=='owner' %}<a href="?b=1">التجمع</a> | <a href="?b=2">المعادي</a>{% endif %}<div class="card"><h2>إضافة مندوب</h2><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="action" value="add"><input name="name" required placeholder="اسم المندوب"><input name="phone" required placeholder="الموبايل"><button>إضافة</button></form>{% for d in ds %}<p>{{d.name}} — {{d.phone}}</p>{% endfor %}</div><h2>طلبات الفرع</h2>{% for o in orders %}<div class="card"><b>#{{o.id}} — {{o.status}}</b><p>{{o.name}} — {{o.address}} — {{o.phone}}</p><p>المندوب: {{o.courier or 'غير معين'}}</p>{% if o.status in ['جديد','تجهيز','توصيل'] and ds %}<form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="action" value="assign"><input type="hidden" name="oid" value="{{o.id}}"><select name="courier">{% for d in ds %}<option value="{{d.id}}">{{d.name}}</option>{% endfor %}</select><button>إسناد</button></form>{% endif %}</div>{% endfor %}''',b=b,ds=ds,orders=orders)
