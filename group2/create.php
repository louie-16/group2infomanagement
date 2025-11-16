<?php
include "db_connect.php"; // include database connection

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['product_no']; 
    $product_code = $_POST['product_code']; 
    $product_name = $_POST['product_name']; 
    $quantity = $_POST['quantity']; 
    $small = $_POST['small'];
    $medium = $_POST['medium'];
    $large = $_POST['large'];

    // ✅ Check if ID already exists
    $check_sql = "SELECT id FROM product WHERE id = '$id'";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) > 0) {
        echo "<div class='alert alert-warning text-center'>
                Product number <b>$id</b> already exists!
              </div>";
    } else {
        // ✅ Insert query
        $sql = "INSERT INTO product (id, product_code, product_name, quantity) 
                VALUES ('$id', '$product_code', '$product_name', '$quantity')";

        if (mysqli_query($conn, $sql)) {
            echo "<div class='alert alert-success text-center'>New product added successfully!</div>";
        } else {
            echo "<div class='alert alert-danger text-center'>Error: " . mysqli_error($conn) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Product</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Add New Product</h4>
        </div>
        <div class="card-body">
            <form method="POST">
                
                <!-- Product Number -->
                <div class="mb-3">
                    <label class="form-label">Product No.</label>
                    <input type="text" name="product_no" class="form-control" required>
                </div>

                <!-- Product Code -->
                <div class="mb-3">
                    <label class="form-label">Product Code</label>
                    <input type="text" name="product_code" class="form-control" required>
                </div>

                <!-- Product Name -->
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="product_name" class="form-control" required>
                </div>

                <!-- Quantity -->
                <div class="mb-3">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" placeholder="e.g. 100" required>
                </div>

                <!-- Small -->
                <div class="mb-3">
                    <label class="form-label">Small</label>
                    <input type="number" name="small" class="form-control" placeholder="e.g. 30" required>
                </div>
                <!-- Medium -->
                <div class="mb-3">
                    <label class="form-label">Medium</label>
                    <input type="number" name="medium" class="form-control" placeholder="e.g. 40" required>
                </div>
                <!-- Large -->
                <div class="mb-3">
                    <label class="form-label">Large</label>
                    <input type="number" name="large" class="form-control" placeholder="e.g. 50" required>
                </div>

                <!-- Buttons -->
                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-success">Add Product</button>
                </div>

            </form>
        </div>
    </div>
</div>

</body>
</html>