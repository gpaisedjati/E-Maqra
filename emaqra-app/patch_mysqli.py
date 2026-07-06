#!/usr/bin/env python3
"""
Patch all PHP files in htdocs:
  - Replace mysqli_* calls with _eq_* shim equivalents
  - Replace `new mysqli(` with `new _EqMysqli(`
This lets us bypass the native PHP mysqli extension (which needs real MySQL)
and use our SQLite-backed shim instead.
"""

import os
import re

HTDOCS = os.path.join(os.path.dirname(__file__), 'htdocs')

# Map of  exact-match prefix  →  replacement prefix
FUNC_MAP = {
    'mysqli_connect_errno':     '_eq_connect_errno',
    'mysqli_connect_error':     '_eq_connect_error',
    'mysqli_connect':           '_eq_connect',
    'mysqli_query':             '_eq_query',
    'mysqli_fetch_assoc':       '_eq_fetch_assoc',
    'mysqli_fetch_array':       '_eq_fetch_array',
    'mysqli_fetch_row':         '_eq_fetch_row',
    'mysqli_fetch_all':         '_eq_fetch_all',
    'mysqli_num_rows':          '_eq_num_rows',
    'mysqli_affected_rows':     '_eq_affected_rows',
    'mysqli_insert_id':         '_eq_insert_id',
    'mysqli_real_escape_string':'_eq_escape_string',
    'mysqli_error':             '_eq_error',
    'mysqli_errno':             '_eq_errno',
    'mysqli_close':             '_eq_close',
    'mysqli_data_seek':         '_eq_data_seek',
    'mysqli_free_result':       '_eq_free_result',
    'mysqli_set_charset':       '_eq_set_charset',
    'mysqli_select_db':         '_eq_select_db',
    'mysqli_multi_query':       '_eq_multi_query',
}

# Longest-match first so mysqli_connect_errno isn't matched by mysqli_connect
SORTED_FUNCS = sorted(FUNC_MAP.keys(), key=len, reverse=True)

# Build single regex that matches any of the function names (as whole words)
PATTERN = re.compile(
    r'\b(' + '|'.join(re.escape(k) for k in SORTED_FUNCS) + r')\b'
)

def patch_file(path):
    with open(path, 'r', encoding='utf-8', errors='replace') as f:
        content = f.read()

    original = content

    # Replace function names
    def replacer(m):
        return FUNC_MAP[m.group(1)]

    content = PATTERN.sub(replacer, content)

    # Replace OOP mysqli class instantiation
    content = content.replace('new mysqli(', 'new _EqMysqli(')

    if content != original:
        with open(path, 'w', encoding='utf-8') as f:
            f.write(content)
        return True
    return False

def main():
    patched = 0
    for root, dirs, files in os.walk(HTDOCS):
        # Skip vendor/library directories we don't need to touch
        dirs[:] = [d for d in dirs if d not in ('PHPExcel', 'docs', 'dist', 'fonts', 'less', 'js', 'qiraat', 'Mushaf', 'img', 'gambar', 'audio', 'screenshots', 'tafsir')]
        for fname in files:
            if not fname.endswith('.php'):
                continue
            path = os.path.join(root, fname)
            if patch_file(path):
                print(f'  Patched: {os.path.relpath(path, HTDOCS)}')
                patched += 1

    print(f'\nTotal files patched: {patched}')

if __name__ == '__main__':
    main()
