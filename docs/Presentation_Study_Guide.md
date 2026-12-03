# Rakeeza Physio & Rehab — Presentation Study Guide

> **Live Website:** `https://www.rakeeza.me/public/`  
> **Admin Panel:** `https://www.rakeeza.me/admin/auth/login`  
> **Course:** IAU CCSIT — CIS 209: Web-Based Systems

---

## 1. APIs (How the Frontend Talks to the Backend & AI)

An **API** (Application Programming Interface) is like a waiter in a restaurant: the browser (customer) sends a request, the server/API (kitchen) processes it or checks the database, and sends back a clean response (usually in **JSON** format).

### 1.1 Internal Rule-Based Chatbot API
- **What it does:** When a visitor opens the clinic chat widget and clicks a topic, the browser sends a background request (`fetch()`) without reloading the page. The server checks the `bot_nodes` table in MySQL and sends back the matching Arabic or English answer and helpful links.
- **How to explain to the Dr:** *"Our chatbot talks to a PHP API in the background using JavaScript `fetch()`, so the user gets instant answers without refreshing the page."*
- **Where in our project:**
  - Backend API: [`public/chat/api.php`](/cis209-web-based-systems/web-project/public/chat/api.php)
  - Frontend JS: [`assets/js/components/chatbot.js`](/cis209-web-based-systems/web-project/assets/js/components/chatbot.js)

### 1.2 Internal Smart AI Chat API
- **What it does:** This is the smart assistant for logged-in patients. Before answering, it checks three things:
  1. Is the user logged in?
  2. Is the request safe (CSRF token check)?
  3. Has the user exceeded their message limit (`chat_usage` table)?
  Then it saves the chat in `chat_logs` and asks the AI for a reply.
- **How to explain to the Dr:** *"For the AI chat, our PHP endpoint acts as a security gatekeeper—it checks login, security tokens, and rate limits before sending the question to the AI."*
- **Where in our project:**
  - Backend API: [`public/chat/smart_api.php`](/cis209-web-based-systems/web-project/public/chat/smart_api.php)
  - Frontend JS: [`assets/js/components/smart_chat.js`](/cis209-web-based-systems/web-project/assets/js/components/smart_chat.js)

### 1.3 External Gemini AI API
- **What it does:** Our server sends the patient's question over HTTPS to Google's Gemini AI and gets back a smart physiotherapy response. The secret API key is stored on the server outside the public web folder so users can never see it in the browser.
- **How to explain to the Dr:** *"We call Google Gemini from our PHP server—never directly from the browser—so our API key stays completely hidden and secure."*
- **Where in our project:**
  - Gemini service: [`includes/services/gemini.php`](/cis209-web-based-systems/web-project/includes/services/gemini.php)
  - Secrets loader: [`config/env.php`](/cis209-web-based-systems/web-project/config/env.php)

