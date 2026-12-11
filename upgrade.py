from audit import record
from flask import request, session, redirect, abort, Response
import secrets
from financial_report import report, export_csv, cairo_today, expense_details, migrate_recognition
from datetime import date, timedelta, timezone, datetime

def install(app, db, page):
 with db() as c:
  for table,col,definition in [('stock','cost','INTEGER NOT NULL DEFAULT 0'),('items','cost','INTEGER'),('orders','channel',"TEXT NOT NULL DEFAULT 'online'"),('orders','created',"TEXT" )]:
   if col not in [r['name'] for r in c.execute('PRAGMA table_info('+table+')')]: c.execute(f'ALTER TABLE {table} ADD COLUMN {col} {definition}')
  migrate_recognition(c)
  c.executescript('CREATE TABLE IF NOT EXISTS expenses(id INTEGER PRIMARY KEY,branch INTEGER NOT NULL CHECK(branch IN (1,2)),amount INTEGER NOT NULL CHECK(amount>0),note TEXT NOT NULL,created TEXT DEFAULT CURRENT_TIMESTAMP);')
 def guard():
  if not session.get('admin'): abort(403)
 def selected():
  b=(request.form if request.method=='POST' else request.args).get('b',1,type=int)
  if b not in (1,2): abort(400)
  return b
 @app.route('/operations',methods=['GET','POST'])
 def operations():
  guard(); b=selected()
  if request.method=='POST':
   action=request.form.get('action'); p=request.form.get('pid',type=int); amount=request.form.get('amount',type=int)
   with db() as c:
    c.execute('BEGIN IMMEDIATE')
    if action=='cost':
     if amount is None or not 0<=amount<=100000000: abort(400)
     if not c.execute('UPDATE stock SET cost=? WHERE pid=? AND branch=?',(amount,p,b)).rowcount: abort(404)
    elif action=='expense':
     note=request.form.get('note','').strip()
     if not note or len(note)>300 or amount is None or not 0<amount<=100000000: abort(400)
     c.execute('INSERT INTO expenses(branch,amount,note) VALUES(?,?,?)',(b,amount,note))
    elif action=='sale':
     key=request.form.get('key',''); g=request.form.get('grams',type=int)
     if not key or key!=session.get('pos_key') or g is None or not 0<g<=1000000: abort(400)
     if c.execute('SELECT 1 FROM orders WHERE token=?',(key,)).fetchone(): return redirect('/operations?b='+str(b))
     r=c.execute('SELECT * FROM stock WHERE pid=? AND branch=?',(p,b)).fetchone()
     if not r or r['grams']<g: abort(409,'المخزون غير كاف')
     total=(r['price']*g+500)//1000; cost=(r['cost']*g+500)//1000 if r['cost'] else None
     oid=c.execute("INSERT INTO orders(branch,name,phone,address,total,status,token,channel,created) VALUES(?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)",(b,'عميل المحل','','',total,'تم التسليم',key,'pos')).lastrowid
     c.execute('INSERT INTO items(oid,pid,grams,amount,cost) VALUES(?,?,?,?,?)',(oid,p,g,total,cost)); c.execute('UPDATE stock SET grams=grams-? WHERE pid=? AND branch=?',(g,p,b))
    else: abort(400)
    record(c,session.get('username') or 'owner',b,action,oid if action=='sale' else p if action=='cost' else None,{'amount':total if action=='sale' else amount})
   return redirect('/operations?b='+str(b))
  start=request.args.get("start") or None; end=request.args.get("end") or None
  today=cairo_today(); preset=request.args.get("period")
  if preset in ("day","month","year"):
   start=(today if preset=="day" else today.replace(day=1) if preset=="month" else today.replace(month=1,day=1)).isoformat(); end=today.isoformat()
  session['pos_key']=secrets.token_hex(24)
  with db() as c:
   rows=c.execute('SELECT * FROM products JOIN stock ON id=pid WHERE branch=? ORDER BY name',(b,)).fetchall()
   c.execute('BEGIN') if not c.in_transaction else None
   try:
    financial=report(c,b,start,end)
    from financial_report import apply_returns
    apply_returns(c,financial,b,start,end)
   except (ValueError,OverflowError): abort(400)
   if request.args.get("export")=="csv": return Response(export_csv(financial),mimetype="text/csv",headers={"Content-Disposition":"attachment; filename=financial-report.csv"})
   sales,costs,missing,spent=(financial[k] for k in ('sales','costs','missing','spent'))
   expenses=expense_details(c,b,start,end)
  return page('''<h1>الكاشير والحسابات — {{branches[b]}}</h1>{% if session.role=='owner' %}<a href="/operations?b=1">التجمع</a> | <a href="/operations?b=2">المعادي</a>{% endif %} | <a href="/admin?b={{b}}">الطلبات والمخزون</a><form method="get"><input type="hidden" name="b" value="{{b}}"><label>من<input type="date" name="start" value="{{start or ''}}"></label><label>إلى<input type="date" name="end" value="{{end or ''}}"></label><button>عرض</button><button name="export" value="csv">تصدير Excel (CSV)</button></form><p><a href="?b={{b}}&period=day">اليوم</a> | <a href="?b={{b}}&period=month">الشهر</a> | <a href="?b={{b}}&period=year">السنة</a></p><p>التصفية حسب تاريخ التسليم أو البيع بالكاشير بتوقيت مصر، والمصروفات للفترة نفسها. أوقات التسجيل المعروضة بتوقيت UTC.</p><div class="grid">{% for n,v in [('المبيعات المسلمة شاملة التوصيل',sales),('مبيعات المتجر الإلكتروني',financial.online),('مبيعات الكاشير',financial.pos),('رسوم التوصيل ضمن الإيراد',financial.fees),('تكلفة البضاعة المسجلة',costs),('المصروفات',spent),('المرتجعات المعتمدة',financial.refunds),('صافي المبيعات',financial.net_sales),('تكلفة البضاعة المعادة للمخزون',financial.recovered)] %}<div class="card">{{n}}<h2>{{money(v)}}</h2></div>{% endfor %}<div class="card">صافي تشغيلي تقديري (قبل أي تكاليف غير مسجلة)<h2>{% if financial.net is none %}غير مكتمل{% else %}{{money(financial.net)}}{% endif %}</h2></div></div>{% if financial.undated %}<p>طلبات قديمة بلا تاريخ إيراد: {{financial.undated}}. لا تدخل في التقارير المحددة بفترة.</p>{% endif %}{% if missing %}<p>هناك {{missing}} بنود أو طلبات ناقصة بيانات التكلفة.</p>{% endif %}<div class="card"><h2>بيع مباشر</h2><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="action" value="sale"><input type="hidden" name="key" value="{{key}}"><select name="pid">{% for p in rows %}<option value="{{p.id}}">{{p.name}} — {{money(p.price)}} / كيلو — {{p.grams}} جم</option>{% endfor %}</select><input name="grams" type="number" min="1" max="1000000" required placeholder="الوزن بالجرام"><button>تسجيل البيع</button></form></div><div class="card"><h2>تسجيل مصروف</h2><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="action" value="expense"><input name="note" required placeholder="البيان"><input name="amount" type="number" min="1" required placeholder="المبلغ بالقرش"><button>تسجيل</button></form>{% for e in expenses %}<p>{{e.note}} — {{money(e.amount)}} — {{e.created}}</p>{% endfor %}</div><h2>تكلفة شراء الكيلو (بالقرش)</h2>{% for p in rows %}<form class="card row" method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="action" value="cost"><input type="hidden" name="pid" value="{{p.id}}"><b>{{p.name}}</b><input name="amount" type="number" min="0" value="{{p.cost}}" required><button>حفظ</button></form>{% endfor %}''',b=b,start=start,end=end,rows=rows,financial=financial,sales=sales,costs=costs,spent=spent,missing=missing,expenses=expenses,key=session['pos_key'])
