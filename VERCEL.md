# Vercel (demo)
Entry point: app.py (Flask preset). Static files are served from public/static.
Env vars: SECRET_KEY, ADMIN_PASSWORD, DB_PATH=/tmp/badr.db, COOKIE_SECURE=1
SQLite lives in /tmp, so data resets on cold starts - demo only.
