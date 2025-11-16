<?php
session_start();
include_once 'db_connect.php';
$error = '';

// Determine safe redirect target
$default_redirect = 'index.php';
$redirect = $default_redirect;
if (!empty($_GET['redirect'])) {
    $r = $_GET['redirect'];
    if (is_string($r) && strpos($r, 'http') !== 0 && strpos($r, '\\') === false) {
        $redirect = $r;
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($user === '' || $password === '') {
        $error = 'Please provide both email and password.';
    } else {
        $sql = "SELECT id, email, password, name FROM users WHERE email = ? LIMIT 1";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('s', $user);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $row = $result->fetch_assoc()) {
                $hash = $row['password'];
                $verified = false;

                if (password_verify($password, $hash)) {
                    $verified = true;
                } else {
                    // Fallback for plaintext (temporary only!)
                    if ($password === $hash) {
                        $verified = true;
                    }
                }

                if ($verified) {
                    // Successful login
                    $_SESSION['user'] = [
                        'id' => $row['id'],
                        'email' => $row['email'],
                        'name' => $row['name'] ?? ''
                    ];

                    // Determine role if the column exists
                    $role = 'user';
                    $hasRole = false;
                    if (isset($db)) {
                        $colSql = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'";
                        if ($colStmt = $conn->prepare($colSql)) {
                            $colStmt->bind_param('s', $db);
                            $colStmt->execute();
                            $colRes = $colStmt->get_result();
                            if ($colRes && $colRow = $colRes->fetch_assoc()) {
                                $hasRole = ((int)$colRow['c'] > 0);
                            }
                            $colStmt->close();
                        }
                    }

                    if ($hasRole) {
                        $rSql = "SELECT role FROM users WHERE id = ? LIMIT 1";
                        if ($rStmt = $conn->prepare($rSql)) {
                            $rStmt->bind_param('i', $row['id']);
                            $rStmt->execute();
                            $rRes = $rStmt->get_result();
                            if ($rRes && $rRow = $rRes->fetch_assoc()) {
                                $role = isset($rRow['role']) && $rRow['role'] !== '' ? $rRow['role'] : 'user';
                            }
                            $rStmt->close();
                        }
                    }

                    // Store role in session
                    $_SESSION['user']['role'] = $role;

                    // Redirect based on role
                    if (strtolower($role) === 'admin') {
                        $target = 'index.php';
                    } else {
                        $target = 'homepage.php';
                    }

                    header("Location: " . $target);
                    exit;
                } else {
                    $error = 'Incorrect email or password.';
                }
            } else {
                $error = 'Incorrect email or password.';
            }
            $stmt->close();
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
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Sign In</h5>
                </div>
                <div class="card-body">

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <input type="email" class="form-control" id="email" name="email" required
                                       placeholder="you@example.com"
                                       value="" autofocus>
                                <button type="button" class="btn btn-outline-secondary" id="clearEmailBtn" title="Clear email" onclick="clearEmail()">Clear</button>
                            </div>
                            <div class="form-text">
                                Enter the email you used to register (e.g., <em>example@gmail.com</em>).
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="register.php">Create account</a>
                            <button type="submit" class="btn btn-primary">Login</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

<script>
function clearEmail(){
    var el = document.getElementById('email');
    if(el){ el.value = ''; el.focus(); }
}
document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){ clearEmail(); }
});
</script>
