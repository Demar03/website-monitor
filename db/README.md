# Database Export

This folder contains the database export for easy testing.

## Import Instructions

1. Create a MySQL database named `website_monitoring`
2. Import the SQL file:
   ```bash
   mysql -u root -p website_monitoring < website_monitoring.sql
   ```
3. Update your `.env` file with database credentials
4. Run `php artisan app:run`

## Database Contents

The exported database includes:
- Sample clients with email addresses
- Sample websites for monitoring
- Monitoring logs with test data
- All necessary database structure and indexes