#!/usr/bin/env bash
# خطوط الموقع نفسها (رخصة OFL) — بتتنزل من مستودع Google Fonts وقت البناء
set -euo pipefail
dest=app/src/main/res/font
mkdir -p "$dest"
base=https://raw.githubusercontent.com/google/fonts/main/ofl
fetch() {
  curl -fsSL --retry 4 -o "$dest/$2" "$base/$1"
  head -c 4 "$dest/$2" | od -An -tx1 | grep -qE "00 01 00 00|4f 54 54 4f|74 72 75 65" || { echo "bad font $2"; exit 1; }
}
fetch almarai/Almarai-Regular.ttf almarai_regular.ttf
fetch almarai/Almarai-Bold.ttf almarai_bold.ttf
fetch almarai/Almarai-ExtraBold.ttf almarai_extrabold.ttf
fetch ibmplexsansarabic/IBMPlexSansArabic-Regular.ttf plex_regular.ttf
fetch ibmplexsansarabic/IBMPlexSansArabic-Medium.ttf plex_medium.ttf
fetch ibmplexsansarabic/IBMPlexSansArabic-SemiBold.ttf plex_semibold.ttf
fetch ibmplexsansarabic/IBMPlexSansArabic-Bold.ttf plex_bold.ttf
mkdir -p licenses
curl -fsSL -o licenses/Almarai-OFL.txt "$base/almarai/OFL.txt"
curl -fsSL -o licenses/IBMPlexSansArabic-OFL.txt "$base/ibmplexsansarabic/OFL.txt"
ls -la "$dest"
