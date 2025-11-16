<?php session_start();
// compute cart count from session
$cart_count = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $item) {
    $cart_count += intval($item['qty'] ?? 0);
  }
}

// Check if user is admin
$is_admin = isset($_SESSION['user']) && isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
// Count unread verified orders for notification badge
$unread_verified_count = 0;
if(isset($_SESSION['user']) && !empty($_SESSION['user']['email'])){
  $pfile = __DIR__ . '/data/user_purchases.json';
  if(file_exists($pfile)){
    $pj = @file_get_contents($pfile);
    $allp = json_decode($pj, true) ?: [];
    foreach($allp as $pp){
      if(!empty($pp['buyer_email']) && strcasecmp(trim($pp['buyer_email']), trim($_SESSION['user']['email'])) === 0){
        if(!empty($pp['buyer_notified']) && empty($pp['order_read'])){
          $unread_verified_count++;
        }
      }
      if(!empty($pp['buyer_id']) && isset($_SESSION['user']['id']) && intval($pp['buyer_id']) === intval($_SESSION['user']['id'])){
        if(!empty($pp['buyer_notified']) && empty($pp['order_read'])){
          $unread_verified_count++;
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ANDY’S CLLXN — Official Store</title>
  <!-- Fonts & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    *{margin:0;padding:0;box-sizing:border-box;}
    body{
      font-family:'Montserrat',sans-serif;
      color:#222;
      background: url('img/bg1.jpg') no-repeat center center fixed;
      background-size: cover;
      overflow-x:hidden;
    }
    a{text-decoration:none;color:inherit;}
    img{max-width:100%;display:block;border-radius:6px;}

    /* Promo */
    .promo{
      background:#c6a47e;
      color:#fff;
      text-align:center;
      font-size:13px;
      padding:8px 0;
      letter-spacing:0.5px;
    }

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
      transition:transform 0.22s ease, box-shadow 0.22s ease;
    }
    .header-inner{display:flex;align-items:center;width:100%;gap:24px}
    .logo{font-family:'Playfair Display',serif;font-size:22px;letter-spacing:1px;font-weight:600;color:#111}
    .logo a{color:inherit}
    .logo a:hover{color:#c6a47e}

    nav{flex:1}
    nav ul{display:flex;align-items:center;list-style:none;gap:28px;margin-left:16px}
    nav a{font-size:13px;font-weight:600;color:#333;letter-spacing:1.6px;text-transform:uppercase;transition:color .18s}
    nav a:hover{color:#c6a47e}

    .search-wrap{display:flex;align-items:center;background:#f4f3f1;border-radius:8px;padding:6px 10px;gap:8px;margin-left:8px}
    .search-wrap input{border:0;background:transparent;outline:none;padding:6px 8px;font-size:14px;width:220px}

    .header-right{display:flex;align-items:center;gap:16px}
    .auth-links{display:flex;gap:8px;align-items:center}
    .auth-links a{font-size:13px;color:#222;padding:6px 10px;border-radius:6px}
    .auth-links .btn-primary{background:#111;color:#fff}

    .cart-link{position:relative;display:inline-flex;align-items:center;gap:8px;padding:6px 8px;border-radius:8px;background:#faf9f8}
    .cart-count{position:absolute;top:-6px;right:-6px;background:#e23;color:#fff;border-radius:50%;padding:4px 7px;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.12)}

    /* Mobile */
    .hamburger{display:none;border:0;background:transparent;font-size:20px}
    @media (max-width:900px){
      header{padding:10px 18px}
      nav ul{display:none}
      .search-wrap input{width:120px}
      .hamburger{display:block}
    }

    /* Dropdown */
    nav ul li.dropdown{position:relative;}
    nav ul li.dropdown .dropdown-menu{
      display:none;
      position:absolute;
      top:100%;
      left:0;
      background:#fff;
      border:1px solid #eee;
      list-style:none;
      padding:10px 0;
      min-width:180px;
      z-index:100;
      border-radius:6px;
      text-align:left;
    }
    nav ul li.dropdown:hover .dropdown-menu{display:block;}

    /* Hero */
    .hero{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:0;gap:40px;background:#fff;}
    .hero-info{text-align:center;padding:40px 20px;}
    .hero-info h1{font-family:'Playfair Display',serif;font-size:60px;line-height:1.1;color:#111;}
    .hero-info p{margin-top:15px;font-size:18px;color:#555;}
    .hero-btn{margin-top:25px;background:#111;color:#fff;border:0;padding:14px 36px;font-weight:600;border-radius:4px;cursor:pointer;transition:.3s;}
    .hero-btn:hover{background:#444}

    /* Titles */
    h2.section-title{font-family:'Playfair Display',serif;text-align:center;margin-bottom:25px;font-size:30px;color:#111;}

    /* Product Grid */
    section{padding:40px 70px;}
    .product-grid{display:flex;gap:40px;animation:scrollLeft 25s linear infinite;}
    .product-card{
      background:#fff;
      border-radius:10px;
      text-align:center;
      padding-bottom:10px;
      width:220px;
      flex-shrink:0;
      transition:.3s;
    }
    .product-card:hover{transform: scale(1.08); box-shadow:0 12px 20px rgba(0,0,0,0.2);}
    .product-card h3{font-size:16px;margin:10px 0 0;color:#333;}

    @keyframes scrollLeft{0%{transform:translateX(0);}100%{transform:translateX(-30%);}}
    .sale-section .product-grid{animation:scrollRight 25s linear infinite;}
    @keyframes scrollRight{0%{transform:translateX(-30%);}100%{transform:translateX(0);}}

    /* About */
    .about-strip{background:#f7f4ef;text-align:center;padding:60px 20px;margin-top:60px;}
    .about-strip h3{font-family:'Playfair Display',serif;font-size:26px;margin-bottom:10px;color:#222;}
    .learn-btn{background:#111;color:#fff;padding:10px 25px;border-radius:4px;cursor:pointer;font-weight:600;}

    /* Footer */
    footer{background:#c6a47e;color:#fff;padding:60px 70px 40px;}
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
  <div class="header-inner">
    <button class="hamburger" aria-label="Toggle menu"><i class="fa fa-bars"></i></button>
    <div class="logo">
      <a href="homepage.php">ANDY’S CLLXN</a>
    </div>

    <nav>
      <ul>
        <li><a href="homepage.php">Home</a></li>
        <li><a href="shop.php">Shop All</a></li>
        <li><a href="locate.php">Locate Us</a></li>
        <li><a href="about.php">About Us</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
    </nav>

    <div class="search-wrap" role="search">
      <i class="fa fa-magnifying-glass" style="color:#888"></i>
      <form action="shop.php" method="get" style="display:flex;align-items:center">
        <input type="search" name="q" placeholder="Search products, collections...">
      </form>
    </div>

    <div class="header-right">
      <div class="auth-links">
        <?php if (isset($_SESSION['user'])): ?>
          <span style="font-weight:600;color:#333;">Hi, <?php echo htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['email']); ?></span>
          <a href="profile.php">Profile</a>
          <a href="my_orders.php">My Orders</a>
          <?php if($is_admin): ?>
          <a href="index.php" style="background:#ff9800;color:#fff;padding:6px 12px;border-radius:6px;font-weight:600;">Inventory</a>
          <?php endif; ?>
          <a href="logout.php">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php" class="btn-primary">Sign Up</a>
        <?php endif; ?>
      </div>

      <?php if(isset($_SESSION['user']) && $unread_verified_count > 0): ?>
        <a href="my_orders.php" class="icon-link" title="You have new order updates" style="position:relative;margin-left:8px;">
          <i class="fa fa-bell" style="font-size:18px;color:#1976d2"></i>
          <span style="position:absolute;top:-6px;right:-6px;background:#28a745;color:#fff;border-radius:50%;padding:3px 6px;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.12);"><?php echo $unread_verified_count; ?></span>
        </a>
      <?php endif; ?>

      <a href="cart.php" class="icon-link cart-link" aria-label="Cart">
        <i class="fa-solid fa-bag-shopping"></i>
        <span id="cart-count" class="cart-count"><?php echo $cart_count ? $cart_count : 0; ?></span>
      </a>
    </div>
  </div>
</header>

<section class="hero">
  <div class="hero-img">
    <img src="img/banner1.png" alt="Model Banner">
  </div>
  <div class="hero-info">
    <h1>New Season <br> Arrivals</h1>
    <p>Discover timeless silhouettes crafted for comfort and style.</p>
    <a href="shop.php"><button class="hero-btn">Shop Now</button></a>
  </div>
</section>

<section id="featured-collections">
  <h2 class="section-title">Featured Collections</h2>
  <div class="product-grid">
    <div class="product-card"><a href="shop.php?collection=Premium Sports Top/Bralette"><img src="img/collSport2.jpg"></a><h3>Premium Sports Top/Brallete</h3></div>
    <div class="product-card"><a href="shop.php?collection=Knitted Tops"><img src="img/collKnit2.jpg"></a><h3>Knitted Tops</h3></div>
    <div class="product-card"><a href="shop.php?collection=Dubai Tops"><img src="img/collDubai2.jpg"></a><h3>Dubai Tops</h3></div>
    <div class="product-card"><a href="shop.php?collection=Knitted Dress"><img src="img/collDress.jpg"></a><h3>Knitted Dress</h3></div>
    <div class="product-card"><a href="shop.php?collection=Dubai Men Tees"><img src="img/collMen.jpg"></a><h3>Dubai Men Tees</h3></div>
    <div class="product-card"><a href="shop.php?collection=Denim Pants"><img src="img/collDenim.jpg"></a><h3>Denim Pants</h3></div>
  </div>
</section>

<section id="best-sellers" class="sale-section">
  <h2 class="section-title">Best Sellers</h2>
  <div class="product-grid">
    <div class="product-card"><a href="prod1.php"><img src="img/sports1.jpg"></a><h3>Best Seller Premium Sports Top/Brallete</h3></div>
    <div class="product-card"><a href="prod4.php"><img src="img/knit1.jpg"></a><h3>Best Seller in Knitted Tops</h3></div>
    <div class="product-card"><a href="prod7.php"><img src="img/dub1.jpg"></a><h3>Best Seller in Dubai Tops</h3></div>
    <div class="product-card"><a href="prod11.php"><img src="img/dress1.jpg"></a><h3>Best Seller in Knitted Dress</h3></div>
    <div class="product-card"><a href="prod13.php"><img src="img/men1.jpg"></a><h3>Best Seller in Dubai Men Tees</h3></div>
    <div class="product-card"><a href="prod16.php"><img src="img/den1.jpg"></a><h3>Best Seller in Denim Pants</h3></div>
  </div>
</section>

<div class="about-strip">
  <h3>About ANDY’S CLLXN</h3>
  <p>We bring quality and style together for women who love modern classics. Effortlessly chic. Elegantly yours.</p>
  <button class="learn-btn">Learn More</button>
</div>

  <!-- FOOTER -->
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
          <li><a href="homepage.php">Home</a></li>
          <li><a href="shop.php">Shop All</a></li>
          <li><a href="locate.php">Locate Us</a></li>
          <li><a href="about.php">About Us</a></li>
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

<script>
    // Login-guard for product links: prompt and redirect to login if not logged in
    const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
    document.addEventListener('click', function(e) {
      const a = e.target.closest('a');
      if (!a) return;
      const href = a.getAttribute('href') || '';
      // Consider product pages those starting with "prod" (e.g., prod1.php)
      if (/^prod\d+\.php/i.test(href)) {
        if (!isLoggedIn) {
          e.preventDefault();
          const want = confirm('Need log in to view product details. Go to Login page?');
          if (want) {
            window.location.href = 'login.php?redirect=' + encodeURIComponent(href);
          }
        }
      }
    });

  // Header hide/show on scroll
  let lastScroll = 0;
  const header = document.querySelector('header');
  window.addEventListener('scroll', () => {
    const currentScroll = window.pageYOffset;
    if(currentScroll > lastScroll) header.style.top = '-80px';
    else header.style.top = '0';
    lastScroll = currentScroll;
  });

  // Cart count is rendered server-side from session; no client override needed
</script>

</body>
</html>
