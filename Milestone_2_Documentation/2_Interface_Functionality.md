# 2. Interface Functionality (Proof & Evidence)

This document provides exact proof for all 10 interface functionality requirements for Milestone 2. Each section contains the relevant backend code, a logical flowchart, and a placeholder for your visual screenshot evidence.

*Note: Save your actual browser screenshots into the `Milestone_2_Documentation/screenshots/` folder using the filenames suggested below so they appear in this document automatically.*

---

## 1. List products with images, cart image
**Requirement**: The store must display a list of products with their images, and the header must show a cart image/icon.

**Code Evidence** (`web-project/public/store/index.php` & `header.php`):
```php
// Fetch products from database
$products = $pdo->query("SELECT * FROM products WHERE is_active = 1")->fetchAll();

// Display product image in grid
<img src="<?= asset_url('images/products/' . $p['primary_image']) ?>" alt="<?= $p['name_en'] ?>">

// Cart icon in header
<a href="/cart" class="cart-icon">
    <img src="/assets/icons/cart.png" alt="Cart">
</a>
```

**Flowchart**:
```mermaid
flowchart LR
    A[User visits Store] --> B[(Database)]
    B -->|Fetch Products| C[Render Product Grid]
    C --> D[Display Product Images]
    C --> E[Display Header Cart Image]
```

**Visual Proof**:
*(Take a screenshot of the main store page showing the product images and the cart icon in the header)*
![Proof: List Products & Cart Icon](./screenshots/1_list_products.png)

---

## 2. Product detail include price, quantity and help
**Requirement**: Clicking a product shows its details, including price, a quantity selector, and a help section.

**Code Evidence** (`web-project/public/store/product_detail.php`):
```php
// Price & Quantity
<div class="product-price"><?= number_format($product['price_sar'], 2) ?> SAR</div>
<input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>">

// Help Section
<section id="product-help">
    <h2><?= __('Need more help?', 'Help & FAQ') ?></h2>
    <p>Contact us if you have questions about this item.</p>
</section>
```

**Flowchart**:
```mermaid
flowchart TD
    A[Click Product in Grid] --> B[Product Detail Page]
    B --> C[Display Price]
    B --> D[Display Quantity Selector]
    B --> E[Display Help & FAQ Section]
```

**Visual Proof**:
*(Take a screenshot of a single product page showing the price, quantity box, and help section)*
![Proof: Product Detail](./screenshots/2_product_detail.png)

---

## 3. Check out delete, modify, delete all, buy
**Requirement**: The cart must allow deleting an item, modifying quantity, deleting all items (clear), and proceeding to buy (checkout).

**Code Evidence** (`web-project/public/store/cart.php`):
```php
if ($_POST['action'] === 'remove') {
    unset($_SESSION['cart'][$id]); // Delete one item
} elseif ($_POST['action'] === 'update') {
    $_SESSION['cart'][$id]['quantity'] = $qty; // Modify quantity
} elseif ($_POST['action'] === 'clear') {
    $_SESSION['cart'] = []; // Delete all
}
// The 'Buy' button redirects to checkout.php
```

**Flowchart**:
```mermaid
flowchart TD
    Cart[Cart Page] --> Action{Action}
    Action -->|Modify Qty| A[Update Session Qty]
    Action -->|Delete Item| B[Unset Specific Item]
    Action -->|Delete All| C[Clear Entire Session]
    Action -->|Buy| D[Redirect to Checkout]
```

**Visual Proof**:
*(Take a screenshot of the Cart showing the update, remove, clear, and checkout buttons)*
![Proof: Cart Actions](./screenshots/3_cart_actions.png)

---

## 4. Admin log in
**Requirement**: Secure login portal exclusively for administrators.

**Code Evidence** (`web-project/admin/login.php`):
```php
// Verify password hash AND ensure the user role is 'admin'
if (password_verify($password, $user['password_hash']) && $user['role'] === 'admin') {
    $_SESSION['admin_id'] = $user['id'];
    redirect('admin/index.php');
}
```

**Flowchart**:
```mermaid
flowchart LR
    A[Enter Credentials] --> B{Verify DB Hash}
    B -- Valid --> C{Check Role == 'admin'}
    B -- Invalid --> D[Error Message]
    C -- Yes --> E[Redirect to Dashboard]
    C -- No --> D
```

**Visual Proof**:
*(Take a screenshot of the Admin login screen)*
![Proof: Admin Login](./screenshots/4_admin_login.png)

---

## 5. Admin add product include image upload
**Requirement**: Admin can add a new product and upload a physical image file to the server.

**Code Evidence** (`web-project/admin/products.php` & `product_add.php`):
```php
// Image Upload Logic
if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] == UPLOAD_ERR_OK) {
    $imgName = time() . '_' . basename($_FILES['primary_image']['name']);
    move_uploaded_file($_FILES['primary_image']['tmp_name'], $targetDir . $imgName);
    
    // Insert into DB
    $stmt = $pdo->prepare("INSERT INTO products (name_en, primary_image, price_sar) VALUES (?, ?, ?)");
    $stmt->execute([$nameEn, $imgName, $price]);
}
```

**Flowchart**:
```mermaid
flowchart TD
    A[Fill Add Product Form] --> B[Select Image File]
    B --> C[Submit Form]
    C --> D[Move Uploaded Image to Server]
    D --> E[(Insert Record into Database)]
```

**Visual Proof**:
*(Take a screenshot of the Add Product form showing the file upload input)*
![Proof: Add Product](./screenshots/5_admin_add_product.png)

---

## 6. Admin modify product include image upload
**Requirement**: Admin can edit an existing product and replace its image.

