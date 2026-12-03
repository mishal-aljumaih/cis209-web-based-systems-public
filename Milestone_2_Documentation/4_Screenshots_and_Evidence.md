# 4. Screenshots & Teamwork Evidence Guide

This guide tells you exactly what screenshots to take to prove that you have completed all the requirements for Milestone 2. Following this list will ensure the grader sees every rubric point in action.

## Required Screenshots for Proof of Work

### 1. Database (1 Mark)
1. **Products Table Design**: Take a screenshot in phpMyAdmin (or your DB tool) showing the structure of the `products` table. 
   - *Ensure the `id` (Primary Key) and `primary_image` (Image as file name) fields are visible.*
2. **Users Table Design**: Take a screenshot of the `users` table structure. 
   - *Ensure the `id` (Primary Key) and `role` (Admin) fields are visible.*
3. **Database Data**: Take a screenshot showing a few rows of data inside the `products` table where `primary_image` clearly shows filenames like `image.jpg` (not a binary blob).

### 2. Interface Functionality & Logical Flow (3.5 + 0.5 Marks)
Take the following screenshots from the running web browser:

1. **Store Index**: Screenshot the main products list page.
   - *Must show*: Products with their images, and the Cart Icon in the top header.
2. **Product Detail**: Click on a product and screenshot that page.
   - *Must show*: Product Price, the Quantity input box, and the Help/FAQ section.
3. **Cart Operations**: Go to the Cart page and take a screenshot.
   - *Must show*: Items in the cart, the Modify (Quantity update) button, the Delete (remove item) button, the Delete All (Clear Cart) button, and the Checkout (Buy) button.
4. **Checkout Page**: Click "Buy" and screenshot the checkout form.
5. **Contact Us Page**: Navigate to the Contact page and screenshot it.
   - *Must show*: The inquiry form and the location/map.
6. **Admin Login**: Screenshot the `/admin/login.php` page.
7. **Admin Dashboard (Search & List)**: Log in and screenshot the products list.
   - *Must show*: The search bar filtering products, and the list of products.
8. **Admin Add/Modify Product**: Screenshot the form used to Add or Edit a product.
   - *Must show*: The input fields and specifically the **Image Upload** file input field.
9. **Admin Delete Action**: Take a screenshot of the "Delete" button for a product in the admin list, or the success message after deleting a product.

### 3. Proof of Teamwork (2 Marks)

To get full marks for teamwork, you need to provide evidence that every team member contributed. Here is how you can prove it in your report:

1. **Table of Responsibilities**: Fill out the Teamwork table in the Rubric document clearly.
   - *Example*: 
     - **Member A**: Handled Database design and Admin Backend (Login, Add, Modify, Delete).
     - **Member B**: Handled Frontend Interface (Store Index, Product Details, Contact Map).
     - **Member C**: Handled Cart Operations (Session logic, Cart logic, Checkout flow).

2. **GitHub / Version Control History (Best Evidence)**: 
   - Take a screenshot of your GitHub/GitLab "Network Graph" or "Commit History" showing commits made by different team members (their usernames/avatars next to the commits).
   - If you didn't use Git, take a screenshot of a shared Google Drive folder showing file versions uploaded by different members.

3. **Communication Logs**:
   - Take 1-2 screenshots of your team's WhatsApp, Discord, or Slack group showing you dividing the tasks, discussing bugs, or confirming when a part of the code was finished. 

4. **Code Comments**:
   - Add comments in the code with authors' names (e.g., `// Developed by [Name] - Cart Logic`) and screenshot those specific code blocks.
