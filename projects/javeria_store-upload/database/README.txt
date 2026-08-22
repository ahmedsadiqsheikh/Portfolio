============================================================
  Javeria Store — Database Setup Guide
============================================================

1. IMPORT THE SCHEMA
--------------------------------------------------------------
  phpMyAdmin (recommended for XAMPP):
    1. Open http://localhost/phpmyadmin
    2. Click "Import" tab at the top
    3. Click "Choose File" and select database/javeria_store.sql
    4. Click "Go" at the bottom
    5. Done! The javeria_store database is ready.

  Command Line:
    mysql -u root < database/javeria_store.sql

2. BOOTSTRAPPING THE FIRST SUPER-ADMIN
--------------------------------------------------------------
The SQL file creates a default super-admin account:

    Username : admin
    Password : admin123
    Role     : super_admin
    Status   : active

Log in at http://localhost/javeria_store/admin/login.php
and change the password immediately after first login.

3. ABOUT SELF-HEALING COLUMNS
--------------------------------------------------------------
The codebase uses ensure_* helpers (in includes/helpers.php)
that lazily add missing columns/tables at runtime. On a fresh
import these never fire because the schema is already correct.
On an existing database they gracefully add any new columns
without breaking anything.

4. ENVIRONMENT VARIABLES (OPTIONAL)
--------------------------------------------------------------
For hosting servers, set these environment variables:

    DB_HOST=localhost
    DB_USER=root
    DB_PASS=
    DB_NAME=javeria_store

On XAMPP the defaults (localhost / root / no password) work
out of the box.
