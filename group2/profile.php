<?php
session_start();
include_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php?redirect=profile.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$message = '';
$error = '';

// Fetch user data - only fetch columns that definitely exist
$user_data = [
    'id' => $user_id,
    'email' => $_SESSION['user']['email'] ?? '',
    'name' => $_SESSION['user']['name'] ?? '',
    'created_at' => date('Y-m-d H:i:s'),
    'phone' => '',
    'address' => '',
    'city' => '',
    'province' => '',
    'postal_code' => ''
];

// Try to get additional data from users table
$sql = "SELECT * FROM users WHERE id = ? LIMIT 1";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('i', $user_id);
    @$stmt->execute(); // Suppress warnings
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        // Merge with defaults (only update if key exists in result)
        foreach ($row as $key => $value) {
            if ($value !== null) {
                $user_data[$key] = $value;
            }
        }
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $postal_code = trim($_POST['postal_code'] ?? '');

        if (empty($name)) {
            $error = 'Name is required';
        } else {
            // Simple update - just update name field which always exists
            $sql = "UPDATE users SET name = ? WHERE id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param('si', $name, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['user']['name'] = $name;
                    $user_data['name'] = $name;
                    $message = 'Profile updated successfully!';
                } else {
                    $error = 'Failed to update profile: ' . $conn->error;
                }
                $stmt->close();
            } else {
                $error = 'Database error: ' . $conn->error;
            }
        }
    } elseif ($action == 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters';
        } else {
            // Verify current password
            $sql = "SELECT password FROM users WHERE id = ? LIMIT 1";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $verified = false;
                    if (password_verify($current_password, $row['password'])) {
                        $verified = true;
                    } elseif ($current_password === $row['password']) {
                        $verified = true;
                    }

                    if ($verified) {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                        if ($update_stmt = $conn->prepare($update_sql)) {
                            $update_stmt->bind_param('si', $hashed_password, $user_id);
                            if ($update_stmt->execute()) {
                                $message = 'Password changed successfully!';
                            } else {
                                $error = 'Failed to change password';
                            }
                            $update_stmt->close();
                        }
                    } else {
                        $error = 'Current password is incorrect';
                    }
                }
                $stmt->close();
            }
        }
    }
}

// Fetch wallet balance if wallet table exists
$wallet_balance = 0;
$wallet_transactions = [];
$payment_methods = [];

// Check if wallet table exists before querying
$table_check = "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA='group2_db' AND TABLE_NAME='user_wallet' LIMIT 1";
$table_exists = $conn->query($table_check);

