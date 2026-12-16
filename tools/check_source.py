#!/usr/bin/env python3
"""Fail closed on obvious secrets and private artifacts in tracked source."""
import pathlib
import re
import subprocess


def check(path, data, private_values=()):
    p = pathlib.PurePosixPath(path)
    if p.is_absolute() or '..' in p.parts:
        raise ValueError(f'Unsafe path: {path}')
    if p.name.startswith('.env') and path != '.env.example':
        raise ValueError(f'Environment file: {path}')
    if any(part in {'backups', 'ui-backups', 'vendor', 'node_modules', '.git'} for part in p.parts):
        raise ValueError(f'Private/runtime path: {path}')
    if p.suffix.lower() in {'.mdb', '.sqlite', '.sqlite3', '.sql', '.pgcustom', '.log', '.png', '.jpg', '.zip', '.gz'}:
        raise ValueError(f'Data/artifact file: {path}')
    patterns = (
        rb'gh[pousr]_[A-Za-z0-9]{20,}',
        rb'-----BEGIN (?:RSA |OPENSSH |EC )?PRIVATE KEY-----',
        rb'(?i)(?:Admin|Vendor)2026!',
        rb'(?i)Hash::make\(\s*[\'"][^\'"]+[\'"]\s*\)',
        rb'(?i)(?:AKIA[0-9A-Z]{16}|sk-[A-Za-z0-9_-]{24,})',
    )
    # Laravel's test factory uses a known test-only password; never a live account.
    for pattern in patterns:
        if re.search(pattern, data) and not (path == 'database/factories/UserFactory.php' and b"Hash::make(" + b"'password')" in data and pattern == patterns[3]):
            raise ValueError(f'Potential secret in {path}; inspect locally')
    if any(value and value in data for value in private_values):
        raise ValueError(f'Production secret found in {path}')


def main():
    paths = subprocess.check_output(['git', 'ls-files', '-z']).decode().split('\0')
    for name in filter(None, paths):
        p = pathlib.Path(name)
        if p.is_symlink():
            raise ValueError(f'Tracked symlink rejected: {name}')
        check(name, p.read_bytes())
    print('PASS: tracked source artifact/secret guard')


if __name__ == '__main__':
    main()
