import re,secrets,hashlib,hmac
from access import hash_password,verify

def init(c):
    from returns import migrate
    migrate(c)
    c.execute('CREATE TABLE IF NOT EXISTS customer_accounts(id TEXT PRIMARY KEY, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL)')
    cols=[r[1] for r in c.execute('PRAGMA table_info(customer_accounts)')]
    if 'recovery' not in cols:c.execute('ALTER TABLE customer_accounts ADD COLUMN recovery TEXT')
    if 'session_version' not in cols:c.execute('ALTER TABLE customer_accounts ADD COLUMN session_version INTEGER NOT NULL DEFAULT 0')
    if 'customer_id' not in [r[1] for r in c.execute('PRAGMA table_info(orders)')]:
        c.execute('ALTER TABLE orders ADD COLUMN customer_id TEXT REFERENCES customer_accounts(id)')

def issue_recovery(c,uid,password):
    row=c.execute('SELECT password FROM customer_accounts WHERE id=?',(uid,)).fetchone()
    if not row or len(password)>256 or not verify(password,row[0]): raise ValueError('بيانات الدخول غير صحيحة')
    code=secrets.token_hex(24)
    c.execute('UPDATE customer_accounts SET recovery=? WHERE id=?',(hashlib.sha256(code.encode()).hexdigest(),uid))
    return code

def reset_password(c,username,code,password):
    if len(username)>64 or not re.fullmatch(r'[0-9a-f]{48}',code) or not 12<=len(password)<=256: return False
    row=c.execute('SELECT id,recovery FROM customer_accounts WHERE username=?',(username.strip().lower(),)).fetchone()
    if not row or not row[1] or not hmac.compare_digest(row[1],hashlib.sha256(code.encode()).hexdigest()): return False
    c.execute('UPDATE customer_accounts SET password=?,recovery=NULL,session_version=session_version+1 WHERE id=?',(hash_password(password),row[0]))
    return True

def version(c,uid):
    row=c.execute('SELECT session_version FROM customer_accounts WHERE id=?',(uid,)).fetchone()
    return row[0] if row else None

def register(c,username,password):
    username=username.strip().lower()
    if not re.fullmatch(r'[a-z0-9_.-]{4,64}',username) or not 12<=len(password)<=256: raise ValueError('بيانات الحساب غير صالحة')
    if c.execute('SELECT 1 FROM customer_accounts WHERE username=?',(username,)).fetchone(): raise ValueError('اسم المستخدم غير متاح')
    uid=secrets.token_hex(24)
    c.execute('INSERT INTO customer_accounts(id,username,password) VALUES(?,?,?)',(uid,username,hash_password(password)))
    return uid

def authenticate(c,username,password):
    if len(username)>64 or len(password)>256:return None
    row=c.execute('SELECT id,password FROM customer_accounts WHERE username=?',(username.strip().lower(),)).fetchone()
    return row[0] if row and verify(password,row[1]) else None

def points(c,uid):
    return c.execute("SELECT COALESCE(SUM(MAX(0,total-COALESCE(delivery_fee,0)-COALESCE((SELECT SUM(goods) FROM refunds WHERE oid=orders.id),0))),0)/1000 FROM orders WHERE customer_id=? AND status='تم التسليم' AND channel='online'",(uid,)).fetchone()[0]

def install(app,db,page):
    from flask import request,session,redirect,abort
    with db() as c:init(c)
    @app.before_request
    def validate_customer_session():
        uid=session.get('customer_id')
        if uid:
            with db() as c:v=version(c,uid)
            if v is None or session.get('customer_version')!=v:
                session.pop('customer_id',None);session.pop('customer_version',None)
    @app.route('/account',methods=['GET','POST'])
    def account():
        if request.method=='POST':
            action=request.form.get('action')
            if action=='logout':session.pop('customer_id',None);session.pop('customer_version',None);return redirect('/account')
            if session.get('admin'):abort(403)
            with db() as c:
                c.execute('BEGIN IMMEDIATE')
                u=request.form.get('username','');p=request.form.get('password','')
                if action=='recovery':
                    try:code=issue_recovery(c,session.get('customer_id'),p)
                    except ValueError:abort(403)
                    return page('<h1>رمز الاسترداد</h1><p>احفظ الرمز في مكان آمن. يظهر مرة واحدة.</p><p>{{code}}</p><a href="/account">عودة</a>',code=code)
                if action=='reset':
                    if not reset_password(c,u,request.form.get('code',''),p):abort(403,'تعذر استعادة الحساب')
                    session.pop('customer_id',None);session.pop('customer_version',None)
                    return redirect('/account')
                if action=='register':
                    try:uid=register(c,u,p)
                    except ValueError as e:abort(400,str(e))
                elif action=='login':uid=authenticate(c,u,p)
                else:abort(400)
                if not uid:abort(403,'بيانات الدخول غير صحيحة')
                v=version(c,uid)
            session['customer_version']=v;session['customer_id']=uid;session.pop('csrf',None);return redirect('/account')
        uid=session.get('customer_id')
        with db() as c:
            rows=c.execute('SELECT id,total,status,token FROM orders WHERE customer_id=? ORDER BY id DESC',(uid,)).fetchall() if uid else []
            from redemption import balance as available_points
            balance=available_points(c,uid) if uid else 0
        return page('''<h1>حساب العميل</h1>{% if uid %}<p>نقاط متاحة: {{balance}} (10 نقاط = جنيه)</p>{% for o in rows %}<div class="card"><a href="/track/{{o.token}}">طلب {{o.id}}</a> — {{money(o.total)}} — {{o.status}}</div>{% endfor %}<form method="post"><input type="hidden" name="csrf" value="{{token()}}"><button name="action" value="logout">خروج</button></form><form method="post"><input type="hidden" name="csrf" value="{{token()}}"><input type="password" name="password" required placeholder="كلمة المرور الحالية"><button name="action" value="recovery">إنشاء رمز استرداد جديد</button></form>{% else %}<form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input name="username" required placeholder="اسم المستخدم بالإنجليزية"><input name="password" type="password" required placeholder="كلمة المرور"><button name="action" value="login">دخول</button><button name="action" value="register">إنشاء حساب</button></form><form method="post" class="card"><input type="hidden" name="csrf" value="{{token()}}"><input name="username" required placeholder="اسم المستخدم"><input name="code" required placeholder="رمز الاسترداد"><input name="password" type="password" required placeholder="كلمة المرور الجديدة"><button name="action" value="reset">استعادة كلمة المرور</button></form>{% endif %}''',uid=uid,rows=rows,balance=balance)
