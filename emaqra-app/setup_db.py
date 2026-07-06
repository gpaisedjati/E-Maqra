#!/usr/bin/env python3
"""Convert MySQL SQL dump to SQLite database for E-Maqra' app."""
import sqlite3
import re
import os
import sys

SQL_FILE = os.path.join(os.path.dirname(__file__), 'htdocs/database/emaqra.sql')
DB_FILE = os.path.join(os.path.dirname(__file__), 'emaqra.sqlite')

def clean_sql_for_sqlite(sql_content):
    """Convert MySQL SQL dump to SQLite-compatible statements."""
    lines = sql_content.split('\n')
    output_lines = []
    skip_table = False
    in_create_table = False
    create_table_lines = []
    primary_keys = {}  # table -> [columns]
    
    i = 0
    statements = []
    
    # Split into individual statements
    current = []
    for line in lines:
        stripped = line.strip()
        
        # Skip comments and MySQL-specific directives
        if stripped.startswith('--') or stripped.startswith('#'):
            continue
        if stripped.startswith('/*!') and stripped.endswith('*/;'):
            continue
        if stripped.startswith('/*!') or stripped == '*/;' or stripped == '*/' :
            continue
        if stripped.startswith('SET ') and not stripped.startswith('SET @'):
            continue
        if stripped.startswith('CREATE DATABASE') or stripped.startswith('USE '):
            continue
        
        # Skip phpMyAdmin internal tables
        if re.match(r'.*`pma__', stripped):
            skip_table = True
        
        current.append(line)
        
        if stripped.endswith(';'):
            stmt = '\n'.join(current).strip()
            if stmt and not skip_table:
                statements.append(stmt)
            current = []
            if stripped.endswith(';') and 'pma__' not in stmt:
                skip_table = False
            else:
                # Check if this closes a pma table block
                if re.search(r'pma__\w+', stmt):
                    skip_table = False
    
    return statements

def convert_create_table(stmt):
    """Convert MySQL CREATE TABLE to SQLite-compatible."""
    # Remove ENGINE, CHARSET, COLLATE, AUTO_INCREMENT table options
    stmt = re.sub(r'\)\s*ENGINE\s*=\s*\w+[^;]*;', ');', stmt, flags=re.IGNORECASE | re.DOTALL)
    stmt = re.sub(r'\)\s*DEFAULT CHARSET[^;]*;', ');', stmt, flags=re.IGNORECASE | re.DOTALL)
    
    # Convert backticks to double quotes for identifiers
    # Actually SQLite supports backticks, so leave them
    
    # Convert MySQL data types to SQLite types
    stmt = re.sub(r'\bint\(\d+\)\s*unsigned', 'INTEGER', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bint\(\d+\)', 'INTEGER', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\btinyint\(\d+\)', 'INTEGER', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bsmallint\(\d+\)', 'INTEGER', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bbigint\(\d+\)', 'INTEGER', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bmediumint\(\d+\)', 'INTEGER', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bvarchar\(\d+\)', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bchar\(\d+\)', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bmediumtext\b', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\blongtext\b', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bmediumblob\b', 'BLOB', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\blongblob\b', 'BLOB', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bdouble\b', 'REAL', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bfloat\b', 'REAL', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bdecimal\(\d+,\d+\)', 'REAL', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bdatetime\b', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\btimestamp\b', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bdate\b', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\btime\b', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\benum\([^)]+\)', 'TEXT', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bset\([^)]+\)', 'TEXT', stmt, flags=re.IGNORECASE)
    
    # Remove UNSIGNED
    stmt = re.sub(r'\bUNSIGNED\b', '', stmt, flags=re.IGNORECASE)
    
    # Remove CHARACTER SET, COLLATE
    stmt = re.sub(r'\bCHARACTER SET \w+', '', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'\bCOLLATE \w+', '', stmt, flags=re.IGNORECASE)
    
    # Remove DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    stmt = re.sub(r'ON UPDATE CURRENT_TIMESTAMP', '', stmt, flags=re.IGNORECASE)
    stmt = re.sub(r'DEFAULT CURRENT_TIMESTAMP', "DEFAULT ''", stmt, flags=re.IGNORECASE)
    
    # Handle AUTO_INCREMENT in column definitions → AUTOINCREMENT is SQLite keyword
    # In SQLite: INTEGER PRIMARY KEY AUTOINCREMENT
    stmt = re.sub(r'(\bINTEGER\b[^,\n]*)\bAUTO_INCREMENT\b', r'\1', stmt, flags=re.IGNORECASE)
    
    # Remove KEY definitions (INDEX, UNIQUE KEY, KEY) from CREATE TABLE body
    # These are lines like:  KEY `name` (`col`),
    lines = stmt.split('\n')
    filtered_lines = []
    for line in lines:
        stripped = line.strip()
        # Skip KEY, INDEX, UNIQUE KEY lines inside CREATE TABLE (but not PRIMARY KEY)
        if re.match(r'^(KEY|UNIQUE KEY|INDEX|UNIQUE INDEX)\s+', stripped, re.IGNORECASE):
            # Remove trailing comma from previous line if needed
            if filtered_lines:
                prev = filtered_lines[-1].rstrip()
                if prev.endswith(','):
                    filtered_lines[-1] = prev[:-1]
            continue
        filtered_lines.append(line)
    
    stmt = '\n'.join(filtered_lines)
    
    # Clean up trailing commas before closing parenthesis
    stmt = re.sub(r',\s*\)', ')', stmt)
    
    return stmt

