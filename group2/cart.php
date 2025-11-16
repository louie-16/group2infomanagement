<?php
session_start();
include_once 'db_connect.php';

/* ----------------------------
   EMPTY CART CHECK
---------------------------- */
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $emptyCart = true;
}

/* ----------------------------
   REMOVE ITEM
---------------------------- */
if (isset($_GET['remove'])) {
    $removeId = intval($_GET['remove']);

    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] == $removeId) {
            unset($_SESSION['cart'][$key]);
            break;
        }
    }
    // ❗ DO NOT reindex the array, this breaks qty updates ❗
    header("Location: cart.php");
    exit;
}

/* ----------------------------
   UPDATE QUANTITIES (FIXED)
---------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $productId => $qty) {
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $productId) {
                $item['qty'] = max(1, intval($qty));
                break;
            }
        }
    }
    header("Location: cart.php");
    exit;
}

/* ----------------------------
   GRAND TOTAL
---------------------------- */
$grandTotal = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $qty = $item['qty'] ?? 1;
        $grandTotal += $item['price'] * $qty;
    }
}

/* ----------------------------
   IMAGE CHECKER
---------------------------- */
$hasImageCol = false;
$firstImg = '';

if (isset($conn)) {
    $colCheck = $conn->query("
        SELECT COUNT(*) AS c 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'product'
        AND COLUMN_NAME = 'image'
    ");
    if ($colCheck) {
        $colRow = $colCheck->fetch_assoc();
        $hasImageCol = intval($colRow['c']) > 0;
    }
}

$imgDir = __DIR__ . '/img';
if (is_dir($imgDir)) {
    foreach (scandir($imgDir) as $f) {
        if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $f)) {
            $firstImg = 'img/' . $f;
            break;
        }
    }
}

