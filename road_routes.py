"""Optional OSRM routing. Disabled unless explicitly configured by operator."""
import json, math, os
from urllib.request import urlopen, Request
from urllib.parse import urlsplit
from route_eta import coordinates

def road_minutes(origin, destination, endpoint=None, opener=urlopen):
    endpoint = endpoint or os.getenv('OSRM_BASE_URL')
    if not endpoint:
        return None
    try:
        u = urlsplit(endpoint)
        if u.scheme != 'https' or not u.hostname or u.username or u.password or u.query or u.fragment:
            return None
        a,b = coordinates(*origin); c,d = coordinates(*destination)
        url = endpoint.rstrip('/') + f'/route/v1/driving/{b:.6f},{a:.6f};{d:.6f},{c:.6f}?overview=false&alternatives=false&steps=false'
        with opener(Request(url, headers={'Accept':'application/json'}), timeout=2) as response:
            raw = response.read(65537)
        if len(raw)>65536: return None
        data = json.loads(raw)
        if data.get('code') != 'Ok': return None
        seconds = float(data['routes'][0]['duration'])
        if not math.isfinite(seconds) or seconds < 0: return None
        return min(1440,max(5,math.ceil(seconds/60)+5))
    except (OSError, ValueError, TypeError, KeyError, IndexError, AttributeError, OverflowError):
        return None
