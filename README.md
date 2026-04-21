# Template

A Laravel application with Inertia.js + Vue 3, served via Laravel Sail (Docker).

When you run this project from Windows / PowerShell, always execute Sail through WSL. This repository includes a local `sail.cmd` wrapper so you do not get the "choose an app to open Sail" popup.

## Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine on Linux)
- Git

No local PHP or Node installation is required — everything runs inside Docker.

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/StanLousberg/template
cd template
```

### 2. Copy the environment file

```bash
cp .env.example .env
```

Then open `.env` and update the database section to use MySQL (required for Sail):

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 3. Install Composer dependencies

Use Docker to install dependencies without needing a local PHP installation:

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php83-composer:latest \
    composer install --ignore-platform-reqs
```

### 4. Start Sail

From Windows PowerShell:

```bash
.\sail up -d --build
```

From WSL / Linux:

```bash
./vendor/bin/sail up -d --build
```

### 5. Generate the application key

```bash
.\sail artisan key:generate
```

### 6. Run migrations and seed the database

```bash
.\sail artisan migrate --seed
```

### 7. Build frontend assets

```bash
.\sail npm install
.\sail npm run build
```

## Accessing the application

Open [http://localhost](http://localhost) in your browser.

## Default login

After seeding the database you can log in with the default admin user:

- **Email:** `admin@example.com`
- **Password:** `Password123!`

## Mail (Mailpit)

In development all outgoing emails are caught by [Mailpit](https://github.com/axllent/mailpit) — a local mail inbox that requires no external email service.

Open the Mailpit UI at [http://localhost:8026](http://localhost:8026) to read any emails sent by the application.

The `.env` is already pre-configured to use Mailpit:

```dotenv
FORWARD_MAILPIT_PORT=1026
FORWARD_MAILPIT_DASHBOARD_PORT=8026
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

## Development

Run the Vite dev server for hot module replacement:

```bash
.\sail npm run dev
```

Or start all services (PHP server, queue worker, Vite) in one command:

```bash
.\sail composer run dev
```

## Running tests

```bash
.\sail artisan test --compact
```
