<?php
require_once 'db.php';
requireLogin();
// Restrict access to Admins only
if (!hasRole('admin')) {
    header('Location: dashboard.php');
    exit();
}

$action = $_GET['action'] ?? '';
$userId = $_GET['id'] ?? '';
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        try {
            $data = [
                'username' => trim($_POST['username']),
                'full_name' => trim($_POST['full_name']),
                'email' => trim($_POST['email']),
                'role' => $_POST['user_role'] // Changed from 'user_role' to 'role' to match DB schema
            ];

            // Handle password only if adding or if changing it
            if ($action === 'add' || !empty($_POST['password'])) {
                $data['password_hash'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }

            if ($action === 'add') {
                $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, role) VALUES (:username, :password_hash, :full_name, :email, :role)");
                $stmt->execute($data);
                $message = "User added successfully!";
                $action = '';

            } elseif ($action === 'edit' && $userId) {
                if (isset($data['password_hash'])) {
                    $stmt = $pdo->prepare("UPDATE users SET username = :username, password_hash = :password_hash, full_name = :full_name, email = :email, role = :role WHERE id = :id");
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET username = :username, full_name = :full_name, email = :email, role = :role WHERE id = :id");
                }
                $data['id'] = $userId;
                $stmt->execute($data);
                $message = "User updated successfully!";
                $action = '';
            }
        } catch (PDOException $e) {
            // Check for duplicate username error (approx.)
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $message = "Error: Username already exists.";
            } else {
                $message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Handle delete action (Prevent self-deletion)
if ($action === 'delete' && $userId) {
    if ($userId == $_SESSION['user_id']) {
        $message = "Error: You cannot delete your own account.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $message = "User deleted successfully!";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    }
}

// Get user data for editing
$user = null;
if ($action === 'edit' && $userId) {
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

// Get all users for listing
$users = $pdo->query("SELECT id, username, full_name, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();

$userRoles = ['admin', 'receptionist', 'doctor']; // Adjust based on your needs
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Hospital System</title>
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
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <?php if (hasRole('admin')): ?>
                <li><a href="users.php" class="active"><i class="fas fa-users"></i> Users</a></li>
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
                <h1 class="page-title">User Management</h1>
                <a href="users.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add User</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($action === 'add' || $action === 'edit'): ?>
                <div class="card">
                    <h2><?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?></h2>
                    <form method="POST">
                        <div class="row">
                            <div class="col">
                                <div class="form-group">
                                    <label for="username">Username *</label>
                                    <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="password">Password <?php echo $action === 'add' ? '*' : '(leave blank to keep unchanged)'; ?></label>
                                    <input type="password" id="password" name="password" class="form-control" <?php echo $action === 'add' ? 'required' : ''; ?>>
                                </div>
                            </div>
                            <div class="col">
                                <div class="form-group">
                                    <label for="full_name">Full Name *</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="user_role">Role *</label>
                            <select id="user_role" name="user_role" class="form-control" required>
                                <?php foreach ($userRoles as $role): ?>
                                    <option value="<?php echo $role; ?>" <?php echo (isset($user['role']) && $user['role'] === $role) ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($role); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Add User' : 'Update User'; ?></button>
                            <a href="users.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>

            <?php else: ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users): ?>
                                <?php foreach ($users as $usr): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($usr['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($usr['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($usr['email']); ?></td>
                                        <td><span class="badge badge-primary"><?php echo ucfirst($usr['role']); ?></span></td>
                                        <td><?php echo date('M j, Y', strtotime($usr['created_at'])); ?></td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="users.php?action=edit&id=<?php echo $usr['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                                                <?php if ($usr['id'] != $_SESSION['user_id']): // Cannot delete self ?>
                                                    <a href="users.php?action=delete&id=<?php echo $usr['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete user <?php echo htmlspecialchars($usr['username']); ?>?')"><i class="fas fa-trash"></i></a>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-secondary" disabled title="Cannot delete your own account"><i class="fas fa-trash"></i></button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center">No users found.</td></tr>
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
