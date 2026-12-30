<<<<<<< HEAD
# Vehicle Transport Management System

A learning project for a small, role-based transport booking prototype built with PHP and MySQL.

## Current implementation

- First administrator setup and role-based sign-in.
- Administrator-created user accounts, vehicle records, and Transport Assistant records.
- Transport request submission, review, approval/rejection, and vehicle/assistant assignment with schedule-conflict checks.
- Trip start/completion and mileage validation, plus maintenance records and basic reports.
- CSRF protection, prepared database queries, password hashing, and audit history.

The interface is a prototype. It uses sample data and does not provide live GPS tracking or Navy system integrations.

## Local setup with XAMPP

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Open phpMyAdmin and import `database/schema.sql`.
3. Copy `config.example.php` to `config.php` and set the local database credentials.
4. For a simple XAMPP setup, open `http://localhost/Vehical%20Transport%20Management%20System/public/`. For a virtual host, point Apache's `DocumentRoot` at `C:/xampp/htdocs/Vehical Transport Management System/public`.
5. Select **Create the first administrator** and set a password with at least 10 characters. The setup page locks itself after an account is created.
6. Sign in, add vehicles and Transport Assistants, then create user accounts. Link each Transport Assistant account to its assistant record.

## Role values

The database accepts `administrator`, `transport_officer`, `requesting_user`, and `transport_assistant` as user roles. A transport assistant account should reference its matching row in `transport_assistants` through `assistant_id`.

## Learning and authorship

This project is organized so each part can be studied and explained. Before submitting code, be sure you can describe what each query and permission check does, and make your own changes as you learn. Record any AI assistance and what you verified independently in the relevant weekly portfolio chapter, following the module guideline.
=======
# VMS
this is a vehical management system where drivers can be allocated to vehicals and users can request vehicals at any time.
>>>>>>> origin/main
