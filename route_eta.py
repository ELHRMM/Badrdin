"""Offline distance-based ETA; no live traffic or courier location."""
import math

def coordinates(lat, lon):
    try: lat, lon = float(lat), float(lon)
    except (TypeError, ValueError): raise ValueError('إحداثيات غير صالحة')
    if not (-90 <= lat <= 90 and -180 <= lon <= 180): raise ValueError('إحداثيات غير صالحة')
    return lat, lon

def estimate_minutes(origin, destination):
    a,b=map(math.radians,coordinates(*origin)); c,d=map(math.radians,coordinates(*destination))
    h=math.sin((c-a)/2)**2+math.cos(a)*math.cos(c)*math.sin((d-b)/2)**2
    km=6371*2*math.asin(math.sqrt(min(1,max(0,h))))
    return min(1440,max(5,math.ceil(km*1.4/20*60+5)))

def dispatch_minutes(manual, zone, origin=None, destination=None):
    if manual is not None: return manual
    if origin is not None and destination is not None:
        from road_routes import road_minutes
        result = road_minutes(origin,destination)
        return result if result is not None else estimate_minutes(origin,destination)
    if zone is not None: return zone
    raise ValueError('حدد مدة التوصيل')
