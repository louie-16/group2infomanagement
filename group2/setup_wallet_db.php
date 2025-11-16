<?php
/**
 * Database schema setup for wallet system
 * Run this once to create the required tables
 */

include_once 'db_connect.php';

// Create wallet table if it doesn't exist
$wallet_sql = "CREATE TABLE IF NOT EXISTS user_wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    balance DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Create wallet transaction log table
$transaction_sql = "CREATE TABLE IF NOT EXISTS wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('add_funds', 'purchase', 'refund', 'gcash_topup') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    description VARCHAR(255),
    reference_id VARCHAR(100),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX(user_id),
    INDEX(status),
    INDEX(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Create wallet payment method table (for GCash topup)
$payment_method_sql = "CREATE TABLE IF NOT EXISTS wallet_payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$errors = [];

if ($conn->query($wallet_sql) === FALSE) {
    $errors[] = "Error creating wallet table: " . $conn->error;
}

if ($conn->query($transaction_sql) === FALSE) {
    $errors[] = "Error creating wallet_transactions table: " . $conn->error;
}

if ($conn->query($payment_method_sql) === FALSE) {
    $errors[] = "Error creating wallet_payment_methods table: " . $conn->error;
}

if (empty($errors)) {
    echo "✓ All wallet tables created successfully!";
} else {
    foreach($errors as $error) {
        echo "✗ " . htmlspecialchars($error) . "<br>";
    }
}

$conn->close();
?>
