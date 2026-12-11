import time, hashlib
WINDOW=900
LIMIT=5

def init(c):
    c.execute('CREATE TABLE IF NOT EXISTS login_attempts(scope TEXT, bucket TEXT, stamp INTEGER)')
    c.execute('CREATE INDEX IF NOT EXISTS login_attempts_idx ON login_attempts(scope,bucket,stamp)')

def reserve(c,scope,username,ip,now=None):
    now=int(time.time()) if now is None else now
    c.execute('BEGIN IMMEDIATE')
    c.execute('DELETE FROM login_attempts WHERE stamp<=?',(now-WINDOW,))
    buckets=[('user:'+username.strip().casefold()[:64],LIMIT),('ip:'+str(ip),30)]
    keys=[(hashlib.sha256(b.encode()).hexdigest(),limit) for b,limit in buckets]
    if any(c.execute('SELECT COUNT(*) FROM login_attempts WHERE scope=? AND bucket=?',(scope,k)).fetchone()[0]>=limit for k,limit in keys):return False
    c.executemany('INSERT INTO login_attempts VALUES(?,?,?)',[(scope,k,now) for k,_ in keys])
    return True

def install(app,db):
    from flask import request,abort
    with db() as c:init(c)
    @app.before_request
    def guard():
        if request.method!='POST':return
        if request.path=='/login':scope='staff'
        elif request.path=='/account' and request.form.get('action') in ('login','register','reset','recovery'):scope='customer'
        else:return
        with db() as c:ok=reserve(c,scope,request.form.get('username',''),request.remote_addr)
        if not ok:abort(429,'محاولات كثيرة، حاول مرة أخرى بعد 15 دقيقة')
