"""Account-bound loyalty reservations; caller must hold checkout write transaction."""
from customer_accounts import points

def init(c):
    c.execute('CREATE TABLE IF NOT EXISTS point_uses(oid INTEGER PRIMARY KEY REFERENCES orders(id), uid TEXT NOT NULL REFERENCES customer_accounts(id), points INTEGER NOT NULL CHECK(points>0))')

def balance(c,uid):
    if not uid:return 0
    used=c.execute("SELECT COALESCE(SUM(p.points-COALESCE((SELECT SUM(points) FROM refunds WHERE oid=p.oid),0)),0) FROM point_uses p JOIN orders o ON o.id=p.oid WHERE p.uid=? AND o.status!='ملغي'",(uid,)).fetchone()[0]
    return max(0,points(c,uid)-used)

def quote(c,uid,requested,subtotal):
    if not requested:return 0
    if not uid or requested<0 or requested>balance(c,uid) or requested*10>subtotal:
        raise ValueError('رصيد النقاط أو قيمة الطلب غير كافية')
    return requested*10
