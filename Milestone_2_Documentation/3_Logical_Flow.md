# 3. Logical Flow

## Overview
This document illustrates the logical pathways within the system, focusing on the customer journey and the administrative workflow.

### 3.1 Customer E-Commerce Flow (Top-to-Down)

Here is a visual map of the logical flow for a customer navigating the store:

```text
[ HOME / STORE ]
       │
       ├──► (Click Product) ─────────► [ PRODUCT DETAIL PAGE ]
       │                                     │
       │                                     ├──► View Price & Info
       │                                     ├──► View Help / FAQ
       │                                     └──► Enter Quantity & Add to Cart
       │                                                   │
       ├──► (Click Cart Icon) ───────► [ CART PAGE ] ◄─────┘
       │                                     │
       │                                     ├──► Modify Quantity
       │                                     ├──► Delete Item
       │                                     ├──► Delete All (Clear)
       │                                     └──► Click 'Buy'
       │                                                   │
       │                                     [ CHECKOUT PAGE ]
       │                                                   │
       │                                     [ ORDER SUCCESS ]
       │
       └──► (Click Contact Us) ──────► [ CONTACT US PAGE ]
                                             │
                                             ├──► View Google Map & Location
                                             └──► Send Inquiry Form
```

### 3.2 Administrator Management Flow (Top-to-Down)

Here is the logical flow for the store admin:

```text
[ ADMIN PORTAL ( /admin ) ]
       │
       ├──► Not Logged In? ──────────► [ ADMIN LOGIN PAGE ]
       │                                     │
       │                                     ├──► Enter Username & Password
       │                                     └──► Valid? ──► [ ADMIN DASHBOARD ]
       │
       └──► Logged In ───────────────► [ ADMIN DASHBOARD ]
                                             │
                                             ├──► [ MANAGE PRODUCTS ]
                                             │       │
                                             │       ├──► Search Products (Filter by Keyword)
                                             │       │
                                             │       ├──► Click 'Add' ──► [ ADD PRODUCT FORM ]
                                             │       │                      └── Upload Image, Set Price, Save ──► (Database Insert)
                                             │       │
                                             │       ├──► Click 'Modify' ─► [ EDIT PRODUCT FORM ]
                                             │       │                      └── Change Details, Update Image ──► (Database Update)
                                             │       │
                                             │       └──► Click 'Delete' ─► [ CONFIRM DELETE ]
                                             │                              └── Remove from Store ──────────────► (Database Delete)
                                             │
                                             └──► Click 'Logout' ───────► (Destroy Session) ──► Redirect to Login
```

## System Implementation Detail
The flow described above is implemented via robust routing and session management:
- **Authentication**: `includes/session.php` governs access control. If an unauthenticated user attempts to access `/admin/products.php`, they are securely redirected to `admin/login.php`.
- **Cart Session**: The cart uses PHP sessions `$_SESSION['cart']` to persist cart items across the site. Clicking on the cart triggers a view mapping to checkout.
- **Form Actions**: Adding, modifying, and deleting are handled using strict `POST` actions with CSRF protection (`csrf_verify()`) mapping directly to the underlying `products` table in MySQL.
