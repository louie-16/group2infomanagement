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
                // if DB didn't provide an image, use the page's static image
                if (empty($image)) {
                  $image = 'img/sports1.jpg';
                }
                // ensure image path is correct
                if (!file_exists($image)) {
                  $image = 'img/sports1.jpg';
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

        // Handle review submission (separate POST with review_submit)
        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit']) && isset($_POST['product_id'])){
          $pid = intval($_POST['product_id']);
          $rname = trim($_POST['reviewer_name'] ?? '');
          $rrating = max(1, min(5, intval($_POST['rating'] ?? 5)));
          $rcomment = trim($_POST['comment'] ?? '');
          $rentry = [
            'name' => htmlspecialchars($rname, ENT_QUOTES, 'UTF-8'),
            'rating' => $rrating,
            'comment' => htmlspecialchars($rcomment, ENT_QUOTES, 'UTF-8'),
            'date' => date('Y-m-d H:i:s')
          ];
          $reviewsFile = __DIR__ . DIRECTORY_SEPARATOR . 'reviews_prod' . $pid . '.json';
          $reviews = [];
          if(file_exists($reviewsFile)){
            $data = file_get_contents($reviewsFile);
            $decoded = json_decode($data, true);
            if(is_array($decoded)) $reviews = $decoded;
          }
          $reviews[] = $rentry;
          // write back safely
          file_put_contents($reviewsFile, json_encode($reviews, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE), LOCK_EX);
          // prevent re-post on refresh
          header('Location: prod1.php');
          exit;
        }
    

    // fetch available stock for this product (id=1)
    $availableQuantity = 0;
    $qchk = $conn->query("SELECT quantity FROM product WHERE id = 1 LIMIT 1");
    if($qchk && $rq = $qchk->fetch_assoc()){
      $availableQuantity = intval($rq['quantity']);
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Double Criss-Cross Strap Sports Bra — ANDY’S CLLXN</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--brand:#c6a47e;--accent:#b18f6f;--muted:#6c6c6c;--bg:#fbfbfb}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Montserrat',sans-serif;color:#222;background:var(--bg);-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
img{max-width:100%;display:block;border-radius:8px}

header{display:flex;justify-content:space-between;align-items:center;padding:14px 36px;background:#fff;border-bottom:1px solid #eee;position:sticky;top:0;z-index:50}
.logo{font-family:'Playfair Display',serif;font-size:22px;color:#222}
nav ul{display:flex;gap:20px;list-style:none}
nav a{font-size:13px;letter-spacing:1px;color:var(--muted);text-transform:uppercase}
nav a:hover{color:var(--brand)}
.icons i{font-size:18px;color:#444}

/* Promo and header-right (homepage style) */
.promo{background:var(--brand);color:#fff;text-align:center;font-size:13px;padding:8px 0;letter-spacing:0.5px}
.header-right{display:flex;align-items:center;gap:12px;margin-left:auto}
.auth-links{display:flex;gap:10px;align-items:center}
.cart-link{position:relative;display:inline-block}
.cart-count{position:absolute;top:-8px;right:-8px;background:red;color:white;border-radius:50%;padding:2px 6px;font-size:10px}

main{max-width:1100px;margin:36px auto;padding:20px}
.product-card{display:grid;grid-template-columns:420px 1fr;gap:28px;background:#fff;border-radius:12px;padding:26px;box-shadow:0 10px 30px rgba(0,0,0,0.06)}
.product-image{display:flex;flex-direction:column;gap:14px}
.gallery-main{border-radius:10px;overflow:hidden;border:1px solid #f0f0f0}
.gallery-main img{width:420px;height:420px;object-fit:cover}
.gallery-thumbs{display:flex;gap:10px;margin-top:10px}
.gallery-thumbs img{width:72px;height:72px;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid transparent}
.gallery-thumbs img.active{border-color:var(--brand)}

.product-info h1{font-family:'Playfair Display',serif;font-size:26px;margin-bottom:6px}
.product-rating{color:#f5b301;margin-bottom:8px}
.price{font-size:22px;font-weight:700;margin-bottom:10px}
.product-meta{color:var(--muted);margin-bottom:12px}
.product-desc{color:#555;line-height:1.6;margin-bottom:18px}

.size-pills{display:flex;gap:10px}
.size-pills .size-btn{padding:8px 14px;border-radius:999px;border:1px solid #e6e6e6;background:#fff;cursor:pointer;font-weight:600}
.size-pills .size-btn.active{background:var(--brand);color:#fff;border-color:var(--brand)}

.reviews{margin-top:22px;border-top:1px solid #f0f0f0;padding-top:18px}
.review-item{padding:14px 0;border-bottom:1px dashed #eee}
.review-meta{font-size:13px;color:var(--muted);margin-bottom:6px}
.review-comment{color:#333}
.review-form{margin-top:12px;display:flex;flex-direction:column;gap:8px}
.review-form input,.review-form textarea{padding:10px;border-radius:8px;border:1px solid #e6e6e6}
.review-form button{align-self:flex-start;background:#111;color:#fff;padding:10px 14px;border-radius:8px;border:0;cursor:pointer}

.size-qty{display:flex;gap:18px;align-items:center;margin-bottom:18px}
.size-select select{padding:10px;border-radius:8px;border:1px solid #e6e6e6}
.qty-control{display:flex;align-items:center;gap:8px}
.qty-control button{width:40px;height:40px;border-radius:8px;border:1px solid #e6e6e6;background:#fff;font-size:18px;cursor:pointer}
.qty-control input{width:68px;padding:10px;border:1px solid #e6e6e6;border-radius:8px;text-align:center}

.actions{display:flex;gap:12px;align-items:center}
.add-cart-btn{background:linear-gradient(90deg,var(--brand),var(--accent));color:#fff;padding:12px 20px;border-radius:10px;border:none;cursor:pointer;font-weight:600}
.view-cart{background:#fff;border:1px solid #e6e6e6;padding:10px 14px;border-radius:8px;color:#333}

.stock-badge{display:inline-block;padding:6px 10px;border-radius:999px;background:#eef7ee;color:#1b6b1b;font-weight:600;margin-bottom:12px}
footer{background:var(--brand);color:#fff;padding:40px 36px;margin-top:36px;border-radius:6px}
.footer-container{display:flex;justify-content:space-between;gap:30px;flex-wrap:wrap}
.footer-column h3{font-family:'Playfair Display',serif;margin-bottom:10px}
@media(max-width:900px){
  .product-card{grid-template-columns:1fr;padding:18px}
  .gallery-main img{width:100%;height:auto}
  header{padding:12px 18px}
  main{padding:18px}
}
</style>
</head>
<body>
<script>
  const MAX_QTY = <?php echo isset($availableQuantity) ? $availableQuantity : 0; ?>;
  function selectThumb(el){
    document.querySelectorAll('.gallery-thumbs img').forEach(i=>i.classList.remove('active'));
    el.classList.add('active');
    const full = el.dataset.full || el.src;
    const main = document.getElementById('mainProductImage');
    if(main) main.src = full;
  }
  function enforceQtyLimit(){
    const q = document.querySelector('input[name=qty]');
    if(!q) return;
    let v = parseInt(q.value) || 1;
    if(v < 1) v = 1;
    if(MAX_QTY && v > MAX_QTY) v = MAX_QTY;
    q.value = v;
    q.max = MAX_QTY;
  }
  function decreaseQty(){ const q=document.querySelector('input[name=qty]'); if(!q) return; q.value = Math.max(1, (parseInt(q.value)||1)-1); }
  function increaseQty(){ const q=document.querySelector('input[name=qty]'); if(!q) return; q.value = Math.min(MAX_QTY || 9999, (parseInt(q.value)||1)+1); }
  document.addEventListener('DOMContentLoaded', function(){ enforceQtyLimit(); document.querySelectorAll('.gallery-thumbs img').forEach(i=>i.addEventListener('click', function(){ selectThumb(this); })); });
  // Size pill handling
  document.addEventListener('DOMContentLoaded', function(){
    const sizeBtns = document.querySelectorAll('.size-btn');
    const selected = document.getElementById('selectedSize');
    sizeBtns.forEach(b=>b.addEventListener('click', function(){
      if(!selected) return;
      sizeBtns.forEach(x=>x.classList.remove('active'));
      this.classList.add('active');
      selected.value = this.dataset.size || this.textContent.trim();
    }));
  });
</script>
<div class="promo">GET FREE SHIPPING — Metro Manila min spend ₱1,500 | Provincial ₱3,000</div>
<header>
  <div class="logo"><a href="homepage.php">ANDY’S CLLXN</a></div>

  <nav>
    <ul>
      <li><a href="homepage.php">HOME</a></li>
      <li><a href="shop.php">SHOP ALL</a></li>
      <li><a href="locate.php">LOCATE US</a></li>
      <li><a href="about.php">ABOUT US</a></li>
    </ul>
  </nav>

  <div class="header-right">
    <div class="auth-links">
      <?php if (isset($_SESSION['user'])): ?>
        <span style="margin-right:8px;font-weight:600;">Hi, <?php echo htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['email']); ?></span>
        <a href="profile.php" style="color:#111;font-size:13px;font-weight:600;margin-right:8px;">Profile</a>
        <a href="logout.php" style="color:#111;font-size:13px;font-weight:600;">Logout</a>
      <?php else: ?>
        <a href="login.php" style="color:#111;font-size:13px;font-weight:600;">Login</a>
        <a href="register.php" style="background:#111;color:#fff;padding:8px 12px;border-radius:4px;font-size:13px;">Sign Up</a>
      <?php endif; ?>
    </div>

    <a href="cart.php" class="cart-link">
      <i class="fa-solid fa-bag-shopping"></i>
      <?php
        $cartCount = 0;
        if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])){
          foreach($_SESSION['cart'] as $ci){ $cartCount += intval($ci['qty'] ?? 0); }
        }
        if($cartCount > 0) echo '<span class="cart-count">'.intval($cartCount).'</span>';
      ?>
    </a>
  </div>
</header>

<main>
  <div class="product-card">
      <div class="product-image">
        <div class="gallery-main">
          <?php
            $imagePath = 'img/sports1.jpg';
            $mainImg = file_exists($imagePath) ? $imagePath : 'img/default-product.png';
          ?>
          <img id="mainProductImage" src="<?php echo htmlspecialchars($mainImg); ?>" alt="Double Criss-Cross Strap Sports Bra">
        </div>
        <div class="gallery-thumbs">
          <?php
            for($t=0;$t<3;$t++){
              $thumb = $mainImg;
              $active = $t===0 ? 'active' : '';
              echo '<img src="'.htmlspecialchars($thumb).'" data-full="'.htmlspecialchars($thumb).'" class="'. $active .'" alt="thumb">';
            }
          ?>
        </div>
      </div>
    <div class="product-info">
      <h1>Double Criss-Cross Strap Sports Bra</h1>
      <p class="price">₱1,000.00</p>

      <?php if($out_of_stock): ?>
        <div class="stock-alert error"><?php echo htmlspecialchars($stock_msg); ?></div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="product_id" value="1">
        <input type="hidden" name="product_name" value="Double Criss-Cross Strap Sports Bra">
        <input type="hidden" name="product_price" value="1000">
        <input type="hidden" name="size" id="selectedSize" value="S">

        <div class="size-qty">
          <div class="size-select">
            <div style="font-size:13px;margin-bottom:6px;font-weight:600;color:var(--muted)">Size</div>
            <div class="size-pills">
              <button type="button" class="size-btn active" data-size="S">S</button>
              <button type="button" class="size-btn" data-size="M">M</button>
              <button type="button" class="size-btn" data-size="L">L</button>
            </div>
          </div>

          <label>Quantity:
            <div class="qty-control">
              <button type="button" onclick="decreaseQty()" <?php if($out_of_stock) echo 'disabled'; ?>>−</button>
              <input type="number" name="qty" value="1" min="1" max="<?php echo $availableQuantity; ?>" onchange="enforceQtyLimit()" oninput="enforceQtyLimit()" required <?php if($out_of_stock) echo 'disabled'; ?> />
              <button type="button" onclick="increaseQty()" <?php if($out_of_stock) echo 'disabled'; ?>>+</button>
            </div>
          </label>
        </div>

        <div class="product-desc">
          <strong>Product details:</strong>
          <p>Engineered for medium-impact workouts, this Double Criss-Cross Strap Sports Bra offers breathable support with soft, moisture-wicking fabric. The double-back straps provide an elegant look while delivering secure hold during movement. Available in three sizes — choose your usual fit; size up for a relaxed feel.</p>
          <ul style="margin-top:8px;color:var(--muted)">
            <li>Material: 80% Nylon, 20% Spandex</li>
            <li>Care: Machine wash cold, hang to dry</li>
            <li>Support: Medium</li>
          </ul>
        </div>

        <button type="submit" class="add-cart-btn" <?php if($out_of_stock) echo 'disabled'; ?>>Add to Cart</button>
      </form>

      <?php
        // load reviews for this product (product id = 1)
        $reviewsFile = __DIR__ . DIRECTORY_SEPARATOR . 'reviews_prod1.json';
        $reviews = [];
        if(file_exists($reviewsFile)){
          $raw = file_get_contents($reviewsFile);
          $dec = json_decode($raw, true);
          if(is_array($dec)) $reviews = array_reverse($dec); // newest first
        }
      ?>

      <div class="reviews">
        <h3 style="font-family:'Playfair Display',serif;margin-bottom:8px">Reviews</h3>
        <?php if(empty($reviews)): ?>
          <p style="color:var(--muted)">Be the first to review this product.</p>
        <?php else: ?>
          <?php foreach($reviews as $r): ?>
            <div class="review-item">
              <div class="review-meta">
                <strong><?php echo $r['name'] ?? 'Anonymous'; ?></strong>
                &nbsp;•&nbsp;
                <span style="color:#f5b301"><?php echo str_repeat('★', intval($r['rating'] ?? 5)); ?></span>
                <span style="color:var(--muted);margin-left:8px;font-size:12px"><?php echo date('M j, Y', strtotime($r['date'] ?? 'now')); ?></span>
              </div>
              <div class="review-comment"><?php echo nl2br(htmlspecialchars($r['comment'] ?? '')); ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <form class="review-form" method="POST">
          <input type="hidden" name="product_id" value="1">
          <input type="hidden" name="review_submit" value="1">
          <input type="text" name="reviewer_name" placeholder="Your name" required>
          <div style="display:flex;gap:10px;align-items:center">
            <label style="font-size:14px;color:var(--muted)">Rating</label>
            <select name="rating" style="padding:8px;border-radius:6px">
              <option value="5">5 — Excellent</option>
              <option value="4">4 — Very good</option>
              <option value="3">3 — Good</option>
              <option value="2">2 — Fair</option>
              <option value="1">1 — Poor</option>
            </select>
          </div>
          <textarea name="comment" rows="4" placeholder="Write your review..." required></textarea>
          <button type="submit">Submit review</button>
        </form>
      </div>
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

