<?php
require_once 'db.php';
requireLogin();

// Handle report filtering
$reportType = $_GET['report'] ?? 'overview';
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Default to start of current month
$endDate = $_GET['end_date'] ?? date('Y-m-t');      // Default to end of current month
$doctorId = $_GET['doctor_id'] ?? '';

$reportData = [];
$reportTitle = "Reports Overview";

// Fetch data based on report type
switch ($reportType) {
    case 'financial':
        $reportTitle = "Financial Report";
        // Income from paid bills within date range
        $query = "SELECT COUNT(*) as total_bills, COALESCE(SUM(final_amount), 0) as total_income FROM bills WHERE payment_status = 'Paid' AND created_at BETWEEN ? AND ?";
        $params = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $reportData['financial'] = $stmt->fetch();

        // Bills by status
        $statusQuery = "SELECT payment_status, COUNT(*) as count FROM bills WHERE created_at BETWEEN ? AND ? GROUP BY payment_status";
        $stmt = $pdo->prepare($statusQuery);
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $reportData['bill_status'] = $stmt->fetchAll();
        break;

    case 'appointments':
        $reportTitle = "Appointments Report";
        $query = "SELECT status, COUNT(*) as count FROM appointments WHERE appointment_date BETWEEN ? AND ?";
        $params = [$startDate, $endDate];
        if ($doctorId) {
            $query .= " AND doctor_id = ?";
            $params[] = $doctorId;
        }
        $query .= " GROUP BY status";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $reportData['appointment_stats'] = $stmt->fetchAll();

        // Top 5 patients with most appointments
        $patientQuery = "
            SELECT p.patient_id, p.first_name, p.last_name, COUNT(a.id) as appointment_count
            FROM appointments a
            INNER JOIN patients p ON a.patient_id = p.id
            WHERE a.appointment_date BETWEEN ? AND ?
            GROUP BY a.patient_id
            ORDER BY appointment_count DESC
            LIMIT 5
        ";
        $stmt = $pdo->prepare($patientQuery);
        $stmt->execute([$startDate, $endDate]);
        $reportData['top_patients'] = $stmt->fetchAll();
        break;

    case 'patients':
        $reportTitle = "Patients Report";
        // New patients registered in the period
        $query = "SELECT COUNT(*) as new_patients FROM patients WHERE created_at BETWEEN ? AND ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $reportData['new_patients'] = $stmt->fetch()['new_patients'];

        // Total patients
        $totalQuery = "SELECT COUNT(*) as total_patients FROM patients";
        $reportData['total_patients'] = $pdo->query($totalQuery)->fetch()['total_patients'];

        // Patients by gender
        $genderQuery = "SELECT gender, COUNT(*) as count FROM patients GROUP BY gender";
        $reportData['patients_by_gender'] = $pdo->query($genderQuery)->fetchAll();
        break;

    default: // 'overview'
        $reportTitle = "Reports Overview";
        // Quick stats for dashboard-like overview
        $today = date('Y-m-d');
        // Today's appointments
        $todayApps = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = ?");
        $todayApps->execute([$today]);
        $reportData['today_appointments'] = $todayApps->fetch()['count'];

        // Pending bills
        $pendingBills = $pdo->query("SELECT COUNT(*) as count FROM bills WHERE payment_status = 'Pending'");
        $reportData['pending_bills'] = $pendingBills->fetch()['count'];

        // New patients this month
        $newThisMonth = $pdo->prepare("SELECT COUNT(*) as count FROM patients WHERE created_at BETWEEN ? AND ?");
        $newThisMonth->execute([date('Y-m-01') . ' 00:00:00', date('Y-m-t') . ' 23:59:59']);
        $reportData['new_patients_month'] = $newThisMonth->fetch()['count'];
        break;
}

