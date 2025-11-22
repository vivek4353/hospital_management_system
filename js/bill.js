        let selectedItems = []; // Stores items currently in the bill
        let billCounter = 0; // Simple counter for bill numbers (for display only, actual bill_number from DB)
        let editBillId = null; // Stores the ID of the bill being edited

        // PHP data passed to JavaScript for editing
        const editBillData = json_encode($editBillData)

        // Initialize event listeners when the DOM is fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            if (editBillData) {
                loadBillForEdit(editBillData);
            } else {
                updateTotals(); // Initial calculation display for new bill
            }
        });

        /**
         * Loads an existing bill's data into the form for editing.
         * @param {Object} billData - The bill data fetched from the database.
         */
        function loadBillForEdit(billData) {
            editBillId = billData.id;
            document.getElementById('edit_bill_id').value = billData.id;
            document.getElementById('patient_id').value = billData.patient_id;
            document.getElementById('discount').value = (billData.discount / billData.total_amount * 100).toFixed(2); // Recalculate percentage
            document.getElementById('payment_method').value = billData.payment_method; // Set payment method
            
            selectedItems = billData.items.map(item => ({
                id: item.name, // Using name as ID for sample items, adjust if actual item IDs are stored
                name: item.name,
                price: parseFloat(item.price),
                quantity: parseInt(item.quantity)
            }));
            
            updateBillDisplay();
            // The tax amount from DB is absolute, but our form calculates it based on subtotal.
            // If you need to preserve the exact tax from the DB, you'd need a different input for it.
        }

        /**
         * Adds an item to the bill or updates its quantity if already present.
         * @param {HTMLElement} itemElement - The clicked item's DOM element.
         */
        function addItemToBill(itemElement) {
            const id = itemElement.getAttribute('data-id');
            const name = itemElement.getAttribute('data-name');
            const price = parseFloat(itemElement.getAttribute('data-price'));
            // Get quantity from the input field within the clicked item card
            const quantityInput = itemElement.querySelector('.quantity-input');
            let quantity = parseInt(quantityInput.value);

            // Find if the item already exists in the bill
            const existingItemIndex = selectedItems.findIndex(item => item.id === id);

            if (existingItemIndex > -1) {
                // If item exists, update its quantity
                selectedItems[existingItemIndex].quantity += quantity;
            } else {
                // If item is new, add it to the selectedItems array
                selectedItems.push({
                    id: id,
                    name: name,
                    price: price,
                    quantity: quantity
                });
            }

            // Add a visual feedback (highlight) to the item card
            itemElement.classList.add('selected');
            setTimeout(() => {
                itemElement.classList.remove('selected');
            }, 300); // Highlight for 300ms

            // Reset quantity input in the item card to 1 after adding to bill
            quantityInput.value = 1;

            // Update the bill display and recalculate totals
            updateBillDisplay();
        }

        /**
         * Renders the selected items in the bill table and updates total calculations.
         */
        function updateBillDisplay() {
            const billItemsContainer = document.getElementById('billItems');

            if (selectedItems.length === 0) {
                billItemsContainer.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No items added yet. Click on items to add.</td></tr>';
                updateTotals(); // Recalculate totals even if empty
                return;
            }

            let html = '';
            selectedItems.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                html += `
                    <tr>
                        <td>${item.name}</td>
                        <td class="text-right">₹${item.price.toFixed(2)}</td>
                        <td class="text-right">
                            <input type="number" min="1" value="${item.quantity}"
                                   class="form-control form-control-sm text-right"
                                   onchange="updateBillItemQuantity(${index}, this.value)" style="width: 70px; display: inline-block;">
                        </td>
                        <td class="text-right font-weight-bold">₹${itemTotal.toFixed(2)}</td>
                        <td class="text-center">
                            <button type="button" onclick="removeItem(${index})" class="btn btn-sm btn-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });

            billItemsContainer.innerHTML = html;
            updateTotals(); // Always recalculate totals after updating display
        }

        /**
         * Calculates and updates the subtotal, tax, discount, and grand total.
         */
        function updateTotals() {
            const subtotal = selectedItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const taxRate = 0.18; // 18% GST
            const tax = subtotal * taxRate;
            const discountPercentage = parseFloat(document.getElementById('discount').value) || 0;
            const discountAmount = subtotal * (discountPercentage / 100);
            const finalAmount = subtotal + tax - discountAmount;

            document.getElementById('subtotal').textContent = '₹' + subtotal.toFixed(2);
            document.getElementById('tax').textContent = '₹' + tax.toFixed(2);
            document.getElementById('discountAmount').textContent = '-₹' + discountAmount.toFixed(2);
            document.getElementById('total').textContent = '₹' + finalAmount.toFixed(2);

            // Update hidden fields for form submission
            document.getElementById('subtotal_hidden').value = subtotal.toFixed(2);
            document.getElementById('tax_amount_hidden').value = tax.toFixed(2);
            document.getElementById('discount_percentage_hidden').value = discountPercentage.toFixed(2);
            document.getElementById('discount_amount_hidden').value = discountAmount.toFixed(2);
            document.getElementById('final_amount_hidden').value = finalAmount.toFixed(2);
            document.getElementById('bill_items_data').value = JSON.stringify(selectedItems);
        }

        /**
         * Updates the quantity of an item directly in the bill table.
         * @param {number} index - The index of the item in the selectedItems array.
         * @param {string} newQuantity - The new quantity value from the input field.
         */
        function updateBillItemQuantity(index, newQuantity) {
            newQuantity = parseInt(newQuantity);
            if (isNaN(newQuantity) || newQuantity < 1) {
                newQuantity = 1; // Default to 1 if invalid
            }
            selectedItems[index].quantity = newQuantity;
            updateBillDisplay(); // Re-render and recalculate
        }

        /**
         * Removes an item from the bill.
         * @param {number} index - The index of the item to remove.
         */
        function removeItem(index) {
            selectedItems.splice(index, 1);
            updateBillDisplay(); // Re-render and recalculate
        }

        /**
         * Validates the quantity input field to ensure it's at least 1.
         * @param {HTMLInputElement} input - The quantity input field.
         */
        function validateQuantity(input) {
            if (input.value < 1) input.value = 1;
        }

        /**
         * Clears all items from the bill and resets the form.
         */
        function clearBill() {
            if (confirm('Are you sure you want to clear the current bill?')) {
                selectedItems = [];
                document.getElementById('patient_id').value = ''; // Clear patient selection
                document.getElementById('discount').value = '0';
                document.getElementById('payment_method').value = ''; // Clear payment method
                document.getElementById('edit_bill_id').value = ''; // Clear edit ID
                editBillId = null;
                updateBillDisplay(); // Clear display and reset totals
            }
        }

        /**
         * Generates the printable bill content.
         */
        function printCurrentBill() {
            if (selectedItems.length === 0) {
                alert('Please add at least one item to generate a bill for printing.');
                return;
            }

            const patientSelect = document.getElementById('patient_id');
            const selectedPatientOption = patientSelect.options[patientSelect.selectedIndex];
            const patientName = selectedPatientOption ? selectedPatientOption.getAttribute('data-patient-name') : 'N/A';
            const patientCode = selectedPatientOption ? selectedPatientOption.textContent.split(' - ')[0] : 'N/A';
            const paymentMethod = document.getElementById('payment_method').value;

            if (!patientSelect.value) {
                alert('Please select a patient to generate a bill for printing.');
                return;
            }
            if (!paymentMethod) {
                alert('Please select a payment method to generate a bill for printing.');
                return;
            }

            const subtotal = parseFloat(document.getElementById('subtotal_hidden').value);
            const tax = parseFloat(document.getElementById('tax_amount_hidden').value);
            const discountPercentage = parseFloat(document.getElementById('discount_percentage_hidden').value);
            const discountAmount = parseFloat(document.getElementById('discount_amount_hidden').value);
            const finalAmount = parseFloat(document.getElementById('final_amount_hidden').value);

            // Use a temporary bill number for printing if not an existing bill
            const invoiceNo = editBillId ? `INV-${editBillData.bill_number}` : `TEMP-INV-${String(++billCounter).padStart(5, '0')}`;

            let billHTML = `
                <div class="mb-3">
                    <p class="mb-1"><strong>Patient Name:</strong> ${patientName}</p>
                    <p class="mb-1"><strong>Patient ID:</strong> ${patientCode}</p>
                    <p class="mb-1"><strong>Invoice No:</strong> ${invoiceNo}</p>
                    <p class="mb-1"><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                    <p class="mb-1"><strong>Time:</strong> ${new Date().toLocaleTimeString()}</p>
                    <p class="mb-1"><strong>Payment Method:</strong> ${paymentMethod}</p>
                </div>
                <table class="table table-bordered mb-3">
                    <thead>
                        <tr>
                            <th>Item Description</th>
                            <th class="text-right">Unit Price</th>
                            <th class="text-right">Quantity</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            selectedItems.forEach(item => {
                const itemTotal = item.price * item.quantity;
                billHTML += `
                    <tr>
                        <td>${item.name}</td>
                        <td class="text-right">₹${item.price.toFixed(2)}</td>
                        <td class="text-right">${item.quantity}</td>
                        <td class="text-right">₹${itemTotal.toFixed(2)}</td>
                    </tr>
                `;
            });

            billHTML += `
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-right font-weight-bold">Subtotal:</td>
                            <td class="text-right font-weight-bold">₹${subtotal.toFixed(2)}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right font-weight-bold">Tax (GST ${taxRate * 100}%):</td>
                            <td class="text-right font-weight-bold">₹${tax.toFixed(2)}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right font-weight-bold">Discount (${discountPercentage}%):</td>
                            <td class="text-right font-weight-bold">-₹${discountAmount.toFixed(2)}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right font-weight-bold h4">Grand Total:</td>
                            <td class="text-right font-weight-bold h4">₹${finalAmount.toFixed(2)}</td>
                        </tr>
                    </tfoot>
                </table>
            `;

            document.getElementById('printBill').innerHTML = billHTML;
            window.print(); // Trigger browser print dialog
        }
