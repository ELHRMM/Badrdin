def sell(c, branch, key, pairs, actor=None):
    if branch not in (1,2) or not key or not pairs: raise ValueError('بيانات غير صحيحة')
    merged={}
    for pid,g in pairs:
        if type(pid) is not int or pid<=0 or type(g) is not int or g<=0: raise ValueError('وزن غير صحيح')
        merged[pid]=merged.get(pid,0)+g
    c.execute('BEGIN IMMEDIATE')
    old=c.execute('SELECT id,branch,channel FROM orders WHERE token=?',(key,)).fetchone()
    if old:
        if old['branch']!=branch or old['channel']!='pos': raise ValueError('طلب غير صحيح')
        previous={r['pid']:r['grams'] for r in c.execute('SELECT pid,SUM(grams) AS grams FROM items WHERE oid=? GROUP BY pid',(old['id'],))}
        if previous!=merged: raise ValueError('مفتاح العملية مستخدم لطلب مختلف')
        return old['id']
    lines=[]
    for pid,g in merged.items():
        r=c.execute('SELECT * FROM stock WHERE pid=? AND branch=?',(pid,branch)).fetchone()
        if not r or r['price']<0 or (r['cost'] is not None and r['cost']<0) or g>r['grams'] or g>1000000: raise ValueError('المخزون غير كاف')
        lines.append((pid,g,(r['price']*g+500)//1000,(r['cost']*g+500)//1000 if r['cost'] else None))
    oid=c.execute("INSERT INTO orders(branch,name,phone,address,total,status,token,channel,created) VALUES(?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)",(branch,'عميل المحل','','',sum(x[2] for x in lines),'تم التسليم',key,'pos')).lastrowid
    for pid,g,a,cost in lines:
        c.execute('INSERT INTO items(oid,pid,grams,amount,cost) VALUES(?,?,?,?,?)',(oid,pid,g,a,cost))
        c.execute('UPDATE stock SET grams=grams-? WHERE pid=? AND branch=?',(g,pid,branch))
    if actor is not None:
        from audit import record
        record(c,actor,branch,"sale",oid,{"total":sum(x[2] for x in lines)})
    return oid
