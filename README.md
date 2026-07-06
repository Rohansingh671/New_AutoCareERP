<p align="center">
  <h1 align="center">Autocare</h1>
  <p align="center">A comprehensive billing & business management solution built with Laravel</p>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white" alt="Laravel 11">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/License-MIT-green" alt="MIT License">
</p>

---

## Features

| Module | Description |
|--------|-------------|
| **Dashboard** | Key metrics, charts, and recent activity overview |
| **Bills & Invoicing** | Create, edit, print, and export invoices as PDF |
| **Quotations** | Create quotations and convert them to bills in one click |
| **Products & Inventory** | Manage products, hierarchical categories, stock levels, HS codes |
| **Purchases** | Track purchase orders and auto-update inventory |
| **Expenses & Income** | Record, categorize, and track all business transactions |
| **EMI Management** | EMI templates, payment tracking, and settlement |
| **Employees & HR** | Employee records, departments, shifts, attendance, and salary management |
| **CRM** | Contacts, deals, notes, and task management |
| **SMS** | Compose and send SMS with reusable templates |
| **Warranty** | Track product warranties and manage warranty claims |
| **Reports** | Sales, inventory, expenses, P&L, customer, tax, purchase & employee reports (PDF + Excel export) |
| **User Roles & Permissions** | Owner, Admin, Account Manager, Store Manager, Sales Staff (fully customizable) |
| **Settings** | Company profile, billing config, tax system, and category labels |

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | [Laravel 11](https://laravel.com/) (PHP 8.2+) |
| Frontend | [Blade Templates](https://laravel.com/docs/blade), [Tailwind CSS](https://tailwindcss.com/) (CDN), [Alpine.js](https://alpinejs.dev/) |
| Database | MySQL / MariaDB with Eloquent ORM |
| PDF Export | [DomPDF](https://github.com/barryvdh/laravel-dompdf) |
| Excel Export | [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) |
| Auth | Laravel Sanctum (session-based) |
| Icons | Font Awesome |
| Charts | Chart.js |

---

## Prerequisites

Make sure the following are installed on your machine before you begin:

- **PHP 8.2+** — [Download PHP](https://www.php.net/downloads)
- **Composer** — [Download Composer](https://getcomposer.org/download/)
- **MySQL 5.7+ / MariaDB 10.3+** — [Download MySQL](https://dev.mysql.com/downloads/) or use [XAMPP](https://www.apachefriends.org/) / [Laragon](https://laragon.org/) / [WAMP](https://www.wampserver.com/)
- **Git** — [Download Git](https://git-scm.com/downloads)

> **Tip for Windows users:** [Laragon](https://laragon.org/) bundles PHP, MySQL, Composer, and Git — it's the easiest way to get started.

---

## Getting Started

### 1. Clone the repository

```bash
git clone https://github.com/<your-username>/autocare.git
cd autocare
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Create the environment file

```bash
# Linux / macOS
cp .env.example .env

# Windows (Command Prompt)
copy .env.example .env
```

### 4. Generate the application key

```bash
php artisan key:generate
```

### 5. Create a MySQL database

Open your MySQL client (terminal, phpMyAdmin, MySQL Workbench, etc.) and run:

```sql
CREATE DATABASE autocare;
```

### 6. Configure the database connection

Open the `.env` file in the project root and update these lines with your MySQL credentials:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=autocare
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 7. Run database migrations

```bash
php artisan migrate
```

### 8. Seed roles & permissions

```bash
php artisan db:seed --class=RolesAndPermissionsSeeder
```

This creates the predefined roles: **Owner**, **Admin**, **Account Manager**, **Store Manager**, and **Sales Staff**.

### 9. Create the storage symlink

```bash
php artisan storage:link
```

This links `storage/app/public` to `public/storage` so uploaded files (logos, receipts, etc.) are accessible from the browser.

### 10. Start the development server

```bash
php artisan serve
```

Open your browser and visit: **http://localhost:8000**

### 11. Register your account

Go to `http://localhost:8000/register` and create your first account. The first registered user automatically becomes the **Owner** with full access to all modules.


### 12. Testing
```bash
php artisan test:suite
php artisan test:suite --fresh
php artisan test:suite --skip-setup --skip-seed
php artisan test:suite --suite=Feature
php artisan test:report
php artisan test
```

Full suite: setup → seed → test → report

Fresh migration + full suite

Skip setup, just run tests

Run only feature tests

Just generate report

Standard PHPUnit


## Quick Start (Copy-Paste)

Run these commands one after another to get up and running fast:

```bash
git clone https://github.com/<your-username>/autocare.git
cd autocare
composer install
cp .env.example .env          # use 'copy' on Windows CMD
php artisan key:generate
```

Then create the database, update `.env` with your DB credentials, and run:

```bash
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan storage:link
php artisan serve
```

Visit **http://localhost:8000** and register your account.

---

## Task Scheduler (Production)

Autocare uses Laravel's task scheduler for automated tasks:
- **Recurring invoices** — Automatically generates bills from recurring templates (hourly)
- **Database backups** — Creates daily backups at 2:00 AM

### Setting Up the Scheduler

Add this cron entry to your server (runs every minute):

```bash
* * * * * cd /path-to-autocare && php artisan schedule:run >> /dev/null 2>&1
```

**For cPanel hosting:**
1. Go to cPanel → **Cron Jobs**
2. Set frequency: "Once Per Minute (* * * * *)"
3. Command: `cd /home/username/autocare-app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1`

### Verify Scheduler

```bash
# List scheduled tasks
php artisan schedule:list

# Test run manually
php artisan schedule:run
```

### Manual Commands

```bash
# Generate recurring invoices now
php artisan invoices:generate-recurring

# Create backup now
php artisan backup:create
```

---

## Project Structure

```
autocare/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/              # REST API controllers
│   │   │   └── Web/              # Web (Blade) controllers
│   │   └── Middleware/            # Custom middleware
│   ├── Models/                    # Eloquent models
│   └── Providers/                 # Service providers
├── config/                        # App configuration files
├── database/
│   ├── migrations/                # Database schema migrations
│   └── seeders/                   # Database seeders
├── resources/
│   └── views/
│       ├── layouts/               # Base layout templates
│       ├── auth/                  # Login & Register
│       ├── bills/                 # Invoice management
│       ├── quotations/            # Quotation management
│       ├── products/              # Product management
│       ├── categories/            # Category management
│       ├── purchases/             # Purchase orders
│       ├── expenses/              # Expense tracking
│       ├── incomes/               # Income tracking
│       ├── emis/                  # EMI management
│       ├── employees/             # Employee records
│       ├── attendance/            # Attendance tracking
│       ├── salaries/              # Salary management
│       ├── departments/           # Department management
│       ├── shifts/                # Shift management
│       ├── crm/                   # CRM module
│       ├── sms/                   # SMS module
│       ├── warranty/              # Warranty management
│       ├── reports/               # Report views
│       ├── settings/              # Settings & user management
│       └── pdf/                   # PDF export templates
├── routes/
│   ├── web.php                    # Web routes
│   └── api.php                    # API routes
├── public/                        # Public assets & entry point
├── storage/                       # File uploads, logs, cache
├── .env.example                   # Environment template
├── composer.json                  # PHP dependencies
└── artisan                        # Laravel CLI
```

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| `composer install` fails | Ensure PHP 8.2+ is in your PATH. Run `php -v` to verify. |
| Database connection refused | Check that MySQL is running and `.env` credentials are correct. |
| `php artisan migrate` errors | Make sure the `autocare` database exists. Run `CREATE DATABASE autocare;` first. |
| Storage/uploads not working | Run `php artisan storage:link`. On Windows, run the terminal as Administrator. |
| Blank page / 500 error | Run `php artisan config:clear` and check `storage/logs/laravel.log` for details. |
| Permission errors (Linux) | Run `chmod -R 775 storage bootstrap/cache` and `chown -R www-data:www-data storage bootstrap/cache`. |

---

## Contributing

Contributions are welcome! Here's how:

1. **Fork** the repository
2. **Create** a feature branch: `git checkout -b feature/my-feature`
3. **Commit** your changes: `git commit -m "Add my feature"`
4. **Push** to the branch: `git push origin feature/my-feature`
5. **Open** a Pull Request

---

## License

This project is open-sourced under the [MIT License](https://opensource.org/licenses/MIT).
