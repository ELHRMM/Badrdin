from audit import record, install as install_audit
import sqlite3, os
from hardening import valid_customer, install as install_hardening
from flask import Flask, request, session, redirect, render_template_string, abort, g
from werkzeug.security import generate_password_hash, check_password_hash
app=Flask(__name__); app.secret_key=os.environ.get('SECRET_KEY',os.urandom(32)); app.config.update(SESSION_COOKIE_HTTPONLY=True,SESSION_COOKIE_SAMESITE='Lax', SESSION_COOKIE_SECURE=os.environ.get('COOKIE_SECURE')=='1', MAX_CONTENT_LENGTH=6*1024*1024)
install_hardening(app)
DB=os.environ.get('DB_PATH','badr.db')
CAT={'المكسرات':'فستق،كاجو،لوز،بندق،عين جمل،سوداني،ميكس مكسرات،مكاديميا،بيكان،كاجو بالجبنة،لوز مدخن،فستق مقشر','التسالي':'لب سوري،لب أبيض،لب سوبر،لب أسمر،لب بالليمون،لب بالشطة،حمص،ترمس،ذرة محمصة،سوداني مغطى','القهوة':'بن فاتح،بن وسط،بن غامق،فاتح محوج،وسط محوج،غامق محوج،إسبريسو،خلطة بدر الدين','الفواكه المجففة':'زبيب،مشمشية،قراصيا،تين مجفف،تمر،مانجو مجففة،توت مجفف،جوز هند','الحلويات':'ملبن،نوجا،شوكولاتة بالبندق،لوز بالشوكولاتة،دراجيه،جيلي،توفي،ملبس','الهدايا':'بوكس العيلة،بوكس الضيافة،بوكس VIP،بوكس ميكس'}
from customer_location import optional_location, migrate as migrate_locations, save as save_location, load as load_location
from database import connection, enable_wal
from order_safety import valid_stock, valid_cart_quantity, new_order_token
def db(): return connection(DB)
enable_wal(DB)
with db() as c:
 c.executescript('CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY,name TEXT,category TEXT); CREATE TABLE IF NOT EXISTS stock(pid INTEGER REFERENCES products(id),branch INTEGER,price INTEGER,grams INTEGER CHECK(grams>=0),PRIMARY KEY(pid,branch)); CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY,branch INTEGER,name TEXT,phone TEXT,address TEXT,total INTEGER,status TEXT,token TEXT UNIQUE); CREATE TABLE IF NOT EXISTS items(oid INTEGER REFERENCES orders(id),pid INTEGER REFERENCES products(id),grams INTEGER,amount INTEGER);')
 if not c.execute('SELECT 1 FROM products').fetchone():
  for j,(cat,names) in enumerate(CAT.items()):
   for n in names.split('،'):
    p=c.execute('INSERT INTO products(name,category) VALUES(?,?)',(n,cat)).lastrowid
    for b in (1,2): c.execute('INSERT INTO stock(pid,branch,price,grams) VALUES(?,?,?,?)',(p,b,[80000,18000,45000,35000,30000,60000][j],10000))
