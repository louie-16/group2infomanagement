<?php
session_start();
// about.php - Informational page for ANDY'S CLLXN
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>About Us — ANDY'S CLLXN</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
	<style>
	:root{
	    --brand: #c6a47e;
	    --muted: #6b6b6b;
	    --accent: #667eea;
	    --bg: #ffffff;
	}
	html,body{height:100%;}
	body{
	    font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
	    background: var(--bg);
	    color:#222;
	    -webkit-font-smoothing:antialiased;
	}

	/* Promo bar */
	.promo{
		display:block;
		background:var(--brand);
		color:#fff;
		text-align:center;
		padding:8px 0;
		font-weight:600;
		font-size:0.95rem;
	}

	/* Header */
	header{
		background:#fff;
		border-bottom:1px solid #eee;
		position:sticky;
		top:0;z-index:60;
	}
	.header-inner{max-width:1100px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;padding:12px 16px}
	.logo a{font-family:'Playfair Display',serif;font-size:20px;color:var(--brand);text-decoration:none;font-weight:700}
	.hamburger{display:none;background:transparent;border:0;font-size:20px;color:#333}
	nav ul{list-style:none;margin:0;padding:0;display:flex;gap:18px;align-items:center}
	nav a{color:#333;text-decoration:none;font-weight:600}

	.search-wrap{display:flex;align-items:center;gap:8px}
	.search-wrap input[type="search"]{border:1px solid #eee;padding:6px 10px;border-radius:8px;width:220px}

	.header-right{display:flex;align-items:center;gap:14px}
	.auth-links{display:flex;align-items:center;gap:8px}
	.auth-links a{color:#333;text-decoration:none;font-weight:600}

	.icon-link{color:#333;position:relative;display:inline-flex;align-items:center}
	.cart-count{background:#ff5252;color:#fff;border-radius:999px;padding:2px 7px;font-size:0.75rem;position:absolute;top:-8px;right:-10px}

	/* Hero */
	.hero{background:linear-gradient(135deg, rgba(102,126,234,0.04), rgba(118,75,162,0.02));padding:56px 0}
	.hero h1{font-size:36px;margin-bottom:12px}
	.hero .lead{color:var(--muted);font-size:1.05rem}

	/* Feature boxes */
	.feature-icon{width:64px;height:64px;border-radius:14px;background:#fff;display:flex;align-items:center;justify-content:center;color:var(--brand);box-shadow:0 8px 24px rgba(0,0,0,0.06);margin:0 auto}
	.p-4.bg-white{background:#fff}

	/* Story and team */
	.card-team{border:none}
	.card-team img{width:100%;height:220px;object-fit:cover;border-radius:8px}
	.card-team .pt-3{padding-top:12px}

	/* CTA */
	.cta-shop{background:#fff;border-radius:10px;padding:28px;box-shadow:0 8px 30px rgba(0,0,0,0.06)}

	/* Footer (homepage style) */
	footer{background:var(--brand);color:#fff;padding:60px 40px 40px;margin-top:32px}
	.footer-container{display:flex;justify-content:space-between;flex-wrap:wrap;gap:40px;max-width:1100px;margin:0 auto;padding:0 8px}
	.footer-column{flex:1}
	.footer-column h3,.footer-column h4{font-family:'Playfair Display',serif;margin-bottom:10px;color:#fff}
	.footer-column p,.footer-column ul li a{font-size:14px;color:#fff;text-decoration:none}
	.footer-column ul{list-style:none;padding:0}
	.footer-column ul li{margin-bottom:8px}
	.social{display:flex;gap:12px;margin-top:15px}
	.social a.facebook { background:#1877F2; }
	.social a.instagram { background: linear-gradient(45deg,#f58529,#dd2a7b,#8134af,#515bd4); }
	.social a.tiktok { background:#000; }
	.social a { width:35px; height:35px; display:flex; align-items:center; justify-content:center; border-radius:50%; color:#fff; font-size:16px; transition:.3s; }
	.social a:hover { transform: scale(1.1); }
	.footer-bottom{text-align:center;margin-top:40px;border-top:1px solid rgba(255,255,255,0.3);padding-top:20px}
	.footer-copy,.footer-powered{font-size:13px;margin:4px 0}
	.footer-powered{font-size:12px;color:#f0dcb8}

	/* Responsive tweaks */
	@media (max-width: 991px){
		nav ul{display:none}
		.hamburger{display:inline-block}
		.search-wrap input[type="search"]{width:140px}
		.footer-container{flex-direction:column;gap:18px}
	}
	@media (max-width: 767px){
		.hero h1{font-size:28px}
		.card-team img{height:180px}
		.header-inner{padding:10px}
	}

	/* Small helpers */
	.text-muted { color: #6b6b6b !important; }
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
				<?php if (!empty($_SESSION['user'])): ?>
					<span style="font-weight:600;color:#333;">Hi, <?php echo htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['email']); ?></span>
					<a href="profile.php">Profile</a>
					<a href="my_orders.php">My Orders</a>
					<?php if(isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin'): ?>
					<a href="index.php" style="background:#ff9800;color:#fff;padding:6px 12px;border-radius:6px;font-weight:600;">Inventory</a>
					<?php endif; ?>
					<a href="logout.php">Logout</a>
				<?php else: ?>
					<a href="login.php">Login</a>
					<a href="register.php" class="btn-primary">Sign Up</a>
				<?php endif; ?>
			</div>

			<a href="cart.php" class="icon-link cart-link" aria-label="Cart">
				<i class="fa-solid fa-bag-shopping"></i>
				<span id="cart-count" class="cart-count"><?php
						$count = 0; if(!empty($_SESSION['cart']) && is_array($_SESSION['cart'])){ foreach($_SESSION['cart'] as $it){ $count += intval($it['qty'] ?? 0);} } echo $count;
				?></span>
			</a>
		</div>
	</div>
</header>

<section class="hero">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-md-6">
				<h1 class="mb-3">About ANDY'S CLLXN</h1>
				<p class="lead text-muted">A local boutique offering quality, affordable fashion. From everyday pieces to special selections, we make shopping simple and enjoyable.</p>
				<p>Our goal is to deliver a great experience — clear pricing, a smooth checkout, and reliable after-sales service.</p>
				<div class="mt-4">
					<a href="shop.php" class="btn btn-primary btn-lg me-2">View Collection</a>
					<a href="contact.php" class="btn btn-outline-secondary btn-lg">Contact Us</a>
				</div>
			</div>
			<div class="col-md-6 text-center">
				<img src="img/about-hero.jpg" alt="About" class="img-fluid rounded shadow-sm" style="max-height:360px; width:auto;">
			</div>
		</div>
	</div>
</section>

<main class="py-5">
	<div class="container">
		<div class="row g-4 mb-5">
			<div class="col-md-4">
				<div class="p-4 bg-white rounded shadow-sm text-center">
					<div class="feature-icon mb-3 mx-auto"><i class="fas fa-shipping-fast fa-lg"></i></div>
					<h5>Free or Low-cost Shipping</h5>
					<p class="text-muted">Enjoy free shipping on qualifying orders and fast delivery within Metro Manila.</p>
				</div>
			</div>
			<div class="col-md-4">
				<div class="p-4 bg-white rounded shadow-sm text-center">
					<div class="feature-icon mb-3 mx-auto"><i class="fas fa-hand-holding-heart fa-lg"></i></div>
					<h5>Customer Satisfaction</h5>
					<p class="text-muted">We offer a friendly return policy and a support team ready to help.</p>
				</div>
			</div>
			<div class="col-md-4">
				<div class="p-4 bg-white rounded shadow-sm text-center">
					<div class="feature-icon mb-3 mx-auto"><i class="fas fa-leaf fa-lg"></i></div>
					<h5>Thoughtfully Selected Products</h5>
					<p class="text-muted">We carefully choose materials and stock levels that balance quality and value.</p>
				</div>
			</div>
		</div>

		<div class="row align-items-center mb-5">
			<div class="col-md-6">
				<h3>Our Story</h3>
				<p class="text-muted">ANDY'S CLLXN began as a small shop with a simple dream: to make well-crafted clothing accessible. Over time, we've grown thanks to the support of local customers and our community.</p>
				<p>We believe in caring for every order — from payment processing and careful packaging to timely delivery.</p>
			</div>
			<div class="col-md-6">
				<img src="img/about-story.jpg" alt="Our Story" class="img-fluid rounded shadow-sm">
			</div>
		</div>

		<div class="mb-4">
			<h3 class="mb-3">Team</h3>
			<div class="row g-3">
				<div class="col-md-4">
					<div class="card card-team p-3">
						<img src="img/team1.jpg" alt="Andy">
						<div class="pt-3">
							<strong>Andy</strong>
							<div class="text-muted small">Founder &amp; Curator</div>
							<p class="small text-muted mt-2">Andy selects each piece in our collection with a love for classic and modern fusion styles.</p>
						</div>
					</div>
				</div>
				<div class="col-md-4">
					<div class="card card-team p-3">
						<img src="img/team2.jpg" alt="Maya">
						<div class="pt-3">
							<strong>Maya</strong>
							<div class="text-muted small">Customer Relations</div>
							<p class="small text-muted mt-2">Maya coordinates orders and handles inquiries to ensure a smooth customer experience.</p>
						</div>
					</div>
				</div>
				<div class="col-md-4">
					<div class="card card-team p-3">
						<img src="img/team3.jpg" alt="Rico">
						<div class="pt-3">
							<strong>Rico</strong>
							<div class="text-muted small">Logistics &amp; Shipping</div>
							<p class="small text-muted mt-2">Rico makes sure every order is packed and shipped quickly and reliably.</p>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="p-4 rounded shadow-sm bg-white text-center">
				<h4>Ready to shop?</h4>
				<p class="text-muted">Discover the latest collection and enjoy a simple, secure checkout.</p>
				<a href="shop.php" class="btn btn-lg btn-primary">Shop Now</a>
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
          <li><a href="homepage.php">Home</a></li>
          <li><a href="shop.php">Shop All</a></li>
          <li><a href="locate.php">Locate Us</a></li>
		  <li><a href="about.php">About Us</a></li>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