### 1.4 External QR Code API
- **What it does:** After a patient books an appointment, the confirmation page generates a QR code image pointing to `https://www.rakeeza.me/public/check-in?ref=...` using an external QR service (`api.qrserver.com`).
- **How to explain to the Dr:** *"When a booking succeeds, we generate a check-in QR code using the booking reference so the clinic reception can scan it quickly."*
- **Where in our project:**
  - Confirmation page: [`public/booking/booking_confirmation.php`](/cis209-web-based-systems/web-project/public/booking/booking_confirmation.php#L85)

---

## 2. ERD Diagram & Database Design

Our database has **22 tables** using MySQL `InnoDB`, designed so that data is organized cleanly without duplication.

### 2.1 Primary Keys (PK) on Every Table
- **What it means:** Every table has `id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`. A Primary Key gives every row a unique number so it can never be confused with another row.
- **How to explain to the Dr:** *"Every single table in our database has an auto-increment `id` Primary Key so we can uniquely identify and link any record."*
- **Where in our project:**
  - Full database schema: [`database/schema.sql`](/cis209-web-based-systems/web-project/database/schema.sql)

### 2.2 Foreign Keys (FK) & Table Relationships
- **What it means:** Tables connect to each other using Foreign Keys:
  - `products.category_id` links to `product_categories.id` (uses `ON DELETE RESTRICT` so you cannot accidentally delete a category that still has products).
  - `product_images.product_id` links to `products.id` (uses `ON DELETE CASCADE` so deleting a product also cleans up its extra gallery photos).
  - `orders.user_id` links to `users.id`, and `order_items.order_id` links to `orders.id`.
  - `users.role` stores `'patient'`, `'admin'`, `'receptionist'`, or `'therapist'`, keeping all accounts in one clean table with role-based permissions.
- **How to explain to the Dr:** *"Our ERD connects categories, products, product images, users, and orders using Foreign Keys to keep the data consistent and prevent broken links."*
- **Where in our project:**
  - Visual ERD diagram: [`docs/iid.pdf`](/cis209-web-based-systems/docs/iid.pdf)

### 2.3 Storing Images as File Names (Not Binary Data)
- **What it means:** When an admin uploads a product photo, we save the actual image file on the server disk and store only its **file name/path** (like `prod_123.jpg`) in the database (`products.primary_image` and `product_images.image_path`).
- **Why we do this:** Storing raw image files inside MySQL (as BLOBs) makes the database huge and slow. Storing just the text filename keeps the database fast and lightweight.
- **How to explain to the Dr:** *"We never store heavy image files inside MySQL. We save the image in our `assets/images/products/` folder and store only its file name in the database."*
- **Where in our project:**
  - `products` & `product_images` tables: [`database/schema.sql`](/cis209-web-based-systems/web-project/database/schema.sql#L153-L180)

---

## 3. Logical Flow (How Users & Admins Move Through the Site)

### 3.1 Customer Store & Contact Us Flow
1. **Store List:** The customer opens the store (`https://www.rakeeza.me/public/store/`), sees all active products with images and prices, and sees the cart icon in the header.
2. **Product Detail:** Clicking any product opens its detail page (`product_detail?id=...`), showing the price in SAR, stock-checked quantity selector, and help/chatbot support.
3. **Cart & Checkout:** Clicking **Add to Cart** saves the item in the user's PHP session (`$_SESSION['cart']`). Opening the cart/checkout lets the customer **modify** quantities, **delete** one item, **delete all** items, or **buy** (which saves the order with 15% VAT into `orders` and `order_items`).
4. **Contact Us:** Clicking **Contact Us** from the menu or footer opens the clinic branch map, branch locations (Saihat, Dammam, Al-Khobar), and inquiry form.
- **Where in our project:**
  - Store & Checkout pages: [`public/store/index.php`](/cis209-web-based-systems/web-project/public/store/index.php), [`public/store/product_detail.php`](/cis209-web-based-systems/web-project/public/store/product_detail.php), [`public/store/cart.php`](/cis209-web-based-systems/web-project/public/store/cart.php), [`public/store/checkout.php`](/cis209-web-based-systems/web-project/public/store/checkout.php)
  - Contact Us page: [`public/contact/index.php`](/cis209-web-based-systems/web-project/public/contact/index.php)

### 3.2 Admin Product Management Flow
1. **Admin Login:** The admin goes to `https://www.rakeeza.me/admin/auth/login` and signs in. The system checks that their `role` is `'admin'` (patients are blocked).
2. **Search Products:** On the Products page (`admin/products/`), the admin can search products by name or SKU (`?q=...`).
3. **Add Product:** Clicking Add opens the form to enter SKU, Arabic/English name, price, stock, category, and **upload a product image**.
4. **Modify Product:** Clicking Edit on any product lets the admin update its details or upload a new image.
5. **Delete Product:** Clicking Delete sends a protected `POST` request to safely remove the product.
6. **Logout:** Clicking Logout clears the admin session and returns to the login page.
- **Where in our project:**
  - Admin Auth: [`admin/auth/login.php`](/cis209-web-based-systems/web-project/admin/auth/login.php), [`admin/auth/logout.php`](/cis209-web-based-systems/web-project/admin/auth/logout.php)
  - Admin Products: [`admin/products/index.php`](/cis209-web-based-systems/web-project/admin/products/index.php)

---

## 4. Most Important Security Measures Used

### 4.1 SQL Injection Prevention (Prepared Statements)
- **Simple explanation:** Instead of gluing user input directly into SQL text, we use placeholders (`?`) with PHP **PDO prepared statements**. This makes it impossible for attackers to inject fake SQL commands through login forms or search bars.
- **Where in our project:**
  - Database connection: [`config/database.php`](/cis209-web-based-systems/web-project/config/database.php)

### 4.2 CSRF Protection (Anti-Fake-Form Tokens)
- **Simple explanation:** Every form and API request includes a secret, random **CSRF token** tied to the user's session. If an external malicious website tries to submit a fake "Delete Product" or "Checkout" request, the server rejects it because the token is missing.
- **Where in our project:**
  - CSRF helpers: [`includes/core/csrf.php`](/cis209-web-based-systems/web-project/includes/core/csrf.php)

### 4.3 XSS Prevention (Output Escaping)
- **Simple explanation:** Whenever we print user-entered text (like a name, search term, or inquiry) onto a web page, we wrap it in our `e()` helper function (`htmlspecialchars()`). This turns `<script>` tags into harmless text so hackers cannot run JavaScript in other users' browsers.
- **Where in our project:**
  - Escape helper `e()`: [`includes/core/helpers.php`](/cis209-web-based-systems/web-project/includes/core/helpers.php#L11)

### 4.4 Password Hashing & Brute-Force Protection
- **Simple explanation:** We never save plain-text passwords. Passwords are scrambled using PHP's `password_hash()` and verified with `password_verify()`. We also count failed logins in the `login_attempts` table to slow down password-guessing attacks.
- **Where in our project:**
  - Authentication logic: [`includes/core/auth.php`](/cis209-web-based-systems/web-project/includes/core/auth.php)

### 4.5 Safe Sessions & Security Headers
- **Simple explanation:** Login sessions use `HttpOnly` cookies (so JavaScript cannot steal them), regenerate the session ID on login, and automatically log out idle users after 30 minutes. We also send HTTP security headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and Content Security Policy).
- **Where in our project:**
  - Session setup: [`includes/core/session_init.php`](/cis209-web-based-systems/web-project/includes/core/session_init.php)
  - Security headers: [`includes/core/security_headers.php`](/cis209-web-based-systems/web-project/includes/core/security_headers.php)

### 4.6 Apache `.htaccess` Protection
- **Simple explanation:** `.htaccess` locks down internal folders (`config/`, `includes/`, `database/`, `logs/`, `secrets/`) and partial files (`_*.php`), hides directory listings, blocks `.sql`/`.env`/`.log` files, and rewrites URLs cleanly without `.php` extensions.
- **Where in our project:**
  - Root rules: [`web-project/.htaccess`](/cis209-web-based-systems/web-project/.htaccess)

---

## 5. Architecture: How Folders, Subfolders & Sub-Files Are Split and Called

Instead of putting everything into huge messy files, we organized `web-project` into clean layers:

### 5.1 Folder Structure Overview
- **`config/`** — Project settings, constants, environment secrets, and database connection.
- **`includes/`** — Shared backend code, security, header/footer layout, and reusable widgets (blocked from direct browser access).
- **`public/`** — All customer-facing pages, split by feature (`store/`, `auth/`, `booking/`, `contact/`, `doctors/`, `exercises/`, `profile/`, `chat/`).
- **`admin/`** — All staff/admin pages, split by feature (`products/`, `orders/`, `appointments/`, `therapists/`, `exercises/`, `inquiries/`, `cms/`, `auth/`).
- **`assets/`** — All CSS, JavaScript, and uploaded images, also split by purpose (`css/`, `js/`, `images/`).
- **`database/`** — SQL schema and seed data.

### 5.2 How `bootstrap.php` Loads Core Files Automatically
- **How it works:** At the top of every page, we write a single line: `require_once __DIR__ . '/../../includes/bootstrap.php';`.
- **Why it is great:** That single file automatically loads constants, error handling, security headers, helper functions, CSRF protection, session setup, language switching (`ar`/`en`), authentication, and the database connection—so we never forget a security check on any page.
- **Where in our project:**
  - Bootstrap file: [`includes/bootstrap.php`](/cis209-web-based-systems/web-project/includes/bootstrap.php)

### 5.3 How Sub-Files (`_*.php` Partials) Work and How We Call Them
- **What are `_*.php` files?** Any file starting with an underscore (like `_store_grid.php` or `_products_form.php`) is a **sub-file (partial)** that holds one small piece of UI—such as a search bar, a table, a form, or a page footer.
- **How we call them:** The main page (for example `index.php`) runs the database query first, then loads each sub-file using `require_once __DIR__ . '/_file.php'` or our `render_partial()` helper function.
- **Why we split them this way:**
  1. **Easy to read & fix:** Each file has one clear job instead of 1,000 lines of mixed PHP and HTML.
  2. **Teamwork on Git:** Three developers can work on the form, table, and scripts at the same time without Git merge conflicts.
  3. **Secure:** `.htaccess` blocks anyone from opening `_*.php` directly in the browser (`403 Forbidden`).
- **Where in our project:**
  - `render_partial()` helper: [`includes/core/helpers.php`](/cis209-web-based-systems/web-project/includes/core/helpers.php#L312)
  - Example split (Admin Products): [`admin/products/index.php`](/cis209-web-based-systems/web-project/admin/products/index.php) calling `_products_form.php`, `_products_table.php`, and `_products_scripts.php`.

---

## 6. Quick Answers for Common Dr Questions

1. **"Why did you store images as filenames instead of in the database?"**  
   *Answer:* Storing image files on disk and saving only the filename in `VARCHAR(255)` keeps the database small, fast, and easy to back up.
2. **"How do you prevent someone from opening your config or partial files directly?"**  
   *Answer:* Our `.htaccess` rules return `403 Forbidden` for `config/`, `includes/`, `database/`, `secrets/`, and any `_*.php` partial file.
3. **"How does the admin login stay separate from normal patients?"**  
   *Answer:* Both use the `users` table with a `role` column (`patient`, `admin`, `receptionist`, `therapist`), and the admin panel checks `role === 'admin'` on every protected page.
4. **"How do you protect against SQL Injection and XSS?"**  
   *Answer:* Every database query uses PDO prepared statements (`?` placeholders), and every dynamic value printed in HTML is escaped with `e()` (`htmlspecialchars`).