BASE='''<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>محمصة بدر الدين</title><link rel="stylesheet" href="/static/style.css"><script src="/static/store.js"></script><script src="/static/creative.js" defer></script><script src="/static/roast.js" defer></script><script src="/static/latte.js" defer></script><script src="/static/show.js" defer></script></head><body><a class="skip" href="#main">انتقل للمحتوى</a><header><a class="brand" href="/">محمصة بدر الدين <small>BADR EL DIN ROASTERY</small></a><nav><a href="/">المتجر</a><a href="/cart">السلة</a><a href="/account">حسابي</a><a href="{{'/pos?b=' ~ g.staff_branch if session.role=='cashier' else '/delivery?b=' ~ g.staff_branch if session.role=='dispatch' else '/admin'}}">الإدارة</a></nav></header><div class="layout {% if session.get('admin') and request.path not in ['/', '/cart'] and not request.path.startswith('/track/') %}management{% endif %}">{% if session.get('admin') and request.path not in ['/', '/cart'] and not request.path.startswith('/track/') %}<aside><strong>لوحة التحكم</strong>{% set role=session.get('role') %}{% set b=request.args.get('b',g.get('staff_branch',1)) %}{% if role in ['owner','manager'] %}<a href="/admin?b={{b}}">نظرة عامة والطلبات</a><a href="/operations?b={{b if b in ['1','2',1,2] else 1}}">الحسابات</a><a href="/returns?b={{b if b in [1,2,'1','2'] else 1}}">المرتجعات</a><a href="/transfers?b={{b if b in [1,2,'1','2'] else 1}}">التحويلات</a><a href="/collections?b={{b if b in [1,2,'1','2'] else 1}}">التحصيل والعهدة</a>{% endif %}{% if role in ['owner','manager','cashier'] %}<a href="/pos?b={{b if b in ['1','2',1,2] else 1}}">الكاشير</a>{% endif %}{% if role in ['owner','manager','dispatch'] %}<a href="/delivery?b={{b if b in ['1','2',1,2] else 1}}">التوصيل</a>{% endif %}{% if role=='owner' %}<a href="/marketing">العملاء والعروض</a><a href="/zones">مناطق التوصيل</a><a href="/staff">الموظفين</a><a href="/product-images">صور المنتجات</a><a href="/payment_settings">إعدادات الدفع</a><a href="/audit">سجل العمليات</a>{% endif %}<form method="post" action="/logout"><input type="hidden" name="csrf" value="{{token()}}"><button>خروج</button></form></aside>{% endif %}<main id="main">{{body|safe}}</main></div><footer>محمصة بدر الدين · التجمع والمعادي </footer></body></html>'''
from functools import lru_cache
from flask import render_template
@lru_cache(maxsize=128)
def compiled_template(source):
 return app.jinja_env.from_string(source)
def page(t,**kw):
 return render_template(compiled_template(BASE),body=render_template(compiled_template(t),**kw))
def token():
 if 'csrf' not in session: session['csrf']=os.urandom(24).hex()
 return session['csrf']
app.jinja_env.globals.update(token=token,money=lambda x:f'{x/100:,.2f} ج.م',branches={1:'التجمع',2:'المعادي'})
@app.before_request
def csrf():
 if request.method=='POST' and request.form.get('csrf')!=token(): abort(403)
