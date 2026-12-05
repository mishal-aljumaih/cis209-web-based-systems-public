/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / E-Commerce Client-Side Logic
 * Description: Dual shopping cart drawer toggler, AJAX cart operations (add/update/remove),
 *              and Amazon-style image zoom magnifier lens for single product detail view.
 */

/*
 * Expected Functions:
 *
 * 1. toggleCartDrawer(openState)
 *    - Toggles .open class on #cartDrawer and controls #cartOverlay.
 *
 * 2. addToCartAjax(productId, quantity)
 *    - Sends POST request to cart handler.
 *    - Updates cart badge count in navbar and refreshes cart drawer HTML.
 *
 * 3. updateCartQuantity(productId, newQty)
 *    - Recalculates subtotal and 15% VAT live without full page reload.
 *
 * 4. initAmazonStyleZoom(mainImageId, lensId, resultBoxId)
 *    - Calculates bounding client rect of image.
 *    - Listens to 'mousemove' event over container.
 *    - Positions the zoom lens based on cursor coordinates.
 *    - Sets backgroundPosition on #zoomResult proportional to lens position.
 *    - Hides lens and result on 'mouseleave'.
 */
