<?php session_start();
// compute cart count from session
$cart_count = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $item) {
    $cart_count += intval($item['qty'] ?? 0);
  }
}
// Count unread verified orders for notification badge
$unread_verified_count = 0;
if(isset($_SESSION['user']) && !empty($_SESSION['user']['email'])){
  $pfile = __DIR__ . '/data/user_purchases.json';
  if(file_exists($pfile)){
    $pj = @file_get_contents($pfile);
    $allp = json_decode($pj, true) ?: [];
    foreach($allp as $pp){
      if(!empty($pp['buyer_email']) && strcasecmp(trim($pp['buyer_email']), trim($_SESSION['user']['email'])) === 0){
        if(!empty($pp['buyer_notified']) && empty($pp['order_read'])){ $unread_verified_count++; }
      }
      if(!empty($pp['buyer_id']) && isset($_SESSION['user']['id']) && intval($pp['buyer_id']) === intval($_SESSION['user']['id'])){
        if(!empty($pp['buyer_notified']) && empty($pp['order_read'])){ $unread_verified_count++; }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ANDY’S CLLXN — Shop</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Montserrat',sans-serif;color:#222;background:#fff;overflow-x:hidden;}
    a{text-decoration:none;color:inherit;}
    img{max-width:100%;display:block;border-radius:6px;}

    /* PROMO BAR */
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

    nav ul li.dropdown{position:relative;}
    nav ul li.dropdown .dropdown-menu{display:none;position:absolute;top:100%;left:0;background:#fff;border:1px solid #eee;list-style:none;padding:10px 0;min-width:180px;z-index:100;border-radius:6px;}
    nav ul li.dropdown:hover .dropdown-menu{display:block;}
    nav ul li.dropdown .dropdown-menu li a:hover{color:#c6a47e;}

    /* MAIN */
    main{display:flex;padding:50px 70px;gap:50px;}
    .sidebar{width:200px;}
    .sidebar h4{font-size:13px;font-weight:600;text-transform:uppercase;color:#444;margin-bottom:10px;}
    .sidebar ul{list-style:none;padding:0;}
    .sidebar li{font-size:14px;color:#666;margin-bottom:8px;cursor:pointer;transition:color .2s;}
    .sidebar li:hover{color:#000;}

    .product-section{flex:1;}
    .product-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
      gap:30px;
      transition:opacity 0.3s ease;
      opacity:1;
      visibility:visible;
      position:relative;
    }
    .product-grid.hidden{
      opacity:0;
      visibility:hidden;
      position:absolute;
      top:0;
      left:0;
      width:100%;
    }
    .product-card{text-align:center;cursor:pointer;}
    .product-card img{width:100%;border-radius:5px;border:1px solid #eee;transition:transform .3s;}
    .product-card img:hover{transform:scale(1.02);}
    .product-card h3{font-family:'Playfair Display',serif;font-size:15px;margin-top:10px;color:#333;}
    .product-card p{font-size:14px;color:#000;font-weight:600;margin-top:3px;}

    /* FOOTER */
    footer{background:#c6a47e;color:#fff;padding:60px 70px;font-family:'Montserrat',sans-serif;}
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
      .sidebar{width:100%;display:flex;justify-content:space-around;margin-bottom:30px;}
      .product-grid{gap:25px;}
      header{flex-direction:column; padding:10px 25px; gap:10px;}
      #headerSearch{width:100%;}
    }
  </style>
</head>
<body>
  <div class="promo">GET FREE SHIPPING — Metro Manila min spend ₱1,500 | Provincial ₱3,000</div>

  <!-- HEADER -->
  <header>
    <div class="header-inner">
      <button class="hamburger" aria-label="Toggle menu"><i class="fa fa-bars"></i></button>
      <div class="logo"><a href="homepage.php">ANDY’S CLLXN</a></div>

      <nav>
        <ul>
          <li><a href="homepage.php">Home</a></li>
          <li class="dropdown">
            <a href="shop.php">Shop All</a>
            <ul class="dropdown-menu">
              <li><a href="#all-products">All Products</a></li>
            </ul>
          </li>
          <li><a href="locate.php">Locate Us</a></li>
          <li><a href="about.php">About Us</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </nav>

      <div class="search-wrap" role="search">
        <i class="fa fa-magnifying-glass" style="color:#888"></i>
        <form action="shop.php" method="get" style="display:flex;align-items:center">
          <input type="search" id="headerSearch" name="q" placeholder="Search Products…">
        </form>
      </div>

      <div class="header-right">
        <div class="auth-links">
          <?php if (isset($_SESSION['user'])): ?>
            <span style="font-weight:600;color:#333;">Hi, <?php echo htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['email']); ?></span>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
          <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php" class="btn-primary">Sign Up</a>
          <?php endif; ?>
        </div>

        <?php if(isset($_SESSION['user']) && !empty($unread_verified_count) && $unread_verified_count > 0): ?>
          <a href="my_orders.php" class="icon-link" title="You have new order updates" style="position:relative;margin-left:8px;">
            <i class="fa fa-bell" style="font-size:18px;color:#1976d2"></i>
            <span style="position:absolute;top:-6px;right:-6px;background:#28a745;color:#fff;border-radius:50%;padding:3px 6px;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.12);"><?php echo $unread_verified_count; ?></span>
          </a>
        <?php endif; ?>

        <a href="cart.php" class="cart-link" aria-label="Cart">
          <i class="fa-solid fa-bag-shopping"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- MAIN -->
  <main>
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <h4>Collections</h4>
      <ul>
        <li data-collection="all">All Products</li>
        <li data-collection="Premium Sports Top/Bralette">Premium Sports Top/Bralette</li>
        <li data-collection="Knitted Tops">Knitted Tops</li>
        <li data-collection="Dubai Tops">Dubai Tops</li>
        <li data-collection="Knitted Dress">Knitted Dress</li>
        <li data-collection="Dubai Men Tees">Dubai Men Tees</li>
        <li data-collection="Denim Pants">Denim Pants</li>
      </ul>
    </aside>

    <!-- PRODUCTS -->
    <section class="product-section">
      <!-- PREMIUM SPORTS TOP/BRALLETES -->
      <div class="product-grid" data-collection-group="Premium Sports Top/Bralette">
        <a href="prod1.php?id=1" class="product-card"><img src="img/sports1.jpg"><h3>Double Criss-Cross Strap Sports Bra</h3><p>₱1,000.00</p></a>
        <a href="prod2.php?id=2" class="product-card"><img src="img/sports2.jpg"><h3>Racerback Paded Sports Bra</h3><p>₱2,099.00</p></a>
        <a href="prod3.php?id=3" class="product-card"><img src="img/sports3.jpg"><h3>Paded Bralette Sports Bra</h3><p>₱2,199.00</p></a>
      </div>

      <!-- KNITTED TOPS -->
      <div class="product-grid" data-collection-group="Knitted Tops">
        <a href="prod4.php?id=4" class="product-card"><img src="img/knit1.jpg"><h3>Cardigan Knitted with Sleeves</h3><p>₱1,599.00</p></a>
        <a href="prod5.php?id=5" class="product-card"><img src="img/knit2.jpg"><h3>Sleveless Knitted Tank Top</h3><p>₱1,699.00</p></a>
        <a href="prod6.php?id=6" class="product-card"><img src="img/knit3.jpg"><h3>Knitted Halter Top</h3><p>₱1,799.00</p></a>
      </div>

      <!-- DUBAI TOPS -->
      <div class="product-grid" data-collection-group="Dubai Tops">
        <a href="prod7.php?id=7" class="product-card"><img src="img/dub1.jpg"><h3>Tie-Front Croptop</h3><p>₱100.00</p></a>
        <a href="prod8.php?id=8" class="product-card"><img src="img/dub2.jpg"><h3>Open Back-Tie Croptop</h3><p>₱100.00</p></a>
        <a href="prod9.php?id=9" class="product-card"><img src="img/dub3.jpg"><h3>Asymmetric Neckline Crop Top</h3><p>₱100.00</p></a>
      </div>

      <!-- KNITTED DRESS -->
      <div class="product-grid" data-collection-group="Knitted Dress">
        <a href="prod10.php?id=10" class="product-card"><img src="img/dress1.jpg"><h3>Sleeveless Midi Dress</h3><p>₱200.00</p></a>
        <a href="prod11.php?id=11" class="product-card"><img src="img/dress2.jpg"><h3>Knit Spaghetti Strap Dress</h3><p>₱200.00</p></a>
        <a href="prod12.php?id=12" class="product-card"><img src="img/dress3.jpg"><h3>Knit Shift Dress</h3><p>₱200.00</p></a>
      </div>

      <!-- DUBAI MEN TEES -->
      <div class="product-grid" data-collection-group="Dubai Men Tees">
        <a href="prod13.php?id=13" class="product-card"><img src="img/men1.jpg"><h3>Adidas Casual Crew Neck</h3><p>₱100.00</p></a>
        <a href="prod14.php?id=14" class="product-card"><img src="img/men2.jpg"><h3>Vans Classic Logo Tees</h3><p>₱100.00</p></a>
        <a href="prod15.php?id=15" class="product-card"><img src="img/men3.jpg"><h3>Nike V-neck T-Shirt</h3><p>₱100.00</p></a>
      </div>

      <!-- DENIM PANTS -->
      <div class="product-grid" data-collection-group="Denim Pants">
        <a href="prod16.php?id=16" class="product-card"><img src="img/den1.jpg"><h3>Wide Leg Jeans</h3><p>₱250.00</p></a>
        <a href="prod17.php?id=17" class="product-card"><img src="img/den2.jpg"><h3>Skinny Jeans</h3><p>₱250.00</p></a>
        <a href="prod18.php?id=18" class="product-card"><img src="img/den3.jpg"><h3>Straight Leg Jeans</h3><p>₱250.00</p></a>
      </div>
    </section>
  </main>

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

 <script>
  // Header hide/show
  let lastScroll = 0;
  const header = document.querySelector('header');
  window.addEventListener('scroll', () => {
    const currentScroll = window.pageYOffset;
    if(currentScroll > lastScroll) header.style.top = '-80px';
    else header.style.top = '0';
    lastScroll = currentScroll;
  });

  // Collection filter & sidebar highlight
  const sidebarLinks = document.querySelectorAll('.sidebar li');
  const allGrids = document.querySelectorAll('[data-collection-group]');

  function showCollection(collection) {
    allGrids.forEach(grid => {
      if (collection === 'all' || grid.dataset.collectionGroup === collection) {
        grid.classList.remove('hidden');
      } else {
        grid.classList.add('hidden');
      }
    });

    // Highlight sidebar
    sidebarLinks.forEach(link => {
      if(link.getAttribute('data-collection') === collection){
        link.style.color = '#c6a47e';  // Highlight color
        link.style.fontWeight = '600';
      } else {
        link.style.color = '#666';     // Default color
        link.style.fontWeight = '400';
      }
    });
  }

  sidebarLinks.forEach(link => {
    link.addEventListener('click', () => {
      const collection = link.getAttribute('data-collection');
      showCollection(collection);
    });
  });

  // Search filter (FIXED: do not hide the grid, only hide individual cards)
  const searchInput = document.getElementById('headerSearch');
  searchInput.addEventListener('input', () => {
    const filter = searchInput.value.toLowerCase();
    allGrids.forEach(grid => {
      grid.querySelectorAll('.product-card').forEach(card => {
        const title = card.querySelector('h3').textContent.toLowerCase();
        card.style.display = title.includes(filter) ? '' : 'none';
      });
    });
  });

  // URL parameter collection selector
  const urlParams = new URLSearchParams(window.location.search);
  const collectionParam = urlParams.get('collection');
  if(collectionParam) {
    showCollection(collectionParam);
  } else {
    showCollection('all'); // default
  }
</script>
</body>
</html>
