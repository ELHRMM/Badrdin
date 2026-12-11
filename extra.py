from flask import request,session,abort,redirect
from pos import sell
import secrets

def install_extra(app,db,page):
 @app.route('/pos',methods=['GET','POST'])
 def pos():
  if not session.get('admin'): abort(403)
  b=(request.form if request.method=='POST' else request.args).get('b',1,type=int)
  if b not in (1,2): abort(400)
  if request.method=='POST':
   key=request.form.get('key')
   if not key or key!=session.get('multi_pos_key'): abort(400)
   try:
    ids=request.form.getlist('pid'); grams=request.form.getlist('grams')
    if len(ids)!=len(grams) or len(ids)>50: raise ValueError('بيانات غير صحيحة')
    pairs=[(int(p),int(g)) for p,g in zip(ids,grams) if p or g]
    with db() as c: oid=sell(c,b,key,pairs,session.get("username") or "owner")
   except ValueError as e: return page('<h1>تعذر البيع</h1><p>{{error}}</p><a href="/pos?b={{b}}">رجوع</a>',error=str(e),b=b),400
   return redirect('/receipt/'+str(oid))
  session['multi_pos_key']=secrets.token_hex(24)
  with db() as c: rows=c.execute('SELECT * FROM products JOIN stock ON id=pid WHERE branch=? ORDER BY name',(b,)).fetchall()
  return page('''<h1>كاشير متعدد المنتجات — {{branches[b]}}</h1>{% if session.role=='owner' %}<a href="?b=1">التجمع</a> | <a href="?b=2">المعادي</a>{% endif %}<form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="key" value="{{key}}">{% for i in range(10) %}<div class="card row"><select name="pid"><option value="">اختيار المنتج</option>{% for p in rows %}<option value="{{p.id}}">{{p.name}} — {{money(p.price)}} / كيلو</option>{% endfor %}</select><input name="grams" type="number" min="1" max="1000000" placeholder="جرام"></div>{% endfor %}<button>تسجيل الفاتورة</button></form>''',b=b,rows=rows,key=session['multi_pos_key'])
 @app.get('/receipt/<int:oid>')
 def receipt(oid):
  if not session.get('admin'): abort(403)
  with db() as c:
   o=c.execute('SELECT * FROM orders WHERE id=? AND channel=?',(oid,'pos')).fetchone()
   if not o: abort(404)
   refunds=c.execute('SELECT amount,paid FROM refunds WHERE oid=? ORDER BY id',(oid,)).fetchall()
   rows=c.execute('SELECT items.*,products.name FROM items JOIN products ON products.id=pid WHERE oid=?',(oid,)).fetchall()
  return page('''<h1>فاتورة #{{o.id}}</h1><p>{{branches[o.branch]}} — {{o.created}}</p>{% for r in rows %}<p>{{r.name}} — {{r.grams}} جم — {{money(r.amount)}}</p>{% endfor %}<h2>{{money(o.total)}}</h2>{% for r in refunds %}<p>مرتجع {{money(r.amount)}} · {{ "تم الصرف" if r.paid else "مستحق" if r.amount else "بدون صرف" }}</p>{% endfor %}{% if session.role in ["owner","manager"] %}<a href="/returns?b={{o.branch}}&oid={{o.id}}">مرتجعات الفاتورة</a>{% endif %}<button id="print-receipt">طباعة</button><script src="/static/receipt.js" defer></script><a href="/pos?b={{o.branch}}">بيع جديد</a>''',o=o,rows=rows,refunds=refunds)
