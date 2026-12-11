import time

def migrate(c):
 c.execute('CREATE TABLE IF NOT EXISTS tracking(oid INTEGER PRIMARY KEY REFERENCES orders(id), started INTEGER NOT NULL, minutes INTEGER NOT NULL CHECK(minutes BETWEEN 1 AND 1440))')

def start(c,oid,minutes,now=None):
 if not isinstance(minutes,int) or not 1<=minutes<=1440: raise ValueError('مدة التوصيل غير صحيحة')
 c.execute('INSERT OR IGNORE INTO tracking VALUES(?,?,?)',(oid,int(time.time() if now is None else now),minutes))

def estimate(started,minutes,now):
 duration=minutes*60; elapsed=max(0,now-started)
 return max(0,duration-elapsed),min(100,int(elapsed*100/duration))

def install_tracking(app,db,page):
 from flask import abort,request,session,redirect,make_response
 with db() as c:migrate(c)
 @app.get('/track/<key>')
 def track(key):
  with db() as c:
   o=c.execute("SELECT o.id,o.status,EXISTS(SELECT 1 FROM transfer_payments WHERE oid=o.id) AS transfer,t.started,t.minutes FROM orders o LEFT JOIN tracking t ON t.oid=o.id WHERE o.token=? AND o.channel='online'",(key,)).fetchone()
   from returns import lines
   items=lines(c,o['id']) if o and o['status']=='تم التسليم' else []
   requests=c.execute('SELECT q.*,p.name FROM return_requests q JOIN products p ON p.id=q.pid WHERE oid=? ORDER BY q.id',(o['id'],)).fetchall() if o else []
   refunds=c.execute('SELECT amount,paid FROM refunds WHERE oid=? ORDER BY id',(o['id'],)).fetchall() if o else []
  if not o:abort(404)
  remaining,progress=estimate(o['started'],o['minutes'],int(time.time())) if o['started'] is not None else (0,0)
  response=make_response(page('''<h1>متابعة الطلب #{{o.id}}</h1><div class="card"><h2>{{o.status}}</h2>{% if o.status=='توصيل' and o.started is not none %}<p>الوقت والتقدم تقديريان، وليس موقع المندوب الفعلي.</p><progress id="bar" max="100" value="{{progress}}"></progress><h2 id="eta" data-remaining="{{remaining}}" data-minutes="{{o.minutes}}"></h2><script src="/static/tracking.js" defer></script>{% elif o.status=='توصيل' %}<p>لم يتم تحديد وقت متوقع بعد.</p>{% endif %}</div>{% if o.transfer %}<a href="/payment/{{key}}">تفاصيل التحويل</a>{% endif %}{% include "request_return.html" %}{% for r in refunds %}<p>استرداد {{money(r.amount)}} · {{ "تم الصرف" if r.paid else "في انتظار الصرف" if r.amount else "تسوية بدون صرف" }}</p>{% endfor %}<a href="">تحديث الحالة</a>''',o=o,key=key,refunds=refunds,items=items,requests=requests,remaining=remaining,progress=progress));response.headers['Cache-Control']='no-store';response.headers['Referrer-Policy']='no-referrer';return response
 @app.post('/tracking/adjust')
 def adjust():
  if not session.get('admin'):abort(403)
  oid=request.form.get('id',type=int);minutes=request.form.get('minutes',type=int)
  if minutes is None or not 1<=minutes<=1440:abort(400)
  with db() as c:
   c.execute('BEGIN IMMEDIATE');o=c.execute("SELECT branch FROM orders WHERE id=? AND status='توصيل' AND channel='online'",(oid,)).fetchone()
   if not o:abort(409)
   c.execute('INSERT INTO tracking VALUES(?,?,?) ON CONFLICT(oid) DO UPDATE SET started=excluded.started,minutes=excluded.minutes',(oid,int(time.time()),minutes))
  return redirect('/admin?b='+str(o['branch']))
