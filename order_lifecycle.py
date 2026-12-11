"""Order transition and inventory rules; caller holds write transaction."""
def valid_transition(order, target):
    current=order['status']
    if target==current: return True
    if order['channel']!='online': return False
    allowed={'جديد':('تجهيز','ملغي'),'تجهيز':('توصيل','تم التسليم','ملغي'),'توصيل':('تم التسليم','ملغي')}
    if target not in allowed.get(current,()): return False
    if target=='توصيل' and order['fulfillment']=='pickup': return False
    if target=='تم التسليم' and current=='تجهيز' and order['fulfillment']!='pickup': return False
    return True

def restore_stock(c,oid,branch):
    for item in c.execute('SELECT pid,grams FROM items WHERE oid=?',(oid,)).fetchall():
        if item['grams']<=0 or c.execute('UPDATE stock SET grams=grams+? WHERE pid=? AND branch=?',(item['grams'],item['pid'],branch)).rowcount!=1:
            raise ValueError('تعذر استرجاع المخزون؛ راجع بيانات الطلب')
