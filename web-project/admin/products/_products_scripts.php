<!-- ============================================================
     SECTION 3: SCRIPTS
     ============================================================ -->
<script nonce="<?= csp_nonce() ?>">
document.addEventListener("DOMContentLoaded", function() {
    // GSAP Entrance Animations for cards and table rows
    if (typeof gsap !== 'undefined') {
        gsap.from(".gs-reveal", {
            y: 30,
            opacity: 0,
            duration: 0.6,
            stagger: 0.1,
            ease: "power2.out"
        });
        
        gsap.from(".product-row", {
            y: 20,
            opacity: 0,
            duration: 0.4,
            stagger: 0.05,
            ease: "power2.out",
            delay: 0.2
        });
    }
});

function renderExistingGallery(images) {
    const box = document.getElementById('existingGalleryContainer');
    if (!box) return;
    box.innerHTML = '';
    if (!images || images.length === 0) {
        box.style.display = 'none';
        return;
    }
    box.style.display = 'block';
    const label = document.createElement('div');
    label.style.cssText = 'font-weight: bold; margin-bottom: 8px; font-size: 0.9rem;';
    label.textContent = '<?= __('الصور الإضافية الحالية (حدد للحذف):', 'Current Additional Photos (check to delete):') ?>';
    box.appendChild(label);

    const grid = document.createElement('div');
    grid.style.cssText = 'display: flex; flex-wrap: wrap; gap: 10px;';
    images.forEach(img => {
        const card = document.createElement('label');
        card.style.cssText = 'display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 6px; border: 1px solid var(--clr-border); border-radius: 6px; background: var(--clr-surface); cursor: pointer; font-size: 0.75rem;';
        const thumb = document.createElement('img');
        thumb.src = '<?= ASSETS_URL ?>/images/products/' + img.image_path;
        thumb.style.cssText = 'width: 64px; height: 64px; object-fit: cover; border-radius: 4px;';
        const row = document.createElement('span');
        row.style.cssText = 'display: flex; align-items: center; gap: 4px;';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'delete_product_images[]';
        cb.value = img.id;
        row.appendChild(cb);
        row.appendChild(document.createTextNode('<?= __('حذف', 'Delete') ?>'));
        card.appendChild(thumb);
        card.appendChild(row);
        grid.appendChild(card);
    });
    box.appendChild(grid);
}

function addProduct() {
    document.getElementById('productForm').reset();
    renderExistingGallery([]);
    document.getElementById('productFormCard').style.display = 'block';
    document.getElementById('formAction').value = 'add_product';
    document.getElementById('productId').value = '';
    
    document.getElementById('formTitle').innerText = '<?= __('إضافة منتج جديد', 'Add New Product') ?>';
    document.getElementById('submitBtn').innerText = '<?= __('حفظ المنتج', 'Save Product') ?>';
    
    // Scroll smoothly to the form
    document.getElementById('productFormCard').scrollIntoView({ behavior: 'smooth' });
}

function editProduct(productJson) {
    const product = JSON.parse(productJson);
    document.getElementById('productForm').reset();
    renderExistingGallery(product.gallery_images || []);
    document.getElementById('productFormCard').style.display = 'block';
    
    document.getElementById('formAction').value = 'edit_product';
    document.getElementById('productId').value = product.id;
    
    // Populate fields
    document.getElementById('sku').value = product.sku;
    document.getElementById('categoryId').value = product.category_id;
    document.getElementById('nameAr').value = product.name_ar;
    document.getElementById('nameEn').value = product.name_en;
    document.getElementById('descAr').value = product.description_ar;
    document.getElementById('descEn').value = product.description_en;
    document.getElementById('priceSar').value = product.price_sar;
    document.getElementById('stockQty').value = product.stock_quantity;
    document.getElementById('pickupTime').value = product.pickup_hours_estimate;
    
    document.getElementById('isFeatured').checked = (product.is_featured == 1);
    document.getElementById('isActive').checked = (product.is_active == 1);
    
    document.getElementById('formTitle').innerText = '<?= __('تعديل المنتج', 'Edit Product') ?>';
    document.getElementById('submitBtn').innerText = '<?= __('حفظ التعديلات', 'Save Changes') ?>';
    
    // Scroll smoothly to the form
    document.getElementById('productFormCard').scrollIntoView({ behavior: 'smooth' });
}

// Open the Add form automatically when linked with ?add=1 (e.g. from product_add.php)
if (new URLSearchParams(window.location.search).get('add') === '1') {
    document.addEventListener('DOMContentLoaded', addProduct);
}
</script>
