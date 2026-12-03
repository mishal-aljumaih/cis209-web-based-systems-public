# Milestone 2 Full Explanation

This document provides a comprehensive explanation of how the Rakeeza Physio & Rehab Web System fulfills all the requirements specified for Milestone 2.

## 1. Database Architecture (1 Mark)

The backend database is designed in 3rd Normal Form (3NF) using MySQL/MariaDB.
- **Table Product**: The `products` table stores e-commerce items. Key fields include `sku`, `name_ar`, `name_en`, `price_sar`, `stock_quantity`, and `primary_image`. The primary key is the `id` field.
- **Table Admin**: Admin users are managed within the unified `users` table. An `id` is the primary key. Important fields include `username`, `email`, `password_hash`, and a `role` ENUM that distinguishes `'admin'` from other users like `'patient'`.
- **Image as File Name**: Instead of storing heavy binary blobs (BLOB) inside the database, image files are uploaded to the server's file system (e.g., `public/assets/images/products/`). The database tables (`products.primary_image`, `therapists.profile_photo`) only store the string filename (e.g., `item_123.jpg`). This ensures faster queries and easier CDN integration.

## 2. Interface Functionality (3.5 Marks)

- **List Products with Images & Cart Image**: The `web-project/public/store/index.php` queries the `products` table and loops through the results, rendering product cards containing the `primary_image`. A global header includes a cart icon that visually indicates cart availability.
- **Product Detail**: Clicking a product redirects to `product_detail.php?id=X`. This page fetches specific product details (price, description) and features an input for quantity selection. It also includes an interactive Help/FAQ section (`<section id="product-help">`).
- **Cart Operations (Delete, Modify, Delete All, Buy)**: The cart logic (`web-project/public/store/cart.php`) relies on PHP's `$_SESSION['cart']`. Users can adjust the quantity (modify), remove single items (delete), empty the cart (delete all via `unset($_SESSION['cart'])`), and click "Buy" to transition to the checkout process.
- **Admin Log in / Log out**: Located at `admin/login.php` and `admin/logout.php`. Uses secure `password_verify()` against the `users` table and checks if the `role` is `'admin'`.
- **Admin Product Management (Add, Modify, Delete)**: Governed by `admin/products.php` and `admin/product_add.php`.
  - **Add/Modify**: Admins fill out a comprehensive HTML form. The PHP backend processes `$_FILES['primary_image']`, moves the file using `move_uploaded_file()`, and executes an `INSERT` or `UPDATE` query.
  - **Delete**: Executes a `DELETE FROM products WHERE id = ?` command to wipe the record out.
  - **Admin Search**: A GET parameter (`?q=keyword`) triggers a `LIKE` SQL query to filter the product catalog dynamically within the admin dashboard.
- **Contact Us Map + Location**: Found in `public/contact/index.php`. It features a form that inserts inquiries into the `contact_inquiries` table and provides embedded geographical location instructions for users to find the clinics.

## 3. Logical Flow (0.5 Marks)

The system ensures a smooth, intuitive User Experience (UX) and strict admin routing:
1. **Customer Journey**: 
   - A customer explores products and clicks one to view its **Product Detail**.
   - They specify a quantity and add it to the cart.
   - Alternatively, they can immediately click the **Cart** icon in the header.
   - Both actions funnel the user seamlessly to **Checkout**.
   - They can access **Contact Us** at any point through the site's footer/header to find location details.
2. **Admin Journey**:
   - An administrator attempts to access the admin portal.
   - If unauthenticated, they are redirected to **Login**.
   - After authenticating, they reach the centralized dashboard.
   - They can click to **Add**, **Modify**, or **Delete** products directly, applying real-time changes reflected immediately in the customer-facing store.
