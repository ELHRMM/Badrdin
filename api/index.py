"""Vercel entry point. Vercel's filesystem is read-only except /tmp, so the SQLite
database lives in /tmp (demo only: it resets on cold starts)."""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
os.environ.setdefault("DB_PATH", "/tmp/badr.db")
os.environ.setdefault("COOKIE_SECURE", "1")
from production import app  # noqa: E402
