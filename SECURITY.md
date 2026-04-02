# CouponHub - Security Documentation

## Overview

This document details the comprehensive security measures implemented in CouponHub.

## Authentication Security

### Password Hashing
- Algorithm: Argon2id (PHP's strongest password hashing algorithm)
- Parameters:
  - Memory cost: 65536 KB
  - Time cost: 4 iterations
  - Threads: 3
- Automatic rehashing when parameters are updated

### Session Security
- Secure session cookies with HttpOnly flag
- Secure flag enabled for HTTPS connections
- SameSite=Lax to prevent CSRF
- Session regeneration after login
- Session timeout: 2 hours
- Strict session mode enabled

### Login Protection
- Maximum 5 failed login attempts
- 15-minute account lockout after max attempts
- IP-based rate limiting
- Login attempt logging
- Brute-force detection

## Input/Output Security

### SQL Injection Prevention
- All queries use PDO prepared statements
- No raw SQL concatenation with user input
- Parameter binding for all dynamic values
- Emulated prepares disabled

### XSS Prevention
- Output escaping with `htmlspecialchars()` using ENT_QUOTES | ENT_HTML5
- Custom `e()` helper function for consistent escaping
- Content-Type headers set correctly
- CSP headers implemented

### Input Validation
- Type checking for all inputs
- Email validation with filter_var()
- URL validation
- File upload validation:
  - MIME type checking
  - Extension validation
  - Size limits (5MB default)
  - Secure filename generation

## Access Control

### Role-Based Access Control (RBAC)
- Three default roles: admin, editor, user
- Permission-based access control
- Admin routes protected by middleware
- Authorization checks on all sensitive operations

### IDOR Prevention
- User-specific data access validation
- Ownership verification before modifications
- Numeric IDs validated and sanitized

### Mass Assignment Prevention
- Fillable property whitelist on models
- Explicit field assignment
- No direct array to model binding

## HTTP Security Headers

```
Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:;
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=()
Strict-Transport-Security: max-age=31536000; includeSubDomains (HTTPS only)
```

## File Upload Security

### Validation Steps
1. Check UPLOAD_ERR_OK
2. Validate file size against maximum
3. Check file extension against whitelist
4. Verify MIME type with finfo
5. Generate secure random filename
6. Store outside web root when possible

### Allowed File Types
- Images: jpg, jpeg, png, gif, webp
- Maximum size: 5MB (configurable)

## CSRF Protection

- Token generated per session
- Token expires after 2 hours
- Required on all state-changing forms
- Verified on POST, PUT, DELETE requests
- Token regeneration on expiration

## Audit Logging

All important actions are logged:
- User authentication events
- Content modifications
- Admin actions
- Security events
- Failed access attempts

Log entries include:
- User ID
- Action type
- Entity affected
- IP address
- User agent
- Timestamp
- Severity level

## API Security

- Rate limiting (60 requests/minute)
- CORS configuration
- API key authentication (for future implementation)
- Input validation on all endpoints
- Output encoding

## Database Security

- Least privilege database user
- No root/admin database access
- Encrypted connections (when available)
- Regular backups
- No sensitive data in error messages

## Error Handling

- Generic error messages in production
- Detailed errors only in debug mode
- Error logging to secure location
- No stack traces exposed to users
- Custom error pages

## Security Best Practices Implemented

1. ✅ Principle of least privilege
2. ✅ Defense in depth
3. ✅ Secure defaults
4. ✅ Fail securely
5. ✅ Complete mediation
6. ✅ Open design
7. ✅ Psychological acceptability

## Recommended Server Configuration

### PHP Settings
```ini
expose_php = Off
display_errors = Off
log_errors = On
error_log = /path/to/secure/error.log
allow_url_fopen = Off
allow_url_include = Off
disable_functions = exec,passthru,shell_exec,system,proc_open,popen,curl_exec,curl_multi_exec,parse_ini_file,show_source
```

### Apache/Nginx
- Disable directory listing
- Remove server signature
- Enable mod_security
- Configure fail2ban
- SSL/TLS with strong ciphers

## Monitoring Recommendations

1. Monitor error logs
2. Track failed login attempts
3. Alert on suspicious patterns
4. Regular security audits
5. Keep dependencies updated
6. Monitor file changes

## Incident Response

If a security issue is detected:

1. Document the incident
2. Contain the issue
3. Eradicate the threat
4. Recover systems
5. Review and improve

## Security Updates

- Regular dependency updates
- Monitor CVE databases
- Subscribe to PHP security announcements
- Test updates in staging first

## Contact

Report security vulnerabilities responsibly to: security@example.com

---

Last Updated: 2024
Version: 1.0
