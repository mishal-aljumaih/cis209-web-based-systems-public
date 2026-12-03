# Abdullah's Documentation (Milestone 2)

This document contains the exact flowcharts, code evidence, and screenshot requirements specifically for the features you developed. 

---

## 1. Admin Logout
**Code Evidence** (`admin/logout.php`):
```php
session_start();
unset($_SESSION['admin_id']);
session_destroy();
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
*(Take a screenshot showing the Logout button in the admin dashboard menu)*
![Proof: Admin Logout](../screenshots/9_admin_logout.png)

---

## 2. Checkout Operations (Modify, Delete, Delete All)
**Code Evidence** (`public/store/cart.php`):
```php
if ($_POST['action'] === 'remove') {
    unset($_SESSION['cart'][$id]); // Delete item
} elseif ($_POST['action'] === 'update') {
    $_SESSION['cart'][$id]['quantity'] = $qty; // Modify quantity
} elseif ($_POST['action'] === 'clear') {
    $_SESSION['cart'] = []; // Delete all
}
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
*(Take a screenshot of the Cart page showing the Modify Quantity box, the Delete button, and the Clear Cart / Checkout buttons)*
![Proof: Cart Actions](../screenshots/3_cart_actions.png)

---

## 3. List Products with Images & Cart Image
**Code Evidence** (`public/store/index.php` & `includes/header.php`):
```php
// Fetch and display product image
$products = $pdo->query("SELECT * FROM products WHERE is_active = 1")->fetchAll();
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
![Proof: List Products & Cart Icon](../screenshots/1_list_products.png)

---

## 4. Product Detail (Include Quantity and Help)
**Code Evidence** (`public/store/product_detail.php`):
```php
<input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>">

<section id="product-help">
    <h2><?= __('Need more help?', 'Help & FAQ') ?></h2>
</section>
```

**Flowchart**:
```mermaid
flowchart TD
    A[Click Product] --> B[Product Detail Page]
    B --> C[Display Quantity Selector]
    B --> D[Display Help & FAQ Section]
```

**Visual Proof**:
*(Take a screenshot of a single product page showing the quantity box and the help section)*
![Proof: Product Detail](../screenshots/2_product_detail.png)