// Get doctors for filter dropdown
$doctors = $pdo->query("SELECT id, first_name, last_name FROM doctors ORDER BY first_name, last_name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $reportTitle; ?> - Hospital System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header"><h2>Shree Sai Hospital</h2></div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
                <li><a href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <?php if (hasRole('admin')): ?>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <main class="main-content">
            <header class="header">
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                    <span>(<?php echo ucfirst($_SESSION['user_role']); ?>)</span>
                </div>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </header>

            <div class="page-header">
                <h1 class="page-title"><?php echo $reportTitle; ?></h1>
            </div>

            <!-- Report Filter Form -->
            <div class="card mb-3">
                <h3>Filter Reports</h3>
                <form method="GET" class="row">
                    <div class="form-group">
                        <label for="report">Report Type</label>
                        <select id="report" name="report" class="form-control">
                            <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>Overview</option>
                            <option value="financial" <?php echo $reportType === 'financial' ? 'selected' : ''; ?>>Financial</option>
                            <option value="appointments" <?php echo $reportType === 'appointments' ? 'selected' : ''; ?>>Appointments</option>
                            <option value="patients" <?php echo $reportType === 'patients' ? 'selected' : ''; ?>>Patients</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
                    </div>
                    <?php if ($reportType === 'appointments'): ?>
                    <div class="form-group">
                        <label for="doctor_id">Doctor (Optional)</label>
                        <select id="doctor_id" name="doctor_id" class="form-control">
                            <option value="">All Doctors</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?php echo $doc['id']; ?>" <?php echo $doctorId == $doc['id'] ? 'selected' : ''; ?>>
                                    Dr. <?php echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Generate Report</button>
                    </div>
                </form>
            </div>

            <!-- Display Report Data -->
            <div class="card">
                <h3>Report Results: <?php echo date('M j, Y', strtotime($startDate)); ?> to <?php echo date('M j, Y', strtotime($endDate)); ?></h3>

                <?php if ($reportType === 'overview'): ?>
                    <div class="dashboard-grid">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Today's Appointments</h3>
                                <i class="fas fa-calendar-day card-icon"></i>
                            </div>
                            <div class="card-value"><?php echo $reportData['today_appointments']; ?></div>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Pending Bills</h3>
                                <i class="fas fa-file-invoice card-icon"></i>
                            </div>
                            <div class="card-value"><?php echo $reportData['pending_bills']; ?></div>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">New Patients (This Month)</h3>
                                <i class="fas fa-user-plus card-icon"></i>
                            </div>
                            <div class="card-value"><?php echo $reportData['new_patients_month']; ?></div>
                        </div>
                    </div>

                <?php elseif ($reportType === 'financial'): ?>
                    <div class="row">
                        <div class="col">
                            <h4>Financial Summary</h4>
                            <p><strong>Total Income:</strong> ₹<?php echo number_format($reportData['financial']['total_income'], 2); ?></p>
                            <p><strong>Total Paid Bills:</strong> <?php echo $reportData['financial']['total_bills']; ?></p>
                        </div>
                        <div class="col">
                            <h4>Bills by Status</h4>
                            <ul>
                                <?php if (!empty($reportData['bill_status'])): ?>
                                    <?php foreach ($reportData['bill_status'] as $status): ?>
                                        <li><strong><?php echo $status['payment_status']; ?>:</strong> <?php echo $status['count']; ?> bills</li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>No bill data found for this period.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                <?php elseif ($reportType === 'appointments'): ?>
                    <div class="row">
                        <div class="col">
                            <h4>Appointment Statistics</h4>
                            <?php if (!empty($reportData['appointment_stats'])): ?>
                                <ul>
                                    <?php foreach ($reportData['appointment_stats'] as $stat): ?>
                                        <li><strong><?php echo $stat['status']; ?>:</strong> <?php echo $stat['count']; ?> appointments</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p>No appointment data found for this period.</p>
                            <?php endif; ?>
                        </div>
                        <div class="col">
                            <h4>Top 5 Patients (Most Appointments)</h4>
                            <?php if (!empty($reportData['top_patients'])): ?>
                                <ul>
                                    <?php foreach ($reportData['top_patients'] as $patient): ?>
                                        <li><strong><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?> (<?php echo $patient['patient_id']; ?>):</strong> <?php echo $patient['appointment_count']; ?> appts</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p>No patient data found for this period.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php elseif ($reportType === 'patients'): ?>
                    <div class="row">
                        <div class="col">
                            <h4>Patient Statistics</h4>
                            <p><strong>New Patients (This Period):</strong> <?php echo $reportData['new_patients']; ?></p>
                            <p><strong>Total Patients (Overall):</strong> <?php echo $reportData['total_patients']; ?></p>
                        </div>
                        <div class="col">
                            <h4>Patients by Gender</h4>
                            <?php if (!empty($reportData['patients_by_gender'])): ?>
                                <ul>
                                    <?php foreach ($reportData['patients_by_gender'] as $gender): ?>
                                        <li><strong><?php echo $gender['gender'] ?: 'Not Specified'; ?>:</strong> <?php echo $gender['count']; ?> patients</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p>No gender data available.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
    <script src="js/script.js"></script>
</body>
</html>
