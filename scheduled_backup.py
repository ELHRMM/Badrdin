"""One-shot backup command for an external scheduler; never deletes snapshots."""
import argparse
import os
from datetime import datetime, timezone
from pathlib import Path
from uuid import uuid4
from backup import backup

def snapshot(source, directory):
    directory = Path(directory)
    directory.mkdir(mode=0o700, parents=True, exist_ok=True)
    if directory.stat().st_mode & 0o077:
        raise PermissionError('Backup directory must be private (0700)')
    stamp = datetime.now(timezone.utc).strftime('%Y%m%dT%H%M%SZ')
    destination = directory / f'badr-{stamp}-{uuid4().hex}.db'
    backup(source, destination)
    return destination

if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--source', default=os.environ.get('DB_PATH', '/data/badr.db'))
    parser.add_argument('--directory', required=True)
    args = parser.parse_args()
    print(snapshot(args.source, args.directory))
