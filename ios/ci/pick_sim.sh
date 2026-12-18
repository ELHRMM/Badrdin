#!/usr/bin/env bash
# أكبر آيفون (Pro Max) متاح — مقاس صور App Store ٦٫٩ بوصة
set -euo pipefail
xcrun simctl list devices available -j > /tmp/sims.json
python3 - <<'PY'
import json, re
d = json.load(open('/tmp/sims.json'))['devices']
best = None
for rt, devs in d.items():
    m = re.search(r'iOS-(\d+)-(\d+)', rt)
    if not m: continue
    ver = (int(m.group(1)), int(m.group(2)))
    for x in devs:
        n = x['name']
        if 'iPhone' in n and 'Pro Max' in n:
            num = int((re.findall(r'\d+', n) or ['0'])[0])
            key = (ver, num)
            if best is None or key > best[0]:
                best = (key, x['udid'], n, rt)
print(best[1])
open('/tmp/sim-name.txt','w').write(f"{best[2]} ({best[3]})")
PY
