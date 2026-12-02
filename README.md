# School Digital Learning Materials Library

A web-based learning materials resource designed to run on a school's local network. The school hosts the application on a local server, and learners and staff access it from devices connected to that network through a browser. Lesson files are stored on the server, so the library can be used without relying on an external learning platform or public cloud service.

## What it does

- Organizes lesson materials by academic session, term, class, subject, and lesson week/number.
- Lets administrators manage users, classes, subjects, sessions, and uploaded lesson materials through an admin dashboard.
- Gives each learner or staff account access only to the class and subject combinations assigned to it.
- Provides authenticated viewing and downloading of lesson files, including PDF and common Office document formats.
- Includes a local backup command for lesson files and, when configured, a MySQL database dump.

## How the codebase is organized

- `app/Models` contains the main records: users, academic sessions, terms, classes, subjects, and lessons.
- `app/Http/Controllers` handles learner navigation, lesson-file delivery, authentication, and LMS administration pages.
- `app/Filament` contains the administrator panel and its management resources for users, classes, subjects, sessions, and lessons.
- `app/Services` contains lesson-file handling, lesson integrity checks, and safeguards for administrative deletion.
- `app/Policies` and `app/Http/Middleware` enforce access and account-role rules.
- `resources/views` contains the learner and LMS page templates; `resources/css` and `resources/js` contain frontend assets.
- `routes/web.php` defines the web application routes.
- `database/migrations`, `database/factories`, and `database/seeders` define the schema and development data.
- `app/Console/Commands/LmsBackupCommand.php` implements the `lms:backup` command.

## Local development setup

Requirements: PHP 8.3 or later, Composer, Node.js/npm, and a database supported by Laravel (MySQL is recommended for the configured automatic database backup).

1. Install PHP dependencies and initialize the application:

   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

   On macOS/Linux, use `cp .env.example .env` instead of `copy`.

2. Configure `.env` for the local server and database. Set `APP_URL`, `DB_*`, and other environment values for your installation. The default filesystem stores lesson files privately on the application server.

3. Create the database, then run migrations and (optionally) seed sample data:

   ```bash
   php artisan migrate
   php artisan db:seed
   ```

   The seeder creates example classes, subjects, a session, and development accounts. Its sample accounts use the username/password pairs `admin` / `password`, `teacher1` / `password`, and `teacher2` / `password`. Change or remove these credentials before making the server available to users.

4. Install frontend dependencies, build assets, and start the application:

   ```bash
   npm install
   npm run build
   php artisan serve --host=0.0.0.0
   ```

   For a school network installation, configure the web server to serve the Laravel `public` directory and make the server reachable from the school's local network. Ensure `storage` and `bootstrap/cache` are writable by the PHP/web-server account. Do not expose the development server directly to the public internet.

## Backups

Run `php artisan lms:backup` to copy lesson files and write a backup manifest to the configured backup disk. By default, the backup disk is the local filesystem and the path is `backups`.

Automatic database dumps are supported for MySQL when `LMS_BACKUP_MYSQLDUMP_PATH` points to the `mysqldump` executable. Otherwise, the command records that a database dump must be made manually. Use `--skip-database` to intentionally omit the dump attempt. Keep backups on storage separate from the application server when possible, and verify that your school's restore process works.

## Technology

- Laravel 13 and PHP 8.3+
- Filament 5 for the administrator interface
- Vite and Tailwind CSS 4 for frontend assets
- PHPUnit for automated tests (`php artisan test`)
