from io import BytesIO
from PIL import Image, ImageOps, UnidentifiedImageError
MAX_BYTES=5*1024*1024

def normalize(data):
 if not data or len(data)>MAX_BYTES: raise ValueError('حجم الصورة غير مناسب')
 try:
  with Image.open(BytesIO(data)) as im:
   if im.format not in ('JPEG','PNG','WEBP') or im.width*im.height>16000000 or getattr(im,'n_frames',1)!=1: raise ValueError('صيغة الصورة غير مدعومة')
   im=ImageOps.exif_transpose(im).convert('RGB'); im.thumbnail((1200,1200)); out=BytesIO(); im.save(out,'JPEG',quality=85); return out.getvalue()
 except (OSError,Image.DecompressionBombError,UnidentifiedImageError) as e: raise ValueError('صورة غير صالحة') from e

def install(app,db,page):
 from flask import request,session,abort,redirect,Response
 with db() as c: c.execute('CREATE TABLE IF NOT EXISTS product_images(pid INTEGER PRIMARY KEY REFERENCES products(id),data BLOB NOT NULL)')
 @app.route('/product-images',methods=['GET','POST'])
 def product_images():
  if not session.get('admin') or session.get('role')!='owner': abort(403)
  with db() as c:
   if request.method=='POST':
    pid=request.form.get('pid',type=int)
    if not c.execute('SELECT 1 FROM products WHERE id=?',(pid,)).fetchone(): abort(404)
    if request.form.get('action')=='delete': c.execute('DELETE FROM product_images WHERE pid=?',(pid,))
    else:
     f=request.files.get('image')
     if not f: abort(400)
     try: data=normalize(f.read(MAX_BYTES+1))
     except ValueError as e: abort(400,str(e))
     c.execute('INSERT INTO product_images VALUES(?,?) ON CONFLICT(pid) DO UPDATE SET data=excluded.data',(pid,data))
    return redirect('/product-images')
   rows=c.execute('SELECT products.*,product_images.pid AS image_id FROM products LEFT JOIN product_images ON products.id=product_images.pid').fetchall()
  return page('''<h1>صور المنتجات</h1><p>الصور مشتركة بين الفرعين. JPEG / PNG / WebP — حتى 5 MB.</p>{% for p in rows %}<form class="card" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="{{token()}}"><input type="hidden" name="pid" value="{{p.id}}"><h2>{{p.name}}</h2>{% if p.image_id %}<img width="100" src="/product-image/{{p.id}}" alt="{{p.name}}">{% endif %}<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><button name="action" value="save">حفظ الصورة</button>{% if p.image_id %}<button name="action" value="delete">حذف الصورة</button>{% endif %}</form>{% endfor %}''',rows=rows)
 @app.get('/product-image/<int:pid>')
 def product_image(pid):
  with db() as c: row=c.execute('SELECT data FROM product_images WHERE pid=?',(pid,)).fetchone()
  if not row: abort(404)
  return Response(row[0],mimetype='image/jpeg',headers={'Cache-Control':'no-cache','X-Content-Type-Options':'nosniff'})
