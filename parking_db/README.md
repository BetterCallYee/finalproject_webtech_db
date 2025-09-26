# Parking System MVP (PHP + MySQL)

**Features**
- User: register/login, lot/spot view, instant pricing (daily max), reservation hold/confirm, ticket, slip-upload payment, history
- Admin: dashboard KPIs, view rates and data (MVP).

**Requirements**
- PHP 8.1+ with PDO MySQL, Apache/Nginx
- MySQL 8+ (or MariaDB 10.5+)

**Setup (4 steps)**
1) Create DB and import schema + seed:
   - Create database `parking_db` (utf8mb4).
   - Import `db/schema.sql` then `db/seed.sql`.
2) Configure DB credentials in `inc/config.php`.
3) Ensure `public/uploads/` is writable (0775).
4) Point your web server docroot to `public/` (or copy files there).

**Login**
- Register a new account at `/register.php`.
- To promote someone to admin, run in MySQL:
  ```sql
  UPDATE user SET role='admin' WHERE email='your@email.com';
  ```

**Folder Structure**
```
/db
  schema.sql
  seed.sql
/inc
  config.php
  db.php
  auth.php
  util.php
/public
  _header.php, _footer.php
  index.php, login.php, register.php, logout.php
  lots.php, reserve.php, confirm.php, ticket.php, payments.php, history.php
  admin/index.php
  api/quote.php, api/spots.php, api/cancel.php
  assets/css/styles.css
  assets/js/app.js, assets/js/pricing.js
  uploads/
```

**Notes**
- This is an MVP to get you running quickly; for production, add full RBAC, refunds, receipt PDFs, robust auditing, and real payment gateway.
