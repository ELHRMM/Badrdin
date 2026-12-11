import json
from datetime import datetime, timezone
from financial_report import bounds, CAIRO

def init(c):
    c.execute('CREATE TABLE IF NOT EXISTS audit_log(id INTEGER PRIMARY KEY, created TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, actor TEXT NOT NULL, branch INTEGER NOT NULL, action TEXT NOT NULL, target INTEGER, details TEXT NOT NULL)')

def record(c, actor, branch, action, target, details):
    c.execute('INSERT INTO audit_log(actor,branch,action,target,details) VALUES(?,?,?,?,?)',(actor,branch,action,target,json.dumps(details,ensure_ascii=False)))

def recent(c, branch=0, actor='', action='', start='', end='', before=None):
    if branch not in (0,1,2) or len(actor)>120 or len(action)>80:
        raise ValueError('Invalid filter')
    clauses=[]; args=[]
    for field,value in [('branch',branch),('actor',actor),('action',action)]:
        if value:
            clauses.append(field+'=?'); args.append(value)
    if start or end:
        if not start or not end: raise ValueError('Both dates required')
        clauses.append('created>=? AND created<?'); args.extend(bounds(start,end))
    if before is not None:
        if before<1: raise ValueError('Invalid cursor')
        clauses.append('id<?'); args.append(before)
    return c.execute('SELECT * FROM audit_log'+(' WHERE '+' AND '.join(clauses) if clauses else '')+' ORDER BY id DESC LIMIT 200',args).fetchall()

def local_time(value):
    return datetime.fromisoformat(value).replace(tzinfo=timezone.utc).astimezone(CAIRO).strftime('%Y-%m-%d %H:%M:%S')

def install(app,db,page):
    from flask import session,request,abort,url_for
    with db() as c: init(c)
    @app.get('/audit')
    def audit():
        if not session.get('admin') or session.get('role')!='owner': abort(403)
        try:
            b=int(request.args.get('b','0'))
            filters={k:request.args.get(k,'') for k in ('actor','action','start','end')}
            before=int(request.args['before']) if 'before' in request.args else None
            with db() as c: rows=recent(c,b,before=before,**filters)
        except (ValueError,OverflowError): abort(400)
        next_url=url_for('audit',b=b,before=rows[-1]['id'],**filters) if len(rows)==200 else None
        return page('''<h1>سجل العمليات الرقابي</h1><p>توقيت مصر — حتى 200 عملية لكل صفحة</p><form method="get"><label>الفرع <select name="b">{% for k,v in [(0,'الكل'),(1,'التجمع'),(2,'المعادي')] %}<option value="{{k}}" {% if b==k %}selected{% endif %}>{{v}}</option>{% endfor %}</select></label><label>اسم المستخدم <input name="actor" maxlength="120" value="{{f.actor}}"></label><label>نوع العملية <select name="action">{% for k,v in [('','الكل'),('sale','بيع'),('stock','مخزون وأسعار'),('status','حالة الطلب'),('cost','تكلفة'),('expense','مصروف'),('return','مرتجع'),('refund_paid','صرف استرداد'),('transfer_confirm','تأكيد تحويل'),('cash_direct','تحصيل نقدي'),('cash_settle','تسوية عهدة')] %}<option value="{{k}}" {% if f.action==k %}selected{% endif %}>{{v}}</option>{% endfor %}</select></label><label>من <input type="date" name="start" value="{{f.start}}"></label><label>إلى <input type="date" name="end" value="{{f.end}}"></label><button>بحث</button></form>{% for r in rows %}<div class="card">{{local_time(r.created)}} — {{r.actor}} — {{branches[r.branch]}} — {{r.action}} — #{{r.target}}<p>{{r.details}}</p></div>{% else %}<p>لا توجد عمليات مطابقة</p>{% endfor %}{% if next_url %}<a href="{{next_url}}">العمليات الأقدم</a>{% endif %}''',rows=rows,b=b,f=filters,local_time=local_time,branches={1:'التجمع',2:'المعادي'},next_url=next_url)