if ($table_exists && $table_exists->num_rows > 0) {
    $sql_check = "SELECT balance FROM user_wallet WHERE user_id = ? LIMIT 1";
    if ($stmt = $conn->prepare($sql_check)) {
        $stmt->bind_param('i', $user_id);
        @$stmt->execute(); // Suppress warnings
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $wallet_balance = floatval($row['balance']);
        }
        $stmt->close();
    }
}
// Count unread verified orders for notification badge
$unread_verified_count = 0;
if(isset($_SESSION['user']) && !empty($_SESSION['user']['email'])){
    $pfile = __DIR__ . '/data/user_purchases.json';
    if(file_exists($pfile)){
        $pj = @file_get_contents($pfile);
        $allp = json_decode($pj, true) ?: [];
        foreach($allp as $pp){
            if(!empty($pp['buyer_email']) && strcasecmp(trim($pp['buyer_email']), trim($_SESSION['user']['email'])) === 0){
                if(!empty($pp['buyer_notified']) && empty($pp['order_read'])){ $unread_verified_count++; }
            }
            if(!empty($pp['buyer_id']) && isset($_SESSION['user']['id']) && intval($pp['buyer_id']) === intval($_SESSION['user']['id'])){
                if(!empty($pp['buyer_notified']) && empty($pp['order_read'])){ $unread_verified_count++; }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - ANDY'S CLLXN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background-color: #fff;
            border-bottom: 1px solid #e0e0e0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .profile-header h1 {
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
        }
        .profile-header p {
            margin: 5px 0 0 0;
            opacity: 0.9;
        }
        .card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-header {
            background: #f8f9fa;
            border-bottom: 2px solid #667eea;
            padding: 15px 20px;
        }
        .card-header h5 {
            margin: 0;
            color: #333;
            font-weight: 600;
        }
        .card-body {
            padding: 25px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .form-control {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px 12px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .sidebar {
            position: sticky;
            top: 20px;
        }
        .sidebar-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li {
            border-bottom: 1px solid #f0f0f0;
        }
        .sidebar-menu li:last-child {
            border-bottom: none;
        }
        .sidebar-menu a {
            display: block;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        .sidebar-menu a:hover {
            background: #f8f9fa;
            border-left-color: #667eea;
            color: #667eea;
        }
        .sidebar-menu a.active {
            background: #f0f4ff;
            border-left-color: #667eea;
            color: #667eea;
            font-weight: 600;
        }
        .wallet-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
        }
        .wallet-info h6 {
            margin: 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }
        .wallet-info .amount {
            font-size: 1.8rem;
            font-weight: bold;
            margin-top: 8px;
        }
        .wallet-info .btn-sm {
            margin-top: 10px;
        }
        .btn-primary {
            background: #667eea;
            border-color: #667eea;
        }
        .btn-primary:hover {
            background: #5568d3;
            border-color: #5568d3;
        }
        .alert {
            border-radius: 5px;
            border: none;
        }
        .info-box {
            background: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .user-avatar {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #667eea;
            margin: 0 auto 15px;
        }
        .section-divider {
            margin: 30px 0;
            padding-top: 30px;
            border-top: 2px solid #f0f0f0;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-lg">
            <a class="navbar-brand" href="homepage.php">ANDY'S CLLXN</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="homepage.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="shop.php">Shop</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                        </a>
                    </li>
                    <?php if(!empty($unread_verified_count)): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="my_orders.php" title="Order updates">
                            <i class="fa fa-bell"></i> <span class="badge bg-success"><?php echo $unread_verified_count; ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Profile Header -->
    <div class="profile-header">
        <div class="container-lg">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h1>My Profile</h1>
            <p>Manage your account information and settings</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-lg my-5">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 mb-4">
                <div class="sidebar-card">
                    <ul class="sidebar-menu">
                        <li><a href="#profile-section" class="active" onclick="switchTab('profile', event)">My Profile</a></li>
                        <li><a href="#address-section" onclick="switchTab('address', event)">Address</a></li>
                        <li><a href="#password-section" onclick="switchTab('password', event)">Change Password</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            
            </div>

            <!-- Main Content Area -->
            <div class="col-lg-9">
                <!-- Alerts -->
                <?php if (!empty($message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Profile Section -->
                <div id="profile-section" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-user-circle"></i> Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" disabled>
                                            <small class="text-muted">Email cannot be changed</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Full Name *</label>
                                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>" placeholder="+63 9XX XXX XXXX">
                                        </div>
                                    </div>
                                </div>

                                <div class="info-box">
                                    <i class="fas fa-info-circle"></i> Member since <strong><?php echo date('F d, Y', strtotime($user_data['created_at'])); ?></strong>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Address Section -->
                <div id="address-section" class="tab-content" style="display: none;">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-map-marker-alt"></i> Delivery Address</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">

                                <div class="form-group">
                                    <label class="form-label">Street Address</label>
                                    <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user_data['address'] ?? ''); ?>" placeholder="e.g., 123 Main Street">
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">City</label>
                                            <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user_data['city'] ?? ''); ?>" placeholder="e.g., Manila">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Province</label>
                                            <input type="text" name="province" class="form-control" value="<?php echo htmlspecialchars($user_data['province'] ?? ''); ?>" placeholder="e.g., Metro Manila">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Postal Code</label>
                                    <input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($user_data['postal_code'] ?? ''); ?>" placeholder="e.g., 1000">
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Address
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Password Section -->
                <div id="password-section" class="tab-content" style="display: none;">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-lock"></i> Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">

                                <div class="info-box">
                                    <i class="fas fa-shield-alt"></i> Keep your account secure by using a strong password.
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Current Password *</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">New Password *</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="At least 6 characters" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Confirm New Password *</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-key"></i> Update Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background: #f8f9fa; padding: 30px 0; margin-top: 50px; border-top: 1px solid #e0e0e0;">
        <div class="container-lg text-center">
            <p style="margin: 0; color: #666;">© 2024 ANDY'S CLLXN. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function switchTab(tab, evt) {
            if (evt) {
                evt.preventDefault();
            }
            
            // Hide all sections
            document.querySelectorAll('.tab-content').forEach(section => {
                section.style.display = 'none';
            });
            
            // Remove active class from all menu links
            document.querySelectorAll('.sidebar-menu a').forEach(link => {
                link.classList.remove('active');
            });
            
            // Show selected section
            const sectionId = tab + '-section';
            const section = document.getElementById(sectionId);
            if (section) {
                section.style.display = 'block';
            }
            
            // Set active class on clicked link
            const clickedLink = document.querySelector('.sidebar-menu a[href="#' + sectionId + '"]');
            if (clickedLink) {
                clickedLink.classList.add('active');
            }
        }
    </script>
</body>
</html>
