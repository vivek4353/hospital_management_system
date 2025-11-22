<?php
require_once 'db.php';
requireLogin();

$currentDateTime = date('F j, Y | h:i A');

// Get statistics
$stats = [];

// Total Patients
$stmt = $pdo->query("SELECT COUNT(*) as count FROM patients");
$stats['patients'] = $stmt->fetch()['count'];

// Total Doctors
$stmt = $pdo->query("SELECT COUNT(*) as count FROM doctors");
$stats['doctors'] = $stmt->fetch()['count'];

// Today's Appointments
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = ? AND status = 'Scheduled'");
$stmt->execute([$today]);
$stats['appointments_today'] = $stmt->fetch()['count'];

// Doctors Available Today
$currentDay = date('l');
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM doctors WHERE available_days LIKE ? AND status = 'Active'");
$stmt->execute(["%$currentDay%"]);
$stats['doctors_available'] = $stmt->fetch()['count'];

// Total Income (from paid bills)
$stmt = $pdo->query("SELECT COALESCE(SUM(final_amount), 0) as total FROM bills WHERE payment_status = 'Paid'");
$stats['income'] = $stmt->fetch()['total'];

// Pending Bills Count
$stmt = $pdo->query("SELECT COUNT(*) as count FROM bills WHERE payment_status = 'Pending'");
$stats['pending_bills'] = $stmt->fetch()['count'];

// Upcoming Appointments (next 7 days)
$next7Days = date('Y-m-d', strtotime('+7 days'));
$stmt = $pdo->prepare("
    SELECT a.appointment_date, a.appointment_time, a.status,
           p.first_name as patient_first, p.last_name as patient_last,
           d.first_name as doctor_first, d.last_name as doctor_last
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.appointment_date BETWEEN ? AND ? AND a.status IN ('Scheduled', 'Confirmed')
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 5
");
$stmt->execute([$today, $next7Days]);
$upcomingAppointments = $stmt->fetchAll();

// Recent Patients
$stmt = $pdo->query("
    SELECT patient_id, first_name, last_name, phone, created_at 
    FROM patients 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recentPatients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hospital Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>Shree Sai Hospital</h3>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
                <li><a href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="billing.php"><i class="fas fa-file-invoice-dollar"></i> Billing</a></li>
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
                    <h1>Dashboard</h1>
                </div>
                <div class="header-right">
                    <span class="user-info">Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong> (<?php echo ucfirst($_SESSION['user_role']); ?>)</span>
                    <span class="current-datetime"><i class="fas fa-clock"></i> <?php echo $currentDateTime; ?></span>
                    <a href="logout.php" class="btn btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>

            <section class="dashboard-cards">
                <div class="card-item">
                    <div class="card-icon-box"><i class="fas fa-user-injured"></i></div>
                    <div class="card-content">
                        <span class="card-title">Total Patients</span>
                        <span class="card-value"><?php echo $stats['patients']; ?></span>
                    </div>
                </div>
                <div class="card-item">
                    <div class="card-icon-box"><i class="fas fa-user-md"></i></div>
                    <div class="card-content">
                        <span class="card-title">Total Doctors</span>
                        <span class="card-value"><?php echo $stats['doctors']; ?></span>
                    </div>
                </div>
                <div class="card-item">
                    <div class="card-icon-box"><i class="fas fa-calendar-day"></i></div>
                    <div class="card-content">
                        <span class="card-title">Today's Appointments</span>
                        <span class="card-value"><?php echo $stats['appointments_today']; ?></span>
                    </div>
                </div>
                <div class="card-item">
                    <div class="card-icon-box"><i class="fas fa-user-check"></i></div>
                    <div class="card-content">
                        <span class="card-title">Doctors Available Today</span>
                        <span class="card-value"><?php echo $stats['doctors_available']; ?></span>
                    </div>
                </div>
                <div class="card-item">
                    <div class="card-icon-box"><i class="fas fa-dollar-sign"></i></div>
                    <div class="card-content">
                        <span class="card-title">Total Income</span>
                        <span class="card-value">₹<?php echo number_format($stats['income'], 2); ?></span>
                    </div>
                </div>
                <div class="card-item">
                    <div class="card-icon-box"><i class="fas fa-file-invoice"></i></div>
                    <div class="card-content">
                        <span class="card-title">Pending Bills</span>
                        <span class="card-value"><?php echo $stats['pending_bills']; ?></span>
                    </div>
                </div>
            </section>

            <section class="dashboard-sections">
                <div class="section-card">
                    <h3><i class="fas fa-bell"></i> Notifications & Alerts</h3>
                    <div class="notifications-list">
                        <?php if ($stats['appointments_today'] > 0): ?>
                            <div class="alert alert-info">
                                You have <strong><?php echo $stats['appointments_today']; ?></strong> appointments scheduled for today.
                                <a href="appointments.php?filter=Scheduled&search=<?php echo $today; ?>" class="btn btn-sm btn-info">View</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($stats['pending_bills'] > 0): ?>
                            <div class="alert alert-warning">
                                There are <strong><?php echo $stats['pending_bills']; ?></strong> pending bills.
                                <a href="billing.php?filter=pending" class="btn btn-sm btn-warning">View</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($stats['appointments_today'] == 0 && $stats['pending_bills'] == 0): ?>
                            <div class="alert alert-success">
                                No urgent notifications at the moment.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="section-card">
                    <h3><i class="fas fa-calendar-alt"></i> Upcoming Appointments</h3>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($upcomingAppointments)): ?>
                                    <?php foreach ($upcomingAppointments as $appt): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?></td>
                                            <td><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></td>
                                            <td><?php echo htmlspecialchars($appt['patient_first'] . ' ' . $appt['patient_last']); ?></td>
                                            <td>Dr. <?php echo htmlspecialchars($appt['doctor_first'] . ' ' . $appt['doctor_last']); ?></td>
                                            <td><span class="badge badge-info"><?php echo $appt['status']; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center">No upcoming appointments.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="section-card">
                    <h3><i class="fas fa-users"></i> Recent Patients</h3>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentPatients)): ?>
                                    <?php foreach ($recentPatients as $patient): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($patient['patient_id']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($patient['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center">No patients registered yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="section-card">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <div class="quick-actions-grid">
                        <a href="patients.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add Patient</a>
                        <a href="doctors.php?action=add" class="btn btn-success"><i class="fas fa-user-md"></i> Add Doctor</a>
                        <a href="appointments.php?action=add" class="btn btn-info"><i class="fas fa-calendar-plus"></i> Book Appointment</a>
                        <a href="billing.php?action=add" class="btn btn-warning"><i class="fas fa-file-invoice"></i> Create Bill</a>
                    </div>
                </div>
            </section>
        </main>
    </div>
    <script src="js/script.js"></script>
</body>
</html>
