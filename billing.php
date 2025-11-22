<?php
require_once 'db.php';
requireLogin();

// Fetch active patients for the dropdown
$patients = $pdo->query("SELECT id, patient_id, first_name, last_name FROM patients WHERE status = 'Active' ORDER BY first_name, last_name")->fetchAll();

// Sample items data (in a real application, this would come from a database)
$items = [
    ['id' => 'CONSULT', 'name' => 'Doctor Consultation', 'price' => 500.00, 'category' => 'Medical Services'],
    ['id' => 'LABTEST', 'name' => 'Full Blood Count Test', 'price' => 350.00, 'category' => 'Lab Tests'],
    ['id' => 'XRAY', 'name' => 'X-Ray (Chest)', 'price' => 750.00, 'category' => 'Diagnostics'],
    ['id' => 'MED_PAIN', 'name' => 'Pain Reliever (Tablet)', 'price' => 50.00, 'category' => 'Pharmacy'],
    ['id' => 'MED_ANTI', 'name' => 'Antibiotics (Course)', 'price' => 250.00, 'category' => 'Pharmacy'],
    ['id' => 'NURSE', 'name' => 'Nursing Care (Per Day)', 'price' => 1200.00, 'category' => 'Hospital Stay'],
    ['id' => 'ROOM_GEN', 'name' => 'General Ward (Per Day)', 'price' => 2000.00, 'category' => 'Hospital Stay'],
    ['id' => 'ROOM_PRIV', 'name' => 'Private Room (Per Day)', 'price' => 5000.00, 'category' => 'Hospital Stay'],
    ['id' => 'SURG_PROC', 'name' => 'Minor Surgical Procedure', 'price' => 8000.00, 'category' => 'Surgical Services'],
    ['id' => 'VACCINE', 'name' => 'Vaccination (Dose)', 'price' => 1500.00, 'category' => 'Preventive Care'],
    ['id' => 'PHYSIOTHER', 'name' => 'Physiotherapy Session', 'price' => 600.00, 'category' => 'Rehabilitation'],
];

$currentDateTime = date('F j, Y | h:i A');
$message = '';
$action = $_GET['action'] ?? '';
$billId = $_GET['id'] ?? '';
$editBillData = null; // To store data of the bill being edited

// Handle form submission for saving/updating bills
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_bill'])) {
    $patient_id = $_POST['patient_id'];
    $subtotal = $_POST['subtotal_hidden'];
    $tax_amount = $_POST['tax_amount_hidden'];
    $discount_percentage = $_POST['discount_percentage_hidden'];
    $discount_amount = $_POST['discount_amount_hidden'];
    $final_amount = $_POST['final_amount_hidden'];
    $payment_method = $_POST['payment_method']; // New: Payment method
    $bill_items_data = json_decode($_POST['bill_items_data'], true);
    $edit_bill_id = $_POST['edit_bill_id'] ?? null;

    try {
        $pdo->beginTransaction();

        if ($edit_bill_id) {
            // Update existing bill
            $stmt = $pdo->prepare("UPDATE bills SET patient_id = ?, total_amount = ?, discount = ?, tax_amount = ?, final_amount = ?, payment_method = ? WHERE id = ?");
            $stmt->execute([$patient_id, $subtotal, $discount_amount, $tax_amount, $final_amount, $payment_method, $edit_bill_id]);
            $current_bill_id = $edit_bill_id;

            // Delete old bill items
            $stmt = $pdo->prepare("DELETE FROM bill_items WHERE bill_id = ?");
            $stmt->execute([$current_bill_id]);
            $message = "Bill updated successfully!";
        } else {
            // Insert new bill
            $bill_number = generateUniqueId('BILL', $pdo, 'bills', 'bill_number');
            $stmt = $pdo->prepare("INSERT INTO bills (bill_number, patient_id, total_amount, discount, tax_amount, final_amount, payment_status, payment_method) VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)");
            $stmt->execute([$bill_number, $patient_id, $subtotal, $discount_amount, $tax_amount, $final_amount, $payment_method]);
            $current_bill_id = $pdo->lastInsertId();
            $message = "Bill generated successfully! Bill No: " . $bill_number;
        }

        // Insert bill items
        foreach ($bill_items_data as $item) {
            $stmt = $pdo->prepare("INSERT INTO bill_items (bill_id, description, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$current_bill_id, $item['name'], $item['quantity'], $item['price'], $item['price'] * $item['quantity']]);
        }

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Error saving bill: " . $e->getMessage();
    }
}

