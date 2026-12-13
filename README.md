# Campus Lost and Found System (MVP - Stage 3)

A web-based lost and found management system built using a 3-Tier Architecture to help university students and administrators report, search, manage, and resolve lost and found items.

## Architecture & Tech Stack
* **Tier-1 (Presentation Layer):** HTML5, CSS3, Vanilla JavaScript (`login.html`, `reports.html`, `create-report.html`, `my-reports.html`, `admin.html`, `css/style.css`, `js/script.js`).
* **Tier-2 (Application Logic Layer):** PHP 8 RESTful API (`src/api.php`, `.htaccess`) with role-based access control (`student` vs `admin`).
* **Tier-3 (Data Layer):** MySQL Relational Database (`database/schema.sql`, `src/config/db.php`) using PDO Prepared Statements.

## Setup & Installation Instructions
1. Install and start **Apache** and **MySQL** via **XAMPP**.
2. Place the project folder `seproject` inside `C:\xampp\htdocs\`.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), go to the **SQL** tab, and execute the script in `database/schema.sql`.
4. Access the application via browser at: `http://localhost/seproject/login.html`.

## Default Test Credentials
* **Admin Account:** `admin@aabu.edu.jo` / `admin123`
* **Student Account:** `ahmad@aabu.edu.jo` / `user123`

## Running Automated Tests
Navigate to `http://localhost/seproject/tests/test_api.php` in your browser to execute unit and integration tests covering `FR-1` through `FR-5`.