/* Fallback image mapping */
$defaultImageMap = [
    1 => 'img/sports1.jpg',
    2 => 'img/sports2.jpg',
    3 => 'img/sports3.jpg',
    4 => 'img/knit1.jpg',
    5 => 'img/knit2.jpg',
    6 => 'img/knit3.jpg',
    7 => 'img/dub1.jpg',
    8 => 'img/dub2.jpg',
    9 => 'img/dub3.jpg',
    10 => 'img/dress1.jpg',
    11 => 'img/dress2.jpg',
    12 => 'img/dress3.jpg',
    13 => 'img/men1.jpg',
    14 => 'img/men2.jpg',
    15 => 'img/men3.jpg',
    16 => 'img/den1.jpg',
    17 => 'img/den2.jpg',
    18 => 'img/den3.jpg',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Cart — ANDY’S CLLXN</title>

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Montserrat', sans-serif; color: #222; background: #fff; }
    a { text-decoration: none; color: inherit; }
    img { max-width: 100%; display: block; border-radius: 6px; }

    .promo { background: #c6a47e; color: #fff; text-align: center; font-size: 13px; padding: 8px 0; }

    header {
        display: flex; justify-content: space-between; align-items: center;
        padding: 12px 40px; border-bottom: 1px solid #eee; background: #fff;
        position: sticky; top: 0; z-index: 999;
    }
    .logo { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 500; }
    .logo a:hover { color: #c6a47e; }
    nav ul { display: flex; list-style: none; gap: 30px; }
    nav a {
        font-size: 12px; font-weight: 500; color: #111; letter-spacing: 1px;
        text-transform: uppercase; transition: color 0.3s;
    }
    nav a:hover { color: #c6a47e; }
    .header-right { display: flex; align-items: center; gap: 20px; margin-left: auto; }
    .cart-link { position: relative; }

    main { padding: 50px 20px; max-width: 1100px; margin: 0 auto; }
    .page-title { font-size: 32px; font-weight: 700; margin-bottom: 30px; }

    .empty-cart-msg { text-align: center; padding: 80px 20px; }
    .empty-cart-msg h3 { font-size: 24px; margin-bottom: 12px; }
    .empty-cart-msg p { font-size: 16px; color: #666; margin-bottom: 24px; }

    .cart-item-card {
        background: #fff; border: 1px solid #f0f0f0; border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06); padding: 20px;
        display: flex; gap: 20px; align-items: flex-start;
        margin-bottom: 16px; transition: box-shadow 0.3s;
    }
    .cart-item-card:hover { box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
    .cart-item-card img { width: 140px; height: 140px; object-fit: cover; border-radius: 8px; flex-shrink: 0; }

    .cart-item-body { flex: 1; }
    .cart-item-title { font-weight: 600; font-size: 17px; margin-bottom: 8px; }
    .cart-item-meta { font-size: 14px; color: #666; margin-bottom: 6px; }

    .qty-controls { display: inline-flex; align-items: center; border: 1px solid #ddd; border-radius: 6px; background: #fafafa; }
    .qty-btn { background: none; border: none; padding: 8px 12px; cursor: pointer; color: #666; font-size: 16px; font-weight: 600; transition: all 0.2s; }
    .qty-btn:hover { background: #f0f0f0; color: #111; }
    .qty-display { padding: 8px 14px; font-weight: 600; min-width: 45px; text-align: center; border-left: 1px solid #ddd; border-right: 1px solid #ddd; }

    .cart-item-actions { display: flex; gap: 12px; align-items: center; margin-top: 14px; font-size: 14px; }
    .cart-item-actions a { color: #c6a47e; font-weight: 500; transition: color 0.3s; }
    .cart-item-actions a:hover { color: #b18f6f; }

    .cart-item-price { font-weight: 700; font-size: 18px; min-width: 100px; text-align: right; }

    .cart-summary-card { background: #f9f9f9; border: 1px solid #f0f0f0; border-radius: 12px; padding: 28px; margin: 30px 0; }
    .summary-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e8e8e8; }
    .summary-row:last-child { border-bottom: none; }
    .summary-row.total { font-size: 18px; font-weight: 700; border-top: 2px solid #ddd; padding-top: 16px; margin-top: 12px; }

    .cart-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 30px; gap: 20px; }
    .cart-actions a { color: #666; font-weight: 500; }
    .cart-actions a:hover { color: #111; }

    .btn-update { background: #c6a47e; color: white; padding: 12px 28px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: background 0.3s; }
    .btn-update:hover { background: #b18f6f; }

    .btn-checkout { background: #c13e27ff; color: #000000ff; padding: 12px 32px; border-radius: 6px; font-weight: 600; text-decoration: none; display: inline-block; transition: background 0.3s; }
    .btn-checkout:hover { background: #00a60bff; }

    footer { background: #c6a47e; color: #fff; padding: 50px 40px 30px; margin-top: 60px; }
    .footer-container { display: flex; justify-content: space-between; gap: 40px; max-width: 1200px; margin: 0 auto; flex-wrap: wrap; }
    .footer-column h3, .footer-column h4 { font-family: 'Playfair Display', serif; margin-bottom: 12px; }
    .footer-column p, .footer-column ul li a { font-size: 14px; color: #fff; text-decoration: none; }
    .footer-column ul { list-style: none; padding: 0; }
    .footer-column ul li { margin-bottom: 8px; }
    .footer-column ul li a:hover { text-decoration: underline; }

    .social { display: flex; gap: 12px; margin-top: 15px; }
    .social a { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 50%; color: #fff; font-size: 16px; transition: transform 0.3s; }
    .social a.facebook { background: #1877F2; }
    .social a.instagram { background: linear-gradient(45deg,#f58529,#dd2a7b,#8134af,#515bd4); }
    .social a.tiktok { background: #000; }
    .social a:hover { transform: scale(1.1); }

    .footer-bottom { text-align: center; margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.3); padding-top: 20px; font-size: 13px; }
</style>
</head>
<body>

<div class="promo">GET FREE SHIPPING — Metro Manila min spend ₱1,500 | Provincial ₱3,000</div>

<header>
    <div class="logo"><a href="homepage.php">ANDY’S CLLXN</a></div>

    <nav>
        <ul>
            <li><a href="homepage.php">HOME</a></li>
            <li><a href="shop.php">SHOP ALL</a></li>
            <li><a href="locate.php">LOCATE US</a></li>
            <li><a href="about.php">ABOUT US</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>
    </nav>

    <div class="header-right">
        <?php if (isset($_SESSION['user'])): ?>
            <span style="margin-right:10px;font-weight:600;">Hi, <?= htmlspecialchars($_SESSION['user']['name']) ?></span>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php" style="margin-right:10px;">Login</a>
            <a href="register.php" style="background:#111;color:#fff;padding:8px 12px;border-radius:4px;">Sign Up</a>
        <?php endif; ?>

        <a href="cart.php" class="icon-link cart-link">
            <i class="fa-solid fa-bag-shopping"></i>
        </a>
    </div>
</header>

<main class="cart-container">

<h1 class="page-title">Your Cart</h1>

<?php if (isset($emptyCart)): ?>

    <div class="empty-cart-msg">
        <h3>Your cart is empty</h3>
        <p>Discover our latest collections</p>
        <a href="shop.php" class="btn-checkout">Continue Shopping</a>
    </div>

<?php else: ?>

<form method="POST">

<?php foreach ($_SESSION['cart'] as $item): ?>
<?php
    $productId = $item['id'];
    $qty = $item['qty'] ?? 1;
    $total = $item['price'] * $qty;

    /* Resolve image - robust handling for session, DB, map and filesystem */
    $imagePath = 'img/default-product.png';
    $resolved = false;

    // 1) Try session-stored image (various possible formats)
    $imgVal = isset($item['image']) ? trim($item['image']) : '';
    if ($imgVal !== '') {
        $candidates = [
            // as stored (could be 'img/sports1.jpg' or 'sports1.jpg' or a path)
            $imgVal,
            // absolute relative to project dir
            __DIR__ . '/' . ltrim($imgVal, '/'),
            // common img folder with basename
            __DIR__ . '/img/' . basename($imgVal),
            // img folder with original value
            __DIR__ . '/img/' . $imgVal,
        ];

        foreach ($candidates as $p) {
            if (file_exists($p)) {
                // convert to web-relative path
                $imagePath = str_replace('\\', '/', str_replace(__DIR__ . '/', '', $p));
                $resolved = true;
                break;
            }
        }
    }

    // 2) Try DB column if present and not resolved
    if (!$resolved && !empty($hasImageCol) && isset($conn)) {
        $imgFromDb = '';
        if ($stmtImg = $conn->prepare('SELECT image FROM product WHERE id = ? LIMIT 1')) {
            $stmtImg->bind_param('i', $productId);
            $stmtImg->execute();
            $resImg = $stmtImg->get_result();
            if ($resImg && $r = $resImg->fetch_assoc()) {
                $imgFromDb = trim($r['image'] ?? '');
            }
            $stmtImg->close();
        }
        if ($imgFromDb !== '') {
            $candidates = [
                $imgFromDb,
                __DIR__ . '/' . ltrim($imgFromDb, '/'),
                __DIR__ . '/img/' . basename($imgFromDb),
                __DIR__ . '/img/' . $imgFromDb,
            ];
            foreach ($candidates as $p) {
                if (file_exists($p)) {
                    $imagePath = str_replace('\\', '/', str_replace(__DIR__ . '/', '', $p));
                    $resolved = true;
                    break;
                }
            }
        }
    }

    // 3) Try default map by product id
    if (!$resolved && isset($defaultImageMap[$productId])) {
        $mapped = __DIR__ . '/' . $defaultImageMap[$productId];
        if (file_exists($mapped)) {
            $imagePath = $defaultImageMap[$productId];
            $resolved = true;
        }
    }

    // 4) Final safety: ensure the file exists, otherwise fallback to generic default
    if (!file_exists(__DIR__ . '/' . ltrim($imagePath, '/'))) {
        $imagePath = 'img/default-product.png';
    }
?>

<div class="cart-item-card">

    <img src="<?= htmlspecialchars($imagePath) ?>">

    <div class="cart-item-body">
        <div class="cart-item-title"><?= htmlspecialchars($item['name']) ?></div>

        <div class="cart-item-meta">Size: <strong><?= htmlspecialchars($item['size']) ?></strong></div>
        <div class="cart-item-meta">Price: <strong>₱<?= number_format($item['price'],2) ?></strong></div>

        <div class="cart-item-actions">
            Qty:
            <div class="qty-controls">
                <button type="button" class="qty-btn" onclick="updateQty(<?= $productId ?>, -1)">−</button>
                <div class="qty-display" id="qty_<?= $productId ?>"><?= $qty ?></div>
                <button type="button" class="qty-btn" onclick="updateQty(<?= $productId ?>, 1)">+</button>
            </div>

            <span style="color:#999;margin:0 8px;">|</span>
            <a href="cart.php?remove=<?= $productId ?>">Remove</a>
        </div>
    </div>

    <div class="cart-item-price">₱<?= number_format($total,2) ?></div>
</div>

<?php endforeach; ?>

<div class="cart-summary-card">
    <div class="summary-row">
        <span>Subtotal</span>
        <span>₱<?= number_format($grandTotal,2) ?></span>
    </div>

    <div class="summary-row">
        <span>Shipping</span>
        <span class="text-muted">Calculated at checkout</span>
    </div>

    <div class="summary-row total">
        <span>Grand Total</span>
        <span>₱<?= number_format($grandTotal,2) ?></span>
    </div>
</div>

<div class="cart-actions">
    <a href="shop.php" style="font-weight:500;">← Continue Shopping</a>

    <div>
        <button type="submit" name="update_cart" class="btn-update">Update Cart</button>
        <?php if (!isset($_SESSION['user'])): ?>
            <a href="login.php?next=checkout.php" class="btn-checkout">Log in to Checkout</a>
        <?php else: ?>
            <a href="checkout.php" class="btn-checkout">Proceed to Checkout</a>
        <?php endif; ?>
    </div>
</div>

</form>
<?php endif; ?>
</main>

<footer>
<!-- Keep your footer same -->
</footer>

<script>
/* ----------------------------
   FIXED QTY UPDATE (PRODUCT ID BASED)
---------------------------- */
function updateQty(productId, change) {
    const display = document.getElementById("qty_" + productId);
    let currentQty = parseInt(display.textContent) || 1;
    let newQty = Math.max(1, currentQty + change);

    const form = document.createElement("form");
    form.method = "POST";
    form.style.display = "none";

    document.querySelectorAll("[id^='qty_']").forEach(el => {
        const pid = el.id.replace("qty_", "");
        const qty = pid == String(productId) ? newQty : parseInt(el.textContent);

        const input = document.createElement("input");
        input.type = "hidden";
        input.name = "qty[" + pid + "]";
        input.value = qty;

        form.appendChild(input);
    });

    const hidden = document.createElement("input");
    hidden.type = "hidden";
    hidden.name = "update_cart";
    hidden.value = "1";
    form.appendChild(hidden);

    document.body.appendChild(form);
    form.submit();
}
</script>

</body>
</html>
