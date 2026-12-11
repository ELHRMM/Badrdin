from datetime import date, timedelta, datetime, time, timezone
from zoneinfo import ZoneInfo
CAIRO = ZoneInfo("Africa/Cairo")

def cairo_today():
    return datetime.now(CAIRO).date()
import csv, io

def bounds(start, end):
    a=date.fromisoformat(start); b=date.fromisoformat(end)
    if a>b: raise ValueError("Invalid date range")
    return tuple(datetime.combine(d,time.min,CAIRO).astimezone(timezone.utc).strftime("%Y-%m-%d %H:%M:%S") for d in (a,b+timedelta(days=1)))

def migrate_recognition(c):
    if 'delivered_at' not in {r[1] for r in c.execute('PRAGMA table_info(orders)')}:
        c.execute('ALTER TABLE orders ADD COLUMN delivered_at TEXT')
    c.execute("CREATE TRIGGER IF NOT EXISTS recognize_delivery AFTER UPDATE OF status ON orders WHEN NEW.status='تم التسليم' AND OLD.status IS NOT NEW.status BEGIN UPDATE orders SET delivered_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END")
    c.execute("CREATE TRIGGER IF NOT EXISTS recognize_insert AFTER INSERT ON orders WHEN NEW.status='تم التسليم' BEGIN UPDATE orders SET delivered_at=COALESCE(NEW.delivered_at,CURRENT_TIMESTAMP) WHERE id=NEW.id; END")

def report(c, branch, start=None, end=None):
    if branch not in (1, 2):
        raise ValueError('Invalid branch')
    period = ''
    args = (branch,)
    if start is not None or end is not None:
        if not start or not end: raise ValueError('Both dates required')
        args += bounds(start,end)
        period = ' AND created >= ? AND created < ?'
    recognition = "CASE WHEN channel='pos' THEN created ELSE delivered_at END"
    order_period = period.replace("created", recognition)
    qualified_period = period.replace("created", "CASE WHEN o.channel='pos' THEN o.created ELSE o.delivered_at END")
    sales, fees, online, pos = c.execute('''SELECT COALESCE(SUM(total),0), COALESCE(SUM(delivery_fee),0), COALESCE(SUM(CASE WHEN channel='online' THEN total ELSE 0 END),0), COALESCE(SUM(CASE WHEN channel='pos' THEN total ELSE 0 END),0) FROM orders WHERE branch=? AND status='تم التسليم' '''+order_period,args).fetchone()
    costs, missing = c.execute('''SELECT COALESCE(SUM(i.cost),0), COUNT(*)-COUNT(i.cost) FROM items i JOIN orders o ON o.id=i.oid WHERE o.branch=? AND o.status='تم التسليم' '''+qualified_period,args).fetchone()
    missing += c.execute('''SELECT COUNT(*) FROM orders o WHERE branch=? AND status='تم التسليم' AND NOT EXISTS(SELECT 1 FROM items WHERE oid=o.id)'''+qualified_period,args).fetchone()[0]
    spent = c.execute('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE branch=?'+period,args).fetchone()[0]
    undated = c.execute("SELECT COUNT(*) FROM orders WHERE branch=? AND status='تم التسليم' AND ("+recognition+") IS NULL",(branch,)).fetchone()[0]
    return dict(undated=undated, sales=sales, fees=fees, online=online, pos=pos, costs=costs, missing=missing, spent=spent, net=None if missing or (period and undated) else sales-costs-spent)


def apply_returns(c, data, branch, start=None, end=None):
    sql = "SELECT COALESCE(SUM(amount),0),COALESCE(SUM(recovered_cost),0) FROM refunds WHERE branch=? AND pid IS NOT NULL"
    args = (branch,)
    if start and end:
        sql += " AND created>=? AND created<?"
        args += bounds(start,end)
    amount, recovered = c.execute(sql,args).fetchone()
    data.update(refunds=amount,recovered=recovered,net_sales=data['sales']-amount)
    if data['net'] is not None:
        data['net'] += recovered-amount


def export_csv(data):
    out=io.StringIO(); w=csv.writer(out); w.writerow(["البند","جنيه مصري"])
    for key,label in [("sales","المبيعات"),("fees","التوصيل"),("online","الموقع"),("pos","الكاشير"),("costs","التكلفة"),("spent","المصروفات"),("net","صافي الربح")]:
        w.writerow([label, "غير مكتمل" if data[key] is None else f"{data[key]/100:.2f}"])
    for key,label in [('refunds','المرتجعات المعتمدة'),('net_sales','صافي المبيعات'),('recovered','تكلفة البضاعة المعادة للمخزون')]:
        if key in data: w.writerow([label,f"{data[key]/100:.2f}"])
    w.writerow(["طلبات بلا تاريخ إيراد",data.get("undated",0)])
    return "\ufeff"+out.getvalue()


def expense_details(c, branch, start=None, end=None):
    sql = "SELECT * FROM expenses WHERE branch=?"
    args = (branch,)
    if start is not None or end is not None:
        if not start or not end: raise ValueError("Both dates required")
        sql += " AND created >= ? AND created < ?"
        args += bounds(start,end)
    return c.execute(sql+" ORDER BY id DESC",args).fetchall()
