# 🚀 Symfony Test Application

## 📌 Overview
This is a modular Symfony-based application designed with clean architecture principles, separating Domain, Application, Infrastructure, and Presentation layers.

---

# 🏗️ Architecture Overview

## 🔹 Framework & Core Stack
- Symfony Framework (Version: 7)
- PHP (V: 8.3)
- Doctrine ORM
- Symfony Messenger
- Twig

---

# 🗄️ Database Configuration (SQLite)

The application uses SQLite for simplicity and portability.

Update your environment configuration:

DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"

---

# ⚙️ Setup Instructions

## Install dependencies
composer install

## Setup environment
cp .env .env.local

## Create Database
php bin/console doctrine:database:create

## Run migrations
php bin/console doctrine:migrations:migrate

---

# ▶️ Run the Application

symfony server:start

OR

php -S localhost:8000 -t public

---

# 🧪 Run Tests

php bin/phpunit

---

# 📊 Logging Strategy

A custom PerformanceLogger service is implemented to measure execution time of critical operations.

Example:

$start = microtime(true);

// execute logic

$duration = microtime(true) - $start;
$this->performanceLogger->log('operation_name', $duration);

---

# 📈 Key Features

- Clean Architecture
- CQRS Pattern
- Doctrine ORM
- Event-driven design
- Performance monitoring hooks

---

# 🚀 Future Enhancements

- API Platform integration
- Symfony Security implementation
- Redis caching
- Async processing with Messenger

---

# 🧠 Notes

- Ensure PHP and Composer are installed
- SQLite DB file will be created automatically in var/ directory

# Sample Output
<img width="1298" height="638" alt="image" src="https://github.com/user-attachments/assets/c926b1d2-b298-4911-858b-be2750af964d" />
