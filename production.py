import os
from pathlib import Path

def validate(env):
    if len(env.get('SECRET_KEY','')) < 32 or len(env.get('ADMIN_PASSWORD','')) < 16:
        raise RuntimeError('Set strong SECRET_KEY and ADMIN_PASSWORD')
    if env.get('COOKIE_SECURE') != '1':
        raise RuntimeError('HTTPS and COOKIE_SECURE=1 required')
    path=Path(env.get('DB_PATH',''))
    if not path.is_absolute() or not path.parent.is_dir():
        raise RuntimeError('DB_PATH must be absolute on persistent storage')

validate(os.environ) if __name__ != '__main__' else None
if __name__ != '__main__':
    from app import app
