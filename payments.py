METHODS={'cash':'كاش عند الاستلام','instapay':'InstaPay','wallet':'محفظة إلكترونية'}
def migrate(c):
 c.execute('CREATE TABLE IF NOT EXISTS payment_settings(branch INTEGER,method TEXT,destination TEXT NOT NULL,PRIMARY KEY(branch,method))')
 c.execute('CREATE TABLE IF NOT EXISTS transfer_payments(oid INTEGER PRIMARY KEY REFERENCES orders(id),method TEXT NOT NULL,destination TEXT NOT NULL,reference TEXT,confirmed TEXT,actor TEXT)')
def destination(c,b,m):
 r=c.execute('SELECT destination FROM payment_settings WHERE branch=? AND method=?',(b,m)).fetchone(); return r[0] if r else ''
def select_method(c,oid,b,m):
 if m not in METHODS: raise ValueError('طريقة دفع غير صالحة')
 if m=='cash': return
 d=destination(c,b,m)
 if not d: raise ValueError('طريقة الدفع غير مفعلة لهذا الفرع')
 c.execute('INSERT INTO transfer_payments(oid,method,destination) VALUES(?,?,?)',(oid,m,d))
def submit_reference(c,key,ref):
 ref=ref.strip()
 if not 3<=len(ref)<=100: raise ValueError('رقم مرجع غير صالح')
 if c.execute("UPDATE transfer_payments SET reference=? WHERE confirmed IS NULL AND oid IN (SELECT id FROM orders WHERE token=? AND status!='ملغي')",(ref,key)).rowcount!=1: raise ValueError('لا يمكن تعديل المرجع')
def confirm(c,oid,b,actor):
 if c.execute("UPDATE transfer_payments SET confirmed=CURRENT_TIMESTAMP,actor=? WHERE oid=? AND confirmed IS NULL AND reference IS NOT NULL AND oid IN (SELECT id FROM orders WHERE branch=?)",(actor,oid,b)).rowcount!=1: raise ValueError('لا يوجد تحويل قابل للتأكيد')
def install(app,db,page):
 from flask import request,session,abort,redirect
 from audit import record
 with db() as c: migrate(c)
 @app.route('/payment/<key>',methods=['GET','POST'])
 def payment(key):
  with db() as c:
   if request.method=='POST':
    c.execute('BEGIN IMMEDIATE')
    try: submit_reference(c,key,request.form.get('reference',''))
    except ValueError as e: abort(409,str(e))
    return redirect('/payment/'+key)
   o=c.execute('SELECT o.total,o.status,p.* FROM orders o JOIN transfer_payments p ON p.oid=o.id WHERE o.token=?',(key,)).fetchone()
  if not o: return redirect('/track/'+key)
  return page('''<h1>الدفع — {{methods[o.method]}}</h1><p>المبلغ النهائي: {{money(o.total)}}</p><p>حساب التحويل: {{o.destination}}</p>{% if o.status=='ملغي' %}<p>الطلب ملغي، لا تحول أموالاً. راجع متابعة الطلب لحالة الاسترداد.</p>{% elif o.confirmed %}<p>تم تأكيد التحويل</p>{% else %}<p>حول المبلغ ثم أدخل رقم مرجع العملية. التأكيد بعد مراجعة الإدارة.</p><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input name="reference" required maxlength="100" value="{{o.reference or ''}}"><button>إرسال المرجع</button></form>{% endif %}<a href="/track/{{key}}">متابعة الطلب</a>''',o=o,methods=METHODS,key=key)
 @app.route('/payment_settings',methods=['GET','POST'])
 def payment_settings():
  if not session.get('admin') or session.get('role')!='owner': abort(403)
  with db() as c:
   if request.method=='POST':
    b=request.form.get('b',type=int); m=request.form.get('method'); d=request.form.get('destination','').strip()
    if b not in (1,2) or m not in ('instapay','wallet') or len(d)>150: abort(400)
    c.execute('INSERT INTO payment_settings VALUES(?,?,?) ON CONFLICT(branch,method) DO UPDATE SET destination=excluded.destination',(b,m,d)); record(c,'owner',b,'payment_settings',None,{'method':m})
    return redirect('/payment_settings')
   rows=[(b,m,destination(c,b,m)) for b in (1,2) for m in ('instapay','wallet')]
  return page('''<h1>إعدادات الدفع</h1>{% for b,m,d in rows %}<form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="method" value="{{m}}">{{branches[b]}} — {{methods[m]}}<input name="destination" value="{{d}}" maxlength="150" placeholder="الحساب أو رقم المحفظة"><button>حفظ</button></form>{% endfor %}''',rows=rows,methods=METHODS)
 @app.route('/transfers',methods=['GET','POST'])
 def transfers():
  if not session.get('admin') or session.get('role') not in ('owner','manager'): abort(403)
  b=(request.form if request.method=='POST' else request.args).get('b',1,type=int)
  if b not in (1,2): abort(400)
  with db() as c:
   if request.method=='POST':
    c.execute('BEGIN IMMEDIATE'); oid=request.form.get('oid',type=int); actor=session.get('username') or 'owner'
    expected=request.form.get('reviewed_reference')
    if expected is not None and not c.execute('SELECT 1 FROM transfer_payments WHERE oid=? AND reference=?',(oid,expected)).fetchone(): abort(409,'تغير مرجع التحويل، راجعه مرة أخرى')
    try: confirm(c,oid,b,actor)
    except ValueError as e: abort(409,str(e))
    order=c.execute('SELECT * FROM orders WHERE id=?',(oid,)).fetchone()
    if order['status']=='ملغي':
     from returns import cancelled_payment
     cancelled_payment(c,order,actor)
    record(c,actor,b,'transfer_confirm',oid,{})
    return redirect('/transfers?b='+str(b))
   rows=c.execute('SELECT o.id,o.total,o.status,p.* FROM orders o JOIN transfer_payments p ON p.oid=o.id WHERE o.branch=? ORDER BY o.id DESC',(b,)).fetchall()
  return page('''<h1>مراجعة التحويلات</h1>{% if session.role=='owner' %}<a href="?b=1">التجمع</a> | <a href="?b=2">المعادي</a>{% endif %}{% for o in rows %}<form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="b" value="{{b}}"><input type="hidden" name="oid" value="{{o.id}}">#{{o.id}} — {{methods[o.method]}} — {{money(o.total)}} — {{o.status}} — مرجع: {{o.reference or 'لم يرسل'}} {% if o.confirmed %}مؤكد{% elif o.reference %}<input type="hidden" name="reviewed_reference" value="{{o.reference}}"><button>{{'تأكيد وصول المبلغ وفتح استرداد' if o.status=='ملغي' else 'تأكيد بعد مراجعة الحساب'}}</button>{% endif %}</form>{% endfor %}''',rows=rows,b=b,methods=METHODS)
