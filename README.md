# 🐾 Pawcket: Your Personal Finance Manager

A paw-themed personal finance tracker for income, expenses, budgets and savings goals.
Built with **PHP and MySQL** for the **CSE370 Database Systems** course.

> **Live demo:** https://pawcket-8gas.onrender.com
> Log in with **`demo` / `demo1234`**. The first visit can take ~50 seconds while the free server wakes up.
> The demo database is reset whenever the free server restarts, so feel free to experiment.

---

## Features

- **Accounts:** register, log in with username or email, profile picture, change password
- **Expenses:** one-off and recurring (daily / weekly / monthly / yearly), with categories and colours
- **Income:** track multiple sources
- **Budgets:** monthly budget per category with progress tracking
- **Goals:** savings goals with target date and progress
- **Analytics:** dashboard and charts of spending by category and over time
- **Chatbot:** a small helper that points you to the right feature

## Database design

The schema ([`pawcketdb.sql`](pawcketdb.sql)) models expenses as a **superclass / subclass** (ISA) hierarchy:

```mermaid
erDiagram
    users ||--o{ categories : owns
    users ||--o{ expenses : records
    users ||--o{ income : earns
    users ||--o{ budgets : sets
    users ||--o{ financialGoals : plans
    categories ||--o{ expenses : groups
    categories ||--o{ budgets : limits
    expenses ||--o| regularExpenses : "is a"
    expenses ||--o| recurringExpenses : "is a"
```

- `expenses` holds what every expense has (user, category, amount, description, type)
- `regularExpenses` adds a date; `recurringExpenses` adds a name, frequency and start / end dates
- Foreign keys use `ON DELETE CASCADE` for user-owned data and `RESTRICT` to protect categories in use
- `UNIQUE (userId, categoryId, month, year)` stops duplicate monthly budgets
- Passwords are hashed with `password_hash()`; queries use prepared statements

## Tech stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript, Bootstrap |
| Backend | PHP 8 (mysqli, sessions) |
| Database | MySQL / MariaDB |
| Hosting | Docker on Render (PHP + Apache + MariaDB in one container) |

## Run locally

### Option 1: XAMPP

1. Clone into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/NaeemAriful/Pawcket-Your-Personal-Finance-Manager.git pawcket
   ```
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Import [`pawcketdb.sql`](pawcketdb.sql) in phpMyAdmin.
4. Open http://localhost/pawcket/ and register an account.

`config.php` uses the XAMPP defaults (`root`, no password) unless the `DB_HOST`, `DB_USER`,
`DB_PASSWORD` and `DB_NAME` environment variables are set.

### Option 2: Docker

```bash
docker build -t pawcket .
docker run -p 8080:10000 pawcket
```

Open http://localhost:8080 and log in with `demo` / `demo1234`.

## Deploy (free)

The repository includes a [`render.yaml`](render.yaml) blueprint:

1. In Render, choose **New → Blueprint** and select this repository.
2. Render builds the [`Dockerfile`](Dockerfile) and starts the service on the free plan.

On first start, [`docker/start.sh`](docker/start.sh) creates the database, a dedicated MySQL user and the
schema, then [`docker/seed.php`](docker/seed.php) adds the demo account with three months of sample data.
The database lives inside the container, so it resets when the service restarts. For persistent data,
point `DB_HOST` at an external MySQL server.

## Project structure

```text
├── index.php                 Landing page
├── login.php / register.php  Authentication
├── dashboard.php             Overview: balance, budgets, recent activity
├── add_expense.php           One-off expenses
├── add_recurring_expense.php Recurring expenses
├── list_*.php                Expense lists with filters
├── manage_income.php         Income
├── set_budget.php            Monthly budgets
├── manage_goals.php          Savings goals
├── analytics.php             Charts and insights
├── config.php / db.php       Database connection
├── pawcketdb.sql             Schema
└── docker/                   Container start-up and demo seed
```