def branch(): return session.get('branch',1)
@app.route('/')
def shop():
 with db() as c: rows=c.execute("SELECT products.*,stock.*,EXISTS(SELECT 1 FROM product_images WHERE product_images.pid=products.id) AS has_image FROM products JOIN stock ON id=pid WHERE branch=? AND name LIKE ? AND (?='' OR category=?)",(branch(),'%'+request.args.get('q','')+'%',request.args.get('category',''),request.args.get('category',''))).fetchall()
 pn=['لب سوري','لب سوبر','لب خشب','لب أبيض']; pt=['syrian','super','wood','white']
 with db() as c: pf={r['name']:r for r in c.execute("SELECT products.id,products.name,stock.price,stock.grams FROM products JOIN stock ON id=pid WHERE branch=? AND name IN (?,?,?,?)",(branch(),*pn))}
 pouch_list=[{'label':n,'tone':t,'id':pf[n]['id'] if n in pf else None,'price':pf[n]['price'] if n in pf else None,'grams':pf[n]['grams'] if n in pf else 0} for n,t in zip(pn,pt)]
 lub=lambda r: r['category']=='التسالي' and r['name'].startswith('لب')
 groups=[('اللب',[r for r in rows if lub(r)]),('المكسرات',[r for r in rows if r['category']=='المكسرات']),('القهوة',[r for r in rows if r['category']=='القهوة']),
  ('التسالي',[r for r in rows if r['category']=='التسالي' and not lub(r)])]+[(c,[r for r in rows if r['category']==c]) for c in CAT if c not in ('المكسرات','التسالي','القهوة')]
 groups=[(c,i) for c,i in groups if i]
 return page('''
<a class="cart-fab" href="/cart" data-pids="{{(session.get('cart') or {}).keys()|list|join(',')}}" aria-label="السلة"><span aria-hidden="true">🛒</span><span>السلة</span><b>{{(session.get('cart') or {})|length}}</b></a>
{% macro pouchm(tone) %}<div class="pouch pimg"><img class="p-photo p-b2" src="/static/pouch-{{tone}}.webp" alt="" width="560" height="887" aria-hidden="true"><img class="p-photo p-b1" src="/static/pouch-{{tone}}.webp" alt="" width="560" height="887" aria-hidden="true"><img class="p-photo p-main" src="/static/pouch-{{tone}}.webp" alt="" width="560" height="887"><i class="p-sheen"></i></div>{% endmacro %}
<section class="show" id="show" data-theme="syrian" aria-label="اختار نوع اللب">
 <canvas class="show-seeds" aria-hidden="true"></canvas>
 <div class="show-word" aria-hidden="true"><span data-word>سوري</span></div>
 <div class="show-copy">
  <span class="eyebrow">لب بدر الدين</span>
  <h1>اختار لبّك</h1>
  <p>اختار النوع أو لفّ الكيس بإيدك، واللب هيتحرك معاك.</p>
  <div class="hero-actions"><a class="btn" href="#cat-1">شوف كل أصناف اللب</a><a class="btn ghost" href="#branches">فرعا التجمع والمعادي</a></div>
  <div class="show-count" aria-live="polite"><b data-cur>01</b><span>/ 04</span></div>
 </div>
 <div class="show-stage" data-stage>
  <div class="show-float"><div class="show-spin" data-spin>{{pouchm(pouch_list[0].tone)}}</div></div>
  <i class="p-shadow" aria-hidden="true"></i>
  <div class="show-buy" data-buy>
   <div class="sb-head"><b data-name>لب سوري</b><small data-price>-</small></div>
   {% for q in pouch_list %}{% if q.id %}<form class="buy show-form" method="post" action="/add" data-i="{{loop.index0}}" data-name="{{q.label}}" data-price="{{q.price}}" hidden><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="pid" value="{{q.id}}"><div class="qty" role="radiogroup" aria-label="اختر الكمية">{% for g,l in [(125,"125 جم"),(250,"250 جم"),(500,"500 جم"),(1000,"1 كيلو")] %}<label><input type="radio" name="grams" value="{{g}}" {% if g>q.grams %}disabled{% endif %} {% if g==125 and q.grams>=125 %}checked{% endif %}><span>{{l}}</span></label>{% endfor %}</div><div class="total"><span>الإجمالي</span><b data-total>{{money((q.price*125+500)//1000)}}</b></div><button {% if q.grams<125 %}disabled{% endif %}>أضف للسلة</button></form>{% else %}<a class="btn show-more" data-i="{{loop.index0}}" href="#cat-1" hidden>شوف أصناف اللب</a>{% endif %}{% endfor %}
  </div>
 </div>
 <div class="show-list" role="tablist" aria-label="أنواع اللب">{% for q in pouch_list %}
  <button type="button" class="show-thumb" role="tab" aria-selected="{{'true' if loop.first else 'false'}}" data-i="{{loop.index0}}" data-tone="{{q.tone}}" data-word="{{q.label|replace('لب ','')}}" data-label="{{q.label}}" data-price="{% if q.price %}{{money(q.price)}} / كيلو{% else %}شوف الأصناف{% endif %}">{{pouchm(q.tone)}}<span class="st-name">{{q.label}}</span></button>{% endfor %}
 </div>
</section>
<div class="marquee" aria-hidden="true"><div class="track">{% for k in range(2) %}<div class="set">{% for cat,items in groups %}<span>{{icons.get(cat,"✦")}} {{cat}}</span><i>✦</i>{% endfor %}<span>تحميص على أصوله</span><i>✦</i></div>{% endfor %}</div></div>
<ul class="trust" aria-label="مميزات المحمصة">
 <li><b data-count="2">2</b><small>فرعان: التجمع والمعادي</small></li>
 <li><b data-count="{{rows|length}}">{{rows|length}}</b><small>صنف متاح في الفرع</small></li>
 <li><b data-count="{{groups|length}}">{{groups|length}}</b><small>أقسام للاختيار</small></li>
 <li><b data-count="3">3</b><small>طرق دفع: كاش، InstaPay، محفظة</small></li>
</ul>
<div class="store-bar" id="products">
 <form class="search" role="search"><input name="q" aria-label="بحث" placeholder="ابحث عن منتج" value="{{request.args.get('q','')}}"><select name="category" aria-label="القسم"><option value="">كل الأقسام</option>{% for cat in categories %}<option {% if request.args.get('category')==cat %}selected{% endif %}>{{cat}}</option>{% endfor %}</select><button>بحث</button></form>
</div>
<nav class="chips" aria-label="أقسام المتجر">{% for cat,items in groups %}<a href="#cat-{{loop.index}}" data-chip="cat-{{loop.index}}"><span aria-hidden="true">{{icons.get(cat,"✦")}}</span>{{cat}}</a>{% endfor %}</nav>
{% for cat,items in groups %}
<section class="cat-section" id="cat-{{loop.index}}" data-reveal aria-labelledby="h-{{loop.index}}">
 <div class="cat-head"><span class="cat-icon" aria-hidden="true">{{icons.get(cat,"✦")}}</span><div><h2 id="h-{{loop.index}}">{{cat}}</h2><small>{{items|length}} صنف</small></div></div>
 <div class="grid">{% for p in items %}<div class="card product" id="p-{{p.id}}">{% if p.has_image %}<img class="product-photo" src="/product-image/{{p.id}}" alt="{{p.name}}" loading="lazy">{% else %}<div class="product-art" aria-hidden="true">{{icons.get(cat,"✦")}}</div>{% endif %}<small>{{cat}}</small><h3>{{p.name}}</h3><p class="price">{{money(p.price)}} / كيلو</p><small class="stock {{'ok' if p.grams>=125 else 'out'}}">{{"متوفر" if p.grams>=125 else "نفد المخزون"}}</small><form method="post" action="/add" class="buy" data-price="{{p.price}}"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="pid" value="{{p.id}}"><div class="qty" role="radiogroup" aria-label="اختر الكمية">{% for g,l in [(125,"125 جم"),(250,"250 جم"),(500,"500 جم"),(1000,"1 كيلو")] %}<label><input type="radio" name="grams" value="{{g}}" {% if g>p.grams %}disabled{% endif %} {% if g==125 and p.grams>=125 %}checked{% endif %}><span>{{l}}</span></label>{% endfor %}</div><div class="total"><span>الإجمالي</span><b data-total>{{money((p.price*125+500)//1000)}}</b></div><button {% if p.grams<125 %}disabled{% endif %}>أضف للسلة</button></form></div>{% endfor %}</div>
</section>
{% else %}
<div class="empty card"><p>لا توجد منتجات مطابقة للبحث.</p><a class="btn" href="/">عرض كل المنتجات</a></div>
{% endfor %}
<section class="roast" id="roast" data-reveal aria-labelledby="roast-h">
 <div class="roast-copy">
  <span class="eyebrow">رحلة التحميص</span>
  <h2 id="roast-h">من حبة خضراء لفنجان</h2>
  <p>اسحب المؤشر وشوف الحبة وهي بتتحمص: اللون والحرارة والنكهة بيتغيروا قدامك.</p>
  <div class="readout" aria-live="polite"><b data-name>حبة خضراء</b><span class="temp"><i data-temp>25</i>°م <small>تقريبًا</small></span><p data-notes>لسه ما اتحمصتش: ريحتها عشبية وطعمها بعيد عن القهوة.</p></div>
  <div class="roast-ctl"><input type="range" min="0" max="100" value="0" aria-label="درجة التحميص"><div class="marks" aria-hidden="true"><span>أخضر</span><span>فاتح</span><span>وسط</span><span>غامق</span></div></div>
  <div class="roast-actions"><button type="button" class="btn" data-play>ابدأ التحميص ▶</button><a class="btn ghost" href="/?category=القهوة#products">شوف البن عندنا</a></div>
 </div>
 <div class="roast-art"><canvas width="560" height="460" aria-hidden="true"></canvas></div>
</section>
<section class="latte" id="latte" data-reveal aria-labelledby="latte-h">
 <div class="cup-wrap"><div class="saucer"></div><div class="cup"><canvas width="480" height="480" aria-label="فنجان قهوة تقدر ترسم عليه باللبن"></canvas></div><div class="handle" aria-hidden="true"></div></div>
 <div class="latte-copy">
  <span class="eyebrow">ارسم على قهوتك</span>
  <h2 id="latte-h">صبّ اللبن بإيدك</h2>
  <p>اسحب بالماوس أو بصباعك على الفنجان واللبن هيتحرك زي السوائل الحقيقية. أو سيب الباريستا الآلي يرسم لك ورقة شجر.</p>
  <div class="roast-actions"><button type="button" class="btn" data-pour>صبّ ورقة شجر 🍃</button><button type="button" class="btn ghost" data-clear>فنجان جديد</button></div>
  <small class="sim-note">المحاكاة دي معادلات Navier–Stokes الحقيقية، مكتوبة بلغة C ومشغّلة جوه المتصفح بـWebAssembly.</small>
 </div>
</section>
<section class="branches" id="branches" data-reveal>
 <h2>فروعنا</h2>
 <div class="branch-grid">{% for b,n in branches.items() %}<form method="post" action="/branch" class="branch-card {% if b==current %}current{% endif %}"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="branch" value="{{b}}"><span class="pin" aria-hidden="true">📍</span><h3>فرع {{n}}</h3><small>{% if b==current %}الفرع المختار حاليًا{% else %}اضغط للتسوق من هذا الفرع{% endif %}</small><button {% if b==current %}disabled{% endif %}>{{"مختار" if b==current else "اختيار الفرع"}}</button></form>{% endfor %}</div>
</section>
''',rows=rows,groups=groups,pouch_list=pouch_list,current=branch(),categories=CAT,icons={"اللب":"🌻","المكسرات":"🥜","التسالي":"🍿","القهوة":"☕","الفواكه المجففة":"🍇","الحلويات":"🍫","الهدايا":"🎁"})
@app.post('/branch')
def change():
 b=request.form.get('branch',type=int); 
 if b not in (1,2): abort(400)
 if b!=branch(): session['cart']={}; session.pop('order_token',None)
 session['branch']=b; return redirect('/')
