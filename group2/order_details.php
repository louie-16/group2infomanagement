<?php
session_start();

// Require login
if(!isset($_SESSION['user']) || empty($_SESSION['user']['email'])){
    header('Location: login.php'); exit;
}

$user_email = $_SESSION['user']['email'];
$user_id = $_SESSION['user']['id'] ?? null;

$file = __DIR__ . '/data/user_purchases.json';
$purchases = [];
if(file_exists($file)){
    $j = @file_get_contents($file);
    $purchases = json_decode($j, true) ?: [];
}

// find order id from GET
$order_id = trim($_GET['id'] ?? '');
if(empty($order_id)){
    echo "<p>Missing order id.</p>"; exit;
}

$found = null;
foreach($purchases as $p){
    if(($p['id'] ?? '') === $order_id || ($p['order_number'] ?? '') === $order_id){
        $found = $p; break;
    }
}

if(!$found){
    echo "<p>Order not found.</p>"; exit;
}

// Ensure user owns this order
$owns = false;
if(!empty($found['buyer_email']) && strcasecmp(trim($found['buyer_email']), trim($user_email)) === 0) $owns = true;
if(!empty($found['buyer_id']) && $user_id !== null && intval($found['buyer_id']) === intval($user_id)) $owns = true;
if(!$owns){
    echo "<p>You do not have permission to view this order.</p>"; exit;
}

// Handle mark as read
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acknowledge_order'])){
    $aid = $_POST['acknowledge_order'];
    // mark in purchases and save
    foreach($purchases as &$p){
        if(($p['id'] ?? '') === $aid || ($p['order_number'] ?? '') === $aid){
            $p['order_read'] = true;
            $p['read_at'] = date('c');
            break;
        }
    }
    @file_put_contents($file, json_encode($purchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header('Location: order_details.php?id=' . urlencode($aid)); exit;
}

// Admin: handle mark verified action
$is_admin = (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin');
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_verified']) && $is_admin){
    $aid = $_POST['mark_verified'];
    $note = trim($_POST['admin_message'] ?? '');
    // update purchase
    foreach($purchases as &$p){
        if(($p['id'] ?? '') === $aid || ($p['order_number'] ?? '') === $aid){
            $p['status'] = 'verified';
            $p['verified_at'] = date('c');
            $p['buyer_notified'] = true;
            $p['notified_at'] = date('c');
            if(!empty($note)) $p['admin_message'] = $note;
            break;
        }
    }
    @file_put_contents($file, json_encode($purchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    // queue buyer notification to outbox
    $outboxFile = __DIR__ . '/data/email_outbox.json';
    $outEntry = [
        'id' => uniqid('mail_', true),
        'timestamp' => date('c'),
        'type' => 'order_verified',
        'to' => $found['buyer_email'] ?? '',
        'from' => 'owner@yourshop.com',
        'subject' => "Your order " . ($found['order_number'] ?? $found['id']) . " has been verified",
        'body' => "Hello " . ($found['buyer_name'] ?? '') . ",\n\nYour order " . ($found['order_number'] ?? $found['id']) . " has been verified by the shop owner.\n\n" . (!empty($note) ? ("Message from owner:\n" . $note . "\n\n") : '') . "Thank you for shopping with us.",
        'order_number' => $found['order_number'] ?? $found['id'],
        'total' => $found['total'] ?? 0,
        'items' => $found['items'] ?? [],
        'status' => 'queued'
    ];

    $existingOut = [];
    if(file_exists($outboxFile)){
        $j = @file_get_contents($outboxFile);
        $existingOut = json_decode($j, true) ?: [];
    }
    $existingOut[] = $outEntry;
    @file_put_contents($outboxFile, json_encode($existingOut, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    header('Location: order_details.php?id=' . urlencode($aid)); exit;
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Details - <?php echo htmlspecialchars($found['order_number'] ?? $found['id']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Order Details</h4>
        <div>
            <a href="my_orders.php" class="btn btn-sm btn-outline-secondary">← Back to Orders</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h5>Order #<?php echo htmlspecialchars($found['order_number'] ?? $found['id']); ?></h5>
                    <div class="small text-muted">Placed: <?php echo htmlspecialchars($found['timestamp'] ?? ''); ?></div>
                </div>
                <div class="text-end">
                    <div class="fw-bold">₱<?php echo number_format($found['total'] ?? 0, 2); ?></div>
                    <div class="small">Status: <span class="badge bg-info"><?php echo htmlspecialchars($found['status'] ?? ''); ?></span></div>
                </div>
            </div>

            <hr>

            <h6>Buyer</h6>
            <div><?php echo htmlspecialchars($found['buyer_name'] ?? ''); ?> &lt;<?php echo htmlspecialchars($found['buyer_email'] ?? ''); ?>&gt;</div>
            <div class="small text-muted"><?php echo htmlspecialchars($found['buyer_phone'] ?? ''); ?></div>
            <div class="mt-2"><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($found['buyer_address'] ?? '')); ?></div>

            <hr>
            <h6>Items</h6>
            <table class="table table-sm">
                <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
                <tbody>
                <?php foreach($found['items'] as $it): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($it['name'] ?? ''); ?><?php echo (!empty($it['size']) ? ' <small class="text-muted">(Size: '.htmlspecialchars($it['size']).')</small>' : ''); ?></td>
                        <td><?php echo intval($it['qty'] ?? 0); ?></td>
                        <td>₱<?php echo number_format($it['price'] ?? 0, 2); ?></td>
                        <td>₱<?php echo number_format((($it['price'] ?? 0) * intval($it['qty'] ?? 0)), 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="text-end"><strong>Total: ₱<?php echo number_format($found['total'] ?? 0, 2); ?></strong></div>

            <?php if(!empty($found['admin_message'])): ?>
                <div class="alert alert-light mt-3"> <strong>Message from owner:</strong><br><?php echo nl2br(htmlspecialchars($found['admin_message'])); ?></div>
            <?php endif; ?>

            <?php if($is_admin): ?>
                <?php if(($found['status'] ?? '') !== 'verified'): ?>
                    <form method="POST" class="mt-3">
                        <div class="mb-2">
                            <label class="form-label">Admin message (optional)</label>
                            <textarea name="admin_message" class="form-control" rows="3" placeholder="Add an optional message to the buyer"></textarea>
                        </div>
                        <input type="hidden" name="mark_verified" value="<?php echo htmlspecialchars($found['id'] ?? $found['order_number']); ?>">
                        <button type="submit" class="btn btn-warning">Mark Verified &amp; Notify Buyer</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-success mt-3">This order was verified on <?php echo htmlspecialchars($found['verified_at'] ?? ''); ?></div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="mt-3 d-flex gap-2">
                <form method="POST">
                    <input type="hidden" name="acknowledge_order" value="<?php echo htmlspecialchars($found['id'] ?? $found['order_number']); ?>">
                    <button type="submit" class="btn btn-success">Mark as Read (Got it)</button>
                </form>

                <button onclick="window.print();" class="btn btn-outline-secondary">Print Receipt</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
