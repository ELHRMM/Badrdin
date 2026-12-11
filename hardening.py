import re

def valid_customer(name, phone, address, method):
 return bool(0<len(name.strip())<=120 and re.fullmatch(r'01[0125][0-9]{8}',phone) and method in ('pickup','delivery') and len(address)<=500 and (method=='pickup' or address.strip()))

def security_headers(path):
 headers={'X-Content-Type-Options':'nosniff','X-Frame-Options':'DENY','Referrer-Policy':'no-referrer','Content-Security-Policy':"default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'",'Permissions-Policy':'geolocation=(self), camera=(), microphone=()'}
 if not path.startswith('/static/'): headers['Cache-Control']='no-store'
 return headers

def install(app):
 from flask import request
 @app.after_request
 def headers(response):
  response.headers.update(security_headers(request.path))
  return response
