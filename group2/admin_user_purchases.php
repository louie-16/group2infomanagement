<?php
// Admin viewer for user purchases stored in data/user_purchases.json
// WARNING: No authentication - protect in production

$file = __DIR__ . '/data/user_purchases.json';
$purchases = [];
if(file_exists($file)){
    $j = @file_get_contents($file);
    $purchases = json_decode($j, true) ?: [];
}

// Actions: mark verified, restore stock, delete, clear
if(isset($_GET['mark']) && $_GET['mark']){
    $id = $_GET['mark'];
    // optional admin note passed via ?note=...
    $admin_note = isset($_GET['note']) ? trim($_GET['note']) : '';
    foreach($purchases as &$p){
        if(isset($p['id']) && $p['id'] === $id){
            $p['status'] = 'verified';
            $p['verified_at'] = date('c');
            // mark that buyer has been notified so front-end can show message
            $p['buyer_notified'] = true;
            $p['notified_at'] = date('c');
            if($admin_note !== ''){ $p['admin_message'] = $admin_note; }

            // Enqueue an email notification to the local outbox (admin_email_outbox.php)
            $buyer_email = $p['buyer_email'] ?? ($p['buyer_name'] ?? '');
            $order_number = $p['order_number'] ?? $p['id'] ?? '';
            $total = isset($p['total']) ? number_format($p['total'],2) : '';
            $outboxFile = __DIR__ . '/data/email_outbox.json';
            $outEntries = [];
            if(file_exists($outboxFile)){
                $tj = @file_get_contents($outboxFile);
                $outEntries = json_decode($tj, true) ?: [];
            }
            $body = "Hello " . ($p['buyer_name'] ?? '') . "\n\nYour order #{$order_number} (Total: ₱{$total}) has been verified by the owner and is being processed.";
            if($admin_note !== ''){ $body .= "\n\nMessage from owner: " . $admin_note; }
            $body .= "\n\nThank you for shopping with ANDY'S CLLXN!";

            $mail = [
                'id' => uniqid('mail_', true),
                'timestamp' => date('c'),
                'type' => 'order_verified',
                'to' => $buyer_email,
                'from' => 'no-reply@andyscllxn.local',
                'subject' => "Your order #{$order_number} is verified",
                'body' => $body,
                'order_number' => $order_number,
                'total' => isset($p['total']) ? floatval($p['total']) : null,
                'items' => $p['items'] ?? [],
                'status' => 'queued'
            ];
            $outEntries[] = $mail;
            @file_put_contents($outboxFile, json_encode($outEntries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            break;
        }
    }
    @file_put_contents($file, json_encode($purchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    // include note in redirect for admin feedback (if present)
    $redir = 'admin_user_purchases.php?marked=' . urlencode($id) . '&success=1';
    if($admin_note !== ''){ $redir .= '&note=' . urlencode($admin_note); }
    header('Location: ' . $redir); exit;
}

if(isset($_GET['del']) && $_GET['del']){
    $id = $_GET['del'];
    $new = [];
    foreach($purchases as $p){ if(!isset($p['id']) || $p['id'] !== $id) $new[] = $p; }
    @file_put_contents($file, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header('Location: admin_user_purchases.php'); exit;
}

if(isset($_GET['clear']) && $_GET['clear']=='1'){
    @file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
    header('Location: admin_user_purchases.php'); exit;
}

// Restore stock for an order (reverse quantities)
if(isset($_GET['restore']) && $_GET['restore']){
    $id = $_GET['restore'];
    include_once 'db_connect.php';
    foreach($purchases as &$p){
        if(isset($p['id']) && $p['id'] === $id){
            if(!empty($p['items']) && is_array($p['items'])){
                // detect size table
                $sizeTable = null;
                $candidateTables = ['product_size','product_sizes'];
                foreach($candidateTables as $t){
                    $q = $conn->prepare("SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN ('product_id','size','quantity')");
                    if($q){ $q->bind_param('s',$t); $q->execute(); $res=$q->get_result(); if($res && $r=$res->fetch_assoc()){ if(intval($r['c'])>=3){ $sizeTable=$t; $q->close(); break; } } $q->close(); }
                }

                foreach($p['items'] as $it){
                    $pid = intval($it['id'] ?? 0);
                    $qty = intval($it['qty'] ?? 0);
                    $size_val = $it['size'] ?? null;
                    if($sizeTable && $size_val !== null){
                        $upd = $conn->prepare("UPDATE {$sizeTable} SET quantity = quantity + ? WHERE product_id = ? AND size = ?");
                        if($upd){ $upd->bind_param('iis',$qty,$pid,$size_val); $upd->execute(); $upd->close(); }
                    } elseif($size_val !== null){
                        // try small/medium/large columns
                        $first = strtolower(substr(trim($size_val),0,1));
                        $map = ['s'=>'small','m'=>'medium','l'=>'large'];
                        if(isset($map[$first])){
                            $col = $map[$first];
                            $upd2 = $conn->prepare("UPDATE product SET `{$col}` = `{$col}` + ? WHERE id = ?");
                            if($upd2){ $upd2->bind_param('ii',$qty,$pid); $upd2->execute(); $upd2->close(); }
                        }
                    }
                    // always restore main quantity
                    $updMain = $conn->prepare("UPDATE product SET quantity = quantity + ? WHERE id = ?");
                    if($updMain){ $updMain->bind_param('ii',$qty,$pid); $updMain->execute(); $updMain->close(); }
                }
            }
            $p['status'] = 'restored';
            $p['restored_at'] = date('c');
            break;
        }
    }
    @file_put_contents($file, json_encode($purchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header('Location: admin_user_purchases.php'); exit;
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - User Purchases</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <a href="index.php" class="btn btn-sm btn-outline-secondary">← Return</a>
                <span class="ms-2 h5 m-0 align-middle">User Purchases</span>
            </div>
            <div>
                <a href="admin_user_purchases.php?clear=1" class="btn btn-sm btn-danger">Clear All</a>
                <a href="data/user_purchases.json" class="btn btn-sm btn-secondary" target="_blank">Download JSON</a>
            </div>
        </div>

        <?php if(isset($_GET['marked']) && $_GET['marked'] && isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 5px solid #28a745;">
                <h5 class="alert-heading"><i class="fas fa-check-circle"></i> Success!</h5>
                <p class="mb-0">Order <strong><?php echo htmlspecialchars($_GET['marked']); ?></strong> has been marked as <strong style="color:#28a745;">verified</strong>.</p>
                <small>The buyer will receive a notification on their next visit to "My Orders".</small>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(empty($purchases)): ?>
            <div class="alert alert-info">No purchases recorded yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Order#</th>
                            <th>Buyer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach(array_reverse($purchases) as $p): ?>
                        <tr>
                            <td style="white-space:nowrap"><?php echo htmlspecialchars($p['timestamp'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['order_number'] ?? $p['id'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($p['buyer_email'] ?? ($p['buyer_name'] ?? '')); ?></td>
                            <td><?php echo is_array($p['items']) ? count($p['items']) : 0; ?></td>
                            <td><?php echo isset($p['total']) ? '₱'.number_format($p['total'],2) : ''; ?></td>
                            <td><?php echo htmlspecialchars($p['status'] ?? ''); ?></td>
                            <td style="white-space:nowrap">
                                <a class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" href="#p_<?php echo htmlspecialchars($p['id']); ?>">View</a>
                                <?php if(($p['status'] ?? '') !== 'verified'): ?><a class="btn btn-sm btn-success" href="#" onclick="markVerified('<?php echo htmlspecialchars($p['id']); ?>'); return false;">Mark Verified</a><?php endif; ?>
                                <?php if(($p['status'] ?? '') !== 'restored'): ?><a class="btn btn-sm btn-warning" href="admin_user_purchases.php?restore=<?php echo urlencode($p['id']); ?>" onclick="return confirm('Restore stock for this order?')">Restore Stock</a><?php endif; ?>
                                <a class="btn btn-sm btn-danger" href="admin_user_purchases.php?del=<?php echo urlencode($p['id']); ?>" onclick="return confirm('Delete this purchase?')">Delete</a>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="7" style="padding:0; border-top:none;">
                                <div class="collapse" id="p_<?php echo htmlspecialchars($p['id']); ?>">
                                    <div class="card card-body">
                                        <strong>Details:</strong>
                                        <pre style="white-space:pre-wrap;"><?php echo htmlspecialchars(json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function markVerified(id){
            var msg = prompt('Optional message to buyer (leave empty for none):', '');
            if(msg === null){
                // cancelled
                return;
            }
            var url = 'admin_user_purchases.php?mark=' + encodeURIComponent(id);
            if(msg !== ''){
                url += '&note=' + encodeURIComponent(msg);
            }
            window.location.href = url;
        }
    </script>
</body>
</html>
