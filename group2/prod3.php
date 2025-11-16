<?php
session_start();
include_once 'db_connect.php';

// Initialize cart if it doesn't exist
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Compute cart count from session
$cart_count = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $item) {
    $cart_count += intval($item['qty'] ?? 0);
  }
}

// Check authentication
$is_logged_in = isset($_SESSION['user']) && is_array($_SESSION['user']);
$user_name = ($is_logged_in) ? ($_SESSION['user']['name'] ?? '') : '';

$out_of_stock = false;
$stock_msg = '';

// Handle Review Submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit'])){
    $review_name = trim($_POST['review_name']);
    $review_rating = intval($_POST['review_rating']);
    $review_text = trim($_POST['review_text']);

    if($review_name && $review_rating >= 1 && $review_rating <= 5 && $review_text){
        $reviews_file = 'reviews_prod3.json';
        $reviews = file_exists($reviews_file) ? json_decode(file_get_contents($reviews_file), true) : [];
        if(!is_array($reviews)) $reviews = [];

        $reviews[] = [
            'name' => $review_name,
            'rating' => $review_rating,
            'text' => $review_text,
            'date' => date('Y-m-d H:i:s')
        ];

        file_put_contents($reviews_file, json_encode($reviews, JSON_PRETTY_PRINT));
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }
}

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
                if (empty($image)) {
                  $image = 'img/sports3.jpg';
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
    <title>Paded Bralette Sports Bra — ANDY’S CLLXN</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
    /* CSS Variables */
    :root{
      --brand:#c6a47e;
      --accent:#b18f6f;
      --muted:#6c6c6c;
      --dark:#111;
      --light:#fbfbfb;
    }

    /* Reset & Base */
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Montserrat',sans-serif;color:#222;background:#fff;overflow-x:hidden;}
    a{text-decoration:none;color:inherit;}
    img{max-width:100%;display:block;border-radius:6px;}

    /* Promo Bar */
    .promo{background:#c6a47e;color:#fff;text-align:center;font-size:13px;padding:8px 0;letter-spacing:0.5px;}

    /* Header */
    header{
      display:flex;
      align-items:center;
      gap:20px;
      padding:12px 48px;
      background:#fff;
      position:sticky;
      top:0;
      z-index:999;
      box-shadow:0 6px 18px rgba(15,15,15,0.06);
      transition:all 0.22s ease;
    }
    .header-inner{display:flex;align-items:center;width:100%;gap:24px;}
    .logo{font-family:'Playfair Display',serif;font-size:22px;letter-spacing:1px;font-weight:600;color:#111;}
    .logo a{color:inherit;}
    .logo a:hover{color:var(--brand);}

    nav{flex:1;}
    nav ul{display:flex;align-items:center;list-style:none;gap:28px;margin-left:16px;}
    nav a{font-size:13px;font-weight:600;color:#333;letter-spacing:1.6px;text-transform:uppercase;transition:color .18s;}
    nav a:hover{color:var(--brand);}

    .search-wrap{display:flex;align-items:center;background:#f4f3f1;border-radius:8px;padding:6px 10px;gap:8px;margin-left:8px;}
    .search-wrap input{border:0;background:transparent;outline:none;padding:6px 8px;font-size:14px;width:180px;color:#222;}
    .search-wrap input::placeholder{color:#999;}

    .header-right{display:flex;align-items:center;gap:16px;}
    .auth-links{display:flex;gap:8px;align-items:center;}
    .auth-links a{font-size:13px;color:#222;padding:6px 12px;border-radius:6px;transition:all .2s;}
    .auth-links .btn-login{background:#111;color:#fff;font-weight:600;}
    .auth-links .btn-login:hover{background:#333;transform:translateY(-2px);}
    .auth-links .btn-hi{color:var(--brand);font-weight:600;}
    .auth-links .btn-logout{color:#e23;}

    .cart-link{position:relative;display:inline-flex;align-items:center;gap:8px;padding:6px 8px;border-radius:8px;background:#faf9f8;cursor:pointer;transition:all .2s;}
    .cart-link:hover{background:#f0ede8;}
    .cart-count{position:absolute;top:-6px;right:-6px;background:#e23;color:#fff;border-radius:50%;padding:4px 7px;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.12);}

    .hamburger{display:none;border:0;background:transparent;font-size:20px;cursor:pointer;}

    @media (max-width:900px){
      header{padding:10px 18px;}
      nav ul{display:none;}
      .search-wrap input{width:120px;}
      .hamburger{display:block;}
    }

    /* Product Page Layout */
    main{display:flex;padding:50px 70px;gap:50px;}
    .product-details{flex:1;display:flex;gap:40px;}

    /* Gallery Section */
    .gallery{flex:1;}
    .gallery-main{position:relative;margin-bottom:20px;}
    .gallery-main img{width:100%;border-radius:8px;border:1px solid #eee;object-fit:cover;background:#fafafa;}
    .gallery-thumbs{display:flex;gap:12px;margin-top:16px;}
    .thumb{width:80px;height:80px;border-radius:6px;border:2px solid transparent;cursor:pointer;overflow:hidden;transition:all .25s;}
    .thumb img{width:100%;height:100%;object-fit:cover;border-radius:4px;}
    .thumb:hover{border-color:var(--brand);}
    .thumb.active{border-color:var(--brand);}

    /* Product Info */
    .product-info{flex:1;display:flex;flex-direction:column;}
    .product-info h1{font-family:'Playfair Display',serif;font-size:32px;color:#111;margin-bottom:12px;line-height:1.2;}
    .product-info .price{font-size:28px;font-weight:700;color:var(--brand);margin-bottom:20px;}

    .description-section{margin-bottom:30px;padding-bottom:30px;border-bottom:1px solid #eee;}
    .description-section p{font-size:15px;line-height:1.6;color:#555;margin-bottom:12px;}

    /* Size Selector */
    .size-section{margin-bottom:25px;}
    .size-section label{display:block;font-weight:600;color:#222;margin-bottom:12px;font-size:14px;}
    .size-pills{display:flex;gap:10px;flex-wrap:wrap;}
    .size-btn{
      padding:8px 18px;
      border:2px solid #ddd;
      background:#fff;
      color:#222;
      border-radius:20px;
      cursor:pointer;
      transition:all .2s;
      font-weight:500;
      font-size:13px;
    }
    .size-btn:hover{border-color:var(--brand);color:var(--brand);}
    .size-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);}

    /* Quantity */
    .qty-section{margin-bottom:25px;}
    .qty-section label{display:block;font-weight:600;color:#222;margin-bottom:12px;font-size:14px;}
    .qty-input{display:flex;align-items:center;gap:10px;width:fit-content;}
    .qty-btn{width:36px;height:36px;border:1px solid #ddd;background:#fff;cursor:pointer;border-radius:4px;transition:all .2s;font-weight:600;color:#222;}
    .qty-btn:hover{border-color:var(--brand);color:var(--brand);}
    input[type="number"].qty-value{width:50px;text-align:center;border:1px solid #ddd;padding:8px;border-radius:4px;font-weight:600;outline:none;}
    input[type="number"].qty-value:focus{border-color:var(--brand);}

    /* Buttons */
    .action-btns{display:flex;gap:15px;margin-bottom:25px;}
    .btn-cart{flex:1;padding:14px 20px;background:var(--brand);color:#fff;border:none;cursor:pointer;font-weight:600;font-size:14px;border-radius:6px;transition:all .3s;}
    .btn-cart:hover{background:var(--accent);transform:translateY(-2px);box-shadow:0 6px 12px rgba(198,164,126,0.3);}
    .btn-cart:disabled{background:#ccc;cursor:not-allowed;transform:none;}
    .btn-wishlist{padding:14px 20px;background:#fff;border:2px solid #ddd;cursor:pointer;font-weight:600;border-radius:6px;transition:all .2s;color:#222;}
    .btn-wishlist:hover{border-color:var(--brand);color:var(--brand);}

    .stock-alert{padding:12px 16px;margin:15px 0;border-radius:6px;font-weight:500;font-size:13px;}
    .stock-alert.error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;}

    /* Reviews Section */
    .reviews-section{margin-top:40px;padding-top:30px;border-top:1px solid #eee;}
    .reviews-section h3{font-family:'Playfair Display',serif;font-size:20px;margin-bottom:20px;color:#111;}
    .review-form{background:#f9f8f7;padding:20px;border-radius:8px;margin-bottom:30px;}
    .review-form h4{font-size:14px;font-weight:600;margin-bottom:15px;color:#222;}
    .form-group{margin-bottom:12px;}
    .form-group label{display:block;font-size:13px;font-weight:500;margin-bottom:6px;color:#555;}
    .form-group input,.form-group textarea{width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-family:inherit;font-size:13px;outline:none;transition:border .2s;}
    .form-group input:focus,.form-group textarea:focus{border-color:var(--brand);}
    .form-group textarea{resize:vertical;min-height:80px;}
    .star-rating{display:flex;gap:8px;margin-bottom:12px;}
    .star-rating input[type="radio"]{display:none;}
    .star-rating label{cursor:pointer;font-size:24px;color:#ddd;transition:color .2s;}
    .star-rating input[type="radio"]:checked ~ label,
    .star-rating label:hover,
    .star-rating label:hover ~ label{color:var(--brand);}
    .btn-submit-review{padding:8px 16px;background:var(--brand);color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:600;font-size:13px;transition:all .2s;}
    .btn-submit-review:hover{background:var(--accent);}

    .reviews-list{margin-top:20px;}
    .review-item{padding:16px;border:1px solid #eee;border-radius:6px;margin-bottom:12px;background:#fafafa;}
    .review-header{display:flex;justify-content:space-between;margin-bottom:8px;}
    .review-name{font-weight:600;color:#222;font-size:13px;}
    .review-rating{color:var(--brand);font-size:12px;}
    .review-text{font-size:13px;line-height:1.5;color:#555;}

    /* Footer */
    footer{background:var(--brand);color:#fff;padding:60px 70px;font-family:'Montserrat',sans-serif;margin-top:50px;}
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
      header{padding:10px 18px;}
      nav ul{display:none;}
      .product-details{flex-direction:column;}
      .gallery-main img{width:100%;}
      .gallery-thumbs{gap:10px;}
      .thumb{width:60px;height:60px;}
      .product-info h1{font-size:24px;}
      .product-info .price{font-size:22px;}
      .size-pills{justify-content:flex-start;}
      .action-btns{flex-direction:column;}
      footer{padding:40px 25px;}
      .footer-container{gap:30px;}
    }
    </style>
    </head>
    <body>
    <div class="promo">
      🎁 FREE SHIPPING ON ORDERS OVER ₱1,500 | USE CODE: WELCOME10
    </div>

    <header>
      <div class="header-inner">
        <div class="logo"><a href="homepage.php">ANDY'S CLLXN</a></div>
        <nav>
          <ul>
            <li><a href="homepage.php">HOME</a></li>
            <li><a href="shop.php">SHOP</a></li>
            <li><a href="locate.php">LOCATE US</a></li>
            <li><a href="about.php">ABOUT US</a></li>
          </ul>
        </nav>
        <div class="search-wrap">
          <i class="fas fa-search"></i>
          <input type="text" placeholder="Search...">
        </div>
      </div>
      <div class="header-right">
        <div class="auth-links">
          <?php if($is_logged_in): ?>
            <span class="btn-hi">Hi, <?php echo htmlspecialchars(substr($user_name, 0, 15)); ?></span>
            <a href="profile.php">PROFILE</a>
            <a href="logout.php" class="btn-logout">LOGOUT</a>
          <?php else: ?>
            <a href="login.php" class="btn-login">LOGIN</a>
            <a href="register.php" class="btn-login">SIGN UP</a>
          <?php endif; ?>
        </div>
        <div class="cart-link" onclick="window.location.href='cart.php'">
          <i class="fas fa-bag-shopping"></i>
          <?php if($cart_count > 0): ?>
            <span class="cart-count"><?php echo $cart_count; ?></span>
          <?php endif; ?>
        </div>
      </div>
      <button class="hamburger"><i class="fas fa-bars"></i></button>
    </header>

    <main>
      <div class="product-details">
        <div class="gallery">
          <div class="gallery-main">
            <img id="mainImage" src="img/sports3.jpg" alt="Paded Bralette Sports Bra">
          </div>
          <div class="gallery-thumbs">
            <div class="thumb active" onclick="selectThumb(this)">
              <img src="img/sports3.jpg" alt="View 1" data-full="img/sports3.jpg">
            </div>
            <div class="thumb" onclick="selectThumb(this)">
              <img src="img/sports1.jpg" alt="View 2" data-full="img/sports1.jpg">
            </div>
            <div class="thumb" onclick="selectThumb(this)">
              <img src="img/sports2.jpg" alt="View 3" data-full="img/sports2.jpg">
            </div>
          </div>
        </div>

        <div class="product-info">
          <h1>Paded Bralette Sports Bra</h1>
          <div class="price">₱2,199.00</div>

          <?php if($out_of_stock): ?>
            <div class="stock-alert error"><?php echo htmlspecialchars($stock_msg); ?></div>
          <?php endif; ?>

          <div class="description-section">
            <p>Experience a comfortable, supportive fit with this padded bralette—perfect for low- to medium-impact activities.</p>
          </div>

          <form method="POST" id="addToCartForm">
            <input type="hidden" name="product_id" value="3">
            <input type="hidden" name="product_name" value="Paded Bralette Sports Bra">
            <input type="hidden" name="product_price" value="2199">
            <input type="hidden" id="selectedSize" name="size" value="">

            <div class="size-section">
              <label>SELECT SIZE</label>
              <div class="size-pills">
                <button type="button" class="size-btn" data-size="S" <?php if($out_of_stock) echo 'disabled'; ?>>S</button>
                <button type="button" class="size-btn" data-size="M" <?php if($out_of_stock) echo 'disabled'; ?>>M</button>
                <button type="button" class="size-btn" data-size="L" <?php if($out_of_stock) echo 'disabled'; ?>>L</button>
              </div>
            </div>

            <div class="qty-section">
              <label>QUANTITY</label>
              <div class="qty-input">
                <button type="button" class="qty-btn" onclick="decreaseQty()" <?php if($out_of_stock) echo 'disabled'; ?>>−</button>
                <input type="number" id="qtyInput" name="qty" value="1" min="1" max="10" class="qty-value" <?php if($out_of_stock) echo 'disabled'; ?>>
                <button type="button" class="qty-btn" onclick="increaseQty()" <?php if($out_of_stock) echo 'disabled'; ?>>+</button>
              </div>
            </div>

            <div class="action-btns">
              <button type="submit" class="btn-cart" id="cartBtn" <?php if($out_of_stock) echo 'disabled'; ?>><i class="fas fa-shopping-bag"></i> ADD TO CART</button>
            </div>
          </form>

          <div class="reviews-section">
            <h3>⭐ CUSTOMER REVIEWS</h3>

            <div class="review-form">
              <h4>Share Your Review</h4>
              <form method="POST">
                <input type="hidden" name="review_submit" value="1">
                <input type="hidden" name="product_id" value="3">

                <div class="form-group">
                  <label>Your Name</label>
                  <input type="text" name="review_name" required>
                </div>

                <div class="form-group">
                  <label>Rating</label>
                  <div class="star-rating">
                    <input type="radio" id="star5" name="review_rating" value="5" required>
                    <label for="star5">★</label>
                    <input type="radio" id="star4" name="review_rating" value="4">
                    <label for="star4">★</label>
                    <input type="radio" id="star3" name="review_rating" value="3">
                    <label for="star3">★</label>
                    <input type="radio" id="star2" name="review_rating" value="2">
                    <label for="star2">★</label>
                    <input type="radio" id="star1" name="review_rating" value="1">
                    <label for="star1">★</label>
                  </div>
                </div>

                <div class="form-group">
                  <label>Your Review</label>
                  <textarea name="review_text" required placeholder="Tell us what you think..."></textarea>
                </div>

                <button type="submit" class="btn-submit-review">POST REVIEW</button>
              </form>
            </div>

            <div class="reviews-list" id="reviewsList"></div>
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

    <script>
    const MAX_QTY = 10;
    const PRODUCT_ID = 3;
    const REVIEWS_FILE = 'reviews_prod3.json';

    // Gallery thumbnail selector
    function selectThumb(element) {
      document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
      element.classList.add('active');
      const fullImage = element.querySelector('img').getAttribute('data-full');
      document.getElementById('mainImage').src = fullImage;
    }

    // Size pill selector
    document.querySelectorAll('.size-btn').forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('selectedSize').value = this.getAttribute('data-size');
      });
    });

    // Quantity controls
    function decreaseQty() {
      const input = document.getElementById('qtyInput');
      if (parseInt(input.value) > 1) input.value = parseInt(input.value) - 1;
    }

    function increaseQty() {
      const input = document.getElementById('qtyInput');
      if (parseInt(input.value) < MAX_QTY) input.value = parseInt(input.value) + 1;
    }

    function enforceQtyLimit() {
      const input = document.getElementById('qtyInput');
      let val = parseInt(input.value);
      if (val < 1) val = 1;
      if (val > MAX_QTY) val = MAX_QTY;
      input.value = val;
    }

    document.getElementById('qtyInput').addEventListener('change', enforceQtyLimit);

    // Form validation
    document.getElementById('addToCartForm').addEventListener('submit', function(e) {
      if (!document.getElementById('selectedSize').value) {
        e.preventDefault();
        alert('Please select a size');
      }
    });

    // Load reviews
    function loadReviews() {
      fetch(REVIEWS_FILE)
        .then(r => r.json())
        .catch(() => [])
        .then(reviews => {
          const list = document.getElementById('reviewsList');
          reviews = Array.isArray(reviews) ? reviews : [];
          reviews.sort((a, b) => new Date(b.date) - new Date(a.date));
      
          if (reviews.length === 0) {
            list.innerHTML = '<p style="color:#999;font-size:13px;">No reviews yet. Be the first!</p>';
            return;
          }
      
          list.innerHTML = reviews.map(r => `
            <div class="review-item">
              <div class="review-header">
                <span class="review-name">${escapeHtml(r.name)}</span>
                <span class="review-rating">${'★'.repeat(r.rating)}${'☆'.repeat(5-r.rating)}</span>
              </div>
              <p class="review-text">${escapeHtml(r.text)}</p>
            </div>
          `).join('');
        });
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

    loadReviews();
    </script>