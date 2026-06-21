# VPS Deployment Guide - Redis & Production Optimization

## Quick Start for VPS (Ubuntu/Debian)

### 1. Install Redis

```bash
# Update packages
sudo apt update && sudo apt upgrade -y

# Install Redis
sudo apt install redis-server -y

# Start and enable Redis
sudo systemctl start redis-server
sudo systemctl enable redis-server

# Verify Redis is running
redis-cli ping
# Should return: PONG
```

### 2. Secure Redis (Production)

```bash
sudo nano /etc/redis/redis.conf
```

Update these lines:
```conf
# Bind to localhost only (security)
bind 127.0.0.1 ::1

# Enable password (optional but recommended)
requirepass your_secure_password_here

# Memory limit (adjust based on VPS RAM - leave 25% for system)
maxmemory 256mb
maxmemory-policy allkeys-lru

# Disable dangerous commands
rename-command FLUSHDB ""
rename-command FLUSHALL ""
```

Restart Redis:
```bash
sudo systemctl restart redis-server
```

### 3. Configure Laravel for Redis

Edit `.env` on your VPS:

```env
# Database (use MySQL/PostgreSQL for production, not SQLite)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=waterpay
DB_USERNAME=waterpay_user
DB_PASSWORD=your_secure_db_password

# Cache - CRITICAL for 10,000+ users
CACHE_STORE=redis
CACHE_PREFIX=waterpay_cache_

# Session (use Redis for better performance)
SESSION_DRIVER=redis
SESSION_LIFETIME=120

# Queue (Redis for async processing)
QUEUE_CONNECTION=redis

# Redis Configuration
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=your_secure_password_here  # if you set one
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1
REDIS_QUEUE_DB=2
REDIS_SESSION_DB=3
```

### 4. Install PHP Redis Extension

```bash
# Check if phpredis is installed
php -m | grep redis

# If not installed:
sudo apt install php-redis -y

# Or for specific PHP version:
sudo apt install php8.2-redis -y

# Restart PHP-FPM
sudo systemctl restart php8.2-fpm
```

### 5. Laravel Production Optimization

```bash
cd /var/www/waterpay

# Install dependencies (no dev packages)
composer install --optimize-autoloader --no-dev

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Warm up cache
php artisan cache:warmup --all

# Set permissions
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### 6. Nginx Configuration (with caching headers)

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/waterpay/public;
    index index.php;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Gzip compression
    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        
        # Performance tuning
        fastcgi_cache_valid 200 60s;
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7. Monitoring & Health Checks

Add to crontab:
```bash
# Edit crontab
sudo crontab -e

# Add these lines:
* * * * * cd /var/www/waterpay && php artisan schedule:run >> /dev/null 2>&1
*/5 * * * * redis-cli ping || sudo systemctl restart redis-server
```

### 8. Redis Monitoring Commands

```bash
# Check Redis stats
redis-cli info stats

# Check memory usage
redis-cli info memory

# Monitor cache keys
redis-cli monitor

# List all keys (with your prefix)
redis-cli KEYS "waterpay_cache_*"

# Get key count
dbsize

# Check cache hit rate
redis-cli info stats | grep keyspace
```

### 9. Backup Strategy

```bash
# Create backup script
sudo nano /usr/local/bin/backup-waterpay.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/waterpay"

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u root -p'password' waterpay > $BACKUP_DIR/db_$DATE.sql

# Backup Redis
redis-cli BGSAVE
cp /var/lib/redis/dump.rdb $BACKUP_DIR/redis_$DATE.rdb

# Keep only last 7 days
find $BACKUP_DIR -type f -mtime +7 -delete
```

```bash
sudo chmod +x /usr/local/bin/backup-waterpay.sh

# Add to crontab (daily at 2 AM)
0 2 * * * /usr/local/bin/backup-waterpay.sh
```

## Performance Tuning for 10,000+ Users

### PHP-FPM Pool Settings

Edit `/etc/php/8.2/fpm/pool.d/www.conf`:

```ini
; Dynamic process management
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500

; Memory limit
php_admin_value[memory_limit] = 256M
```

### MySQL Tuning

Add to `/etc/mysql/mysql.conf.d/mysqld.cnf`:

```ini
[mysqld]
# Buffer pool (50-75% of RAM)
innodb_buffer_pool_size = 512M

# Query cache
query_cache_type = 1
query_cache_size = 64M
query_cache_limit = 2M

# Connection limits
max_connections = 200
wait_timeout = 600
interactive_timeout = 600

# Logging
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow.log
long_query_time = 2
```

## Troubleshooting

### Redis Connection Issues

```bash
# Check if Redis is running
sudo systemctl status redis-server

# Check Redis logs
sudo tail -f /var/log/redis/redis-server.log

# Test connection
redis-cli -h 127.0.0.1 -p 6379 ping

# With password
redis-cli -h 127.0.0.1 -p 6379 -a yourpassword ping
```

### Clear All Cache (Emergency)

```bash
# Clear Laravel cache
php artisan cache:clear

# Clear Redis (if you didn't disable FLUSHALL)
redis-cli FLUSHDB

# Or restart Redis (safer)
sudo systemctl restart redis-server
```

### Monitor Real-time Traffic

```bash
# Monitor Redis commands
redis-cli monitor

# Check Laravel logs
tail -f storage/logs/laravel.log

# Check Nginx access logs
sudo tail -f /var/log/nginx/access.log
```

## Security Checklist

- [ ] Redis bound to localhost only
- [ ] Redis password set (if exposed)
- [ ] Database password strong
- [ ] Laravel APP_KEY unique
- [ ] File permissions correct (755 dirs, 644 files)
- [ ] HTTPS enabled (Let's Encrypt)
- [ ] Firewall configured (ufw/iptables)
- [ ] Fail2ban installed
- [ ] Regular backups configured
