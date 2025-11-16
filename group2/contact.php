<?php
// Simple contact page: saves messages to data/contact_messages.json and queues an owner notification
if(session_status() !== PHP_SESSION_ACTIVE) session_start();

$success = '';
$errors = [];
// initialize form display variables to avoid undefined notices
$form_name = '';
$form_email = '';
$form_message = '';

// compute cart count and unread verified orders for badge
$cart_count = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $it) { $cart_count += intval($it['qty'] ?? 0); }
}
$is_admin = isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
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
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $message = trim($_POST['message'] ?? '');
  $honeypot = trim($_POST['website'] ?? '');

    if($name === '') $errors[] = 'Name is required.';
    if($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if($message === '') $errors[] = 'Message cannot be empty.';

    // simple honeypot check: if filled, treat as spam and silently succeed
    if(!empty($honeypot)){
      $success = 'Thanks — your message has been received.';
      $name = $email = $message = '';
    }

    if(empty($errors)){
        $dataDir = __DIR__ . '/data';
        if(!is_dir($dataDir)) mkdir($dataDir, 0755, true);

        $msg = [
            'id' => time() . '-' . bin2hex(random_bytes(4)),
            'name' => $name,
            'email' => $email,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null
        ];

        $file = $dataDir . '/contact_messages.json';
        $all = [];
        if(file_exists($file)){
            $pj = @file_get_contents($file);
            $all = json_decode($pj, true) ?: [];
        }
        $all[] = $msg;
        file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

        // enqueue owner notification to email_outbox.json
        $outboxFile = $dataDir . '/email_outbox.json';
        $outbox = [];
        if(file_exists($outboxFile)){
            $oj = @file_get_contents($outboxFile);
            $outbox = json_decode($oj, true) ?: [];
        }
        $ownerEmail = 'contact@andyscllxn.local';
        $outbox[] = [
            'id' => time() . '-' . bin2hex(random_bytes(3)),
            'to' => $ownerEmail,
            'subject' => 'New contact message from ' . $name,
            'body' => "Name: {$name}\nEmail: {$email}\n\nMessage:\n{$message}\n",
            'status' => 'queued',
            'created_at' => date('Y-m-d H:i:s')
        ];
        file_put_contents($outboxFile, json_encode($outbox, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

        $success = 'Thanks — your message has been received. We will get back to you shortly.';
        // clear form variables to avoid resubmission and clear displayed values
        $form_name = $form_email = $form_message = '';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Contact Us — ANDY'S CLLXN</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--brand:#c6a47e;--muted:#6b6b6b;--bg:#f6f6f6}
    *{box-sizing:border-box}
    body{font-family:'Montserrat',sans-serif;background:var(--bg);color:#222;margin:0;-webkit-font-smoothing:antialiased}
    .container{max-width:980px;margin:52px auto;padding:22px}
    h1{font-family:'Playfair Display',serif;font-size:34px;margin:0 0 6px}
    .lead{color:var(--muted);margin-bottom:16px}
    .contact-grid{display:grid;grid-template-columns:320px 1fr;gap:28px;align-items:start}
    .contact-info{background:#fff;border:1px solid #eee;padding:22px;border-radius:12px;box-shadow:0 10px 30px rgba(10,10,10,0.04)}
    .contact-info h3{margin-top:0;font-size:20px}
    .contact-info p{color:var(--muted);line-height:1.5}
    .contact-info .meta{margin-top:12px}
    .contact-info .meta a{display:inline-block;color:var(--brand);font-weight:700;margin-top:6px}
    .contact-form{background:#fff;border:1px solid #eee;padding:22px;border-radius:12px;box-shadow:0 12px 36px rgba(10,10,10,0.05)}
    label{display:block;margin-bottom:8px;font-weight:600;color:#222}
    input[type=text],input[type=email],textarea{width:100%;padding:12px;border:1px solid #eee;border-radius:10px;margin-bottom:14px;font-size:15px;background:#fff;transition:box-shadow .12s,border-color .12s}
    input[type=text]:focus,input[type=email]:focus,textarea:focus{outline:none;border-color:var(--brand);box-shadow:0 10px 30px rgba(198,164,126,0.12)}
    textarea{min-height:160px;resize:vertical}
    .btn{background:linear-gradient(90deg,var(--brand),#b18f6f);color:#fff;padding:12px 18px;border:0;border-radius:10px;cursor:pointer;font-weight:700;box-shadow:0 12px 30px rgba(72,72,72,0.08);transition:transform .12s,box-shadow .12s}
    .btn:hover{transform:translateY(-2px);box-shadow:0 22px 44px rgba(72,72,72,0.12)}
    .note{padding:12px;margin-bottom:12px;border-radius:8px}
    .note.success{background:#e7f7ee;color:#1a6b2a}
    .note.error{background:#fff4f4;color:#8a1717}
    /* Footer */
    footer{background:var(--brand);color:#fff;padding:56px 40px 36px;margin-top:36px}
    .footer-container{display:flex;justify-content:space-between;flex-wrap:wrap;gap:40px;max-width:1100px;margin:0 auto;padding:0 8px}
    .footer-column h3,.footer-column h4{font-family:'Playfair Display',serif;margin-bottom:10px;color:#fff}
    .social{display:flex;gap:12px;margin-top:15px}
    .social a{width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:50%;color:#fff}

    /* Header & promo */
    .promo{background:var(--brand);color:#fff;text-align:center;font-size:13px;padding:8px 0;letter-spacing:0.5px}
    header{display:flex;align-items:center;gap:20px;padding:14px 28px;background:#fff;position:sticky;top:0;z-index:999;box-shadow:0 6px 20px rgba(10,10,10,0.04)}
    .header-inner{display:flex;align-items:center;width:100%;gap:18px}
    .logo{font-family:'Playfair Display',serif;font-size:22px;letter-spacing:1px;font-weight:700;color:#111}
    nav{flex:1}
    nav ul{display:flex;align-items:center;list-style:none;gap:20px;margin-left:12px}
    nav a{font-size:13px;font-weight:600;color:#333;letter-spacing:1px;text-transform:uppercase}
    .search-wrap{display:flex;align-items:center;background:#f4f3f1;border-radius:8px;padding:6px 10px;gap:8px;margin-left:8px}
    .search-wrap input{border:0;background:transparent;outline:none;padding:6px 8px;font-size:14px;width:180px}
    .header-right{display:flex;align-items:center;gap:14px}
    .auth-links{display:flex;gap:10px;align-items:center}
    .auth-links a{font-size:13px;color:#222;padding:6px 10px;border-radius:6px}
    .cart-link{position:relative;display:inline-flex;align-items:center;gap:8px;padding:6px 8px;border-radius:8px;background:#faf9f8}
    .cart-count{position:absolute;top:-6px;right:-6px;background:#e23;color:#fff;border-radius:50%;padding:4px 7px;font-size:11px;font-weight:700}
    .hamburger{display:none;border:0;background:transparent;font-size:20px}
    @media(max-width:900px){header{padding:10px 14px}nav ul{display:none}.search-wrap{display:none}.hamburger{display:block}.container{padding:16px}.contact-grid{grid-template-columns:1fr}}
  </style>
</head>
<body>

<!-- Embedded header (homepage-like) -->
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
        <?php if (!empty($_SESSION['user'])): ?>
          <span style="font-weight:600;color:#333;">Hi, <?php echo htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['email']); ?></span>
          <a href="profile.php">Profile</a>
          <a href="my_orders.php">My Orders</a>
          <?php if($is_admin): ?><a href="index.php" style="background:#ff9800;color:#fff;padding:6px 12px;border-radius:6px;font-weight:600;">Inventory</a><?php endif; ?>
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

<main class="container">
  <h1>Contact Us</h1>
  <p class="lead">Have a question, feedback, or need help with an order? Send us a message and we'll reply as soon as we can.</p>

  <?php if(!empty($success)): ?>
    <div class="note success"><?php echo htmlspecialchars($success); ?></div>
  <?php endif; ?>

  <?php if(!empty($errors)): ?>
    <div class="note error"><ul><?php foreach($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?></ul></div>
  <?php endif; ?>

  <div class="contact-grid">
    <aside class="contact-info">
      <h3>Get in touch</h3>
       <p>Call or message us for order help and enquiries — we're here to help.</p>
       <div class="meta">
         <div class="phone"><i class="fa fa-phone" style="margin-right:8px;color:var(--brand)"></i><a href="tel:09752884561">0975 288 4561</a></div>
         <div class="email"><i class="fa fa-envelope" style="margin-right:8px;color:var(--brand)"></i><a href="mailto:contact@andyscllxn.local">contact@andyscllxn.local</a></div>
         <div class="hours"><i class="fa fa-clock" style="margin-right:8px;color:var(--brand)"></i>Mon–Sat 9:00 — 18:00</div>
       </div>
    </aside>

    <form method="post" action="contact.php" class="contact-form">
      <input type="hidden" name="website" value="" style="display:none"> <!-- honeypot -->
      <label for="name">Your name</label>
      <input id="name" name="name" type="text" required value="<?php echo htmlspecialchars($form_name ?? ($_SESSION['user']['name'] ?? ($name ?? ''))); ?>">

      <label for="email">Email</label>
      <input id="email" name="email" type="email" required value="<?php echo htmlspecialchars($form_email ?? ($_SESSION['user']['email'] ?? ($email ?? ''))); ?>">

      <label for="message">Message</label>
      <textarea id="message" name="message" required><?php echo htmlspecialchars($form_message ?? ($message ?? '')); ?></textarea>

      <button class="btn" type="submit">Send Message</button>
    </form>
  </div>
</main>

<?php include __DIR__ . '/inc_footer.php'; ?>

</body>
</html>
