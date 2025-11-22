// Hospital Management System JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize mobile menu toggle
    initMobileMenu();
    
    // Initialize form validation (can be extended for more complex rules)
    initFormValidation();
    
    // Initialize date pickers (set max date for DOB, min for others)
    initDatePickers();

    // Add event listeners for bill item calculations if on billing page
    if (document.getElementById('billForm')) {
        setupBillCalculations();
    }
});

// Responsive menu toggle for mobile
function initMobileMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');

    if (menuToggle && sidebar && mainContent) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            // Optional: Add overlay or shift main content
            if (sidebar.classList.contains('active')) {
                mainContent.style.filter = 'blur(2px)'; // Example visual effect
            } else {
                mainContent.style.filter = 'none';
            }
        });

        // Hide sidebar when clicking outside on mobile
        mainContent.addEventListener('click', function() {
            if (sidebar.classList.contains('active') && window.innerWidth <= 992) { // Adjust breakpoint
                sidebar.classList.remove('active');
                mainContent.style.filter = 'none';
            }
        });

        // Adjust sidebar visibility on resize
        function checkMobile() {
            if (window.innerWidth > 992) { // Adjust breakpoint
                sidebar.classList.remove('active'); // Ensure sidebar is visible on desktop
                sidebar.style.transform = 'translateX(0)'; // Reset transform for desktop
                mainContent.style.filter = 'none';
            } else {
                sidebar.style.transform = 'translateX(-100%)'; // Hide sidebar on mobile by default
            }
        }
        
        checkMobile(); // Run on load
        window.addEventListener('resize', checkMobile);
    }
}

// Form validation
function initFormValidation() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    highlightError(field, 'This field is required');
                } else {
                    removeError(field);
                }
            });
            
            if (!valid) {
                e.preventDefault();
                showNotification('Please fill all required fields.', 'error');
            }
        });

        // Real-time validation feedback on input
        form.querySelectorAll('[required]').forEach(field => {
            field.addEventListener('input', function() {
                if (this.value.trim()) {
                    removeError(this);
                }
            });
        });
    });
}

function highlightError(field, message) {
    removeError(field); // Remove existing error first
    field.classList.add('is-invalid'); // Add a class for styling
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback'; // Class for error message
    errorDiv.textContent = message;
    
    // Insert error message after the input or its parent group
    const parent = field.closest('.form-group') || field.parentNode;
    parent.appendChild(errorDiv);
}

function removeError(field) {
    field.classList.remove('is-invalid');
    const parent = field.closest('.form-group') || field.parentNode;
    const errorDiv = parent.querySelector('.invalid-feedback');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Date pickers
function initDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (input.id === 'date_of_birth') {
            input.max = new Date().toISOString().split('T')[0]; // Set max date to today for DOB
        } else if (!input.hasAttribute('min')) {
            // For other date fields, set min to today if not already set
            input.min = new Date().toISOString().split('T')[0];
        }
    });
}

// Notifications
function showNotification(message, type = 'success') {
    const notificationContainer = document.createElement('div');
    notificationContainer.className = `notification-container notification-${type}`;
    notificationContainer.innerHTML = `
        <div class="notification-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : (type === 'error' ? 'fa-times-circle' : 'fa-info-circle')}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notificationContainer);
    
    // Animate in
    setTimeout(() => {
        notificationContainer.classList.add('show');
    }, 100);

    // Animate out and remove
    setTimeout(() => {
        notificationContainer.classList.remove('show');
        notificationContainer.classList.add('hide');
        notificationContainer.addEventListener('transitionend', () => notificationContainer.remove());
    }, 3000);
}

// Bill Item Calculations (for billing.php)
function setupBillCalculations() {
    const billItemsContainer = document.getElementById('billItems');
    const discountInput = document.getElementById('discount');
    const taxAmountInput = document.getElementById('tax_amount');

    // Add event listeners to existing items
    billItemsContainer.querySelectorAll('.quantity, .unit-price').forEach(input => {
        input.addEventListener('input', calculateTotals);
    });

    discountInput.addEventListener('input', calculateTotals);
    taxAmountInput.addEventListener('input', calculateTotals);

    // Initial calculation on page load
    calculateTotals();
}

function addItem() {
    const itemsContainer = document.getElementById('billItems');
    const newItem = document.createElement('div');
    newItem.className = 'bill-item-row'; // Use a new class for bill items
    newItem.innerHTML = `
        <div class="form-group">
            <input type="text" name="item_description[]" placeholder="Description" required>
        </div>
        <div class="form-group">
            <input type="number" name="item_quantity[]" class="quantity" placeholder="Qty" step="0.01" min="0" value="1" required>
        </div>
        <div class="form-group">
            <input type="number" name="item_unit_price[]" class="unit-price" placeholder="Unit Price" step="0.01" min="0" required>
        </div>
        <div class="form-group">
            <input type="number" class="total-price" placeholder="Total" readonly>
        </div>
        <div class="form-group action-col">
            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)"><i class="fas fa-trash"></i></button>
        </div>
    `;
    
    itemsContainer.appendChild(newItem);
    // Add event listeners to the new inputs
    newItem.querySelector('.quantity').addEventListener('input', calculateTotals);
    newItem.querySelector('.unit-price').addEventListener('input', calculateTotals);
    calculateTotals();
}

function removeItem(button) {
    const item = button.closest('.bill-item-row');
    if (document.querySelectorAll('.bill-item-row').length > 1) {
        item.remove();
        calculateTotals();
    } else {
        showNotification('Cannot remove the last item.', 'warning');
    }
}

function calculateTotals() {
    let totalAmount = 0;
    
    document.querySelectorAll('.bill-item-row').forEach(item => {
        const quantity = parseFloat(item.querySelector('.quantity').value) || 0;
        const unitPrice = parseFloat(item.querySelector('.unit-price').value) || 0;
        const totalPrice = quantity * unitPrice;
        
        item.querySelector('.total-price').value = totalPrice.toFixed(2);
        totalAmount += totalPrice;
    });
    
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const tax = parseFloat(document.getElementById('tax_amount').value) || 0;
    const finalAmount = totalAmount - discount + tax;
    
    document.getElementById('total_amount').value = totalAmount.toFixed(2);
    document.getElementById('final_amount').value = finalAmount.toFixed(2);
}