def convert_alter_table(stmt):
    """Convert or skip MySQL ALTER TABLE statements."""
    # ALTER TABLE ... ADD PRIMARY KEY - convert to CREATE INDEX or skip
    m = re.match(r'ALTER TABLE `?(\w+)`?\s+ADD PRIMARY KEY\s*\(`?(\w+)`?\)', stmt, re.IGNORECASE)
    if m:
        # We handle primary keys differently - skip for now since SQLite handles PKs in CREATE TABLE
        return None
    
    # ALTER TABLE ... ADD UNIQUE KEY - convert to CREATE UNIQUE INDEX  
    m = re.match(r'ALTER TABLE `?(\w+)`?\s+ADD UNIQUE KEY `?(\w+)`?\s*\(([^)]+)\)', stmt, re.IGNORECASE)
    if m:
        table, idx_name, cols = m.groups()
        return f'CREATE UNIQUE INDEX IF NOT EXISTS `{idx_name}` ON `{table}` ({cols});'
    
    # ALTER TABLE ... ADD KEY - convert to CREATE INDEX
    m = re.match(r'ALTER TABLE `?(\w+)`?\s+ADD KEY `?(\w+)`?\s*\(([^)]+)\)', stmt, re.IGNORECASE)
    if m:
        table, idx_name, cols = m.groups()
        return f'CREATE INDEX IF NOT EXISTS `{idx_name}` ON `{table}` ({cols});'
    
    # ALTER TABLE ... MODIFY - skip (handles AUTO_INCREMENT assignments)
    if re.match(r'ALTER TABLE.*MODIFY', stmt, re.IGNORECASE):
        return None
    
    # Skip all other ALTER TABLE
    return None

def main():
    print(f"Reading SQL dump from: {SQL_FILE}")
    
    with open(SQL_FILE, 'r', encoding='utf-8', errors='replace') as f:
        content = f.read()
    
    # Remove MySQL-specific multi-line comments
    content = re.sub(r'/\*![\s\S]*?\*/', '', content)
    
    # Remove SET SQL_MODE, SET time_zone lines
    content = re.sub(r'^SET\s+\w[^;]*;', '', content, flags=re.MULTILINE | re.IGNORECASE)
    
    # Remove pma__ database sections entirely
    content = re.sub(r'--\n-- Database: `phpmyadmin`\n--[\s\S]*$', '', content)
    
    # Parse statements
    statements = clean_sql_for_sqlite(content)
    
    # Remove old DB if exists
    if os.path.exists(DB_FILE):
        os.remove(DB_FILE)
        print(f"Removed old database: {DB_FILE}")
    
    conn = sqlite3.connect(DB_FILE)
    conn.execute("PRAGMA journal_mode=WAL")
    conn.execute("PRAGMA foreign_keys=OFF")
    
    success = 0
    skipped = 0
    errors = 0
    
    for stmt in statements:
        stmt = stmt.strip()
        if not stmt:
            continue
        
        # Skip pma tables
        if 'pma__' in stmt:
            skipped += 1
            continue
        
        stmt_upper = stmt.upper().lstrip()
        
        if stmt_upper.startswith('CREATE TABLE'):
            stmt = convert_create_table(stmt)
            # Add IF NOT EXISTS
            stmt = re.sub(r'CREATE TABLE\s+', 'CREATE TABLE IF NOT EXISTS ', stmt, count=1, flags=re.IGNORECASE)
        elif stmt_upper.startswith('ALTER TABLE'):
            stmt = convert_alter_table(stmt)
            if stmt is None:
                skipped += 1
                continue
        elif stmt_upper.startswith('CREATE DATABASE') or stmt_upper.startswith('USE '):
            skipped += 1
            continue
        elif stmt_upper.startswith('SET '):
            skipped += 1
            continue
        
        try:
            conn.executescript(stmt)
            success += 1
        except Exception as e:
            # Try single execute
            try:
                conn.execute(stmt)
                conn.commit()
                success += 1
            except Exception as e2:
                print(f"  ERROR: {str(e2)[:100]}")
                print(f"  STMT: {stmt[:100]}")
                errors += 1
    
    conn.commit()
    conn.close()
    
    print(f"\nDone! Success: {success}, Skipped: {skipped}, Errors: {errors}")
    print(f"SQLite database created at: {DB_FILE}")
    
    # Verify tables
    conn = sqlite3.connect(DB_FILE)
    tables = conn.execute("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name").fetchall()
    print(f"\nTables created ({len(tables)}):")
    for t in tables:
        count = conn.execute(f"SELECT COUNT(*) FROM `{t[0]}`").fetchone()[0]
        print(f"  - {t[0]}: {count} rows")
    conn.close()

if __name__ == '__main__':
    main()
