# NganyaHub Kenya — Complete Deployment Guide

## Overview

NganyaHub Kenya is a full-stack PHP/MySQL web platform for Nairobi matatu (nganya) fans. It features live GPS tracking, community feed, events, news, admin dashboard analytics, and a subscription system ready for M-Pesa integration.

**Featured Nganyas:** B613 · Delirium · Dethrone

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.0+ (OOP, PDO) |
| Database | MySQL 8.0+ |
| Frontend | HTML5, CSS3, JavaScript (ES6+) |
| Maps | Leaflet.js + OpenStreetMap |
| AJAX | Fetch API |
| Security | bcrypt, CSRF tokens, PDO prepared statements, XSS protection |

---

## Requirements

- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache with `mod_rewrite` enabled
- PHP extensions: `pdo_mysql`, `gd`, `fileinfo`, `mbstring`, `openssl`
- Minimum 50MB upload limit recommended

---

## Installation Steps

### Step 1 — Upload Files

Upload all files to your web hosting `public_html` or domain root directory.

### Step 2 — Create Database

1. Login to cPanel → phpMyAdmin
2. Create a new database (e.g. `nganyahub_db`)
3. Create a database user with ALL PRIVILEGES
4. Import `database.sql` into the new database

### Step 3 — Configure the Application

Edit `/config/config.php` and update:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'nganyahub_db');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('BASE_URL', 'https://yourdomain.com');
define('SITE_NAME', 'NganyaHub Kenya');
```

### Step 4 — Set File Permissions

```bash
chmod 755 uploads/
chmod 755 uploads/avatars/
chmod 755 uploads/photos/
chmod 755 uploads/videos/
chmod 755 uploads/events/
chmod 755 uploads/news/
chmod 644 .htaccess
chmod 644 config/config.php
```

### Step 5 — Create Admin Account

After importing the database, the default admin credentials are:

| Field | Value |
|---|---|
| Email | admin@nganyahub.co.ke |
| Password | Admin@123 |

**Change the admin password immediately after first login!**

---

## Default Nganyas

The database comes pre-seeded with the three featured nganyas:

| Nganya | Slug | Route |
|---|---|---|
| B613 | b613 | Githurai 45 — CBD — Westlands |
| Delirium | delirium | Roysambu — CBD — Ngong Road |
| Dethrone | dethrone | Kahawa West — CBD — Lang'ata |

---

## Directory Structure

```
nganyahub/
├── admin/              Admin panel pages
├── api/                AJAX API endpoints
├── assets/
│   ├── css/style.css   Complete design system
│   ├── js/app.js       Frontend interactions
│   └── images/         Static images
├── auth/               Login, register, forgot password
├── config/             Database & app configuration
├── driver/             Driver dashboard
├── includes/           Shared PHP includes (header, footer, auth, security)
├── pages/              Public-facing pages
├── uploads/            User-uploaded media (auto-created)
├── database.sql        Complete MySQL schema
├── .htaccess           Apache configuration & security
└── index.php           Homepage
```

---

## Security Features

All security measures are active out of the box:

- **Password Hashing** — bcrypt with cost factor 12
- **SQL Injection Protection** — PDO prepared statements throughout
- **XSS Protection** — `htmlspecialchars()` on all output via `xss()` helper
- **CSRF Protection** — Token-based on all forms and AJAX requests
- **Secure Sessions** — HttpOnly, SameSite=Strict, Secure flag
- **Secure File Uploads** — MIME type validation, size limits, random filenames
- **Role-Based Access Control** — admin / driver / fan roles with middleware
- **Authentication Middleware** — `require_login()` and `require_role()` guards
- **Rate Limiting** — Built-in rate limiting on posts, comments, and login attempts
- **Security Headers** — X-Frame-Options, X-Content-Type-Options, XSS-Protection

---

## Admin Dashboard Analytics

The admin dashboard at `/admin/` displays:

| Metric | Description |
|---|---|
| Total Registered Users | All user accounts |
| Total Fans | Users with fan role |
| Total Drivers | Users with driver role |
| Users Online | Currently active users |
| Total Nganyas | All nganya entries |
| Total Posts | Community posts |
| Total Events | All events |
| Total Photos | Uploaded photos |
| Total Videos | Uploaded videos |
| Active Tracking Sessions | Live GPS sessions |

---

## Subscription System

The subscription system is **prepared but not enforced**.

- **Subscription Mode OFF** (default): Website is completely free
- **Subscription Mode ON**: Premium features enabled, M-Pesa integration ready

Toggle in Admin → Settings or Admin → Subscriptions.

### M-Pesa Integration (Future)

When ready to integrate M-Pesa Daraja API:

1. Register at [Safaricom Developer Portal](https://developer.safaricom.co.ke)
2. Get Consumer Key and Consumer Secret
3. Add to `config/config.php`:
   ```php
   define('MPESA_CONSUMER_KEY', 'your_key');
   define('MPESA_CONSUMER_SECRET', 'your_secret');
   define('MPESA_SHORTCODE', '174379');
   define('MPESA_PASSKEY', 'your_passkey');
   define('MPESA_CALLBACK_URL', 'https://yourdomain.com/api/mpesa-callback.php');
   ```
4. Enable Subscription Mode in admin settings

---

## Live Tracking

Drivers with tracking permission can start/stop GPS tracking from their dashboard at `/driver/dashboard.php`. The tracking uses the browser Geolocation API and sends position updates every 5 seconds via AJAX to `/api/tracking.php`.

Fans can view live tracking on:
- Individual nganya pages → Live Tracking tab
- Global tracking map at `/pages/tracking.php`

---

## User Roles

| Role | Capabilities |
|---|---|
| **Fan** | Browse, post, comment, like, follow, RSVP events |
| **Driver** | All fan features + post news, create events, live tracking (if approved) |
| **Admin** | Full access including user management, content moderation, settings |

---

## Support

For technical support, contact the development team or refer to the inline code documentation.

---

*NganyaHub Kenya — Built with ❤️ for the Nairobi matatu culture*
