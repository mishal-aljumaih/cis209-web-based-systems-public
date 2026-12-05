<!-- ============================================================
     SECTION 3: SCRIPTS
     ============================================================ -->
<script nonce="<?= csp_nonce() ?>">
    function viewInquiry(data) {
        document.getElementById('modal_inquiry_id').value = data.id;
        document.getElementById('modal_sender_name').value = data.sender_name;
        document.getElementById('modal_sender_email').value = data.sender_email;
        document.getElementById('modal_sender_phone').value = data.sender_phone;
        document.getElementById('modal_branch').value = data.branch;
        document.getElementById('modal_subject').value = data.subject;
        document.getElementById('modal_message').value = data.message;
        document.getElementById('modal_status').value = data.status;
        document.getElementById('modal_admin_notes').value = data.admin_notes;
        
        const card = document.getElementById('viewInquiryCard');
        card.style.display = 'block';
        
        // GSAP Animation for Modal
        if (typeof gsap !== 'undefined') {
            gsap.fromTo(card, 
                { opacity: 0, y: -20 }, 
                { opacity: 1, y: 0, duration: 0.4, ease: "power2.out" }
            );
        }
        
        // Scroll to top to see the modal
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // GSAP Entrance Animations
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof gsap !== 'undefined') {
            // Animate cards
            gsap.from(".gsap-card", {
                y: 30,
                opacity: 0,
                duration: 0.6,
                stagger: 0.2,
                ease: "power3.out"
            });
            
            // Animate table rows sequentially
            gsap.from(".gsap-row", {
                opacity: 0,
                x: -15,
                duration: 0.4,
                stagger: 0.05,
                ease: "power2.out",
                delay: 0.3
            });
        }
    });
</script>
