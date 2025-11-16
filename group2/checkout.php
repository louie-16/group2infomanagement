 <?php
session_start();
include_once 'db_connect.php';

// Redirect to cart if empty
if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])){
    header("Location: cart.php");
    exit;
}

// Require login to complete purchase
if (!isset($_SESSION['user'])) {
  // remember where to go after login
  $_SESSION['after_login_redirect'] = 'checkout.php';
  header("Location: login.php?next=checkout.php");
  exit;
}

// Calculate grand total
$grandTotal = 0;
foreach($_SESSION['cart'] as $item){
    $grandTotal += $item['price'] * $item['qty'];
}

// If redirected from GCash confirmation, show success receipt
if(isset($_GET['payment_success']) && $_GET['payment_success'] === '1'){
  $success = true;
}

// Load user data from database if logged in
$user_email = '';
$user_name = '';
if(isset($_SESSION['user']) && isset($_SESSION['user']['email'])){
    $user_email = $_SESSION['user']['email'];
    $user_id = $_SESSION['user']['id'];
    
    // Fetch user details from database
    $sql = "SELECT name, email FROM users WHERE id = ? LIMIT 1";
    if($stmt = $conn->prepare($sql)){
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result && $row = $result->fetch_assoc()){
            $user_name = $row['name'];
            $user_email = $row['email'];
        }
        $stmt->close();
    }
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // Collect checkout info
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment_method = $_POST['payment_method'];

    // Store checkout data for receipt before clearing cart
    $_SESSION['checkout_items'] = $_SESSION['cart'];
    $_SESSION['checkout_total'] = $grandTotal;
    $_SESSION['checkout_name'] = $name;
    $_SESSION['checkout_email'] = $email;
    $_SESSION['checkout_phone'] = $phone;
    $_SESSION['checkout_address'] = $address;
    $_SESSION['checkout_payment'] = $payment_method;

    // If payment is via GCash, do NOT update inventory yet; redirect to GCash payment page
    if($payment_method === 'gcash'){
      header("Location: gcash_payment_v2.php");
      exit;
    }

    // For non-GCash payments (e.g., COD), decrease product quantities in database now
    $success = true;

    // Detect size-specific table (product_size / product_sizes)
    $sizeTable = null;
    $candidateTables = ['product_size','product_sizes'];
    foreach($candidateTables as $t){
      $q = $conn->prepare("SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN ('product_id','size','quantity')");
      if($q){
        $q->bind_param('s', $t);
        $q->execute();
        $res = $q->get_result();
        if($res && $row = $res->fetch_assoc()){
          if(intval($row['c']) >= 3){
            $sizeTable = $t;
            $q->close();
            break;
          }
        }
        $q->close();
      }
    }

    // Detect size columns in `product` table (small/medium/large) if no size table
    $sizeColsMap = []; // keys: 's','m','l' => column name
    if(!$sizeTable){
      $candidates = [
        's' => ['small','qty_small','small_qty','s','s_qty'],
        'm' => ['medium','qty_medium','medium_qty','m','m_qty'],
        'l' => ['large','qty_large','large_qty','l','l_qty'],
      ];
      foreach($candidates as $key => $names){
        foreach($names as $col){
          $q2 = $conn->prepare("SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product' AND COLUMN_NAME = ?");
          if($q2){
            $q2->bind_param('s', $col);
            $q2->execute();
            $r2 = $q2->get_result();
            if($r2 && $row2 = $r2->fetch_assoc()){
              if(intval($row2['c']) > 0){
                $sizeColsMap[$key] = $col;
                $q2->close();
                break 2; // found
              }
            }
            $q2->close();
          }
        }
      }
    }

    // First, validate availability for all items (check size-specific and main quantity)
    $all_ok = true;
    foreach($_SESSION['cart'] as $item){
      $product_id = intval($item['id']);
      $qty_sold = intval($item['qty']);
      $size_val = isset($item['size']) ? $item['size'] : null;

      // Check size-specific table quantity if exists
      if($sizeTable && $size_val !== null){
          $chk = $conn->prepare("SELECT quantity FROM {$sizeTable} WHERE product_id = ? AND size = ? LIMIT 1");
          if($chk){
              $chk->bind_param('is', $product_id, $size_val);
              $chk->execute();
              $r = $chk->get_result();
              if($r && $row = $r->fetch_assoc()){
                  if(intval($row['quantity']) < $qty_sold){
                      $all_ok = false;
                      $error_msg = "Out of stock: " . htmlspecialchars($item['name']) . " (Size: " . htmlspecialchars($size_val) . ") - only " . intval($row['quantity']) . " left.";
                      $chk->close();
                      break;
                  }
              } else {
                  $all_ok = false;
                  $error_msg = "Inventory record not found for product " . intval($product_id) . ".";
                  $chk->close();
                  break;
              }
              $chk->close();
          } else {
              $all_ok = false;
              $error_msg = "Database error during availability check.";
              break;
          }
      } elseif($size_val !== null && !empty($sizeColsMap)){
          // Map size to s/m/l and check corresponding product column
          $first = strtolower(substr(trim($size_val),0,1));
          if(isset($sizeColsMap[$first])){
              $col = $sizeColsMap[$first];
              $chk = $conn->prepare("SELECT `{$col}` as qty FROM product WHERE id = ? LIMIT 1");
              if($chk){
                  $chk->bind_param('i', $product_id);
                  $chk->execute();
                  $r = $chk->get_result();
                  if($r && $row = $r->fetch_assoc()){
                      if(intval($row['qty']) < $qty_sold){
                          $all_ok = false;
                          $error_msg = "Out of stock: " . htmlspecialchars($item['name']) . " (Size: " . htmlspecialchars($size_val) . ") - only " . intval($row['qty']) . " left.";
                          $chk->close();
                          break;
                      }
                  } else {
                      $all_ok = false;
                      $error_msg = "Inventory record not found for product " . intval($product_id) . ".";
                      $chk->close();
                      break;
                  }
                  $chk->close();
              } else {
                  $all_ok = false;
                  $error_msg = "Database error during availability check.";
                  break;
              }
          }
      }

      // Check main product quantity
      $chkMain = $conn->prepare("SELECT quantity FROM product WHERE id = ? LIMIT 1");
      if($chkMain){
          $chkMain->bind_param('i', $product_id);
          $chkMain->execute();
          $rmain = $chkMain->get_result();
          if($rmain && $rowm = $rmain->fetch_assoc()){
              if(intval($rowm['quantity']) < $qty_sold){
                  $all_ok = false;
                  $error_msg = "Out of stock: " . htmlspecialchars($item['name']) . " - only " . intval($rowm['quantity']) . " left.";
                  $chkMain->close();
                  break;
              }
          } else {
              $all_ok = false;
              $error_msg = "Product not found: " . intval($product_id) . ".";
              $chkMain->close();
              break;
          }
          $chkMain->close();
      } else {
          $all_ok = false;
          $error_msg = "Database error during availability check.";
          break;
      }
    }

    if(!$all_ok){
      $success = false;
    } else {
      // All items available — perform updates in a transaction
      $conn->begin_transaction();
      $applied_ok = true;
      foreach($_SESSION['cart'] as $item){
        $product_id = intval($item['id']);
        $qty_sold = intval($item['qty']);
        $size_val = isset($item['size']) ? $item['size'] : null;

        if($sizeTable && $size_val !== null){
            $upd = $conn->prepare("UPDATE {$sizeTable} SET quantity = quantity - ? WHERE product_id = ? AND size = ? LIMIT 1");
            if($upd){
                $upd->bind_param('iis', $qty_sold, $product_id, $size_val);
                if(!$upd->execute()){
                    $applied_ok = false;
                    $upd->close();
                    break;
                }
                $upd->close();
            } else {
                $applied_ok = false;
                break;
            }
        } elseif($size_val !== null && !empty($sizeColsMap)){
            $first = strtolower(substr(trim($size_val),0,1));
            if(isset($sizeColsMap[$first])){
                $col = $sizeColsMap[$first];
                $upd3 = $conn->prepare("UPDATE product SET `{$col}` = `{$col}` - ? WHERE id = ?");
                if($upd3){
                    $upd3->bind_param('ii', $qty_sold, $product_id);
                    if(!$upd3->execute()){
                        $applied_ok = false;
                        $upd3->close();
                        break;
                    }
                    $upd3->close();
                } else {
                    $applied_ok = false;
                    break;
                }
            }
        }

        $updMain = $conn->prepare("UPDATE product SET quantity = quantity - ? WHERE id = ?");
        if($updMain){
            $updMain->bind_param('ii', $qty_sold, $product_id);
            if(!$updMain->execute()){
                $applied_ok = false;
                $updMain->close();
                break;
            }
            $updMain->close();
        } else {
            $applied_ok = false;
            break;
        }
      }

      if($applied_ok){
        $conn->commit();

        // Log purchase to local JSON outbox (user_purchases.json)
        $order_number = date('YmdHis');
        $purchase = [
          'id' => uniqid('ord_', true),
          'order_number' => $order_number,
          'timestamp' => date('c'),
          'buyer_name' => $name,
          'buyer_id' => (isset($user_id) ? intval($user_id) : null),
          'buyer_email' => $email,
          'buyer_phone' => $phone,
          'buyer_address' => $address,
          'payment_method' => $payment_method,
          'items' => $_SESSION['cart'],
          'total' => $grandTotal,
          'status' => ($payment_method === 'gcash' ? 'pending_verification' : 'completed'),
          'buyer_notified' => false,
          'order_read' => false
        ];

        $outDir = __DIR__ . '/data';
        if(!is_dir($outDir)) @mkdir($outDir, 0755, true);
        $outFile = $outDir . '/user_purchases.json';
        $existing = [];
        if(file_exists($outFile)){
            $j = @file_get_contents($outFile);
            $existing = json_decode($j, true) ?: [];
        }
        $existing[] = $purchase;
        @file_put_contents($outFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Clear cart
        $_SESSION['cart'] = [];
        $success = true;
      } else {
        $conn->rollback();
        $success = false;
        $error_msg = $error_msg ?? 'Failed to update inventory. Please contact support.';
      }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout — ANDY’S CLLXN</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Montserrat',sans-serif;color:#222;background:#fff;overflow-x:hidden;}
a{text-decoration:none;color:inherit;}
img{max-width:100%;display:block;border-radius:6px;}
.promo{background:#c6a47e;color:#fff;text-align:center;padding:8px 0;font-size:13px}
header{display:flex;justify-content:space-between;align-items:center;padding:12px 40px;border-bottom:1px solid #eee;background:#fff;position:sticky;top:0;z-index:999;}
.logo{font-family:'Playfair Display',serif;font-size:22px;letter-spacing:0.6px;font-weight:600;color:#111}
nav ul{display:flex;list-style:none;gap:26px;align-items:center;margin:0;padding:0}
nav a{font-size:12px;font-weight:600;color:#111;letter-spacing:1px;text-transform:uppercase;transition:color .2s}
nav a:hover{color:#c6a47e}
.header-right{display:flex;align-items:center;gap:18px}
.search { border:1px solid #eee; padding:6px 10px; border-radius:8px; display:flex; align-items:center; gap:8px; background:#fafafa }
.search input{border:none;outline:none;background:transparent;font-size:14px}
.icon-btn{color:#333;font-size:16px;text-decoration:none;position:relative}
.cart-badge{position:absolute;top:-6px;right:-8px;background:#ff3b30;color:#fff;font-size:11px;padding:3px 6px;border-radius:999px;border:2px solid #fff}
.user-name{font-weight:600;font-size:14px;color:#333}
.mobile-menu{display:none}
@media(max-width:800px){nav ul{display:none}.mobile-menu{display:block}}
.container-checkout{padding:40px 20px;}
.page-title{margin-bottom:24px;font-weight:700;font-size:28px}
.card-order {border-radius:12px;box-shadow:0 8px 20px rgba(0,0,0,0.06)}
.order-item {border-bottom:1px solid #f1f1f1;padding:12px 0}
.order-item:last-child{border-bottom:none}
.btn-primary-andy{background:#c6a47e;border-color:#c6a47e}
.btn-primary-andy:hover{background:#b18f6f;border-color:#b18f6f}
.form-control:focus{box-shadow:none;border-color:#c6a47e}
.muted{color:#666;font-size:14px}
.success{padding:20px;background:#d4edda;color:#155724;border:1px solid #c3e6cb;margin-bottom:20px;border-radius:6px;}
.payment-option{margin-bottom:20px; padding:15px; border:1px solid #eee; border-radius:6px; display:flex; align-items:center; gap:15px;}
.payment-option img{width:120px; height:auto; border-radius:6px; border:1px solid #ccc;}
.payment-option p{margin:0;}
.footer{margin-top:50px;background:#c6a47e;color:#fff;padding:60px 70px;}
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
</style>
</head>
<body>
<div class="promo">GET FREE SHIPPING — Metro Manila min spend ₱1,500 | Provincial ₱3,000</div>
<header>
  <?php
    $cartCount = 0;
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])){
        foreach($_SESSION['cart'] as $ci){ $cartCount += intval($ci['qty'] ?? 1); }
    }
  ?>
  <div style="display:flex;align-items:center;gap:18px">
    <button class="mobile-menu" aria-label="menu" onclick="document.querySelector('nav ul').classList.toggle('open')" style="background:none;border:none;font-size:20px;cursor:pointer">☰</button>
    <div class="logo"><a href="homepage.php">ANDY’S CLLXN</a></div>
  </div>

  <nav>
    <ul>
      <li><a href="homepage.php">HOME</a></li>
      <li><a href="shop.php">SHOP</a></li>
      <li><a href="locate.php">LOCATE</a></li>
      <li><a href="about.php">ABOUT</a></li>
      <li><a href="contact.php">CONTACT</a></li>
    </ul>
  </nav>

  <div class="header-right">
    <div class="search">
      <i class="fa fa-search" style="color:#999"></i>
      <input type="search" placeholder="Search products" aria-label="Search">
    </div>

    <?php if (isset($_SESSION['user'])): ?>
      <a href="profile.php" class="icon-btn"><i class="fa fa-user"></i> <span class="user-name" style="margin-left:8px"><?= htmlspecialchars($_SESSION['user']['name']) ?></span></a>
    <?php else: ?>
      <a href="login.php" class="icon-btn" title="Login"><i class="fa fa-user"></i></a>
    <?php endif; ?>

    <a href="cart.php" class="icon-btn" style="position:relative">
      <i class="fa fa-shopping-bag"></i>
      <?php if ($cartCount > 0): ?>
        <span class="cart-badge"><?= $cartCount ?></span>
      <?php endif; ?>
    </a>
  </div>
</header>

<main class="container container-checkout">
  <h1 class="page-title">Checkout</h1>

  <?php if(isset($success) && $success): ?>
    <div style="background:#d4edda;border:2px solid #28a745;color:#155724;padding:20px;margin-bottom:30px;border-radius:8px;text-align:center;font-size:18px;font-weight:bold;">
      <i class="fa-solid fa-circle-check"></i> Purchase Successful!
    </div>
  <?php endif; ?>

  <?php if(isset($success) && $success): ?>
    <div class="receipt-container" style="background:#fff;border:2px solid #c6a47e;border-radius:12px;padding:40px;max-width:800px;margin:0 auto;">
      <div style="text-align:center;margin-bottom:30px;">
        <h2 style="color:#c6a47e;margin:0 0 10px 0;font-family:'Playfair Display',serif;">ANDY'S CLLXN</h2>
        <p style="margin:0;color:#666;font-size:14px;">Thank you for your order!</p>
      </div>

      <div style="background:#f9f9f9;padding:20px;border-radius:8px;margin-bottom:30px;border:1px solid #eee;">
        <div style="display:flex;justify-content:space-between;margin-bottom:15px;">
          <div>
            <p style="margin:0;color:#666;font-size:14px;">Order Number</p>
            <p style="margin:5px 0 0 0;font-weight:bold;font-size:16px;">#<?php echo date('YmdHis'); ?></p>
          </div>
          <div>
            <p style="margin:0;color:#666;font-size:14px;">Order Date</p>
            <p style="margin:5px 0 0 0;font-weight:bold;font-size:16px;"><?php echo date('M d, Y h:i A'); ?></p>
          </div>
        </div>
      </div>

      <h5 style="margin-bottom:15px;border-bottom:2px solid #c6a47e;padding-bottom:10px;color:#333;">BILLING INFORMATION</h5>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:30px;font-size:14px;">
        <div>
          <p style="margin:0 0 5px 0;color:#666;font-weight:bold;">Name</p>
          <p style="margin:0;color:#333;"><?php echo htmlspecialchars($_SESSION['checkout_name'] ?? ''); ?></p>
        </div>
        <div>
          <p style="margin:0 0 5px 0;color:#666;font-weight:bold;">Email</p>
          <p style="margin:0;color:#333;"><?php echo htmlspecialchars($_SESSION['checkout_email'] ?? ''); ?></p>
        </div>
        <div>
          <p style="margin:0 0 5px 0;color:#666;font-weight:bold;">Phone</p>
          <p style="margin:0;color:#333;"><?php echo htmlspecialchars($_SESSION['checkout_phone'] ?? ''); ?></p>
        </div>
        <div>
          <p style="margin:0 0 5px 0;color:#666;font-weight:bold;">Payment Method</p>
          <p style="margin:0;color:#333;text-transform:uppercase;"><?php echo htmlspecialchars($_SESSION['checkout_payment'] ?? ''); ?></p>
        </div>
      </div>

      <div style="margin-bottom:30px;">
        <p style="margin:0 0 5px 0;color:#666;font-weight:bold;font-size:14px;">Shipping Address</p>
        <p style="margin:0;color:#333;font-size:14px;line-height:1.6;"><?php echo nl2br(htmlspecialchars($_SESSION['checkout_address'] ?? '')); ?></p>
      </div>

      <h5 style="margin-bottom:15px;border-bottom:2px solid #c6a47e;padding-bottom:10px;color:#333;">ORDER ITEMS</h5>
      <div style="margin-bottom:30px;">
        <?php 
          if(isset($_SESSION['checkout_items']) && is_array($_SESSION['checkout_items'])):
            foreach($_SESSION['checkout_items'] as $item):
              $item_total = $item['price'] * $item['qty'];
        ?>
          <div style="display:flex;align-items:center;margin-bottom:15px;padding-bottom:15px;border-bottom:1px solid #eee;">
            <div style="width:80px;height:80px;flex-shrink:0;margin-right:15px;">
              <img src="<?php echo isset($item['image']) ? htmlspecialchars($item['image']) : 'img/default-product.png'; ?>" alt="" style="width:80px;height:80px;object-fit:cover;border-radius:6px;">
            </div>
            <div style="flex:1;">
              <p style="margin:0 0 5px 0;font-weight:bold;color:#333;"><?php echo htmlspecialchars($item['name']); ?></p>
              <p style="margin:0;color:#666;font-size:13px;">Size: <?php echo htmlspecialchars($item['size']); ?> • Quantity: <?php echo intval($item['qty']); ?> • Price per unit: ₱<?php echo number_format($item['price'],2); ?></p>
            </div>
            <div style="text-align:right;min-width:100px;">
              <p style="margin:0;font-weight:bold;color:#333;font-size:16px;">₱<?php echo number_format($item_total,2); ?></p>
            </div>
          </div>
        <?php 
            endforeach;
          endif;
        ?>
      </div>

      <div style="background:#f9f9f9;padding:20px;border-radius:8px;margin-bottom:30px;border:1px solid #eee;">
        <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-size:14px;">
          <span style="color:#666;">Subtotal</span>
          <span style="color:#333;">₱<?php echo number_format($_SESSION['checkout_total'] ?? 0, 2); ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-size:14px;">
          <span style="color:#666;">Shipping</span>
          <span style="color:#333;">Free</span>
        </div>
        <div style="display:flex;justify-content:space-between;border-top:2px solid #ddd;padding-top:12px;font-size:18px;font-weight:bold;">
          <span style="color:#333;">Grand Total</span>
          <span style="color:#c6a47e;">₱<?php echo number_format($_SESSION['checkout_total'] ?? 0, 2); ?></span>
        </div>
      </div>

      <div style="background:#e7f4e7;border-left:4px solid #28a745;padding:15px;margin-bottom:30px;border-radius:4px;">
        <p style="margin:0;color:#155724;font-size:14px;">
          <strong>✓ Order Confirmed</strong><br>
          We'll send you a confirmation email shortly with tracking information.
        </p>
      </div>

      <div style="display:flex;gap:10px;margin-bottom:20px;">
        <button onclick="window.print()" style="flex:1;padding:12px;background:#c6a47e;color:#fff;border:none;border-radius:6px;font-size:16px;font-weight:bold;cursor:pointer;transition:0.3s;">
          🖨️ Print Receipt
        </button>
        <a href="shop.php" style="flex:1;padding:12px;background:#f0f0f0;color:#333;border:none;border-radius:6px;font-size:16px;font-weight:bold;cursor:pointer;text-decoration:none;text-align:center;transition:0.3s;display:flex;align-items:center;justify-content:center;">
          Continue Shopping
        </a>
      </div>
    </div>

    <style>
      @media print {
        header, footer, .navbar, .icons, a[href="shop.php"], button[onclick] {
          display: none !important;
        }
        .receipt-container {
          border: none !important;
          box-shadow: none !important;
          margin: 0 !important;
          padding: 0 !important;
        }
        body {
          margin: 0;
          padding: 20px;
        }
        main.container {
          padding: 0 !important;
          margin: 0 !important;
        }
        button, a {
          display: none !important;
        }
      }
    </style>
  <?php
    // cleanup checkout session data after showing receipt
    if(isset($success) && $success){
      unset($_SESSION['checkout_items'], $_SESSION['checkout_total'], $_SESSION['checkout_name'], $_SESSION['checkout_email'], $_SESSION['checkout_phone'], $_SESSION['checkout_address'], $_SESSION['checkout_payment']);
    }
  ?>
  <?php elseif(isset($success) && !$success): ?>
    <div style="padding:20px;background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;margin-bottom:20px;border-radius:6px;">
      <p><?php echo htmlspecialchars($error_msg); ?></p>
      <p><a href="checkout.php">Try Again</a></p>
    </div>
  <?php else: ?>

    <div class="row gx-4">
      <div class="col-lg-7">
        <div class="card p-4 mb-4 card-order">
          <h5 class="mb-3">Billing & Shipping Information</h5>
          <form method="POST" action="checkout.php">
            <div class="mb-3">
              <label class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($user_name ?: ''); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user_email ?: ''); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" class="form-control" required placeholder="09xx xxx xxxx">
            </div>
            <div class="mb-3">
              <label class="form-label">Shipping Address</label>
              <textarea name="address" class="form-control" rows="3" required placeholder="Street, Barangay, City, Province"></textarea>
            </div>

            <h6 class="mt-4">Payment Method</h6>
            <div class="d-flex gap-3 mb-3">
              <div class="form-check card p-3" style="flex:1">
                <input class="form-check-input" type="radio" name="payment_method" id="pm_gcash" value="gcash" checked>
                <label class="form-check-label ms-2" for="pm_gcash">
                  Pay via GCash
                  <div class="muted">GCash Number: 0912 345 6789</div>
                </label>
              </div>
              <div class="form-check card p-3" style="flex:1">
                <input class="form-check-input" type="radio" name="payment_method" id="pm_cod" value="cod">
                <label class="form-check-label ms-2" for="pm_cod">Cash on Delivery (COD)</label>
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center">
              <a href="cart.php" class="text-muted">← Edit Cart</a>
              <button type="submit" class="btn btn-primary btn-primary-andy">Confirm Order</button>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card p-3 card-order">
          <h5 class="mb-3">Order Summary</h5>
          <div>
            <?php foreach($_SESSION['cart'] as $item):
              $total = $item['price'] * $item['qty']; ?>
              <div class="order-item d-flex align-items-center">
                <div style="width:64px;height:64px;flex-shrink:0;">
                  <img src="<?php echo isset($item['image']) ? htmlspecialchars($item['image']) : 'img/default-product.png'; ?>" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:6px;">
                </div>
                <div class="ms-3" style="flex:1">
                  <div class="fw-semibold"><?php echo htmlspecialchars($item['name']); ?></div>
                  <div class="muted">Size: <?php echo htmlspecialchars($item['size']); ?> • Qty: <?php echo intval($item['qty']); ?></div>
                </div>
                <div class="text-end" style="min-width:90px">
                  <div>₱<?php echo number_format($total,2); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="mt-3 d-flex justify-content-between align-items-center">
            <div class="muted">Subtotal</div>
            <div class="fw-semibold">₱<?php echo number_format($grandTotal,2); ?></div>
          </div>
          <div class="mt-2 d-flex justify-content-between align-items-center">
            <div class="muted">Shipping</div>
            <div class="fw-semibold">Calculated at checkout</div>
          </div>
          <hr>
          <div class="d-flex justify-content-between align-items-center">
            <div class="fw-bold">Grand Total</div>
            <div class="fw-bold fs-5">₱<?php echo number_format($grandTotal,2); ?></div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>

<footer class="footer">
  <div class="footer-container">
    <div class="footer-column">
      <h3>ANDY’S CLLXN</h3>
      <p>Everyday Wear, Timeless Style.</p>
      <p>📞 0975 288 4561</p>
    </div>
    <div class="footer-column">
      <h4>Links</h4>
      <ul>
        <li><a href="homepage.php">Home</a></li>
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