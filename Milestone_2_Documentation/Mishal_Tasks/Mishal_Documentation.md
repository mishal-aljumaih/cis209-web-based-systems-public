# Mishal's Documentation (Milestone 2)

This document contains the exact flowcharts, SQL code, and screenshot requirements specifically for the remaining features you are responsible for.

---

## 1. Database Architecture (Products, Admin, PKs, Image Filenames)
**Code Evidence** (`database/schema.sql`):
```sql
-- Admin Table (Using users table)
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role` ENUM('patient', 'admin', 'receptionist', 'therapist') NOT NULL DEFAULT 'patient'
);

-- Products Table (Image as File Name)
CREATE TABLE `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `primary_image` VARCHAR(255) NOT NULL -- Image stored as file name string
);
```

**Flowchart**:
```mermaid
erDiagram
    USERS {
        INT id PK
        ENUM role "Admin"
    }
    PRODUCTS {
        INT id PK
        VARCHAR primary_image "File Name"
    }
```

**Visual Proof**:
*(Take screenshots from phpMyAdmin showing the structure of the products and users tables, and the data inside products showing the image filenames)*
![Proof: Database Products Table](../screenshots/0_db_products.png)
![Proof: Database Users Table](../screenshots/0_db_users.png)

---

## 2. Admin Add Product (Include Image Upload)
**Code Evidence** (`admin/products.php`):
```php
if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] == UPLOAD_ERR_OK) {
    $imgName = time() . '_' . basename($_FILES['primary_image']['name']);
    move_uploaded_file($_FILES['primary_image']['tmp_name'], $targetDir . $imgName);
    
    $stmt = $pdo->prepare("INSERT INTO products (name_en, primary_image, price_sar) VALUES (?, ?, ?)");
    $stmt->execute([$nameEn, $imgName, $price]);
}
```

**Flowchart**:
```mermaid
flowchart TD
    A[Admin Dashboard] --> B[Click Add Product]
    B --> C[Fill Form & Upload Image]
    C --> D[Move Image to Folder]
    D --> E[(Insert to DB)]
```

**Visual Proof**:
*(Take a screenshot of the Add Product form showing the file upload input)*
![Proof: Add Product](../screenshots/5_admin_add_product.png)

---

## 3. Admin Modify Product (Include Image Upload)
**Code Evidence** (`admin/products.php`):
```php
if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] == UPLOAD_ERR_OK) {
    // Replace with new image
    $imgName = time() . '_' . basename($_FILES['primary_image']['name']);
    move_uploaded_file($_FILES['primary_image']['tmp_name'], $targetDir . $imgName);
    $stmt = $pdo->prepare("UPDATE products SET primary_image = ? WHERE id = ?");
    $stmt->execute([$imgName, $productId]);
}
```

**Flowchart**:
```mermaid
flowchart TD
    A[Admin Dashboard] --> B[Click Edit Product]
    B --> C{New Image?}
    C -- Yes --> D[Upload & Update DB]
    C -- No --> E[Update Text Only]
```

**Visual Proof**:
*(Take a screenshot of the Edit Product form)*
![Proof: Modify Product](../screenshots/6_admin_modify_product.png)

---

## 4. Checkout (Buy)
**Code Evidence** (`public/store/checkout.php`):
```php
// Calculate total and process checkout
$total = 0;
foreach($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
// Insert order into DB...
unset($_SESSION['cart']); // Clear cart after successful purchase
redirect('order_success.php');
```

**Flowchart**:
```mermaid
flowchart LR
    A[Cart Page] --> B[Click Buy]
    B --> C[Checkout Form]
    C --> D[(Create Order in DB)]
    D --> E[Empty Cart Session]
```

**Visual Proof**:
*(Take a screenshot of the Checkout form or the Order Success page)*
![Proof: Checkout Action](../screenshots/3_checkout_buy.png)
