from route_eta import coordinates

def optional_location(lat, lon, method='delivery'):
    if method != 'delivery': return None
    if not lat and not lon: return None
    return coordinates(lat, lon)

def migrate(c):
    c.execute('CREATE TABLE IF NOT EXISTS order_locations(oid INTEGER PRIMARY KEY REFERENCES orders(id), lat REAL NOT NULL, lon REAL NOT NULL)')

def save(c, oid, location):
    if location is not None: c.execute('INSERT INTO order_locations VALUES(?,?,?)',(oid,*location))

def load(c, oid):
    row=c.execute('SELECT lat,lon FROM order_locations WHERE oid=?',(oid,)).fetchone()
    return tuple(row) if row else None
