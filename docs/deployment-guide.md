# Woven TLS — Deployment Guide (VPS & Factory LAN Server)

## 1. Server Requirements
- **OS:** Ubuntu 24.04 LTS (recommended)
- **PHP:** 8.4+ (extensions: `bcmath`, `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `pcntl`, `posix`, `redis`, `zip`)
- **Database:** MySQL 8.0+
- **Cache & Queues:** Redis 7+
- **Web Server:** Nginx + PHP-FPM 8.4
- **Process Manager:** Supervisor (Laravel Horizon + Laravel Reverb + Scheduler)
- **Node.js:** 22+ (for building Vite assets)

> **Sizing for 3,000 Workstations:** 8 vCPU, 16 GB RAM, NVMe SSD, MySQL `innodb_buffer_pool_size=6G`, Redis `maxmemory=2gb`.

---

## 2. Initial Setup
```bash
git clone <your-repo-url> /var/www/woven-tls
cd /var/www/woven-tls

cp .env.example .env
# Edit .env: set DB_*, REDIS_*, REVERB_*, APP_URL, AI_*, SMS_*

composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder --force
# Optional realistic demo factory (4 lines x 30 operators x 30 days):
# php artisan db:seed --class=DemoFactorySeeder --force

php artisan storage:link
php artisan optimize
php artisan filament:optimize
```

---

## 3. Nginx Configuration (HTTP + WebSockets for Reverb)
```nginx
server {
    listen 80;
    server_name tls.factory.local; # Or public domain with Certbot SSL
    root /var/www/woven-tls/public;
    index index.php;
    client_max_body_size 15M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Laravel Reverb WebSocket Proxy
    location /app {
        proxy_http_version 1.1;
        proxy_set_header Host $http_host;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_pass http://127.0.0.1:8080;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

> **Factory LAN Camera QR Scanner Note:** Mobile browsers require **HTTPS** (or `localhost`) for live camera QR scanning. On a factory LAN, issue a local TLS certificate (e.g., `mkcert` or internal CA) for `https://tls.factory.local` and trust the CA on QC tablets. USB/Bluetooth QR wedge scanners work over HTTP as well.

---

## 4. Supervisor Configuration (`/etc/supervisor/conf.d/woven-tls.conf`)
```ini
[program:woven-tls-horizon]
process_name=%(program_name)s
command=php /var/www/woven-tls/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/woven-tls/storage/logs/horizon.log
stopwaitsecs=3600

[program:woven-tls-reverb]
process_name=%(program_name)s
command=php /var/www/woven-tls/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/woven-tls/storage/logs/reverb.log
```

Apply and start:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start all
```

---

## 5. Cron Scheduler (Alerts, Hardware Heartbeats, Summaries, AI, Backups)
Add to `www-data` crontab (`sudo crontab -u www-data -e`):
```cron
* * * * * cd /var/www/woven-tls && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks run automatically in `Asia/Dhaka` timezone:
- Every minute: overdue Red alert L1/L2 escalation & ESP32 hardware offline detection
- Every 15 minutes: daily summary table rollups
- Daily 18:30: AI daily line summaries & Red-risk scoring (skipped gracefully if AI disabled or budget reached)
- Daily 01:00 / 01:30: automated database & file backups (`spatie/laravel-backup`)

---

## 6. Demo Login Credentials (after `DemoFactorySeeder`)
All seeded accounts use password: `password`
- **Super Admin:** `superadmin@woventls.local`
- **Factory Admin:** `admin@woventls.local`
- **Quality Manager:** `qm@woventls.local`
- **Production Manager:** `pm@woventls.local`
- **Line Chief:** `chief@woventls.local`
- **Supervisor:** `supervisor@woventls.local`
- **Inline QC (PWA):** `inlineqc@woventls.local`
- **End-line QC:** `endlineqc@woventls.local`
- **Maintenance:** `maintenance@woventls.local`
- **TV Board Viewer:** `tv@woventls.local`
