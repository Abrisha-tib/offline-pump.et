# cPanel Deployment Guide for PalabaPay

## Project Structure
Your current Laravel project structure:
```
Water-pay-D/
├── app/              # Application logic
├── bootstrap/        # Bootstrap files
├── config/           # Configuration files
├── database/         # Database migrations & seeders
├── public/           # Public web root
├── resources/        # Views, assets, translations
├── routes/           # Route definitions
├── storage/          # App storage (logs, cache, uploads)
├── vendor/           # Composer dependencies
├── .env              # Environment configuration
├── artisan           # Laravel command line
├── composer.json     # PHP dependencies
└── package.json      # Node dependencies (dev only)
```

## Target cPanel Structure
```
public_html/ (or palabapay.pro.et)
├── backend/              # Laravel application
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── vendor/
│   ├── .env
│   ├── artisan
│   └── composer.json
├── public/              # Public assets (from Laravel public/ folder)
│   ├── build/           # Compiled Vite assets
│   ├── css/
│   ├── js/
│   └── index.php        # Laravel entry point
└── .htaccess            # Apache configuration
```

## Pre-Deployment Steps

### 1. Build Frontend Assets Locally
```bash
npm install
npm run build
```

This compiles TailwindCSS and JS assets into `public/build/`.

### 2. Install Composer Dependencies
```bash
composer install --no-dev --optimize-autoloader
```

This installs production PHP dependencies without dev packages.

### 3. Create Deployment Package
Exclude unnecessary files:
- node_modules/ (not needed in production)
- .git/
- tests/
- phpunit.xml
- .env (will create on server)

## Deployment Steps

### 1. Create Custom index.php
Create `index.php` in the root folder (outside backend/):

```php
<?php

define('LARAVEL_START', microtime(true));

// Autoload
require __DIR__ . '/backend/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/backend/bootstrap/app.php';

// Set public path to root
$app->usePublicPath(__DIR__);

// Run kernel
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

$response->send();

$kernel->terminate($request, $response);
```

### 2. Modify bootstrap/app.php
Update `backend/bootstrap/app.php` to set correct public path:

```php
$app->usePublicPath(__DIR__ . '/../public');
```

### 3. Upload to cPanel

**Option A: Using File Manager**
1. Zip the project (excluding node_modules, .git, tests)
2. Upload to cPanel File Manager
3. Extract to `public_html/backend/`
4. Move `public/` folder contents to `public_html/`
5. Place custom `index.php` in `public_html/`

**Option B: Using Git**
1. Upload `.git` folder to server
2. Run `git pull` on server
3. Run `composer install --no-dev --optimize-autoloader`
4. Run `npm install && npm run build` (if node available on server)

### 4. Configure .env
Create `backend/.env` on server:

```env
APP_NAME="PalabaPay"
APP_ENV=production
APP_KEY=base64:your-32-character-key
APP_DEBUG=false
APP_URL=https://palabapay.pro.et

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_cpanel_db_name
DB_USERNAME=your_cpanel_db_user
DB_PASSWORD=your_cpanel_db_password

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MAIL_MAILER=smtp
MAIL_HOST=mail.palabapay.pro.et
MAIL_PORT=587
MAIL_USERNAME=noreply@palabapay.pro.et
MAIL_PASSWORD=your_mail_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@palabapay.pro.et
MAIL_FROM_NAME="${APP_NAME}"
```

### 5. Set File Permissions
Run in cPanel Terminal or SSH:

```bash
cd ~/public_html/backend
chmod -R 755 storage
chmod -R 755 bootstrap/cache
chmod 644 .env
```

### 6. Run Migrations
```bash
cd ~/public_html/backend
php artisan migrate --force
```

### 7. Optimize for Production
```bash
cd ~/public_html/backend
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 8. Create .htaccess (if not present)
Create `public_html/.htaccess`:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

### 9. Protect Backend Folder
Create `backend/.htaccess` to prevent direct access:

```apache
Deny from all
```

## cPanel Requirements

### PHP Version
- PHP 8.1 or higher

### Required PHP Extensions
- OpenSSL
- PDO
- Mbstring
- Tokenizer
- XML
- Ctype
- JSON
- BCMath
- Fileinfo

### Database
- MySQL 5.7+ or MariaDB 10.3+

## Post-Deployment Checklist

- [ ] Verify APP_KEY is set in .env
- [ ] Database connection is working
- [ ] Migrations ran successfully
- [ ] Storage folder is writable
- [ ] HTTPS is enabled (SSL certificate)
- [ ] Email configuration is correct
- [ ] File uploads work (if applicable)
- [ ] Check Laravel logs: `backend/storage/logs/laravel.log`

## Troubleshooting

### 500 Internal Server Error
1. Check `backend/storage/logs/laravel.log`
2. Verify PHP version and extensions
3. Check .env file permissions
4. Ensure vendor/ folder exists (run `composer install`)

### 404 Not Found
1. Verify .htaccess is in public_html/
2. Check mod_rewrite is enabled
3. Ensure index.php points to correct backend path

### White Screen
1. Set `APP_DEBUG=true` in .env temporarily
2. Check error logs
3. Verify all PHP extensions are installed

### Assets Not Loading
1. Ensure `npm run build` was run before deployment
2. Check `public/build/` folder exists
3. Verify `APP_URL` in .env matches your domain

## Security Notes

1. **Never commit .env** to version control
2. **Keep APP_DEBUG=false** in production
3. **Use strong passwords** for database
4. **Enable HTTPS/SSL** for secure connections
5. **Regular updates**: Run `composer update` periodically
6. **Backup database** regularly
7. **Restrict file permissions** on sensitive files
