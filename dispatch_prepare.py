"""Calculate ETA without holding a database write transaction."""
from customer_location import load, optional_location
from route_eta import dispatch_minutes

def dispatch_snapshot(order, location):
    return tuple(order[k] for k in ('id','branch','status','channel','fulfillment','eta_minutes')) + (location,)

def prepare_dispatch(db, oid, form, env, calculate=dispatch_minutes):
    with db() as c:
        order=c.execute('SELECT * FROM orders WHERE id=?',(oid,)).fetchone()
        if not order or order['status']!='تجهيز' or order['channel']!='online' or order['fulfillment']=='pickup':
            return None
        location=load(c,oid)
        snapshot=dispatch_snapshot(order,location)
    raw=form.get('minutes','').strip()
    manual=int(raw) if raw else None
    if manual is not None and not 1<=manual<=1440:
        raise ValueError('مدة التوصيل غير صحيحة')
    origin=destination=None
    if manual is None:
        destination=optional_location(form.get('destination_lat'),form.get('destination_lon')) or location
        if destination is not None:
            prefix='BRANCH_'+str(order['branch'])
            origin=optional_location(env.get(prefix+'_LAT'),env.get(prefix+'_LON'))
    return snapshot,calculate(manual,order['eta_minutes'],origin,destination)