**Code Evidence** (`web-project/admin/products.php`):
```php
// Update logic with optional image upload
if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] == UPLOAD_ERR_OK) {
    // Upload new image
    $imgName = time() . '_' . basename($_FILES['primary_image']['name']);
    move_uploaded_file($_FILES['primary_image']['tmp_name'], $targetDir . $imgName);
    
    $stmt = $pdo->prepare("UPDATE products SET name_en = ?, primary_image = ? WHERE id = ?");
    $stmt->execute([$nameEn, $imgName, $productId]);
} else {
    // Update without changing image
    $stmt = $pdo->prepare("UPDATE products SET name_en = ? WHERE id = ?");
    $stmt->execute([$nameEn, $productId]);
}
```

**Flowchart**:
```mermaid
flowchart TD
    A[Open Edit Form] --> B{New Image Uploaded?}
    B -- Yes --> C[Upload New Image & Update DB with new filename]
    B -- No --> D[Update DB text fields only]
```

**Visual Proof**:
*(Take a screenshot of the Edit Product form)*
![Proof: Modify Product](./screenshots/6_admin_modify_product.png)

---

## 7. Admin delete product
**Requirement**: Admin can delete a product entirely.

**Code Evidence** (`web-project/admin/products.php`):
```php
if ($_POST['action'] === 'delete_product' && isset($_POST['product_id'])) {
    $pId = (int)$_POST['product_id'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$pId]);
}
```

**Flowchart**:
```mermaid
flowchart LR
    A[Admin Product List] --> B[Click Delete]
    B --> C[(DELETE FROM products WHERE id = X)]
    C --> D[Product Removed from Store]
```

**Visual Proof**:
*(Take a screenshot of the Delete button in the admin panel or the success message after deletion)*
![Proof: Delete Product](./screenshots/7_admin_delete_product.png)

---

## 8. Admin search
**Requirement**: Admin can search for products inside the dashboard.

**Code Evidence** (`web-project/admin/products.php`):
```php
$searchQuery = trim($_GET['q'] ?? '');
if ($searchQuery !== '') {
    $like = '%' . $searchQuery . '%';
    // Filter by name or description
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name_en LIKE ? OR description_en LIKE ?");
    $stmt->execute([$like, $like]);
}
```

**Flowchart**:
```mermaid
flowchart TD
    A[Type in Search Bar] --> B[Submit GET Request ?q=keyword]
    B --> C[(SQL LIKE Query)]
    C --> D[Render Filtered Results]
```

**Visual Proof**:
*(Take a screenshot of the admin search bar with a search result showing)*
![Proof: Admin Search](./screenshots/8_admin_search.png)

---

## 9. Admin logout
**Requirement**: Securely destroy the admin session.

**Code Evidence** (`web-project/admin/logout.php`):
```php
session_start();
// Destroy session data
unset($_SESSION['admin_id']);
session_destroy();
// Redirect to login
redirect('admin/login.php');
```

**Flowchart**:
```mermaid
flowchart LR
    A[Click Logout Button] --> B[Unset $_SESSION]
    B --> C[session_destroy]
    C --> D[Redirect to Login]
```

**Visual Proof**:
*(Take a screenshot showing the Logout button in the admin navigation menu)*
![Proof: Admin Logout](./screenshots/9_admin_logout.png)

---

## 10. Contact us map + location
**Requirement**: A contact page containing an inquiry form and geographical map/location data.

**Code Evidence** (`web-project/public/contact/index.php`):
```html
<!-- Form -->
<form method="POST" action="contact/">
    <input type="text" name="sender_name" required>
    <textarea name="message" required></textarea>
    <button type="submit">Send Inquiry</button>
</form>

<!-- Map/Location -->
<div id="map-container">
    <iframe src="https://www.google.com/maps/embed?pb=..." width="600" height="450"></iframe>
</div>
```

**Flowchart**:
```mermaid
flowchart TD
    A[Visit Contact Page] --> B[View Embedded Map]
    A --> C[Fill Inquiry Form]
    C --> D[(Insert to contact_inquiries Table)]
```

**Visual Proof**:
*(Take a screenshot of the Contact Us page showing the form and the Map)*
![Proof: Contact Us Map](./screenshots/10_contact_map.png)


---

## Complete Admin Logical Flowchart
Below is a combined, comprehensive logical flowchart illustrating all the administrative functionalities (Login, Search, Add, Modify, Delete, and Logout) interacting together within the system.

```mermaid
flowchart TD
    %% Admin Authentication
    Start([Admin visits /admin]) --> Login[Admin Login Page]
    Login --> Auth{Verify Credentials & Role}
    Auth -- Invalid --> LoginError[Show Error]
    Auth -- Valid --> Dashboard[Admin Dashboard / Product List]
    
    %% Admin Actions
    Dashboard --> Search[Search Bar: Enter Keyword]
    Search --> FilteredList[View Filtered Products]
    
    Dashboard --> Add[Click 'Add Product']
    Add --> AddForm[Fill Product Details & Upload Image]
    AddForm --> DBInsert[(Insert into Database)]
    DBInsert --> Dashboard
    
    Dashboard --> Modify[Click 'Edit Product']
    Modify --> EditForm[Update Details & Optional New Image]
    EditForm --> DBUpdate[(Update Database)]
    DBUpdate --> Dashboard
    
    Dashboard --> Delete[Click 'Delete Product']
    Delete --> Confirm[Confirm Deletion]
    Confirm --> DBDelete[(Delete from Database)]
    DBDelete --> Dashboard
    
    %% Logout
    Dashboard --> Logout[Click Logout]
    Logout --> Destroy[Destroy Session]
    Destroy --> Login
```
