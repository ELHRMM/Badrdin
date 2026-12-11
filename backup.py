"""Create a consistent SQLite snapshot, including committed WAL data."""
import argparse, sqlite3, os, tempfile
from pathlib import Path
from contextlib import closing

def backup(source, destination):
    source, destination = Path(source).resolve(), Path(destination).resolve()
    if not source.is_file() or destination.exists() or source == destination:
        raise ValueError('Source must exist and destination must be new')
    fd, tmp = tempfile.mkstemp(dir=destination.parent)
    os.close(fd)
    try:
        with closing(sqlite3.connect(source.as_uri()+'?mode=ro', uri=True)) as src, closing(sqlite3.connect(tmp)) as dst:
            src.backup(dst)
            if dst.execute('PRAGMA integrity_check').fetchone()[0] != 'ok':
                raise RuntimeError('Backup integrity check failed')
        os.link(tmp, destination)
    finally:
        os.unlink(tmp)

if __name__ == '__main__':
    p=argparse.ArgumentParser(); p.add_argument('source'); p.add_argument('destination'); a=p.parse_args(); backup(a.source,a.destination)
