# Alwaleed's Documentation (Milestone 2)

This document contains the exact flowcharts, code evidence, and screenshot requirements specifically for the features you developed. 

---

## 1. Contact Us Map + Location
**Code Evidence** (`public/contact/index.php`):
```html
<form method="POST" action="contact/">
    <input type="text" name="sender_name" required>
    <textarea name="message" required></textarea>
    <button type="submit">Send Inquiry</button>
</form>
<!-- Embedded Google Map -->
<div id="map-container">
    <iframe src="https://www.google.com/maps/embed?pb=..." width="600" height="450"></iframe>
</div>
```

**Flowchart**:
```mermaid
flowchart TD
    A[Visit Contact Page] --> B[View Embedded Map]
    A --> C[Fill Inquiry Form]
    C --> D[(Insert to Database)]
```

**Visual Proof**:
*(Take a screenshot of the Contact Us page showing the form and the Map)*
![Proof: Contact Us Map](../screenshots/10_contact_map.png)

---

## 2. Admin Log In (Click Admin)
**Code Evidence** (`admin/login.php`):
```php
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
![Proof: Admin Login](../screenshots/4_admin_login.png)

---

## 3. Admin Delete Product
**Code Evidence** (`admin/products.php`):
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
    C --> D[Product Removed]
```

**Visual Proof**:
*(Take a screenshot of the Delete button in the admin panel or the success message after deletion)*
![Proof: Delete Product](../screenshots/7_admin_delete_product.png)

---

## 4. Admin Search
**Code Evidence** (`admin/products.php`):
```php
$searchQuery = trim($_GET['q'] ?? '');
if ($searchQuery !== '') {
    $like = '%' . $searchQuery . '%';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name_en LIKE ? OR description_en LIKE ?");
    $stmt->execute([$like, $like]);
}
```

**Flowchart**:
```mermaid
flowchart TD
    A[Type in Search Bar] --> B[Submit Query]
    B --> C[(SQL LIKE Query)]
    C --> D[Render Filtered Results]
```

**Visual Proof**:
*(Take a screenshot of the admin search bar with a search result showing)*
![Proof: Admin Search](../screenshots/8_admin_search.png)

---

## 5. Product Detail Include Price
**Code Evidence** (`public/store/product_detail.php`):
```php
<div class="product-price"><?= number_format($product['price_sar'], 2) ?> SAR</div>
<input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>">

<section id="product-help">
    <h2><?= __('Need more help?', 'Help & FAQ') ?></h2>
</section>
```

**Flowchart**:
```mermaid
flowchart TD
    A[Click Product] --> B[Product Detail Page]
    B --> C[Display Price]
    B --> D[Display Quantity Selector]
    B --> E[Display Help Section]
```

**Visual Proof**:
*(Take a screenshot of a single product page showing the price, quantity box, and help section)*
![Proof: Product Detail](../screenshots/2_product_detail.png)
