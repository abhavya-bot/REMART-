# Re-Mart — Second-Hand Online Mart
## Complete Web Application

Built from the SRS/SDS document. Stack: **HTML · CSS · JavaScript · PHP · MySQL (SQL)**

---

## 📁 Project File Structure

```
remart/
├── index.php              ← Homepage + product browsing + search/filter
├── register.php           ← User registration
├── login.php              ← User login
├── logout.php             ← Session destroy
├── product.php            ← Product detail + messaging
├── create_listing.php     ← Seller: add new listing
├── dashboard.php          ← User: my listings, purchases, profile
├── checkout.php           ← Payment / buy now
├── admin.php              ← Admin panel (users, listings, transactions)
│
├── config/
│   └── db.php             ← Database config + helper functions
│
├── includes/
│   └── functions.php      ← All server-side business logic (PHP)
│
├── assets/
│   ├── css/
│   │   └── style.css      ← Complete stylesheet
│   └── js/
│       └── main.js        ← All JavaScript (validation, AJAX, UI)
│
├── api/
│   ├── search_suggestions.php  ← Live search AJAX endpoint
│   ├── cart.php                ← Cart AJAX endpoint
│   └── send_message.php        ← Messaging AJAX endpoint
│
├── database.sql           ← Complete MySQL database schema
│
└── uploads/               ← Auto-created at runtime
    ├── products/          ← Product images
    └── profiles/          ← Profile pictures
```

---

## 🚀 HOW TO RUN THE SERVER (Step-by-Step)

### Method 1: XAMPP (Recommended for Windows/Mac)

#### Step 1 — Install XAMPP
Download from: https://www.apachefriends.org/download.html
Install with default settings (Apache + MySQL selected).

#### Step 2 — Copy project files
Copy the entire `remart/` folder to:
- **Windows:** `C:\xampp\htdocs\remart\`
- **Mac:**     `/Applications/XAMPP/htdocs/remart/`

#### Step 3 — Start services
Open XAMPP Control Panel and click **Start** next to:
- **Apache** (web server)
- **MySQL** (database)

#### Step 4 — Create the database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** on the left sidebar
3. Type database name: `remart_db` → Click **Create**
4. Click the **Import** tab
5. Click **Choose File** → select `remart/database.sql`
6. Click **Go** at the bottom

#### Step 5 — Configure database credentials
Open `config/db.php` and verify:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // Default XAMPP username
define('DB_PASS', '');       // Default XAMPP password (empty)
define('DB_NAME', 'remart_db');
```

#### Step 6 — Create upload folders
Create these folders inside your project:
```
remart/uploads/products/
remart/uploads/profiles/
```
On Windows, right-click → New Folder.

#### Step 7 — Open the website
Go to: **http://localhost/remart/index.php**

---

### Method 2: WAMP (Windows only)
1. Download WAMP from: https://www.wampserver.com
2. Install and start WAMP (tray icon turns green)
3. Copy `remart/` to `C:\wamp64\www\remart\`
4. Follow Steps 4–7 above (phpMyAdmin at `http://localhost/phpmyadmin`)

---

### Method 3: Laravel Herd or Valet (Mac)
```bash
# Install Herd: https://herd.laravel.com
# Place project in ~/Herd/remart/
# Then run:
herd open remart
```

---

### Method 4: PHP Built-in Server (no Apache needed)
Requires PHP 8.0+ installed on your system.
```bash
# Navigate to project folder
cd /path/to/remart

# Start PHP dev server
php -S localhost:8000

# Open in browser: http://localhost:8000
```
> ⚠️ Note: You still need MySQL running separately.
> Install MySQL separately or use XAMPP just for MySQL.

---

### Method 5: Docker (Advanced)
```bash
# Create docker-compose.yml in parent folder:
docker-compose up -d
# (Requires docker-compose.yml configuration)
```

---

## 🗄️ DATABASE SETUP (Manual SQL)

If you prefer the MySQL command line:
```bash
mysql -u root -p
```
```sql
CREATE DATABASE remart_db;
USE remart_db;
SOURCE /path/to/remart/database.sql;
```

---

## 👤 DEFAULT ACCOUNTS

| Role  | Email               | Password    |
|-------|---------------------|-------------|
| Admin | admin@remart.com    | *(set your own — update the hash in database.sql)* |

To set admin password, run in phpMyAdmin SQL tab:
```sql
UPDATE users
SET password_hash = '$2y$10$YOUR_BCRYPT_HASH_HERE'
WHERE email = 'admin@remart.com';
```

Generate a bcrypt hash using PHP:
```php
echo password_hash('YourPassword1', PASSWORD_BCRYPT);
```

---

## ⚙️ PHP REQUIREMENTS

| Requirement | Minimum Version |
|-------------|-----------------|
| PHP         | 8.0+            |
| MySQL       | 5.7+ / MariaDB 10.3+ |
| Extensions  | PDO, pdo_mysql, mbstring, fileinfo, gd |

XAMPP includes all of these by default.

---

## 🔑 KEY FEATURES IMPLEMENTED

| Feature | File |
|---------|------|
| User Registration + Validation | `register.php` + `functions.php` |
| Login with lockout (5 attempts) | `login.php` + `functions.php` |
| Product Listing (create/remove) | `create_listing.php` + `dashboard.php` |
| Search + Filter + Sort | `index.php` + `functions.php` |
| Buyer–Seller Messaging | `product.php` + `api/send_message.php` |
| Checkout + Payment | `checkout.php` + `functions.php` |
| Admin Panel | `admin.php` |
| Cart (AJAX) | `api/cart.php` + `main.js` |
| Audit Logs | `audit_logs` table (auto-logged) |
| Notifications | `notifications` table |
| Live Search Suggestions | `api/search_suggestions.php` + `main.js` |
| Client-side Validation | `main.js` |
| Image Upload + Preview | `main.js` + PHP |
| Responsive Design | `style.css` |

---

## 🔧 TROUBLESHOOTING

**"Database connection failed"**
→ Check `config/db.php` credentials match your MySQL setup.
→ Make sure MySQL is running in XAMPP.

**"Page not found" (404)**
→ Confirm files are in the correct htdocs folder.
→ Make sure Apache is running.

**Images not uploading**
→ Create `uploads/products/` and `uploads/profiles/` folders.
→ On Linux/Mac, ensure folder permissions: `chmod 755 uploads/`

**Admin login not working**
→ Update the admin password hash as described above.

---

## 📞 TECH STACK SUMMARY

- **HTML** — Page structure and forms (`*.php` files contain HTML)
- **CSS** — `assets/css/style.css` — Complete responsive design system
- **JavaScript** — `assets/js/main.js` — Validation, AJAX, UI interactions
- **PHP** — `includes/functions.php`, `config/db.php`, all `*.php` pages — Server logic
- **SQL (MySQL)** — `database.sql` — Full relational schema with 8 tables
