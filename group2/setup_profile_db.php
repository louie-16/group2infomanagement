<?php
/**
 * Update users table with additional profile fields
 * Run this once to add profile fields if they don't exist
 */
include_once 'db_connect.php';

$errors = [];
$success = [];

// Check if columns exist, if not add them
$sql_check = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
              WHERE TABLE_NAME='users' AND COLUMN_NAME IN ('phone', 'address', 'city', 'province', 'postal_code')";
$result = $conn->query($sql_check);
$existing_columns = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $existing_columns[] = $row['COLUMN_NAME'];
    }
}

// Add missing columns
$columns_to_add = [
    'phone' => "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER name",
    'address' => "ALTER TABLE users ADD COLUMN address VARCHAR(255) DEFAULT NULL AFTER phone",
    'city' => "ALTER TABLE users ADD COLUMN city VARCHAR(100) DEFAULT NULL AFTER address",
    'province' => "ALTER TABLE users ADD COLUMN province VARCHAR(100) DEFAULT NULL AFTER city",
    'postal_code' => "ALTER TABLE users ADD COLUMN postal_code VARCHAR(20) DEFAULT NULL AFTER province"
];

foreach ($columns_to_add as $col_name => $sql) {
    if (!in_array($col_name, $existing_columns)) {
        if ($conn->query($sql) === TRUE) {
            $success[] = "Column '$col_name' added successfully";
        } else {
            $errors[] = "Error adding '$col_name': " . $conn->error;
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>User Profile Database Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 40px 20px; background: #f8f9fa; }
        .container { max-width: 600px; }
        .card { box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">User Profile Database Setup</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>Errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <strong>Success!</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($success as $msg): ?>
                                <li><?php echo htmlspecialchars($msg); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (empty($errors) && empty($success)): ?>
                    <div class="alert alert-info">
                        <strong>All profile fields already exist!</strong><br>
                        Your users table is ready for user profiles.
                    </div>
                <?php endif; ?>

                <p class="mt-4 mb-0">
                    <a href="homepage.php" class="btn btn-primary">Back to Home</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
