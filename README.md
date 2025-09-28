# KIT214 Assignment – Secure FIFA Esports 2025 Web Application

## Virtual Machine Configuration
- **Operating System**: Ubuntu 20.04.6 LTS (Focal Fossa)
- **PHP Version**: 7.4.3 (CLI) with Zend OPcache v7.4.3-4ubuntu2.29
- **Web Server**: Apache2 
- **Additional Apache Config:**
  - Enabled `rewrite` module.
  - Added `.htaccess` to restrict access to sensitive files:
    - `vendor/`
    - `composer.json`
    - `composer.lock`
    - `logger.php`
- **Secure Config Storage:**
  - Database credentials and global constants stored in `/var/secure/config.php`.
  - Permissions: `640` with owner `root` and group `www-data`.

---

## Features Implemented
-  **User Authentication**
  - Registration with salted + peppered password hashing (`password_hash`, HMAC).
  - Login with secure session handling and session regeneration.
  - Logout with session destruction.
-  **User Roles**
  - Default user role implemented for access control.
-  **Two-Factor Authentication (2FA)**
  - TOTP-based (Google/Microsoft Authenticator compatible).
  - Recovery codes generated and downloadable as `.txt`.
  - Mandatory 2FA verification for API Demo access.
-  **Access Logs**
  - All access attempts logged (success + denied).
  - Multiple views: Table, List, JSON, XML.
-  **API Demo Integration**
  - SportsDB API used to fetch team information and badges.
  - Display team details (stadium, country, year, description).
-  **Styling**
  - Consistent UI with `styles.css`.
  - Popups for errors, success, and warnings with auto-redirects.

---

## Third-Party Plugins, Libraries, and Dependencies
- **[OTPHP](https://github.com/Spomky-Labs/otphp)** – PHP library for TOTP/HOTP (2FA support).
- **[Composer](https://getcomposer.org/)** – Dependency manager for installing OTPHP.
- **[SportsDB API](https://www.thesportsdb.com/)** – Public football data API for demo feature.
- **[QRServer API](https://goqr.me/api/)** – For generating QR codes during 2FA setup.
- **PHP Extensions Used:**
  - `mysqli` – Database interaction.
  - `openssl` – Secure random generation for recovery codes.
  - `json` – Encoding and decoding API responses.

---
## logo
![logo](images/logo.jpg)
(https://imageio.forbes.com/specials-images/imageserve/643fd3e30a6cda5bb6213aab/0x0.jpg)

## Two-Factor Authentication Screenshot


When enabling 2FA, the QR code can be scanned with Google Authenticator or Microsoft Authenticator.  
Here is a screenshot of the entry as it appears in my Authenticator app:

![Authenticator Entry](images/authenticator_app_home.jpg)

--- 

## References
- [Markdown Guide](https://www.markdownguide.org/basic-syntax/) – Markdown syntax.
- [PHP Manual](https://www.php.net/manual/en/) – For password hashing, sessions, and PDO/MySQLi.
- [SportsDB API](https://www.thesportsdb.com/) – Used for team data in API demo.
- [OTPHP Library Docs](https://github.com/Spomky-Labs/otphp) – 2FA implementation.
- [QRServer API Docs](https://goqr.me/api/) – QR code generation for TOTP.
- **Tutorials & Guides:**
  - UTAS KIT214 Lab Tutorials on Apache/PHP/MySQL setup.
  - YouTube tutorial: *PHP Two-Factor Authentication with OTPHP*. (https://youtu.be/RERhlLu6auc?si=mXF_sLJLHgdP7Q9D)
  - Blog article: *Securing PHP apps with session hardening*. (https://www.vaadata.com/blog/php-security-best-practices-vulnerabilities-and-attacks/)

- **Knowledge Personally Implemented:**
  - Database schema design for `users` and `access_logs`.
  - Secure password storage with **salt + pepper + password_hash**.
  - Access log Page with MVC approach (table, list, JSON, XML views).
  - `.htaccess` rules to secure sensitive files.
  - Integration of API demo logic with SportsDB API.
  - Form Validation (validation.js)

---

## Testing Environment
- **Devices Used:**
  - Laptop running Windows 11 (Chrome and Firefox browsers).
  - Smartphone (iPhone) with **Microsoft Authenticator** app for 2FA testing.
- **Simulator / Environment:**
  - Azure VM (Ubuntu 22.04 LTS).
  - Tested using browser DevTools (mobile viewport simulation).
  - Verified HTTPS (self-signed certificate on Apache VM).
- **Test Scenarios:**
  - Login without 2FA enabled → allowed but prompted to enable later.
  - Login with 2FA enabled → required TOTP code.
  - Invalid code entry → error popup and retry.
  - Recovery codes tested successfully.
  - Attempt to access **API Demo** without 2FA → blocked with 403 + redirect to 2FA page.
  - Attempt to access protected files in `vendor/` or `config.php` → correctly denied via `.htaccess`.

---

## Use of Generative AI
This assignment was completed with **partial assistance from Generative AI (ChatGPT)**.  
- AI was used to:
  - Suggest **popup UI code** for login/2FA feedback.
  - Session security: regeneration, `httponly`, `secure`, strict mode.
  - Refactor authentication middleware (`auth_check.php`) for clarity.
  - Fixing logic errors while setting up 2FA.
  - Assist me in styling in places where i was clueless.
  - Setting up the logger.

### GitHub Copilot
- GitHub Copilot was **not used** in this assignment.  

## Notes
- All sensitive credentials are stored outside the web root (`/var/secure/config.php`).
- API demo page is **only accessible** when 2FA is enabled and verified.
- Recovery codes are one-time use and are refreshed when regenerated.

---
