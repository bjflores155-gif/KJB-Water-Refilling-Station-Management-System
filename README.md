# KJB Water Refilling Station Management System

A web-based management system built with **Laravel** for a water refilling station. It replaces paper records: customers, products, orders, deliveries, payments and container inventory are recorded, tracked, reported and printed in one place.

![Dashboard](docs/screenshots/dashboard.png)

## Features

- Secure login and logout with an **Admin** role and an **Administration** section (Reports and Users)
- **Dashboard** with live counts: total customers, total orders, pending orders, completed orders, total sales, sales today, filled containers available and empty containers
- Sales charts: **daily sales (last 14 days)** and **monthly sales (last 12 months)**
- **Customers:** add, view, edit and delete customer records
- **Products:** manage the products and refill services offered (for example, 5-Gallon Water Refill)
- **Orders:** automatic order numbers (for example `ORD-20261209-00001`), **Pickup** or **Delivery** type, status (Pending / Completed / Cancelled) and payment status (Paid / Unpaid)
- Search orders by order number or customer, and filter by status, order type, payment status and date
- View and **print** each order
- **Deliveries:** manage delivery of orders to customers
- **Payments:** record payments received, by **Cash** or **GCash**
- **Inventory:** track filled and empty containers
- **Sales reports** (daily and other periods) with sales collected, cash and GCash totals, payments received, orders placed, value of orders, completed and cancelled orders, and best-selling products, with a **Print** option
- **Users:** manage system user accounts
- Amounts shown in Philippine Peso (₱)

## Screenshots

### Orders
![Orders](docs/screenshots/orders.png)

### Sales Reports
![Sales Reports](docs/screenshots/reports.png)

## Modules

| Module | Purpose |
|---|---|
| Dashboard | Summary of customers, orders, sales and container stock, with sales charts |
| Customers | Customer records |
| Products | Products and refill services |
| Orders | Create, search, filter, view and print orders |
| Deliveries | Delivery of orders |
| Payments | Cash and GCash payment records |
| Inventory | Filled and empty container stock |
| Reports | Daily and period sales reports, best-selling products (Administration) |
| Users | User accounts (Administration) |

## Tech Stack

- Laravel 11 (PHP) <!-- change to your Laravel version -->
- MySQL database (XAMPP)
- Blade templates
- Chart.js for the dashboard charts

## Requirements

- PHP 8.1 or newer
- Composer
- XAMPP (Apache and MySQL)

## Installation

```bash
git clone https://github.com/bjflores155-gif/KJB-Water-Refilling-Station-Management-System.git
cd KJB-Water-Refilling-Station-Management-System
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Start **Apache** and **MySQL** in XAMPP. Open phpMyAdmin (http://localhost/phpmyadmin), create an empty database, and set its name in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=root
DB_PASSWORD=
```

Create the tables and the default admin account:

```bash
php artisan migrate --seed
```

## Run the System

```bash
php artisan serve
```

Open http://localhost:8000 in the browser.

## Default Admin Account

| Role | Email / Username | Password |
|---|---|---|
| Admin | admin@example.com | password |

**Change this password immediately after first login.**

## Important Files

| File | Purpose |
|---|---|
| `app/Models/` | Data models (customers, products, orders, inventory) |
| `app/Http/Controllers/` | System logic for each module |
| `routes/web.php` | URL routes |
| `resources/views/` | Pages and layouts (dashboard, customers, orders, reports) |
| `database/migrations/` | Database tables |
| `docs/screenshots/` | Screenshots used in this README |

## Author

**Your Real Name** · GitHub: [@bjflores155-gif](https://github.com/bjflores155-gif)
