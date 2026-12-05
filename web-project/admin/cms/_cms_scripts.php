<!-- ============================================================
     SECTION 3: SCRIPTS
     ============================================================ -->
<script nonce="<?= csp_nonce() ?>">
    // Translations
    const transAdd = "<?= __('إضافة محتوى جديد', 'Add New Content') ?>";
    const transEdit = "<?= __('تعديل المحتوى', 'Edit Content') ?>";
    
    function openAddForm() {
        document.getElementById('cmsFormCard').style.display = 'block';
        document.getElementById('cmsForm').reset();
        document.getElementById('formAction').value = 'add_cms';
        document.getElementById('formTitle').innerText = transAdd;
        document.getElementById('btnSubmitText').innerText = "<?= __('حفظ المحتوى', 'Save Content') ?>";
        document.getElementById('imageHint').style.display = 'none';
        
        if (typeof gsap !== 'undefined') {
            gsap.fromTo("#cmsFormCard", { opacity: 0, y: -20 }, { duration: 0.4, opacity: 1, y: 0, ease: "power2.out" });
        }
    }

    function openEditForm(item) {
        document.getElementById('cmsFormCard').style.display = 'block';
        
        // Populate fields
        document.getElementById('formAction').value = 'edit_cms';
        document.getElementById('cmsId').value = item.id;
        document.getElementById('contentType').value = item.content_type;
        document.getElementById('titleAr').value = item.title_ar;
        document.getElementById('titleEn').value = item.title_en;
        document.getElementById('contentAr').value = item.content_ar;
        document.getElementById('contentEn').value = item.content_en;
        document.getElementById('badgeText').value = item.badge_text || '';
        document.getElementById('validFrom').value = item.valid_from;
        document.getElementById('validUntil').value = item.valid_until;
        
        document.getElementById('formTitle').innerText = transEdit;
        document.getElementById('btnSubmitText').innerText = "<?= __('تحديث المحتوى', 'Update Content') ?>";
        document.getElementById('imageHint').style.display = 'block';
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        if (typeof gsap !== 'undefined') {
            gsap.fromTo("#cmsFormCard", { opacity: 0, y: -20 }, { duration: 0.4, opacity: 1, y: 0, ease: "power2.out" });
        }
    }
    
    function closeForm() {
        if (typeof gsap !== 'undefined') {
            gsap.to("#cmsFormCard", { 
                duration: 0.3, 
                opacity: 0, 
                y: -20, 
                ease: "power2.in", 
                onComplete: () => {
                    document.getElementById('cmsFormCard').style.display = 'none';
                    document.getElementById('cmsFormCard').style.opacity = 1;
                    document.getElementById('cmsFormCard').style.transform = "none";
                }
            });
        } else {
            document.getElementById('cmsFormCard').style.display = 'none';
        }
    }

    // GSAP Entrance Animations
    document.addEventListener("DOMContentLoaded", () => {
        if (typeof gsap !== 'undefined') {
            gsap.from(".cms-list-card", {
                duration: 0.6,
                opacity: 0,
                y: 30,
                ease: "power3.out"
            });
            
            const rows = document.querySelectorAll('.cms-row');
            if (rows.length > 0) {
                gsap.from(rows, {
                    duration: 0.4,
                    opacity: 0,
                    y: 10,
                    stagger: 0.05,
                    ease: "power2.out",
                    delay: 0.3
                });
            }
            
            const emptyState = document.querySelector('.empty-state-row');
            if (emptyState) {
                gsap.from(emptyState, {
                    duration: 0.6,
                    opacity: 0,
                    scale: 0.95,
                    ease: "power2.out",
                    delay: 0.3
                });
            }
        }
    });
</script>
