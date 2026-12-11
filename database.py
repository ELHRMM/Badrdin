import sqlite3
from contextlib import contextmanager
@contextmanager
def connection(path):
    c=sqlite3.connect(path,timeout=10)
    try:
        c.row_factory=sqlite3.Row
        c.execute('PRAGMA foreign_keys=ON')
        with c:
            yield c
    finally:
        c.close()


def enable_wal(path):
    """Run at startup, before serving requests; persistent for file databases."""
    with connection(path) as c:
        return c.execute('PRAGMA journal_mode=WAL').fetchone()[0]
