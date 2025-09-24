# Website Monitor

Laravel application that monitors website uptime every 15 minutes and sends email notifications when sites go down.

## Features

-   🔄 Automated monitoring (15-minute intervals, 10-second timeout)
-   📧 Email notifications with format: "{website URL} is down!"
-   👥 Multi-client support with up to 10 websites each
-   🖥️ Vue.js dashboard with client selection and website lists
-   ⚡ Background job processing and scheduling

## Quick Start

### 1. Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### 2. Database

Configure .env database settings, then:

```bash
php artisan migrate
php artisan session:table
php artisan cache:table
php artisan migrate
php artisan db:seed --class=DemoDataSeeder
```

_Or import the table files from `/db` folder_

### 3. Run Application

```bash
php artisan app:run
```

Visit http://localhost:8000

## API Endpoints

-   `GET /api/clients` - List clients
-   `POST /api/clients` - Create client
-   `GET /api/clients/{id}/websites` - Get client websites
-   `GET /api/websites` - List websites
-   Dashboard available at root URL

## Database

Individual table exports available in `/db` folder for testing.
