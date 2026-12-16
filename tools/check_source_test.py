"""Run: python3 tools/check_source_test.py"""
from check_source import check

check('app/safe.php', b'<?php return true;')
for name, data in [
    ('.env', b'private'),
    ('database/private.sqlite', b'private'),
    ('app/token.php', b'ghp_' + b'x' * 32),
    ('app/private.php', b'production-secret-fixture'),
]:
    try:
        check(name, data, (b'production-secret-fixture',))
    except ValueError:
        continue
    raise AssertionError(f'Guard accepted {name}')
print('PASS: source guard positive and negative cases')
