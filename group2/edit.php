<?php
include "db_connect.php"; // include database connection

// Check if ID is provided in the URL
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Fetch product data by ID
    $sql = "SELECT * FROM product WHERE id = $id";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc(); // fetch data
    } else {
        echo "<div class='alert alert-danger text-center'>Product not found!</div>";
        exit;
    }
}

// Handle form update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_code = $_POST['product_code']; 
    $product_name = $_POST['product_name']; 
    $small = intval($_POST['small']);
    $medium = intval($_POST['medium']);
    $large = intval($_POST['large']);
    // Calculate quantity as sum of all sizes
    $quantity = $small + $medium + $large;

    // Update query
    $sql = "UPDATE product 
            SET product_code='$product_code', 
                product_name='$product_name', 
                quantity='$quantity',
                small='$small',
                medium='$medium',
                large='$large'
            WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        echo "<div class='alert alert-success text-center'>Product updated successfully!</div>";
    } else {
        echo "<div class='alert alert-danger text-center'>Error: " . $conn->error . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0">Edit Product</h4>
        </div>
        <div class="card-body">
            <form method="POST">

                <!-- Product Code -->
                <div class="mb-3">
                    <label class="form-label">Product Code</label>
                    <input type="text" name="product_code" class="form-control" 
                           value="<?php echo $product['product_code']; ?>" required>
                </div>

                <!-- Product Name -->
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="product_name" class="form-control"
                           value="<?php echo $product['product_name']; ?>" required>
                </div>

                <!-- Quantity (Auto-calculated) -->
                <div class="mb-3">
                    <label class="form-label">Total Quantity (Auto-calculated)</label>
                    <input type="number" id="quantity" class="form-control"
                           value="<?php echo $product['small'] + $product['medium'] + $product['large']; ?>" 
                           disabled readonly>
                    <small class="text-muted">This is automatically calculated from Small + Medium + Large</small>
                </div>

                <!-- Small -->
                <div class="mb-3">
                    <label class="form-label">Small</label>
                    <input type="number" name="small" class="form-control" id="small"
                           value="<?php echo $product['small']; ?>" required 
                           oninput="updateTotal()">
                </div>

                <!-- Medium -->
                <div class="mb-3">
                    <label class="form-label">Medium</label>
                    <input type="number" name="medium" class="form-control" id="medium"
                           value="<?php echo $product['medium']; ?>" required 
                           oninput="updateTotal()">
                </div>

                <!-- Large -->
                <div class="mb-3">
                    <label class="form-label">Large</label>
                    <input type="number" name="large" class="form-control" id="large"
                           value="<?php echo $product['large']; ?>" required 
                           oninput="updateTotal()">
                </div>

                <!-- Buttons -->
                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">Update Product</button>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
function updateTotal() {
    const small = parseInt(document.getElementById('small').value) || 0;
    const medium = parseInt(document.getElementById('medium').value) || 0;
    const large = parseInt(document.getElementById('large').value) || 0;
    const total = small + medium + large;
    document.getElementById('quantity').value = total;
}
</script>

</body>
</html>
