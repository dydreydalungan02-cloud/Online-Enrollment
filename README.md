## Online Enrollment System

A web-based enrollment management system designed to simplify student enrollment, academic record management, and subject registration for students, administrators, and registrars.

Features

## Student Portal
- Student authentication
- Online subject enrollment
- View enrolled subjects
- Track enrollment application status
- View enrollment details
- Revise enrollment applications when requested
- Change account password

## Administrator Portal
- Manage student accounts
- Manage subjects and sections
- Manage class schedules
- View enrollment reports
- Update account information

## Registrar Portal
- Review enrollment applications
- Approve, reject, or request revisions
- Manage academic curriculum
- Configure student classifications
- Manage subject eligibility

## Technologies Used

| Technology | Purpose |
|------------|---------|
| HTML5 | Website structure |
| CSS3 | Styling and layout |
| JavaScript | Interactive functionality |
| PHP | Backend processing |
| MySQL / MariaDB | Database management |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |

## Project Structure

```text
Online-Enrollment/
├── Admin/          # Administrator portal
├── assets/         # Images, videos, and other resources
├── migrations/     # Database migrations
├── registrar/      # Registrar portal
├── shared/         # Shared functions and styles
├── student/        # Student portal
├── tests/          # Application tests
├── .gitignore      # Files excluded from Git
├── index.php       # Main login page
├── style.css       # Main stylesheet
└── README.md       # Project documentation
```

## Installation and Setup

1. Prerequisites

Install the following software:

- XAMPP
- Git
- A modern web browser

2. Clone the Repository

Open your terminal inside the XAMPP `htdocs` directory and run:

```bash
git clone https://github.com/dydreydalungan02-cloud/Online-Enrollment.git
```

3. Start XAMPP

Start the following services using the XAMPP Control Panel:

- Apache
- MySQL

4. Configure the Database

1. Open `http://localhost/phpmyadmin`.
2. Create a database named `number_one_university`.
3. Import an authorized copy of the base database schema.
4. Import the following migrations in order, if they have not already been applied:

   - `migrations/001_enrollment.sql`
   - `migrations/002_assessment.sql`

The original database dump is excluded from this repository to protect confidential information. The migrations require the existing base database tables.

5. Configure Database Connections

Create the following files locally:

- `conn.php`
- `Admin/includes/conn.php`
- `student/includes/conn.php`

Use the following example configuration for each file:

```php
<?php

$server = "localhost";
$username = "your_username";
$password = "your_password";
$database = "number_one_university";
$port = 3306;

$conn = mysqli_connect(
    $server,
    $username,
    $password,
    $database,
    $port
);

if (!$conn) {
    die("Database connection failed.");
}

mysqli_set_charset($conn, "utf8mb4");
```

Update the credentials and port according to your local database configuration.

6. Create a Registrar Account

From the project directory, run:

```bash
php migrations/create_registrar.php
```

Follow the prompts to create a registrar account.

7. Run the Application

Open your browser and navigate to:

```text
http://localhost/Online-Enrollment/
```
Security and Privacy

The following files are intentionally excluded from the repository through `.gitignore`:

- Database connection credentials
- Original database dumps containing private records
- Password and authentication testing scripts
- Environment configuration files
- Local backups and temporary files

Use test data for development and avoid committing confidential student information.

## User Roles

| Role | Responsibilities |
|------|------------------|
| Administrator | Manages accounts, subjects, schedules, and reports |
| Registrar | Manages academic configurations and enrollment approvals |
| Student | Submits enrollment applications and views enrollment records |

## Project Objectives

- Simplify the enrollment process.
- Reduce manual paperwork.
- Improve academic record management.
- Centralize enrollment information.
- Provide a convenient platform for students and school personnel.

## Project Purpose
This project was developed for academic and educational purposes to demonstrate web development, database management, and enrollment system implementation.

## Disclaimer

This repository excludes confidential database records and private credentials. Additional database setup is required to run the application locally.

This project was developed for academic and educational purposes to demonstrate web development, database management, and enrollment system implementation.

## 📄 Disclaimer

This repository excludes confidential database records and private credentials. Additional database setup is required to run the application locally.
