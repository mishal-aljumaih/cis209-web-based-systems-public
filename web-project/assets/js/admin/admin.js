/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / Admin Dashboard Logic
 * Description: Administrative utilities for live appointment search, status toggles,
 *              order status updates, and clinic check-in barcode scanner integration.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. initTableSearch(searchInputId, tableBodyId)
    // Initialize search filters for tables if present
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(input => {
        const tableBodyId = input.getAttribute('data-table-search');
        const tableBody = document.getElementById(tableBodyId);
        
        if (tableBody) {
            input.addEventListener('input', (e) => {
                const term = e.target.value.toLowerCase().trim();
                const rows = tableBody.querySelectorAll('tr');
                
                rows.forEach(row => {
                    // Check if row text content contains the term
                    const text = row.textContent.toLowerCase();
                    if (text.includes(term)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    });

    // 3. initBarcodeScannerInput(inputSelector)
    // Auto-focus barcode inputs if they exist
    const barcodeInputs = document.querySelectorAll('input[name="barcode_token"]');
    barcodeInputs.forEach(input => {
        // Only auto-focus if we are on a page where barcode makes sense to be ready
        if (document.querySelector('.dashboard-sections')) {
            // Wait slightly for any animations to finish
            setTimeout(() => {
                input.focus();
            }, 500);
        }
        
        // Let form submission handle the enter key naturally
    });
});

/**
 * 2. updateAppointmentStatus(appointmentId, newStatus)
 * Helper to programmatically update status via JS if needed (AJAX).
 * Note: Core pages use standard POST forms, but this is provided for dynamic UI needs.
 */
function updateAppointmentStatus(appointmentId, newStatus) {
    if (!appointmentId || !newStatus) return;
    
    // Create a form dynamically to submit the POST request
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    const actionInput = document.createElement('input');
    actionInput.name = 'action';
    actionInput.value = 'update_status';
    
    const idInput = document.createElement('input');
    idInput.name = 'appointment_id';
    idInput.value = appointmentId;
    
    const statusInput = document.createElement('input');
    statusInput.name = 'status';
    statusInput.value = newStatus;
    
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta) {
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = csrfMeta.getAttribute('content') || '';
        form.appendChild(csrfInput);
    }
    
    form.appendChild(actionInput);
    form.appendChild(idInput);
    form.appendChild(statusInput);
    
    document.body.appendChild(form);
    form.submit();
}
