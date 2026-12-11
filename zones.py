def migrate(c):
 c.execute('CREATE TABLE IF NOT EXISTS zones(id INTEGER PRIMARY KEY, branch INTEGER NOT NULL CHECK(branch IN (1,2)), name TEXT NOT NULL, fee INTEGER NOT NULL CHECK(fee>=0), minutes INTEGER NOT NULL CHECK(minutes BETWEEN 1 AND 1440), active INTEGER NOT NULL DEFAULT 1, UNIQUE(branch,name))')
 cols={r[1] for r in c.execute('PRAGMA table_info(orders)')}
 for name,typ in [('zone_id','INTEGER'),('delivery_fee','INTEGER NOT NULL DEFAULT 0'),('eta_minutes','INTEGER'),('fulfillment','TEXT')]:
  if name not in cols:c.execute(f'ALTER TABLE orders ADD COLUMN {name} {typ}')
 for b in (1,2):c.execute('INSERT OR IGNORE INTO zones(branch,name,fee,minutes) VALUES(?,?,?,?)',(b,'داخل نطاق الفرع',3500,30))
def resolve(c,branch,method,zid):
 if method=='pickup':return None,0,None
 if method!='delivery':raise ValueError('اختر طريقة الاستلام')
 z=c.execute('SELECT id,fee,minutes FROM zones WHERE id=? AND branch=? AND active=1',(zid,branch)).fetchone()
 if not z:raise ValueError('منطقة التوصيل غير متاحة لهذا الفرع')
 return tuple(z)
def install(app,db,page):
 from flask import request,session,abort,redirect
 with db() as c:migrate(c)
 @app.route('/zones',methods=['GET','POST'])
 def zones():
  if not session.get('admin') or session.get('role')!='owner':abort(403)
  with db() as c:
   if request.method=='POST':
    b=request.form.get('branch',type=int); name=request.form.get('name','').strip(); fee=request.form.get('fee',type=int); mins=request.form.get('minutes',type=int)
    if b not in (1,2) or not name or len(name)>100 or fee is None or not 0<=fee<=1000000 or mins is None or not 1<=mins<=1440:abort(400)
    c.execute('INSERT INTO zones(branch,name,fee,minutes,active) VALUES(?,?,?,?,?) ON CONFLICT(branch,name) DO UPDATE SET fee=excluded.fee,minutes=excluded.minutes,active=excluded.active',(b,name,fee,mins,int(request.form.get('active')=='1')))
    return redirect('/zones')
   rows=c.execute('SELECT * FROM zones ORDER BY branch,name').fetchall()
  return page('''<h1>مناطق التوصيل</h1><form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><select name="branch"><option value="1">التجمع</option><option value="2">المعادي</option></select><input name="name" required placeholder="اسم المنطقة"><input name="fee" type="number" min="0" required placeholder="الرسوم بالقرش"><input name="minutes" type="number" min="1" max="1440" required placeholder="مدة التوصيل"><select name="active"><option value="1">نشطة</option><option value="0">معطلة</option></select><button>حفظ أو تحديث بالاسم</button></form>{% for z in rows %}<div class="card">{{branches[z.branch]}} — {{z.name}} — {{money(z.fee)}} — {{z.minutes}} دقيقة — {{'نشطة' if z.active else 'معطلة'}}</div>{% endfor %}''',rows=rows)
