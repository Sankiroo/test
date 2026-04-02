# CouponHub - Modern Coupon & Deals Website

A complete, production-ready coupon and deals website built with PHP 8.2+, MySQL/MariaDB, featuring a powerful admin panel, strong security measures, and excellent SEO optimization.

## 📋 Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Database Setup](#database-setup)
- [Admin Panel](#admin-panel)
- [Security Features](#security-features)
- [SEO Implementation](#seo-implementation)
- [File Structure](#file-structure)
- [API Documentation](#api-documentation)
- [Troubleshooting](#troubleshooting)
- [License](#license)

## ✨ Features

### Public Website
- ✅ Home page with featured, verified, popular, and expiring coupons
- ✅ Coupon listing with advanced filtering (category, store, popularity, etc.)
- ✅ Deal listing pages
- ✅ Store/brand pages with all their offers
- ✅ Category pages
- ✅ Advanced search functionality
- ✅ Single coupon detail page with code reveal
- ✅ Single deal detail page
- ✅ Blog/articles section for content marketing
- ✅ Static pages (About, Contact, FAQ, Privacy, Terms, Cookie Policy)
- ✅ Newsletter subscription
- ✅ User registration and authentication
- ✅ Password reset functionality
- ✅ User profile with saved/favorite coupons
- ✅ Coupon usage tracking and success rates
- ✅ Click tracking for analytics
- ✅ "Verified" and "Top offer" labels
- ✅ Related coupons and stores
- ✅ Responsive design (mobile, tablet, desktop)

### User Account System
- ✅ Secure registration with email verification
- ✅ Login/logout with remember me
- ✅ Forgot password / reset password
- ✅ Profile editing
- ✅ Saved coupons/favorites
- ✅ Newsletter preferences
- ✅ Strong password policy enforcement
- ✅ Secure session management

### Admin Panel
- ✅ Secure admin dashboard with statistics
- ✅ Full CRUD for coupons, deals, stores, categories
- ✅ Approve/reject user-submitted coupons
- ✅ Manage blog posts
- ✅ Manage static pages and SEO metadata
- ✅ User management (ban/unban, edit roles)
- ✅ Newsletter subscriber management
- ✅ Site settings management
- ✅ Featured content management
- ✅ Analytics and statistics
- ✅ Click and conversion tracking
- ✅ Activity logs and security events
- ✅ Data export functionality

## 🛠 Requirements

- **PHP**: 8.2 or higher
- **MySQL**: 5.7+ or **MariaDB**: 10.3+
- **Web Server**: Apache with mod_rewrite or Nginx
- **PHP Extensions**:
  - PDO
  - PDO_MySQL
  - mbstring
  - json
  - openssl
  - curl
  - fileinfo
  - gd or imagick (for image processing)

## 📦 Installation

### 1. Clone or Upload Files

```bash
# If using Git
git clone <repository-url> couponhub
cd couponhub

# Or upload files to your web hosting
```

### 2. Set Up Environment Configuration

```bash
# Copy the example environment file
cp .env.example .env

# Edit .env with your settings
nano .env
```

### 3. Configure Environment Variables

Edit the `.env` file with your database credentials and other settings:

```env
APP_NAME="CouponHub"
APP_URL="https://yourdomain.com"
APP_DEBUG=false
APP_TIMEZONE="UTC"

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=couponhub
DB_USERNAME=your_db_user
DB_PASSWORD=your_secure_password

MAIL_DRIVER=smtp
MAIL_HOST=smtp.yourmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls

RECAPTCHA_ENABLED=false
RECAPTCHA_SITE_KEY=your_site_key
RECAPTCHA_SECRET_KEY=your_secret_key
```

### 4. Set Directory Permissions

```bash
# Set proper permissions for storage directories
chmod -R 755 storage/
chmod -R 755 uploads/
chmod -R 777 storage/cache
chmod -R 777 storage/sessions
chmod -R 777 storage/logs

# Set permissions for public uploads
chmod -R 755 public/uploads
```

### 5. Import Database Schema

```bash
# Using MySQL command line
mysql -u your_db_user -p couponhub < database/schema.sql

# Or import via phpMyAdmin
# 1. Open phpMyAdmin
# 2. Select your database
# 3. Click "Import"
# 4. Choose database/schema.sql file
# 5. Click "Go"
```

### 6. Create Default Admin User

Run this SQL to create the default admin account:

```sql
INSERT INTO users (role_id, email, username, password_hash, is_active, email_verified_at, created_at) 
VALUES (
    1, 
    'admin@example.com', 
    'admin', 
    '$argon2id$v=19$m=65536,t=4,p=3$ZkxMQnJhNzRQaXNjRGtMTw$qMh8qVxK9rL5sN3pT7wY2zB4cD6eF8gH0iJ2kL4mN6oP', 
    1, 
    NOW(), 
    NOW()
);
```

**Default Admin Credentials:**
- Email: `admin@example.com`
- Username: `admin`
- Password: `Admin@123!`

**⚠️ IMPORTANT: Change these credentials immediately after first login!**

### 7. Configure Web Server

#### Apache (.htaccess already included)

Ensure mod_rewrite is enabled:

```bash
# Enable mod_rewrite
sudo a2enmod rewrite
sudo systemctl restart apache2
```

Make sure your Apache configuration allows .htaccess:

```apache
<Directory /var/www/html/couponhub/public>
    AllowOverride All
    Require all granted
</Directory>
```

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    
    root /var/www/html/couponhub/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }

    location ~* \.(jpg|jpeg|png|gif|ico|css|js)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### 8. Complete Installation

Visit your website URL to complete the installation.

## ⚙️ Configuration

### Site Settings (via Admin Panel)

After logging into the admin panel, navigate to Settings to configure:

- Site name and tagline
- Meta tags for SEO
- Logo and favicon
- Email settings
- reCAPTCHA keys
- Google Analytics ID
- Facebook Pixel ID
- Pagination settings
- And more...

### File Upload Configuration

Upload paths are configured in `src/Config/config.php`:

```php
'upload_paths' => [
    'coupons' => '/uploads/coupons/',
    'stores' => '/uploads/stores/',
    'categories' => '/uploads/categories/',
    'blog' => '/uploads/blog/',
    'users' => '/uploads/users/',
],
```

## 🔒 Security Features

CouponHub implements enterprise-level security measures:

### Authentication Security
- ✅ Password hashing with Argon2id (strongest algorithm)
- ✅ Secure password verification
- ✅ Session regeneration after login
- ✅ Login rate limiting (5 attempts max)
- ✅ Account lockout after failed attempts
- ✅ Strong password requirements enforcement
- ✅ CSRF protection on all forms
- ✅ Secure cookies (HttpOnly, Secure, SameSite)

### Input/Output Security
- ✅ SQL injection protection (prepared statements only)
- ✅ XSS prevention (output escaping)
- ✅ Input validation and sanitization
- ✅ File upload validation (type, size, MIME check)
- ✅ Secure filename generation

### Access Control
- ✅ Role-based access control (RBAC)
- ✅ Admin route protection
- ✅ Authorization checks on all admin actions
- ✅ Protection against IDOR vulnerabilities
- ✅ Prevention of mass assignment

### HTTP Security Headers
- ✅ Content-Security-Policy (CSP)
- ✅ X-Frame-Options (clickjacking protection)
- ✅ X-Content-Type-Options (MIME sniffing prevention)
- ✅ X-XSS-Protection
- ✅ Referrer-Policy
- ✅ Permissions-Policy
- ✅ Strict-Transport-Security (HSTS)

### Additional Security
- ✅ Audit logging for important actions
- ✅ IP-based rate limiting
- ✅ Brute-force protection
- ✅ Secure session handling
- ✅ No sensitive data exposure in errors
- ✅ Protected AJAX/API endpoints
- ✅ Open redirect prevention

## 🚀 SEO Implementation

CouponHub is built with SEO as a top priority:

### Technical SEO
- ✅ Clean, SEO-friendly URLs (/coupon/{slug}, /store/{slug})
- ✅ Server-side rendering (full HTML)
- ✅ Fast page load times
- ✅ Mobile-first responsive design
- ✅ XML sitemaps (main, coupons, stores, blog)
- ✅ Robots.txt configuration
- ✅ Canonical URLs
- ✅ Proper pagination handling (rel="next", rel="prev")
- ✅ HTTPS support ready

### On-Page SEO
- ✅ Unique title tags per page
- ✅ Meta descriptions (optimized length)
- ✅ Proper heading hierarchy (H1, H2, H3)
- ✅ Image alt text support
- ✅ Internal linking strategy
- ✅ Breadcrumb navigation
- ✅ Schema.org structured data:
  - Coupon schema
  - Product/Offer schema
  - Organization schema
  - BreadcrumbList schema
  - Article schema (blog posts)
  - WebSite schema

### Content SEO
- ✅ Blog system for content marketing
- ✅ Category and tag pages
- ✅ Store pages with descriptions
- ✅ Custom meta fields for all content
- ✅ Slug auto-generation
- ✅ Duplicate content prevention

### Social Media SEO
- ✅ Open Graph tags (Facebook, LinkedIn)
- ✅ Twitter Card tags
- ✅ Social sharing buttons ready

### Structured Data Example

Each coupon page includes JSON-LD structured data:

```html
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "DiscountOffer",
  "description": "Coupon description",
  "discountCode": "SAVE20",
  "availability": "https://schema.org/InStock",
  "offeredBy": {
    "@type": "Organization",
    "name": "Store Name"
  }
}
</script>
```

## 📁 File Structure

```
couponhub/
├── .env.example              # Environment configuration template
├── database/
│   └── schema.sql            # Database schema and seed data
├── public/
│   ├── index.php             # Application entry point
│   ├── .htaccess             # Apache rewrite rules
│   ├── assets/
│   │   ├── css/              # Stylesheets
│   │   ├── js/               # JavaScript files
│   │   └── images/           # Public images
│   └── uploads/              # User uploads
├── src/
│   ├── Config/
│   │   └── config.php        # Application configuration
│   ├── Core/
│   │   └── Database.php      # Database connection class
│   ├── Controllers/          # Request handlers
│   │   ├── Controller.php    # Base controller
│   │   ├── HomeController.php
│   │   ├── CouponController.php
│   │   ├── StoreController.php
│   │   ├── AuthController.php
│   │   └── ...
│   ├── Helpers/
│   │   ├── Security.php      # Security functions
│   │   └── functions.php     # Global helper functions
│   ├── Middleware/           # Request middleware
│   ├── Models/               # Database models
│   │   ├── Model.php         # Base model
│   │   ├── User.php
│   │   ├── Coupon.php
│   │   ├── Store.php
│   │   ├── Category.php
│   │   └── ...
│   └── Router.php            # URL router
├── storage/
│   ├── cache/                # Cached data
│   ├── logs/                 # Application logs
│   └── sessions/             # Session files
├── Views/
│   ├── layouts/              # Main layouts
│   ├── partials/             # Reusable components
│   ├── pages/                # Public pages
│   ├── admin/                # Admin views
│   └── errors/               # Error pages
├── routes/
│   ├── web.php               # Public routes
│   ├── admin.php             # Admin routes
│   └── api.php               # API routes
└── README.md                 # This file
```

## 🔌 API Documentation

### Endpoints

Base URL: `https://yourdomain.com/api/v1`

#### Coupons
- `GET /coupons` - List all active coupons
- `GET /coupons/{id}` - Get single coupon
- `GET /coupons/featured` - Get featured coupons
- `GET /coupons/verified` - Get verified coupons

#### Stores
- `GET /stores` - List all stores
- `GET /stores/{id}` - Get single store
- `GET /stores/{id}/coupons` - Get store's coupons

#### Categories
- `GET /categories` - List all categories
- `GET /categories/{id}` - Get single category

#### Search
- `GET /search?q=query` - Search coupons and stores
- `GET /suggestions?q=query` - Get search suggestions

#### Tracking
- `GET /track/click/{couponId}` - Track coupon click
- `POST /track/use` - Track coupon usage

### Response Format

```json
{
  "success": true,
  "message": "Success",
  "data": { ... }
}
```

Error response:

```json
{
  "error": "Error message"
}
```

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error**
- Verify database credentials in `.env`
- Ensure database exists
- Check database user permissions

**2. Permission Denied Errors**
```bash
chmod -R 755 storage/
chmod -R 755 uploads/
chown -R www-data:www-data storage/ uploads/
```

**3. Pages Not Loading (404)**
- Ensure mod_rewrite is enabled (Apache)
- Check .htaccess file exists
- Verify URL rewriting in Nginx config

**4. Session Issues**
- Check storage/sessions directory permissions
- Verify session configuration in config.php

**5. Images Not Uploading**
- Check uploads directory permissions
- Verify max upload size in php.ini
- Check allowed file types in config

### Debug Mode

Enable debug mode in `.env` for detailed error messages:

```env
APP_DEBUG=true
```

**⚠️ Never use debug mode in production!**

### Logs

Check application logs in `storage/logs/`:
- `error.log` - Error messages
- `activity.log` - User activities

## 📝 Admin Panel Quick Start

1. Visit `https://yourdomain.com/admin`
2. Login with default credentials:
   - Email: `admin@example.com`
   - Password: `Admin@123!`
3. **Immediately change your password!**
4. Configure site settings
5. Add categories, stores, and coupons
6. Customize homepage sections

## 🎯 Performance Optimization

### Recommended Optimizations

1. **Enable Caching**
   ```env
   CACHE_DRIVER=file
   ```

2. **Use CDN for Assets**
   - Configure CDN URL in settings
   - Serve static assets from CDN

3. **Database Indexing**
   - All tables have proper indexes
   - Add additional indexes based on query patterns

4. **Image Optimization**
   - Compress uploaded images
   - Use WebP format where supported
   - Implement lazy loading

5. **Enable Gzip Compression**
   ```apache
   # In .htaccess
   <IfModule mod_deflate.c>
       AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
   </IfModule>
   ```

## 📄 License

This project is proprietary software. All rights reserved.

## 🤝 Support

For support and questions:
- Documentation: See this README
- Issues: Check troubleshooting section
- Security: Report vulnerabilities responsibly

## 🔐 Security Best Practices for Deployment

1. **Change default admin credentials immediately**
2. **Use strong database passwords**
3. **Enable HTTPS/SSL**
4. **Set APP_DEBUG=false in production**
5. **Regular backups of database and files**
6. **Keep PHP and server software updated**
7. **Monitor logs regularly**
8. **Use a firewall (WAF)**
9. **Implement regular security audits**
10. **Use environment-specific configurations**

---

**Built with ❤️ using PHP 8.2+ and modern best practices**
