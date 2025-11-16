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

// Handle marking order as read (acknowledge notification)
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acknowledge_order'])){
    $order_id = $_POST['acknowledge_order'];
    // Mark order as read
    foreach($purchases as &$p){
        if(($p['id'] ?? '') === $order_id){
            $p['order_read'] = true;
            $p['read_at'] = date('c');
            break;
        }
    }
    @file_put_contents($file, json_encode($purchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header('Location: my_orders.php'); exit;
}

// Handle mark all read (clear notifications) for current user
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])){
    $changed = false;
    foreach($purchases as &$p){
        // only affect purchases belonging to this user
        $belongs = false;
        if(!empty($p['buyer_email']) && strcasecmp(trim($p['buyer_email']), trim($user_email)) === 0) $belongs = true;
        if(!empty($p['buyer_id']) && $user_id !== null && intval($p['buyer_id']) === intval($user_id)) $belongs = true;
        if(!$belongs) continue;

        if(!empty($p['buyer_notified']) && empty($p['order_read'])){
            $p['order_read'] = true;
            $p['read_at'] = date('c');
            $changed = true;
        }
    }
    unset($p);
    if($changed){
        @file_put_contents($file, json_encode($purchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    header('Location: my_orders.php'); exit;
}

// Handle clear all orders belonging to current user
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_my_orders'])){
    $changed = false;
    $newList = [];
    foreach($purchases as $p){
        $belongs = false;
        if(!empty($p['buyer_email']) && strcasecmp(trim($p['buyer_email']), trim($user_email)) === 0) $belongs = true;
        if(!empty($p['buyer_id']) && $user_id !== null && intval($p['buyer_id']) === intval($user_id)) $belongs = true;
        if($belongs){
            $changed = true; // skip this purchase (effectively deleting for this user)
            continue;
        }
        $newList[] = $p;
    }
    if($changed){
        @file_put_contents($file, json_encode($newList, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    header('Location: my_orders.php'); exit;
}

// Filter purchases that belong to this user (by email or by buyer_id if present)
$user_orders = array_filter($purchases, function($p) use ($user_email, $user_id){
    if(empty($p)) return false;
    if(!empty($p['buyer_email']) && strcasecmp(trim($p['buyer_email']), trim($user_email)) === 0) return true;
    if(!empty($p['buyer_id']) && $user_id !== null && intval($p['buyer_id']) === intval($user_id)) return true;
    return false;
});

// Sort by timestamp desc
usort($user_orders, function($a,$b){
    $ta = strtotime($a['timestamp'] ?? '1970-01-01');
    $tb = strtotime($b['timestamp'] ?? '1970-01-01');
    return $tb <=> $ta;
});

// Find first unread verified order for modal/popup
$first_verified = null;
foreach($user_orders as $p){
    if(!empty($p['buyer_notified']) && empty($p['order_read'])){
        $first_verified = $p;
        break;
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Orders - ANDY'S CLLXN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>My Orders</h4>
        <div>
            Logged in as <strong><?php echo htmlspecialchars($_SESSION['user']['email']); ?></strong>
            <?php
                // show mark-all-read button if there are unread notified orders
                $unread_count = 0;
                foreach($user_orders as $up){
                    if(!empty($up['buyer_notified']) && empty($up['order_read'])) $unread_count++;
                }
            ?>
            <?php if($unread_count > 0): ?>
                <form method="POST" style="display:inline-block; margin-left:10px;" onsubmit="return confirm('Mark all notifications as read?');">
                    <input type="hidden" name="mark_all_read" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-success">Mark all read (<?php echo $unread_count; ?>)</button>
                </form>
            <?php endif; ?>
            <form method="POST" style="display:inline-block; margin-left:8px;" onsubmit="return confirm('This will permanently remove all your orders from the system. Continue?');">
                <input type="hidden" name="clear_my_orders" value="1">
                <button type="submit" class="btn btn-sm btn-outline-danger">Clear My Orders</button>
            </form>
        </div>
    </div>

        <?php if(!empty($first_verified)): ?>
                <!-- In-page dismissible alert for verified order -->
                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left:5px solid #28a745;">
                        <div class="d-flex justify-content-between align-items-start">
                                <div>
                                        <h5 class="alert-heading mb-1"><i class="fas fa-check-circle"></i> Purchase Verified</h5>
                                        <p class="mb-0">Your order <strong>#<?php echo htmlspecialchars($first_verified['order_number'] ?? $first_verified['id']); ?></strong> has been successfully verified by the owner and is being processed. Thank you for your purchase!</p>
                                        <?php if(!empty($first_verified['admin_message'])): ?>
                                            <div class="mt-2"><strong>Message from owner:</strong> <?php echo htmlspecialchars($first_verified['admin_message']); ?></div>
                                        <?php endif; ?>
                                </div>
                                <div class="ms-3 text-end">
                                        <form method="POST" style="display:inline-block; margin-bottom:6px;">
                                                <input type="hidden" name="acknowledge_order" value="<?php echo htmlspecialchars($first_verified['id'] ?? ''); ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Got It</button>
                                        </form>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="display:block; margin-top:6px;"></button>
                                </div>
                        </div>
                </div>
        <?php endif; ?>

    <?php if(empty($user_orders)): ?>
        <div class="alert alert-info">You have no orders yet.</div>
    <?php else: ?>
        <?php foreach($user_orders as $p): ?>
            <?php $id = htmlspecialchars($p['id'] ?? $p['order_number'] ?? ''); ?>
            <div class="card mb-3 <?php echo (!empty($p['buyer_notified']) ? 'border-success' : ''); ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="card-title mb-1">Order <?php echo $id; ?></h5>
                            <div class="text-muted small">Placed: <?php echo htmlspecialchars($p['timestamp'] ?? ''); ?></div>
                        </div>
                        <div class="text-end">
                            <?php if(!empty($p['total'])): ?><div class="fw-bold">₱<?php echo number_format($p['total'],2); ?></div><?php endif; ?>
                            <div class="small">Status: <span class="badge bg-secondary"><?php echo htmlspecialchars($p['status'] ?? ''); ?></span></div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div><strong>Items:</strong> <?php echo is_array($p['items']) ? count($p['items']) : 0; ?></div>
                        <div class="mt-2"><strong>Payment Method:</strong> <?php echo htmlspecialchars(strtoupper($p['payment_method'] ?? 'Unknown')); ?></div>
                        <div class="mt-2">
                            <strong>Status:</strong> 
                            <span class="badge <?php echo (!empty($p['buyer_notified']) ? 'bg-success' : 'bg-warning'); ?>">
                                <?php echo !empty($p['buyer_notified']) ? '✓ VERIFIED' : (htmlspecialchars($p['status'] ?? 'Pending')); ?>
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 text-end">
                        <a class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" href="#details_<?php echo $id; ?>">View Details</a>
                        <a class="btn btn-sm btn-primary ms-2" href="order_details.php?id=<?php echo urlencode($p['id'] ?? $p['order_number']); ?>">Open Details</a>
                    </div>

                    <div class="collapse mt-3" id="details_<?php echo $id; ?>">
                        <pre style="white-space:pre-wrap;background:#f8f9fa;padding:12px;border-radius:6px;border:1px solid #e9ecef;"><?php echo htmlspecialchars(json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="mt-4">
        <a href="homepage.php" class="btn btn-sm btn-outline-secondary">← Continue shopping</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if(!empty($first_verified)): ?>
<!-- The in-page alert shows automatically (no JS required) -->
<?php endif; ?>
</body>
</html>
