# PurePlate – Vegan Meal Planner

Plan fresh. Eat green. A PHP + MySQL meal planner by Barbara & Laleh.

## Run locally (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\pureplate` (Mac: `/Applications/XAMPP/htdocs/pureplate`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin → **Import** → choose `database/pureplate.sql` → **Go**.
4. Open http://localhost/pureplate

## Make an admin
Register normally, then in phpMyAdmin open `users`, edit your row and set `role` to `admin`.

## Structure
- `components/` – database connection, helpers, shared header/footer
- `database/` – exported SQL
- `css/`, `js/`, `images/`
