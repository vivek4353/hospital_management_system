<?php
require_once 'db.php';
requireLogin();
// Restrict user access if needed? (e.g., only admin/reception can manage all apps)
// if (!hasRole('admin') && !hasRole('receptionist')) { ... redirect ... }

$action = $_GET['action'] ?? '';
$appointmentId = $_GET['id'] ?? '';
$message = '';

// Handle form submissions (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        try {
            $data = [
                'patient_id' => (int)$_POST['patient_id'],
                'doctor_id' => (int)$_POST['doctor_id'],
                'appointment_date' => $_POST['appointment_date'],
                'appointment_time' => $_POST['appointment_time'],
                'status' => $_POST['status'],
                'reason' => trim($_POST['reason']),
                'notes' => trim($_POST['notes'] ?? '') // Use empty string if not set
            ];

            if ($action === 'add') {
                $appointmentCode = generateUniqueId('APP', $pdo, 'appointments', 'appointment_id');
                $data['appointment_id'] = $appointmentCode;

                $columns = implode(', ', array_keys($data));
                $placeholders = ':' . implode(', :', array_keys($data));

                $stmt = $pdo->prepare("INSERT INTO appointments ($columns) VALUES ($placeholders)");
                $stmt->execute($data);

                $message = "Appointment scheduled successfully! ID: $appointmentCode";
                $action = ''; // Reset action to show list

            } elseif ($action === 'edit' && $appointmentId) {
                $setClause = '';
                foreach ($data as $key => $value) {
                    $setClause .= "$key = :$key, ";
                }
                $setClause = rtrim($setClause, ', ');

                $data['id'] = $appointmentId;
                $stmt = $pdo->prepare("UPDATE appointments SET $setClause WHERE id = :id");
                $stmt->execute($data);

                $message = "Appointment updated successfully!";
                $action = ''; // Reset action to show list
            }
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    }
}

// Handle delete action
if ($action === 'delete' && $appointmentId) {
    try {
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$appointmentId]);
        $message = "Appointment deleted successfully!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Handle status change (e.g., mark as completed/cancelled)
if ($action === 'updatestatus' && $appointmentId && isset($_GET['status'])) {
    $newStatus = $_GET['status'];
    try {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $appointmentId]);
        $message = "Appointment status updated to '$newStatus'!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Get appointment data for editing
$appointment = null;
if (($action === 'edit' || $action === 'view') && $appointmentId) {
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
    $stmt->execute([$appointmentId]);
    $appointment = $stmt->fetch();
}

