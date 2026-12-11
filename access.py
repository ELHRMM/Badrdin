import hashlib,hmac,secrets
OWNER_ONLY={'staff','marketing','zones','product_images'}
ROUTES={'manager':{'admin','stock','status','operations','returns','collections','transfers','pos','receipt','delivery','adjust'},'cashier':{'pos','receipt'},'dispatch':{'delivery','adjust'}}
def allowed(role, own, endpoint, target):
 return role=='owner' or (role in ROUTES and endpoint in ROUTES[role] and own in (1,2) and target==own)
def hash_password(password):
 salt=secrets.token_hex(16); return salt+':'+hashlib.pbkdf2_hmac('sha256',password.encode(),bytes.fromhex(salt),600000).hex()
def verify(password, stored):
 try:
  salt,digest=stored.split(':')
  if len(salt)!=32 or len(digest)!=64: return False
  return hmac.compare_digest(digest,hashlib.pbkdf2_hmac('sha256',password.encode(),bytes.fromhex(salt),600000).hex())
 except (ValueError,TypeError,AttributeError): return False
def install_access(app,db,page):
 from flask import request,session,abort,redirect,g
 with db() as c:
  c.execute('CREATE TABLE IF NOT EXISTS staff(username TEXT PRIMARY KEY,password TEXT NOT NULL,role TEXT NOT NULL,branch INTEGER NOT NULL,active INTEGER NOT NULL DEFAULT 1)')
 @app.before_request
 def authorize():
  ep=request.endpoint
  if not session.get('admin'): return
  if session.get('role')=='owner' and not session.get('username'): return
  with db() as c:
   u=c.execute('SELECT * FROM staff WHERE username=? AND active=1',(session.get('username'),)).fetchone()
   if not u or u['role'] not in ROUTES or u['branch'] not in (1,2): session.clear(); abort(403)
   session['role']=u['role']
   g.staff_branch=u['branch']
   if ep in OWNER_ONLY: abort(403)
   if ep not in set.union(*ROUTES.values()): return
   if ep in ('status','adjust','receipt'):
    oid=request.view_args.get('oid') if ep=='receipt' else request.form.get('id',type=int)
    o=c.execute('SELECT branch FROM orders WHERE id=?',(oid,)).fetchone(); target=o[0] if o else None
   elif ep=='stock': target=request.form.get('branch',type=int)
   elif ep=='admin': target=request.args.get('b',u['branch'],type=int)
   else: target=(request.form if request.method=='POST' else request.args).get('b',1,type=int)
   if not allowed(u['role'],u['branch'],ep,target): abort(403)
   session['role']=u['role']
   g.staff_branch=u['branch']
 @app.route('/staff',methods=['GET','POST'])
 def staff():
  if not session.get('admin') or session.get('role')!='owner': abort(403)
  with db() as c:
   if request.method=='POST':
    n=request.form.get('username','').strip(); p=request.form.get('password',''); r=request.form.get('role'); b=request.form.get('branch',type=int)
    if request.form.get('action')=='disable': c.execute('UPDATE staff SET active=0 WHERE username=?',(n,))
    else:
     if not n or n=='owner' or len(n)>64 or len(p)<12 or len(p)>256 or r not in ROUTES or b not in (1,2): abort(400)
     c.execute('INSERT INTO staff VALUES(?,?,?,?,1) ON CONFLICT(username) DO UPDATE SET password=excluded.password,role=excluded.role,branch=excluded.branch,active=1',(n,hash_password(p),r,b))
    return redirect('/staff')
   rows=c.execute('SELECT username,role,branch,active FROM staff').fetchall()
  return page('''<h1>حسابات الموظفين</h1><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input name="username" required placeholder="اسم المستخدم"><input name="password" type="password" minlength="12" required placeholder="كلمة المرور"><select name="role"><option value="manager">مدير</option><option value="cashier">كاشير</option><option value="dispatch">مسؤول توصيل</option></select><select name="branch"><option value="1">التجمع</option><option value="2">المعادي</option></select><button>حفظ الحساب</button></form>{% for u in rows %}<form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="username" value="{{u.username}}">{{u.username}} — {{u.role}} — {{branches[u.branch]}} — {{'نشط' if u.active else 'معطل'}}<button name="action" value="disable">تعطيل</button></form>{% endfor %}''',rows=rows)
 @app.post('/logout')
 def logout(): session.clear(); return redirect('/login')