// Handle delete action
if ($action === 'delete' && $billId) {
    try {
        $pdo->beginTransaction();
        // Delete bill items first
        $stmt = $pdo->prepare("DELETE FROM bill_items WHERE bill_id = ?");
        $stmt->execute([$billId]);

        // Then delete the bill
        $stmt = $pdo->prepare("DELETE FROM bills WHERE id = ?");
        $stmt->execute([$billId]);
        $pdo->commit();
        $message = "Bill deleted successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Error deleting bill: " . $e->getMessage();
    }
}

// Handle status update action
if ($action === 'updatestatus' && $billId && isset($_GET['status'])) {
    $newStatus = $_GET['status'];
    try {
        $stmt = $pdo->prepare("UPDATE bills SET payment_status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $billId]);
        $message = "Bill status updated to '$newStatus'!";
    } catch (PDOException $e) {
        $message = "Error updating bill status: " . $e->getMessage();
    }
}


// Handle edit action - fetch bill data
if ($action === 'edit' && $billId) {
    $stmt = $pdo->prepare("SELECT b.*, p.first_name, p.last_name, p.patient_id as patient_code FROM bills b JOIN patients p ON b.patient_id = p.id WHERE b.id = ?");
    $stmt->execute([$billId]);
    $editBillData = $stmt->fetch();

    if ($editBillData) {
        $stmt = $pdo->prepare("SELECT description as name, quantity, unit_price as price FROM bill_items WHERE bill_id = ?");
        $stmt->execute([$billId]);
        $editBillData['items'] = $stmt->fetchAll();
    } else {
        $message = "Bill not found for editing.";
        $action = ''; // Reset action
    }
}

// Fetch all bills for display
$allBills = $pdo->query("
    SELECT b.*, p.first_name, p.last_name, p.patient_id as patient_code
    FROM bills b
    JOIN patients p ON b.patient_id = p.id
    ORDER BY b.created_at DESC
")->fetchAll();

$paymentMethods = ['Cash', 'Card', 'UPI', 'Net Banking', 'Cheque'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing System - Shree Sai Hospital</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Custom styles to enhance the look and feel */
        .bill-item-row:hover {
            background-color: #f8f9fa;
        }
        .selected {
            border-color: #007bff; /* Primary blue */
            background-color: #e9f5ff; /* Light blue */
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25); /* Focus ring effect */
        }
        /* Styles for print view */
        .print-area {
            display: none; /* Hidden by default */
            margin-top: 2rem;
        }
        @media print {
            body {
                font-size: 12px;
                -webkit-print-color-adjust: exact; /* For background colors to print */
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .print-area {
                display: block;
                page-break-before: always; /* Start print area on a new page */
            }
            .print-area table, .print-area th, .print-area td {
                border-color: #ccc !important; /* Ensure borders print */
            }
            /* Adjust margins for print */
            @page {
                margin: 1cm;
            }
        }
        /* New styles for bill list */
        .bill-list-table th, .bill-list-table td {
            padding: 0.8rem 1rem;
        }
        .bill-list-table .badge {
            font-size: 0.75em;
            padding: 0.3em 0.6em;
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>Shree Sai Hospital</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
                <li><a href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="billing.php" class="active"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <?php if (hasRole('admin')): ?>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <main class="main-content">
            <header class="main-header">
                <div class="header-left">
                    <button class="menu-toggle"><i class="fas fa-bars"></i></button>
                    <h1>Billing System</h1>
                </div>
                <div class="header-right">
                    <span class="user-info">Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong> (<?php echo ucfirst($_SESSION['user_role']); ?>)</span>
                    <span class="current-datetime"><i class="fas fa-clock"></i> <?php echo $currentDateTime; ?></span>
                    <a href="logout.php" class="btn btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="no-print">
                <div class="dashboard-sections">
                    <!-- Items Selection Section -->
                    <div class="section-card">
                        <h3><i class="fas fa-boxes"></i> Available Services/Items</h3>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-right">Price</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-center">Add</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                    <tr class="bill-item-row"
                                        data-id="<?= $item['id'] ?>"
                                        data-name="<?= htmlspecialchars($item['name']) ?>"
                                        data-price="<?= $item['price'] ?>">
                                        <td>
                                            <strong><?= $item['name'] ?></strong><br>
                                            <small class="text-muted"><?= $item['category'] ?></small>
                                        </td>
                                        <td class="text-right">₹<?= number_format($item['price'], 2) ?></td>
                                        <td class="text-center">
                                            <input type="number" min="1" value="1" class="quantity-input form-control form-control-sm"
                                                   onchange="validateQuantity(this)" oninput="validateQuantity(this)" style="width: 70px; display: inline-block;">
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-primary" onclick="addItemToBill(this.closest('.bill-item-row'))">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Bill Generation Section -->
                    <div class="section-card">
                        <h3><i class="fas fa-file-invoice-dollar"></i> Current Bill</h3>

                        <form id="billForm" method="POST">
                            <input type="hidden" name="edit_bill_id" id="edit_bill_id" value="<?= $editBillData['id'] ?? '' ?>">
                            <input type="hidden" name="subtotal_hidden" id="subtotal_hidden">
                            <input type="hidden" name="tax_amount_hidden" id="tax_amount_hidden">
                            <input type="hidden" name="discount_percentage_hidden" id="discount_percentage_hidden">
                            <input type="hidden" name="discount_amount_hidden" id="discount_amount_hidden">
                            <input type="hidden" name="final_amount_hidden" id="final_amount_hidden">
                            <input type="hidden" name="bill_items_data" id="bill_items_data">

                            <div class="form-group">
                                <label for="patient_id">Select Patient *</label>
                                <select id="patient_id" name="patient_id" class="form-control" required>
                                    <option value="">-- Select Patient --</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?= $patient['id'] ?>" data-patient-name="<?= htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']) ?>"
                                            <?= (isset($editBillData['patient_id']) && $editBillData['patient_id'] == $patient['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($patient['patient_id'] . ' - ' . $patient['first_name'] . ' ' . $patient['last_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="table-responsive mb-3">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="text-right">Price</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Total</th>
                                            <th class="text-center">Remove</th>
                                        </tr>
                                    </thead>
                                    <tbody id="billItems">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No items added yet. Click on items to add.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="card p-3">
                                <div class="row">
                                    <div class="col">
                                        <p class="mb-1">Subtotal:</p>
                                        <p class="mb-1">Tax (GST 18%):</p>
                                        <p class="mb-1">Discount (%):</p>
                                        <p class="mb-1">Discount Amount:</p>
                                        <h4 class="mt-2">Grand Total:</h4>
                                    </div>
                                    <div class="col text-right">
                                        <p class="mb-1" id="subtotal">₹0.00</p>
                                        <p class="mb-1" id="tax">₹0.00</p>
                                        <p class="mb-1">
                                            <input type="number" id="discount" min="0" max="100" value="0"
                                                   class="form-control form-control-sm text-right" onchange="updateTotals()" style="width: 80px; display: inline-block;"> %
                                        </p>
                                        <p class="mb-1 text-danger" id="discountAmount">-₹0.00</p>
                                        <h4 class="mt-2 text-success" id="total">₹0.00</h4>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <label for="payment_method">Payment Method *</label>
                                <select id="payment_method" name="payment_method" class="form-control" required>
                                    <option value="">-- Select Payment Method --</option>
                                    <?php foreach ($paymentMethods as $method): ?>
                                        <option value="<?= $method ?>" <?= (isset($editBillData['payment_method']) && $editBillData['payment_method'] == $method) ? 'selected' : '' ?>>
                                            <?= $method ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-actions mt-3">
                                <button type="submit" name="save_bill" class="btn btn-primary">
                                    <i class="fas fa-save"></i> <?= $editBillData ? 'Update Bill' : 'Generate Bill' ?>
                                </button>
                                <button type="button" onclick="clearBill()" class="btn btn-danger">
                                    <i class="fas fa-trash-alt"></i> Clear All
                                </button>
                                <button type="button" onclick="printCurrentBill()" class="btn btn-info">
                                    <i class="fas fa-print"></i> Print Bill
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- All Created Bills Section -->
                <div class="section-card mt-4">
                    <h3><i class="fas fa-history"></i> All Created Bills</h3>
                    <div class="table-responsive">
                        <table class="table table-striped bill-list-table">
                            <thead>
                                <tr>
                                    <th>Bill No.</th>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>Total Amount</th>
                                    <th>Discount</th>
                                    <th>Tax</th>
                                    <th>Final Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($allBills)): ?>
                                    <?php foreach ($allBills as $bill): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($bill['bill_number']) ?></strong></td>
                                            <td><?= htmlspecialchars($bill['first_name'] . ' ' . $bill['last_name']) ?><br><small><?= htmlspecialchars($bill['patient_code']) ?></small></td>
                                            <td><?= date('M j, Y', strtotime($bill['created_at'])) ?></td>
                                            <td>₹<?= number_format($bill['total_amount'], 2) ?></td>
                                            <td>₹<?= number_format($bill['discount'], 2) ?></td>
                                            <td>₹<?= number_format($bill['tax_amount'], 2) ?></td>
                                            <td><strong>₹<?= number_format($bill['final_amount'], 2) ?></strong></td>
                                            <td><?= htmlspecialchars($bill['payment_method']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $bill['payment_status'] === 'Paid' ? 'success' : ($bill['payment_status'] === 'Pending' ? 'warning' : 'info') ?>">
                                                    <?= htmlspecialchars($bill['payment_status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="table-actions">
                                                    <a href="billing.php?action=edit&id=<?= $bill['id'] ?>" class="btn btn-sm btn-primary" title="Edit Bill"><i class="fas fa-edit"></i></a>
                                                    <?php if ($bill['payment_status'] === 'Pending'): ?>
                                                        <a href="billing.php?action=updatestatus&id=<?= $bill['id'] ?>&status=Paid" class="btn btn-sm btn-success" title="Mark as Paid" onclick="return confirm('Mark this bill as Paid?')"><i class="fas fa-check"></i></a>
                                                    <?php else: ?>
                                                        <a href="billing.php?action=updatestatus&id=<?= $bill['id'] ?>&status=Pending" class="btn btn-sm btn-warning" title="Mark as Pending" onclick="return confirm('Mark this bill as Pending?')"><i class="fas fa-hourglass-half"></i></a>
                                                    <?php endif; ?>
                                                    <a href="billing.php?action=delete&id=<?= $bill['id'] ?>" class="btn btn-sm btn-danger" title="Delete Bill" onclick="return confirm('Are you sure you want to delete this bill (<?= htmlspecialchars($bill['bill_number']) ?>)? This action cannot be undone.')"><i class="fas fa-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center">No bills created yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Print Area (hidden by default, shown only on print) -->
            <div class="print-area">
                <div class="text-center mb-4">
                    <h2 class="page-title mb-1">Shree Sai Hospital</h2>
                    <p class="text-muted">123 Health Lane, Wellness City - 560001</p>
                    <p class="text-muted">Phone: +91 98765 43210 | Email: info@shreesaihospital.com</p>
                    <h3 class="mt-3 mb-2 border-bottom pb-2">INVOICE</h3>
                </div>
                <div id="printBill">
                    <!-- Bill content will be generated here for printing -->
                </div>
                <div class="text-center mt-4 text-muted text-sm">
                    <p>Thank you for your visit!</p>
                    <p>This is a computer generated invoice, no signature is required.</p>
                </div>
            </div>
        </main>
    </div>

    <script src="js/script.js"></script>
    <script src="js/bill.js"></script>
</body>
</html>