// Get all appointments for listing with filters
$appointments = [];
$filterStatus = $_GET['filter'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';
$doctorFilter = $_GET['doctor'] ?? '';

// Build the query with joins for patient and doctor names
$query = "
    SELECT a.*, 
           p.first_name as patient_first_name, p.last_name as patient_last_name, p.patient_id as patient_code,
           d.first_name as doctor_first_name, d.last_name as doctor_last_name, d.doctor_id as doctor_code
    FROM appointments a
    INNER JOIN patients p ON a.patient_id = p.id
    INNER JOIN doctors d ON a.doctor_id = d.id
";

$params = [];
$whereConditions = [];

if ($searchQuery) {
    $whereConditions[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR p.patient_id LIKE ? OR d.first_name LIKE ? OR d.last_name LIKE ? OR a.appointment_id LIKE ? OR a.reason LIKE ?)";
    $searchTerm = "%$searchQuery%";
    // Add multiple parameters for the search term
    $params = array_merge($params, array_fill(0, 7, $searchTerm));
}

if ($filterStatus !== 'all') {
    $whereConditions[] = "a.status = ?";
    $params[] = $filterStatus;
}

if ($doctorFilter) {
    $whereConditions[] = "a.doctor_id = ?";
    $params[] = (int)$doctorFilter;
}

if (!empty($whereConditions)) {
    $query .= " WHERE " . implode(" AND ", $whereConditions);
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC"; // Show latest first

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get patients and doctors for dropdowns (filtered by 'Active' status)
$patients = $pdo->query("SELECT id, patient_id, first_name, last_name FROM patients WHERE status = 'Active' ORDER BY first_name, last_name")->fetchAll();
$doctors = $pdo->query("SELECT id, doctor_id, first_name, last_name, specialization FROM doctors WHERE status = 'Active' ORDER BY first_name, last_name")->fetchAll();
$allDoctors = $pdo->query("SELECT id, doctor_id, first_name, last_name FROM doctors ORDER BY first_name, last_name")->fetchAll(); // For filter dropdown

$appointmentStatuses = ['Scheduled', 'Confirmed', 'In Progress', 'Completed', 'Cancelled', 'No-Show'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management - Hospital System</title>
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
                <li><a href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li><a href="appointments.php" class="active"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <?php if (hasRole('admin')): ?>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                    <span>(<?php echo ucfirst($_SESSION['user_role']); ?>)</span>
                </div>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </header>

            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">Appointment Management</h1>
                <a href="appointments.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> New Appointment</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <?php if ($action === 'add' || $action === 'edit'): ?>
                <div class="card">
                    <h2><?php echo $action === 'add' ? 'Schedule New Appointment' : 'Edit Appointment'; ?></h2>
                    <form method="POST">
                        <div class="row">
                            <div class="col">
                                <div class="form-group">
                                    <label for="patient_id">Patient *</label>
                                    <select id="patient_id" name="patient_id" class="form-control" required>
                                        <option value="">-- Select Patient --</option>
                                        <?php foreach ($patients as $patient): ?>
                                            <option value="<?php echo $patient['id']; ?>" <?php echo (isset($appointment['patient_id']) && $appointment['patient_id'] == $patient['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($patient['patient_id'] . ' - ' . $patient['first_name'] . ' ' . $patient['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="doctor_id">Doctor *</label>
                                    <select id="doctor_id" name="doctor_id" class="form-control" required>
                                        <option value="">-- Select Doctor --</option>
                                        <?php foreach ($doctors as $doctor): ?>
                                            <option value="<?php echo $doctor['id']; ?>" <?php echo (isset($appointment['doctor_id']) && $appointment['doctor_id'] == $doctor['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars('Dr. ' . $doctor['first_name'] . ' ' . $doctor['last_name'] . ' (' . $doctor['specialization'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col">
                                <div class="form-group">
                                    <label for="appointment_date">Date *</label>
                                    <input type="date" id="appointment_date" name="appointment_date" class="form-control" value="<?php echo $appointment['appointment_date'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="appointment_time">Time *</label>
                                    <input type="time" id="appointment_time" name="appointment_time" class="form-control" value="<?php echo $appointment['appointment_time'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <div class="form-group">
                                    <label for="status">Status *</label>
                                    <select id="status" name="status" class="form-control" required>
                                        <?php foreach ($appointmentStatuses as $status): ?>
                                            <option value="<?php echo $status; ?>" <?php echo (isset($appointment['status']) && $appointment['status'] === $status) ? 'selected' : (($status === 'Scheduled' && !isset($appointment['status'])) ? 'selected' : ''); ?>>
                                                <?php echo $status; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col">
                                <div class="form-group">
                                    <label for="reason">Reason for Visit *</label>
                                    <input type="text" id="reason" name="reason" class="form-control" value="<?php echo htmlspecialchars($appointment['reason'] ?? ''); ?>" required placeholder="e.g., Routine Checkup, Fever">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes (Optional)</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="Any additional notes..."><?php echo htmlspecialchars($appointment['notes'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Schedule Appointment' : 'Update Appointment'; ?>
                            </button>
                            <a href="appointments.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>

            <!-- Appointment List / Main View -->
            <?php else: ?>
                <!-- Search and Filter Section -->
                <div class="card mb-3">
                    <h3>Search & Filter Appointments</h3>
                    <form method="GET" class="row">
                        <div class="form-group" style="flex: 2;">
                            <input type="text" name="search" class="form-control" placeholder="Search patient, doctor, ID, or reason..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                        </div>
                        <div class="form-group">
                            <select name="filter" class="form-control">
                                <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                <?php foreach ($appointmentStatuses as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo $filterStatus === $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <select name="doctor" class="form-control">
                                <option value="">All Doctors</option>
                                <?php foreach ($allDoctors as $doc): ?>
                                    <option value="<?php echo $doc['id']; ?>" <?php echo $doctorFilter == $doc['id'] ? 'selected' : ''; ?>>
                                        Dr. <?php echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filters</button>
                            <a href="appointments.php" class="btn btn-secondary">Clear</a>
                        </div>
                    </form>
                </div>

                <!-- Appointments Table -->
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date & Time</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($appointments)): ?>
                                <?php foreach ($appointments as $apt): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($apt['appointment_id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($apt['patient_first_name'] . ' ' . $apt['patient_last_name']); ?><br><small><?php echo htmlspecialchars($apt['patient_code']); ?></small></td>
                                        <td>Dr. <?php echo htmlspecialchars($apt['doctor_first_name'] . ' ' . $apt['doctor_last_name']); ?></td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($apt['appointment_date'])); ?><br>
                                            <small><?php echo date('g:i A', strtotime($apt['appointment_time'])); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($apt['reason']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php
                                                switch($apt['status']) {
                                                    case 'Scheduled': echo 'info'; break;
                                                    case 'Confirmed': echo 'primary'; break;
                                                    case 'In Progress': echo 'warning'; break;
                                                    case 'Completed': echo 'success'; break;
                                                    case 'Cancelled': echo 'danger'; break;
                                                    case 'No-Show': echo 'secondary'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>"><?php echo $apt['status']; ?></span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="appointments.php?action=edit&id=<?php echo $apt['id']; ?>" class="btn btn-sm btn-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                                <?php if ($apt['status'] === 'Scheduled' || $apt['status'] === 'Confirmed'): ?>
                                                    <a href="appointments.php?action=updatestatus&id=<?php echo $apt['id']; ?>&status=Completed" class="btn btn-sm btn-success" title="Mark Completed" onclick="return confirm('Mark this appointment as Completed?')"><i class="fas fa-check"></i></a>
                                                    <a href="appointments.php?action=updatestatus&id=<?php echo $apt['id']; ?>&status=Cancelled" class="btn btn-sm btn-danger" title="Cancel" onclick="return confirm('Cancel this appointment?')"><i class="fas fa-times"></i></a>
                                                <?php endif; ?>
                                                <a href="appointments.php?action=delete&id=<?php echo $apt['id']; ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this appointment?')"><i class="fas fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No appointments found.</td>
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
