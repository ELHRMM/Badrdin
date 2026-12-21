"""بيرجّع آخر كود اتبعت لرقم — للاختبار الآلي بس (السيرفر في وضع التجربة بيسجّل الرسايل)."""
import json, re, sqlite3, sys
from http.server import BaseHTTPRequestHandler, HTTPServer
from urllib.parse import urlparse, parse_qs

DB = sys.argv[1]

class H(BaseHTTPRequestHandler):
    def do_GET(self):
        q = parse_qs(urlparse(self.path).query)
        if 'order_code' in q:
            # الاختبار بيقفل/يفتح التأكيد بالكود زي ما الإدارة بتعمل من الإعدادات
            con = sqlite3.connect(DB)
            con.execute("DELETE FROM settings WHERE name = 'order_code'")
            con.execute("INSERT INTO settings(name, value) VALUES('order_code', ?)", (q['order_code'][0],))
            con.commit(); con.close()
            body = b'{"ok":true}'
            self.send_response(200); self.send_header('Content-Length', str(len(body))); self.end_headers(); self.wfile.write(body)
            return
        phone = parse_qs(urlparse(self.path).query).get('phone', [''])[0]
        con = sqlite3.connect(DB)
        row = con.execute("SELECT body FROM messages WHERE target = ? ORDER BY id DESC LIMIT 1", (phone,)).fetchone()
        con.close()
        m = re.search(r'(\d{6})', row[0]) if row else None
        body = json.dumps({'code': m.group(1) if m else ''}).encode()
        self.send_response(200)
        self.send_header('Content-Type', 'application/json')
        self.send_header('Content-Length', str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, *a):
        pass

HTTPServer(('0.0.0.0', 8099), H).serve_forever()
