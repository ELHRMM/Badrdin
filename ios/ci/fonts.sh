#!/usr/bin/env bash
# خطوط الموقع نفسها (رخصة OFL) — بتتنزل من مستودع Google Fonts وقت البناء
set -euo pipefail
dest=ios/Badr/Resources/Fonts
mkdir -p "$dest"
base=https://raw.githubusercontent.com/google/fonts/main/ofl
fetch() {
  curl -fsSL --retry 4 -o "$dest/$(basename "$1")" "$base/$1"
  head -c 4 "$dest/$(basename "$1")" | od -An -tx1 | grep -qE "00 01 00 00|4f 54 54 4f|74 72 75 65" || { echo "bad font $1"; exit 1; }
}
for f in almarai/Almarai-Regular.ttf almarai/Almarai-Bold.ttf almarai/Almarai-ExtraBold.ttf \
         ibmplexsansarabic/IBMPlexSansArabic-Regular.ttf ibmplexsansarabic/IBMPlexSansArabic-Medium.ttf \
         ibmplexsansarabic/IBMPlexSansArabic-SemiBold.ttf ibmplexsansarabic/IBMPlexSansArabic-Bold.ttf; do
  fetch "$f"
done
mkdir -p ios/Badr/Resources/Licenses
curl -fsSL -o ios/Badr/Resources/Licenses/Almarai-OFL.txt "$base/almarai/OFL.txt"
curl -fsSL -o ios/Badr/Resources/Licenses/IBMPlexSansArabic-OFL.txt "$base/ibmplexsansarabic/OFL.txt"
# الاسم اللي الكود بيستخدمه لازم يطابق اسم الخط جوه الملف
python3 - "$dest" <<'PY'
import struct, sys, os
d = sys.argv[1]
for f in sorted(os.listdir(d)):
    b = open(os.path.join(d, f), 'rb').read()
    n = struct.unpack('>H', b[4:6])[0]
    tables = {b[12+i*16:16+i*16].decode('latin1'): struct.unpack('>II', b[20+i*16:28+i*16]) for i in range(n)}
    off, _ = tables['name']
    cnt, so = struct.unpack('>HH', b[off+2:off+6])
    ps = None
    for i in range(cnt):
        pid, eid, lid, nid, ln, o = struct.unpack('>HHHHHH', b[off+6+i*12:off+18+i*12])
        if nid == 6:
            raw = b[off+so+o:off+so+o+ln]
            ps = raw.decode('utf-16-be') if pid in (0, 3) else raw.decode('latin1')
            break
    want = f[:-4]
    print(f, '->', ps)
    if ps != want:
        sys.exit(f'PostScript name mismatch: {f} is {ps}')
PY
ls -la "$dest"
