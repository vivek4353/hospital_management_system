<?php
require_once 'db.php';
requireLogin();

$action = $_GET['action'] ?? '';
$doctorId = $_GET['id'] ?? '';
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        try {
            $data = [
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'specialization' => trim($_POST['specialization']),
                'phone' => trim($_POST['phone']),
                'email' => trim($_POST['email']),
                'address' => trim($_POST['address']),
                'qualification' => trim($_POST['qualification']),
                'experience_years' => (int)$_POST['experience_years'],
                'consultation_fee' => (float)$_POST['consultation_fee'],
                'available_days' => implode(',', $_POST['available_days'] ?? []),
                'available_time' => $_POST['available_time'],
                'status' => $_POST['status'] ?? 'Active' // Added status
            ];

            if ($action === 'add') {
                $doctorId = generateUniqueId('DOC', $pdo, 'doctors', 'doctor_id');
                $data['doctor_id'] = $doctorId;
                
                $columns = implode(', ', array_keys($data));
                $placeholders = ':' . implode(', :', array_keys($data));
                
                $stmt = $pdo->prepare("INSERT INTO doctors ($columns) VALUES ($placeholders)");
                $stmt->execute($data);
                
                $message = "Doctor added successfully! Doctor ID: $doctorId";
                $action = ''; // Reset action to show list
                
            } elseif ($action === 'edit' && $doctorId) {
                $setClause = '';
                foreach ($data as $key => $value) {
                    $setClause .= "$key = :$key, ";
                }
                $setClause = rtrim($setClause, ', ');
                
                $data['id'] = $doctorId;
                $stmt = $pdo->prepare("UPDATE doctors SET $setClause WHERE id = :id");
                $stmt->execute($data);
                
                $message = "Doctor updated successfully!";
                $action = ''; // Reset action to show list
            }
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    }
}

// Handle delete action
if ($action === 'delete' && $doctorId) {
    try {
        $stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
        $stmt->execute([$doctorId]);
        $message = "Doctor deleted successfully!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Get doctor data for editing
$doctor = null;
if ($action === 'edit' && $doctorId) {
    $stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
    $stmt->execute([$doctorId]);
    $doctor = $stmt->fetch();
    if ($doctor && $doctor['available_days']) {
        $doctor['available_days_array'] = explode(',', $doctor['available_days']);
    }
}

// Get all doctors for listing
$doctors = [];
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("
        SELECT * FROM doctors 
        WHERE first_name LIKE ? OR last_name LIKE ? OR doctor_id LIKE ? OR specialization LIKE ?
        ORDER BY created_at DESC
    ");
    $searchTerm = "%$search%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
} else {
    $stmt = $pdo->query("SELECT * FROM doctors ORDER BY created_at DESC");
}
$doctors = $stmt->fetchAll();

$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$timeSlots = [
    '09:00-12:00' => 'Morning (9 AM - 12 PM)',
    '14:00-17:00' => 'Afternoon (2 PM - 5 PM)',
    '18:00-21:00' => 'Evening (6 PM - 9 PM)',
    '09:00-17:00' => 'Full Day (9 AM - 5 PM)'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors - Hospital Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Shree Sai Hospital</h2>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
                <li><a href="doctors.php" class="active"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <?php if (hasRole('admin')): ?>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="user-info">
                    <span class="user-welcome">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                    <span class="user-role">(<?php echo ucfirst($_SESSION['user_role']); ?>)</span>
                </div>
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </header>

            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">Doctor Management</h1>
                <a href="doctors.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Doctor
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <?php if ($action === 'add' || $action === 'edit'): ?>
                <div class="card">
                    <h2 class="mb-2"><?php echo $action === 'add' ? 'Add New Doctor' : 'Edit Doctor'; ?></h2>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col">
                                <div class="form-group">
                                    <label for="first_name">First Name *</label>
                                    <input type="text" id="first_name" name="first_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['first_name'] ?? ''); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="last_name">Last Name *</label>
                                    <input type="text" id="last_name" name="last_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['last_name'] ?? ''); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="specialization">Specialization *</label>
                                    <input type="text" id="specialization" name="specialization" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['specialization'] ?? ''); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="qualification">Qualification</label>
                                    <input type="text" id="qualification" name="qualification" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['qualification'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="col">
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['phone'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['email'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="experience_years">Experience (Years)</label>
                                    <input type="number" id="experience_years" name="experience_years" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['experience_years'] ?? ''); ?>" min="0">
                                </div>

                                <div class="form-group">
                                    <label for="consultation_fee">Consultation Fee (₹)</label>
                                    <input type="number" id="consultation_fee" name="consultation_fee" class="form-control" 
                                           value="<?php echo htmlspecialchars($doctor['consultation_fee'] ?? ''); ?>" step="0.01" min="0">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($doctor['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Available Days *</label>
                            <div class="checkbox-group">
                                <?php foreach ($daysOfWeek as $day): ?>
                                    <label style="display: inline-block; margin-right: 15px;">
                                        <input type="checkbox" name="available_days[]" value="<?php echo $day; ?>"
                                            <?php echo (isset($doctor['available_days_array']) && in_array($day, $doctor['available_days_array'])) ? 'checked' : ''; ?>>
                                        <?php echo $day; ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="available_time">Available Time Slot *</label>
                            <select id="available_time" name="available_time" class="form-control" required>
                                <option value="">Select Time Slot</option>
                                <?php foreach ($timeSlots as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" 
                                        <?php echo ($doctor['available_time'] ?? '') === $value ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="status">Status *</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="Active" <?php echo ($doctor['status'] ?? 'Active') === 'Active' ? 'selected' : ''; ?>>Active</option>
                                <option value="Inactive" <?php echo ($doctor['status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Add Doctor' : 'Update Doctor'; ?>
                            </button>
                            <a href="doctors.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>

            <!-- Doctors List -->
            <?php else: ?>
                <!-- Search Form -->
                <div class="card mb-3">
                    <form method="GET" class="row">
                        <div class="form-group" style="flex: 1;">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search by name, doctor ID, or specialization..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if ($search): ?>
                                <a href="doctors.php" class="btn btn-secondary">Clear</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Doctors Table -->
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Doctor ID</th>
                                <th>Name</th>
                                <th>Specialization</th>
                                <th>Experience</th>
                                <th>Fee</th>
                                <th>Available Days</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($doctors): ?>
                                <?php foreach ($doctors as $doc): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($doc['doctor_id']); ?></td>
                                        <td>Dr. <?php echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($doc['specialization']); ?></td>
                                        <td><?php echo $doc['experience_years'] ? $doc['experience_years'] . ' years' : 'N/A'; ?></td>
                                        <td>'&#8377'<?php echo number_format($doc['consultation_fee'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($doc['available_days']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $doc['status'] === 'Active' ? 'success' : 'secondary'; ?>">
                                                <?php echo htmlspecialchars($doc['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="doctors.php?action=edit&id=<?php echo $doc['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="doctors.php?action=delete&id=<?php echo $doc['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this doctor?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No doctors found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
