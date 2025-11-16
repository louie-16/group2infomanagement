<?php
session_start();
include_once 'db_connect.php';

// Initialize cart if it doesn't exist
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$out_of_stock = false;
$stock_msg = '';

// Handle Add to Cart
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])){
    $id = $_POST['product_id'];
    $name = $_POST['product_name'];
    $price = floatval($_POST['product_price']);
    $size = $_POST['size'];
    $qty = max(1, intval($_POST['qty'])); // ensure at least 1

    // Check database stock
    $sql = "SELECT quantity FROM product WHERE id = ? LIMIT 1";
    if($stmt = $conn->prepare($sql)){
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result && $row = $result->fetch_assoc()){
            $available = $row['quantity'];
            if($available <= 0){
                $out_of_stock = true;
                $stock_msg = 'Sorry, this product is out of stock.';
            } elseif($qty > $available){
                $out_of_stock = true;
                $stock_msg = "Only $available items available in stock.";
            } else {
                // Fetch image if available
                $image = '';
                $hasImageCol = false;
                if(isset($conn)){
                  $colCheck = $conn->query("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product' AND COLUMN_NAME = 'image'");
                  if($colCheck){
                    $colRow = $colCheck->fetch_assoc();
                    $hasImageCol = intval($colRow['c']) > 0;
                  }
                }
                if($hasImageCol && !empty($id) && isset($conn)){
                  $imgStmt = $conn->prepare("SELECT image FROM product WHERE id = ? LIMIT 1");
                  if($imgStmt){
                    $imgStmt->bind_param('i', $id);
                    $imgStmt->execute();
                    $imgResult = $imgStmt->get_result();
                    if($imgResult && $imgRow = $imgResult->fetch_assoc()){
                      $image = $imgRow['image'] ?? '';
                    }
                    $imgStmt->close();
                  }
                }
                // fallback to page static image if DB missing
                if (empty($image)) {
                  $image = 'img/den3.jpg';
                }
                // Check if same product & size already exists
                $found = false;
                foreach($_SESSION['cart'] as &$item){
                  if($item['id'] == $id && $item['size'] == $size){
                    $item['qty'] += $qty;
                    $found = true;
                    break;
                  }
                }
                if(!$found){
                  $_SESSION['cart'][] = [
                    'id' => $id,
                    'name' => $name,
                    'price' => $price,
                    'size' => $size,
                    'qty' => $qty,
                    'image' => $image
                  ];
                }
                header("Location: cart.php"); // redirect to cart
                exit;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Straight Leg Jeans — ANDY’S CLLXN</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
<style>
/* Reset & body */
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Montserrat',sans-serif;color:#222;background:#fff;overflow-x:hidden;}
a{text-decoration:none;color:inherit;}
img{max-width:100%;display:block;border-radius:6px;}

/* Header */
header{display:flex;justify-content:space-between;align-items:center;padding:10px 60px;border-bottom:1px solid #eee;background:#fff;position:sticky;top:0;z-index:999;transition:top 0.3s;}
.logo{font-family:'Playfair Display',serif;font-size:20px;letter-spacing:0.8px;font-weight:500;}
nav ul{display:flex;list-style:none;gap:30px;}
nav a{font-size:12px;font-weight:500;color:#111;letter-spacing:2px;text-transform:uppercase;transition:color .3s;}
nav a:hover{color:#c6a47e;}
.icons{display:flex;align-items:center;gap:10px;cursor:pointer;}
.icons i{font-size:16px;transition:color .3s;}
.icons i:hover{color:#c6a47e;}

/* Main content */
main{display:flex;padding:50px 70px;gap:50px;}
.product-details{flex:1;display:flex;gap:40px;}
.product-image img{width:400px;border-radius:6px;border:1px solid #eee;object-fit:cover;}
.product-info{flex:1;display:flex;flex-direction:column;}
.product-info h1{font-family:'Playfair Display',serif;font-size:28px;color:#333;margin-bottom:15px;}
.product-info p.price{font-size:22px;font-weight:600;color:#000;margin-bottom:20px;}
.product-info label{display:flex;flex-direction:column;margin-bottom:15px;font-weight:500;}
.product-info select,input[type=number]{padding:8px 12px;border:1px solid #ccc;border-radius:6px;width:140px;outline:none;transition:border 0.3s;}
.product-info select:focus,input[type=number]:focus{border-color:#c6a47e;}
.size-qty{display:flex;gap:15px;flex-wrap:wrap;}
.add-cart-btn{
    padding:10px 22px;
    background:#c6a47e;
    color:#fff;
    border:none;
    cursor:pointer;
    font-weight:500;
    font-size:14px;
    border-radius:6px;
    transition: background 0.3s ease;
}
.add-cart-btn:hover{background:#b59165;}

/* Footer */
footer{background:#c6a47e;color:#fff;padding:60px 70px;font-family:'Montserrat',sans-serif;margin-top:50px;}
.footer-container{display:flex;justify-content:space-between;flex-wrap:wrap;gap:50px;}
.footer-column h3,.footer-column h4{font-family:'Playfair Display',serif;margin-bottom:10px;}
.footer-column p,.footer-column ul li a{font-size:14px;color:#fff;text-decoration:none;}
.footer-column ul{list-style:none;padding:0;}
.footer-column ul li{margin-bottom:8px;}
.footer-column ul li a:hover{text-decoration:underline;}
.social{display:flex;gap:12px;margin-top:15px;}
.social a.facebook { background:#1877F2; }
.social a.instagram { background: linear-gradient(45deg,#f58529,#dd2a7b,#8134af,#515bd4); }
.social a.tiktok { background:#000; }
.social a { width:35px; height:35px; display:flex; align-items:center; justify-content:center; border-radius:50%; color:#fff; font-size:16px; transition:.3s; }
.social a:hover { transform: scale(1.1); }
.footer-bottom{text-align:center;margin-top:40px;border-top:1px solid rgba(255,255,255,0.3);padding-top:20px;}
.footer-copy,.footer-powered{font-size:13px;margin:4px 0;}
.footer-powered{font-size:12px;color:#f0dcb8;}

@media(max-width:900px){
    main{flex-direction:column;padding:30px 25px;}
    .product-details{flex-direction:column;}
    .product-image img{width:100%;}
    .size-qty{flex-direction:column;}
}
</style>

</style>
</head>
<body>
<header>
  <div class="logo"><a href="homepage.php">ANDY’S CLLXN</a></div>
  <nav>
    <ul>
      <li><a href="homepage.php">HOME</a></li>
      <li><a href="shop.php">SHOP</a></li>
     <li><a href="locate.php">LOCATE US</a></li>
      <li><a href="about.php">ABOUT US</a></li>
    </ul>
  </nav>
  <div class="icons">
    <i class="fa-solid fa-bag-shopping" onclick="window.location.href='cart.php'"></i>
  </div>
</header>

<main>
  <div class="product-details">
    <div class="product-image">
      <img src="img/den3.jpg" alt="Straight Leg Jeans">
    </div>
    <div class="product-info">
      <h1>Straight Leg Jeans</h1>
      <p class="price">₱250.00</p>

      <form method="POST">
        <!-- Hidden inputs -->
        <input type="hidden" name="product_id" value="18">
        <input type="hidden" name="product_name" value="Straight Leg Jeans">
        <input type="hidden" name="product_price" value="250">

        <div class="size-qty">
          <label>Size:
            <select name="size" required>
              <option value="S">S</option>
              <option value="M">M</option>
              <option value="L">L</option>
            </select>
          </label>

          <label>Quantity:
            <input type="number" name="qty" value="1" min="1" required>
          </label>
        </div>

        <button type="submit" class="add-cart-btn">Add to Cart</button>
      </form>
    </div>
  </div>
</main>

<footer>
  <div class="footer-container">
    <div class="footer-column">
      <h3>ANDY’S CLLXN</h3>
      <p>Everyday Wear, Timeless Style.</p>
      <p>📞 0975 288 4561</p>
    </div>
    <div class="footer-column">
      <h4>Links</h4>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="newarrivals.php">New Arrivals</a></li>
        <li><a href="sale.php">Sale</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
      <div class="social">
        <a href="https://www.facebook.com/anjwendycollections" class="facebook" target="_blank"><i class="fab fa-facebook-f"></i></a>
        <a href="https://www.instagram.com" class="instagram" target="_blank"><i class="fab fa-instagram"></i></a>
        <a href="https://www.tiktok.com" class="tiktok" target="_blank"><i class="fab fa-tiktok"></i></a>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <p class="footer-copy">© 2025 ANDY’S CLLXN</p>
    <p class="footer-powered">Powered by Shopify</p>
  </div>
</footer>
</body>
</html>
