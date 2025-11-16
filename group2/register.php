<?php
session_start();
include_once 'db_connect.php';

$error = '';
$success = '';

// Ensure `users` table exists and has required columns before processing POST
$checkTable = "SHOW TABLES LIKE 'users'";
$tblRes = $conn->query($checkTable);
if (!$tblRes || $tblRes->num_rows == 0) {
    $createSql = "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255),
        email VARCHAR(255) UNIQUE,
        password VARCHAR(255)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);
} else {
    // Ensure required columns exist; add them if missing
    $required = [
        'name' => "VARCHAR(255)",
        'email' => "VARCHAR(255) UNIQUE",
        'password' => "VARCHAR(255)"
    ];
    foreach ($required as $col => $definition) {
        $res = $conn->query("SHOW COLUMNS FROM users LIKE '" . $conn->real_escape_string($col) . "'");
        if (!$res || $res->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD COLUMN $col $definition");
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if email already exists
        $checkSql = "SELECT id FROM users WHERE email = ? LIMIT 1";
        if ($stmt = $conn->prepare($checkSql)) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'An account with that email already exists.';
                $stmt->close();
            } else {
                $stmt->close();

                // Insert new user with hashed password
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insertSql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
                if ($ins = $conn->prepare($insertSql)) {
                    $ins->bind_param('sss', $name, $email, $hash);
                    if ($ins->execute()) {
                        $ins->close();
                        // Redirect to login with success message
                        header('Location: login.php?registered=1');
                        exit;
                    } else {
                        $error = 'Registration failed: database error.';
                        $ins->close();
                    }
                } else {
                    $error = 'Database error: could not prepare insert.';
                }
            }
        } else {
            $error = 'Database error: could not prepare statement.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Create Account</h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>">
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="mb-3">
                            <label for="confirm" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm" name="confirm" required>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="login.php">Already have an account?</a>
                            <button type="submit" class="btn btn-success">Register</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>