@app.post('/add')
def add():
 p=request.form.get('pid',type=int); g=request.form.get('grams',type=int)
 if g not in (125,250,500,1000): abort(400)
 cart=session.get('cart',{}); k=str(p)
 with db() as c: r=c.execute('SELECT grams FROM stock WHERE pid=? AND branch=?',(p,branch())).fetchone()
 if not r or not valid_cart_quantity(cart.get(k,0)+g) or cart.get(k,0)+g>r['grams']: abort(400,'الكمية غير متوفرة')
 cart[k]=cart.get(k,0)+g; session['cart']=cart; session.pop('order_token',None); return redirect('/cart')
def lines(c):
 out=[]
 for p,g in session.get('cart',{}).items():
  r=c.execute('SELECT * FROM products JOIN stock ON id=pid WHERE pid=? AND branch=?',(p,branch())).fetchone()
  if not r or not valid_cart_quantity(g): abort(400)
  out.append((r,g,(r['price']*g+500)//1000))
 return out
@app.route('/cart')
def cart():
 with db() as c:
  rows=lines(c); available=point_balance(c,session.get('customer_id')); zones=c.execute("SELECT * FROM zones WHERE branch=? AND active=1",(branch(),)).fetchall()
 with db() as c: insta=destination(c,branch(),'instapay'); wallet=destination(c,branch(),'wallet')
 session['order_token']=session.get('order_token') or new_order_token()
 return page('''<h1>سلة المشتريات</h1>{% for p,g,a in rows %}<div class="card">{{p.name}} — {{g}} جم — {{money(a)}}<form method="post" action="/remove"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="pid" value="{{p.id}}"><button>حذف</button></form></div>{% endfor %}<h2>{{money(total)}}</h2>{% if rows %}<form method="post" action="/checkout" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="key" value="{{key}}"><input required name="name" placeholder="الاسم"><input required name="phone" placeholder="الموبايل"><input name="address" placeholder="العنوان أو استلام من الفرع"><fieldset><legend>موقع التوصيل (اختياري)</legend><p>شارك موقعك فقط إذا كنت في عنوان التسليم. يُحفظ مع الطلب لحساب المدة.{% if road_service %} يُرسل الموقع لخدمة تقدير مسار التوصيل عند استخدام هذه الخاصية.{% endif %}</p><input name="lat" id="lat" type="hidden"><input name="lon" id="lon" type="hidden"><button type="button" id="locate">استخدم موقعي</button><button type="button" id="clear-location">إزالة الموقع</button><p id="location-message" role="status"></p></fieldset><script src="/static/location.js" defer></script><input name="coupon" placeholder="كوبون الخصم (اختياري)">{% if available %}<label>نقاط متاحة: {{available}} (10 نقاط = جنيه)</label><input name="points" type="number" min="0" max="{{available}}" value="0">{% endif %}<select name="method"><option value="delivery">توصيل</option><option value="pickup">استلام من الفرع</option></select><select name="zone">{% for z in zones %}<option value="{{z.id}}">{{z.name}} — {{money(z.fee)}} — {{z.minutes}} دقيقة تقريباً</option>{% endfor %}</select><label>طريقة الدفع<select name="payment_method"><option value="cash">كاش عند الاستلام</option><option value="instapay" {% if not insta %}disabled{% endif %}>InstaPay</option><option value="wallet" {% if not wallet %}disabled{% endif %}>محفظة إلكترونية</option></select></label><p>رسوم المنطقة تضاف بعد الخصم</p><button>تأكيد الطلب</button></form>{% endif %}''',road_service=bool(os.getenv('OSRM_BASE_URL')),insta=insta,wallet=wallet,available=available,zones=zones,rows=rows,total=sum(a for p,g,a in rows),key=session['order_token'])
@app.post('/remove')
def remove():
 x=session.get('cart',{}); x.pop(request.form.get('pid'),None); session['cart']=x; session.pop('order_token',None); return redirect('/cart')
@app.post('/checkout')
def checkout():
 import re
 key=request.form.get('key'); name=request.form.get('name','').strip(); phone=request.form.get('phone','').strip(); address=request.form.get('address','').strip()
 if not key or key!=session.get('order_token') or not valid_customer(name,phone,address,request.form.get('method')): abort(400)
 try: location=optional_location(request.form.get('lat'),request.form.get('lon'),request.form.get('method'))
 except ValueError as e: abort(400,str(e))
 with db() as c:
  c.execute('BEGIN IMMEDIATE'); old=c.execute('SELECT id FROM orders WHERE token=?',(key,)).fetchone()
  if old:return redirect('/payment/'+key)
  rows=lines(c)
  if not rows: abort(400)
  subtotal=sum(a for p,g,a in rows)
  code=request.form.get('coupon','').strip().upper()
  try: discount=quote(c,code,branch(),subtotal)
  except ValueError as e: abort(400,str(e))
  try:
   requested=int(request.form.get('points','0'))
   uid=session.get('customer_id')
   if requested and code: raise ValueError('لا يمكن الجمع بين النقاط والكوبون')
   discount+=point_quote(c,uid,requested,subtotal-discount)
  except ValueError as e: abort(400,str(e))
  try: zid,fee,eta=resolve(c,branch(),request.form.get("method"),request.form.get("zone",type=int))
  except ValueError as e: abort(400,str(e))
  oid=c.execute("INSERT INTO orders(branch,name,phone,address,total,status,token,zone_id,delivery_fee,eta_minutes,fulfillment,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)",(branch(),name,phone,address,subtotal-discount+fee,"جديد",key,zid,fee,eta,request.form.get("method"))).lastrowid
  try: select_method(c,oid,branch(),request.form.get("payment_method","cash"))
  except ValueError as e: abort(400,str(e))
  save_location(c,oid,location)
  if session.get('customer_id'): c.execute('UPDATE orders SET customer_id=? WHERE id=?',(session['customer_id'],oid))
  if requested: c.execute('INSERT INTO point_uses VALUES(?,?,?)',(oid,uid,requested))
  if code: c.execute('INSERT INTO coupon_uses VALUES(?,?,?)',(oid,code,discount))
  for p,g,a in rows:
   if not c.execute('UPDATE stock SET grams=grams-? WHERE pid=? AND branch=? AND grams>=?',(g,p['id'],branch(),g)).rowcount: abort(409,'المخزون غير كاف')
   c.execute('INSERT INTO items(oid,pid,grams,amount,cost) VALUES(?,?,?,?,?)',(oid,p['id'],g,a,(p['cost']*g+500)//1000 if p['cost'] else None))
 session['cart']={};session.pop('order_token',None);return redirect(('/track/' if request.form.get('payment_method','cash')=='cash' else '/payment/')+key)
@app.route('/login',methods=['GET','POST'])
def login():
 if request.method=='POST':
  from access import verify
  import hmac
  n=request.form.get('username','owner'); p=request.form.get('password',''); password=os.environ.get('ADMIN_PASSWORD')
  if len(p)>256 or len(n)>64: abort(400)
  if n=='owner' and password and hmac.compare_digest(password.encode(),p.encode()):
   session.clear(); session.update(admin=True,role='owner'); return redirect('/admin')
  with db() as c: u=c.execute('SELECT * FROM staff WHERE username=? AND active=1',(n,)).fetchone()
  if u and u['role'] in ('manager','cashier','dispatch') and u['branch'] in (1,2) and verify(p,u['password']):
   session.clear(); session.update(admin=True,role=u['role'],username=n)
   return redirect({'manager':'/admin','cashier':'/pos','dispatch':'/delivery'}[u['role']]+'?b='+str(u['branch']))
  abort(403)
 return page('<h1>دخول الإدارة</h1><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input name="username" value="owner" required><input type="password" name="password" required><button>دخول</button></form>')
@app.route('/admin')
def admin():
 if not session.get('admin'):return redirect('/login')
 b=request.args.get('b',getattr(g,'staff_branch',0),type=int)
 with db() as c:
  orders=c.execute('SELECT * FROM orders WHERE branch=? OR ?=0 ORDER BY id DESC',(b,b)).fetchall(); stock=c.execute('SELECT * FROM products JOIN stock ON id=pid WHERE branch=? OR ?=0',(b,b)).fetchall()
 return page('''<h1>لوحة الإدارة</h1>{% if session.role=='owner' %}<div class="row"><a href="?b=0">الكل</a><a href="?b=1">التجمع</a><a href="?b=2">المعادي</a></div>{% endif %}<div class="grid"><div class="card">الطلبات<h2>{{orders|length}}</h2></div><div class="card">إجمالي المبيعات المسلمة قبل المرتجعات<h2>{{money(revenue)}}</h2></div></div><h2>الطلبات</h2>{% for o in orders %}<div class="card">#{{o.id}} | {{branches[o.branch]}} | {{o.name}} | {{o.phone}} | {{o.address}} | {{money(o.total)}} | {{o.status}}<form method="post" action="/status"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="id" value="{{o.id}}"><select name="status">{% for s in ['جديد','تجهيز','توصيل','تم التسليم','ملغي'] %}<option {% if s==o.status %}selected{% endif %}>{{s}}</option>{% endfor %}</select><label>مدة التوصيل بالدقائق (عند الخروج)<input name="minutes" type="number" min="1" max="1440" placeholder="{{o.eta_minutes or 30}}"></label><details><summary>حساب تقديري من إحداثيات العميل (اترك المدة فارغة)</summary><input name="destination_lat" type="number" step="any" min="-90" max="90" placeholder="خط العرض"><input name="destination_lon" type="number" step="any" min="-180" max="180" placeholder="خط الطول"></details><button>تحديث</button></form>{% if o.status=='توصيل' %}<form method="post" action="/tracking/adjust"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="id" value="{{o.id}}"><input name="minutes" type="number" min="1" max="1440" required placeholder="الوقت المتبقي"><button>تعديل الوقت المتبقي</button></form>{% endif %}</div>{% endfor %}<h2>المنتجات والمخزون</h2>{% for p in stock %}<form class="card row" method="post" action="/stock"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="pid" value="{{p.id}}"><input type="hidden" name="branch" value="{{p.branch}}"><b>{{branches[p.branch]}}</b><input name="name" value="{{p.name}}" {% if session.role!='owner' %}readonly{% endif %} required><label>سعر الكيلو بالقرش<input type="number" name="price" min="1" value="{{p.price}}"></label><label>جرام<input type="number" name="grams" min="0" value="{{p.grams}}"></label><button>حفظ</button></form>{% endfor %}''',orders=orders,stock=stock,revenue=sum(o['total'] for o in orders if o['status']=='تم التسليم'))
@app.post('/stock')
def stock():
 if not session.get('admin'):abort(403)
 p=request.form.get('pid',type=int);b=request.form.get('branch',type=int);price=request.form.get('price',type=int);g=request.form.get('grams',type=int);n=request.form.get('name','').strip()
 if not valid_stock(n,b,price,g,p):abort(400)
 with db() as c:
  c.execute('BEGIN IMMEDIATE')
  old=c.execute('SELECT price,grams FROM stock WHERE pid=? AND branch=?',(p,b)).fetchone()
  if not old: abort(404)
  if session.get('role')=='owner': c.execute('UPDATE products SET name=? WHERE id=?',(n,p))
  c.execute('UPDATE stock SET price=?,grams=? WHERE pid=? AND branch=?',(price,g,p,b))
  record(c,session.get('username') or 'owner',b,'stock',p,{'before':dict(old),'after':{'price':price,'grams':g}})
 return redirect('/admin?b='+str(b))
@app.post('/status')
def status():
 if not session.get('admin'):abort(403)
 oid=request.form.get('id',type=int);s=request.form.get('status')
 from dispatch_prepare import prepare_dispatch,dispatch_snapshot
 prepared=None
 if s=='توصيل':
  try:
   prepared=prepare_dispatch(db,oid,request.form,os.environ)
  except ValueError as e:abort(400,str(e))
 with db() as c:
  c.execute('BEGIN IMMEDIATE');o=c.execute('SELECT * FROM orders WHERE id=?',(oid,)).fetchone()
  if not o:abort(404)
  from order_lifecycle import valid_transition, restore_stock
  if not valid_transition(o,s):abort(400)
  if s=='تم التسليم' and s!=o['status'] and c.execute('SELECT 1 FROM transfer_payments WHERE oid=? AND confirmed IS NULL',(oid,)).fetchone():
   abort(409,'أكد استلام التحويل قبل تسليم الطلب')
  if s=='ملغي' and o['status']!='ملغي':
   cancelled_payment(c,o,session.get('username') or 'owner')
   try: restore_stock(c,oid,o['branch'])
   except ValueError as e: abort(409,str(e))
  if s=='توصيل' and o['status']!='توصيل':
   if o['channel']!='online' or o['fulfillment']=='pickup':abort(400)
   if prepared is None or prepared[0]!=dispatch_snapshot(o,load_location(c,oid)):abort(409,'تغير الطلب، حاول مرة أخرى')
   start(c,oid,prepared[1])
  c.execute('UPDATE orders SET status=? WHERE id=?',(s,oid))
  if s!=o['status']: record(c,session.get('username') or 'owner',o['branch'],'status',oid,{'before':o['status'],'after':s})
 return redirect('/admin?b='+str(o['branch']))
from upgrade import install
install(app,db,page)
from extra import install_extra
install_extra(app,db,page)
from delivery import install_delivery
install_delivery(app,db,page)
from tracking import install_tracking,start
install_tracking(app,db,page)
from access import install_access
install_access(app,db,page)
from loyalty import install as install_loyalty,quote
install_loyalty(app,db,page)
from zones import install as install_zones,resolve
install_zones(app,db,page)
from product_images import install as install_images
install_images(app,db,page)
from customer_accounts import install as install_accounts
install_accounts(app,db,page)
from login_guard import install as install_guard
install_guard(app,db)
from redemption import init as init_redemption, balance as point_balance, quote as point_quote
with db() as c:
 init_redemption(c)
 migrate_locations(c)
install_audit(app,db,page)
from collections_cash import install as install_collections
install_collections(app,db,page)
from payments import install as install_payments, destination, select_method
install_payments(app,db,page)
from returns import install as install_returns, cancelled_payment
install_returns(app,db,page)

from werkzeug.exceptions import HTTPException
@app.errorhandler(HTTPException)
def error_page(error):
 messages={400:'راجع البيانات وحاول مرة أخرى',403:'ليس لديك صلاحية لإتمام العملية',404:'تعذر العثور على الصفحة أو الطلب',409:'تغيرت بيانات العملية',429:'محاولات كثيرة'}
 message=messages.get(error.code,'تعذر إتمام العملية') if error.description==type(error).description else error.description
 return page('<h1>تعذر إتمام العملية</h1><p>{{message}}</p><a href="/">العودة للمتجر</a>',message=message),error.code

if __name__=='__main__':app.run()
