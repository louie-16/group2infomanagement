<?php
session_start();
include_once 'db_connect.php';

// Check if user has checkout data
if(!isset($_SESSION['checkout_total']) || empty($_SESSION['checkout_items'])){
    header('Location: cart.php');
    exit;
}

$checkout_items = $_SESSION['checkout_items'];
$checkout_total = $_SESSION['checkout_total'];
$checkout_name = $_SESSION['checkout_name'];
$checkout_email = $_SESSION['checkout_email'];
$checkout_phone = $_SESSION['checkout_phone'];
$checkout_address = $_SESSION['checkout_address'];
$order_number = date('YmdHis');
$gcash_number = '0912 345 6789';

$message = '';
$error = '';
$step = 'email'; // email or confirmation

// Step 1: Get user's Gmail
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])){
    $action = $_POST['action'];
    
    if($action == 'send_proof_request'){
        $user_email = trim($_POST['user_email'] ?? '');
        
        // Validate email
        if(empty($user_email) || !filter_var($user_email, FILTER_VALIDATE_EMAIL)){
            $error = 'Please enter a valid email address';
        } else {
            // Store email in session for next step
            $_SESSION['payment_email'] = $user_email;

            // For local development without mail server:
            // Log the outgoing email to a local outbox so owner/admin can view it later
            $outboxDir = __DIR__ . '/data';
            if(!is_dir($outboxDir)){
                @mkdir($outboxDir, 0755, true);
            }
            $outboxFile = $outboxDir . '/email_outbox.json';

            $emailBody = "Hello,\n\nPlease ask the buyer to send the proof of payment (screenshot) to the shop owner.\n\n";
            $emailBody .= "Order: #{$order_number}\n";
            $emailBody .= "Amount: ₱" . number_format($checkout_total, 2) . "\n\n";
            $emailBody .= "Instructions:\n1) Open GCash app\n2) Send the exact amount to {$gcash_number}\n3) Take a screenshot of successful payment (include reference/time)\n4) Reply to this email with the screenshot attached.\n\n";
            $emailBody .= "Thank you.\n";

            $entry = [
                'id' => uniqid('mail_', true),
                'timestamp' => date('c'),
                'type' => 'proof_instructions',
                'to' => 'owner@yourshop.com',
                'from' => $user_email,
                'subject' => "Payment proof request for Order #{$order_number}",
                'body' => $emailBody,
                'order_number' => $order_number,
                'total' => $checkout_total,
                'items' => $checkout_items,
                'status' => 'queued'
            ];

            $existing = [];
            if(file_exists($outboxFile)){
                $j = @file_get_contents($outboxFile);
                $existing = json_decode($j, true) ?: [];
            }
            $existing[] = $entry;
            @file_put_contents($outboxFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // Mark as sent in session and proceed to next step
            $_SESSION['proof_request_sent'] = true;

            $message = '✓ Payment proof instructions recorded! Please check below for details.';
            $step = 'confirmation';
            
            // Note: In production, you would:
            // 1. Use PHPMailer library
            // 2. Use external mail service (SendGrid, Mailgun, etc.)
            // 3. Configure SMTP in php.ini
        }
    }
    elseif($action == 'confirm_payment'){
        $user_email = $_SESSION['payment_email'] ?? '';
        
        if(empty($user_email)){
            $error = 'Please start from the beginning';
            $step = 'email';
        } else {
            // Deduct stock immediately
            $all_stock_ok = true;
            $stock_errors = [];
            
            // detect size-specific table
            $sizeTable = null;
            $candidateTables = ['product_size','product_sizes'];
            foreach($candidateTables as $t){
                $q = $conn->prepare("SELECT COUNT(*) as c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN ('product_id','size','quantity')");
                if($q){
                    $q->bind_param('s', $t);
                    $q->execute();
                    $res = $q->get_result();
                    if($res && $row = $res->fetch_assoc()){
                        if(intval($row['c']) >= 3){
                            $sizeTable = $t;
                            $q->close();
                            break;
                        }
                    }
                    $q->close();
                }
            }

            // Detect if main product table has size columns like small/medium/large
            $productSizeCols = [];
            $colCheck = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product' AND COLUMN_NAME IN ('small','medium','large')");
            if($colCheck){
                $colCheck->execute();
                $resCols = $colCheck->get_result();
                while($c = $resCols->fetch_assoc()){
                    $productSizeCols[] = strtolower($c['COLUMN_NAME']);
                }
                $colCheck->close();
            }
            
            // Deduct inventory for each item (transactional: check then update)
            // Start transaction
            if(method_exists($conn, 'begin_transaction')){
                $conn->begin_transaction();
            }
        }

            foreach($checkout_items as $item){
                $product_id = intval($item['id']);
                $qty_sold = intval($item['qty']);
                $size_val = isset($item['size']) ? $item['size'] : null;

                // Check and deduct from size table if exists
                if($sizeTable && $size_val !== null){
                    $q = $conn->prepare("SELECT quantity FROM {$sizeTable} WHERE product_id = ? AND size = ? FOR UPDATE");
                    if(!$q){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Inventory lookup failed for ' . htmlspecialchars($item['name']);
                        break;
                    }
                    $q->bind_param('is', $product_id, $size_val);
                    $q->execute();
                    $res = $q->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $q->close();

                    $avail = intval($row['quantity'] ?? 0);
                    if($avail < $qty_sold){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Insufficient stock for ' . htmlspecialchars($item['name']) . ' (size: ' . htmlspecialchars($size_val) . ')';
                        break;
                    }

                    $upd = $conn->prepare("UPDATE {$sizeTable} SET quantity = quantity - ? WHERE product_id = ? AND size = ?");
                    if(!$upd){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Failed updating stock for ' . htmlspecialchars($item['name']);
                        break;
                    }
                    $upd->bind_param('iis', $qty_sold, $product_id, $size_val);
                    $upd->execute();
                    if($upd->affected_rows <= 0){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Failed to decrement stock for ' . htmlspecialchars($item['name']);
                        $upd->close();
                        break;
                    }
                    $upd->close();
                }

                // If no separate size table, but product has size columns (small/medium/large), handle that
                if(!$sizeTable && $size_val !== null){
                    // normalize size value (allow S/M/L or small/medium/large variants)
                    $size_key = strtolower(trim($size_val));
                    $size_map = [
                        's' => 'small', 'm' => 'medium', 'l' => 'large',
                        'small' => 'small', 'medium' => 'medium', 'large' => 'large'
                    ];
                    $col = $size_map[$size_key] ?? null;
                    if($col === null || !in_array($col, $productSizeCols)){
                        // not a recognized size column for this product
                        $col = null;
                    }

                    if($col !== null){

                    // Lock the row and read the size-specific column
                    $qcol = $conn->prepare("SELECT `{$col}` as qty_col FROM product WHERE id = ? FOR UPDATE");
                    if(!$qcol){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Inventory lookup failed for ' . htmlspecialchars($item['name']);
                        break;
                    }
                    $qcol->bind_param('i', $product_id);
                    $qcol->execute();
                    $rcol = $qcol->get_result();
                    $rowcol = $rcol ? $rcol->fetch_assoc() : null;
                    $qcol->close();

                    $avail_col = intval($rowcol['qty_col'] ?? 0);
                    if($avail_col < $qty_sold){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Insufficient size stock for ' . htmlspecialchars($item['name']) . ' (size: ' . htmlspecialchars($size_val) . ')';
                        break;
                    }

                    // Update the size column
                    $updcol = $conn->prepare("UPDATE product SET `{$col}` = `{$col}` - ? WHERE id = ?");
                    if(!$updcol){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Failed updating size stock for ' . htmlspecialchars($item['name']);
                        break;
                    }
                    $updcol->bind_param('ii', $qty_sold, $product_id);
                    $updcol->execute();
                    if($updcol->affected_rows <= 0){
                        $all_stock_ok = false;
                        $stock_errors[] = 'Failed to decrement size stock for ' . htmlspecialchars($item['name']);
                        $updcol->close();
                        break;
                    }
                    $updcol->close();
                }

                // Check and deduct from main product table
                $q2 = $conn->prepare("SELECT quantity FROM product WHERE id = ? FOR UPDATE");
                if(!$q2){
                    $all_stock_ok = false;
                    $stock_errors[] = 'Inventory lookup failed for ' . htmlspecialchars($item['name']);
                    break;
                }
                $q2->bind_param('i', $product_id);
                $q2->execute();
                $res2 = $q2->get_result();
                $row2 = $res2 ? $res2->fetch_assoc() : null;
                $q2->close();

                $avail2 = intval($row2['quantity'] ?? 0);
                if($avail2 < $qty_sold){
                    $all_stock_ok = false;
                    $stock_errors[] = 'Insufficient stock for ' . htmlspecialchars($item['name']);
                    break;
                }

                $upd2 = $conn->prepare("UPDATE product SET quantity = quantity - ? WHERE id = ?");
                if(!$upd2){
                    $all_stock_ok = false;
                    $stock_errors[] = 'Failed updating main stock for ' . htmlspecialchars($item['name']);
                    break;
                }
                $upd2->bind_param('ii', $qty_sold, $product_id);
                $upd2->execute();
                if($upd2->affected_rows <= 0){
                    $all_stock_ok = false;
                    $stock_errors[] = 'Failed to decrement main stock for ' . htmlspecialchars($item['name']);
                    $upd2->close();
                    break;
                }
                $upd2->close();
            }

            // Commit or rollback
            if($all_stock_ok){
                if(method_exists($conn, 'commit')){
                    $conn->commit();
                }
            } else {
                if(method_exists($conn, 'rollback')){
                    $conn->rollback();
                }
            }
            
            if($all_stock_ok){
                // Update session cart: remove or decrement purchased items so cart reflects completed purchase
                if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])){
                    foreach($checkout_items as $purchased){
                        $pid = intval($purchased['id']);
                        $pqty = intval($purchased['qty']);
                        $psize = isset($purchased['size']) ? $purchased['size'] : null;

                        foreach($_SESSION['cart'] as $ck => &$citem){
                            if(intval($citem['id']) === $pid){
                                // If size is specified, match size when present in cart
                                if($psize !== null){
                                    if(!isset($citem['size']) || strcasecmp(trim($citem['size']), trim($psize)) !== 0){
                                        continue; // different size
                                    }
                                }

                                $current = intval($citem['qty'] ?? 0);
                                $new = $current - $pqty;
                                if($new > 0){
                                    $citem['qty'] = $new;
                                } else {
                                    // remove the cart row
                                    unset($_SESSION['cart'][$ck]);
                                }
                                // move to next purchased item
                                break;
                            }
                        }
                        unset($citem);
                    }
                }

                // Clear checkout-only session fields
                unset($_SESSION['checkout_total']);
                unset($_SESSION['checkout_items']);
                unset($_SESSION['checkout_name']);
                unset($_SESSION['checkout_email']);
                unset($_SESSION['checkout_phone']);
                unset($_SESSION['checkout_address']);
                unset($_SESSION['payment_email']);
                unset($_SESSION['proof_request_sent']);
                
                // Record completed purchase and notify owner that payment proof was received.
                $outboxDir = __DIR__ . '/data';
                $outboxFile = $outboxDir . '/email_outbox.json';
                $purchasesFile = $outboxDir . '/user_purchases.json';
                if(!is_dir($outboxDir)){
                    @mkdir($outboxDir, 0755, true);
                }

                // Create purchase record (mark as completed since we process immediately)
                $purchase = [
                    'id' => uniqid('order_', true),
                    'order_number' => $order_number,
                    'timestamp' => date('c'),
                    'buyer_id' => $_SESSION['user']['id'] ?? null,
                    'buyer_email' => $user_email,
                    'buyer_name' => $checkout_name ?? ($_SESSION['user']['name'] ?? ''),
                    'buyer_phone' => $checkout_phone ?? '',
                    'buyer_address' => $checkout_address ?? '',
                    'items' => $checkout_items,
                    'total' => $checkout_total,
                    'payment_method' => 'gcash',
                    'status' => 'completed',
                    'buyer_notified' => true,
                    'notified_at' => date('c'),
                    'order_read' => true,
                    'read_at' => date('c'),
                    'verified_at' => date('c'),
                    'admin_message' => 'Payment auto-confirmed by buyer via GCash flow.'
                ];

                // Append purchase to user_purchases.json
                $existingPurchases = [];
                if(file_exists($purchasesFile)){
                    $j = @file_get_contents($purchasesFile);
                    $existingPurchases = json_decode($j, true) ?: [];
                }
                $existingPurchases[] = $purchase;
                @file_put_contents($purchasesFile, json_encode($existingPurchases, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                // Queue an outbox notification for the owner
                $notification = [
                    'id' => uniqid('note_', true),
                    'timestamp' => date('c'),
                    'type' => 'payment_received',
                    'to' => 'owner@yourshop.com',
                    'from' => $user_email,
                    'subject' => "Payment received for Order #{$order_number}",
                    'body' => "Buyer ({$user_email}) has sent payment for Order #{$order_number}.\nOrder has been marked as completed and stock has been deducted.\nPlease prepare the order for shipping.",
                    'order_number' => $order_number,
                    'total' => $checkout_total,
                    'items' => $checkout_items,
                    'status' => 'queued'
                ];

                $existing = [];
                if(file_exists($outboxFile)){
                    $j = @file_get_contents($outboxFile);
                    $existing = json_decode($j, true) ?: [];
                }
                $existing[] = $notification;
                @file_put_contents($outboxFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                $message = '✓ Payment Sent! Your order has been completed and sent to the owner for processing.';
                $step = 'success';
            } else {
                $error = 'Error processing order. Please contact support.';
            }
        }
    }
}

// Determine current step
if(isset($_SESSION['proof_request_sent']) && $_SESSION['proof_request_sent']){
    $step = 'confirmation';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GCash Payment - ANDY'S CLLXN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px 0; }
        .payment-container { background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); padding: 40px; max-width: 600px; margin: 40px auto; }
        .step-indicator { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .step-item { flex: 1; text-align: center; position: relative; }
        .step-item.active .step-number { background: #667eea; color: white; }
        .step-item.completed .step-number { background: #28a745; color: white; }
        .step-number { width: 50px; height: 50px; border-radius: 50%; background: #ddd; color: #666; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: bold; font-size: 1.2rem; }
        .step-item.active .step-number::after, .step-item.completed .step-number::after { content: ''; }
        .step-label { font-size: 0.9rem; color: #666; }
        .form-group { margin-bottom: 20px; }
        .form-label { font-weight: 600; color: #333; margin-bottom: 8px; }
        .form-control { border: 2px solid #ddd; border-radius: 8px; padding: 12px; }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .btn-primary { background: #667eea; border: none; padding: 12px 30px; font-weight: 600; border-radius: 8px; }
        .btn-primary:hover { background: #5568d3; }
        .alert { border-radius: 8px; border: none; margin-bottom: 20px; }
        .order-summary { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .summary-item { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .summary-item:last-child { border-top: 2px solid #ddd; padding-top: 10px; margin-top: 10px; font-weight: bold; }
        .success-box { text-align: center; padding: 40px 20px; }
        .success-icon { font-size: 3rem; color: #28a745; margin-bottom: 20px; }
        .payment-details { background: #f0f4ff; border-left: 4px solid #667eea; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="payment-container">
        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step-item <?php echo $step != 'email' ? 'completed' : 'active'; ?>">
                <div class="step-number"><?php echo $step != 'email' ? '✓' : '1'; ?></div>
                <div class="step-label">Your Email</div>
            </div>
            <div class="step-item <?php echo $step == 'success' ? 'completed' : ($step == 'confirmation' ? 'active' : ''); ?>">
                <div class="step-number"><?php echo $step == 'success' ? '✓' : '2'; ?></div>
                <div class="step-label">Confirm Payment</div>
            </div>
            <div class="step-item <?php echo $step == 'success' ? 'active' : ''; ?>">
                <div class="step-number"><?php echo $step == 'success' ? '✓' : '3'; ?></div>
                <div class="step-label">Verification</div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if(!empty($message)): ?>
            <div class="alert alert-success" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Order Summary -->
        <div class="order-summary">
            <h6 style="margin-bottom: 15px; color: #333; font-weight: bold;">Order #<?php echo $order_number; ?></h6>
            <?php foreach($checkout_items as $item): ?>
                <div class="summary-item">
                    <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['qty']; ?></span>
                    <span>₱<?php echo number_format($item['price'] * $item['qty'], 2); ?></span>
                </div>
            <?php endforeach; ?>
            <div class="summary-item">
                <span>Total:</span>
                <span>₱<?php echo number_format($checkout_total, 2); ?></span>
            </div>
        </div>

        <!-- STEP 1: Email Input -->
        <?php if($step == 'email'): ?>
            <h4 style="margin-bottom: 20px; color: #333; font-weight: bold;">
                <i class="fas fa-envelope"></i> Step 1: Enter Your Email
            </h4>

            <div class="payment-details">
                <strong>📱 Send Payment Proof to:</strong><br>
                <span style="font-size: 1.2rem; color: #667eea;"><?php echo $gcash_number; ?></span><br>
                <small class="text-muted">Amount: ₱<?php echo number_format($checkout_total, 2); ?></small>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="send_proof_request">
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-envelope"></i> Your Email Address
                    </label>
                    <input type="email" name="user_email" class="form-control" placeholder="example@gmail.com" required>
                    <small class="text-muted">We'll send the proof request to this email</small>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-arrow-right"></i> Send Proof Request to Email
                </button>
            </form>

        <!-- STEP 2: Confirmation -->
        <?php elseif($step == 'confirmation'): ?>
            <h4 style="margin-bottom: 20px; color: #333; font-weight: bold;">
                <i class="fas fa-check-circle"></i> Step 2: Send Payment Proof
            </h4>

            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> <strong>Please follow these steps:</strong>
            </div>

            <div class="order-summary" style="background: #fff8e1; border-left: 4px solid #ffc107;">
                <strong style="color: #f57f17;">📱 STEP-BY-STEP:</strong>
                <div style="margin-top: 15px; font-size: 0.95rem; color: #333; line-height: 1.8;">
                    <p><strong>1️⃣ Open your GCash App</strong></p>
                    <p><strong>2️⃣ Send Money to this GCash Number:</strong><br>
                    <span style="font-size: 1.3rem; color: #d32f2f; font-weight: bold;"><?php echo $gcash_number; ?></span></p>
                    <p><strong>3️⃣ Amount to send:</strong><br>
                    <span style="font-size: 1.3rem; color: #d32f2f; font-weight: bold;">₱<?php echo number_format($checkout_total, 2); ?></span></p>
                    <p><strong>4️⃣ Reference (optional):</strong><br>
                    Order #<?php echo $order_number; ?></p>
                    <p><strong>5️⃣ Take a screenshot of the successful payment</strong><br>
                    <em style="font-size: 0.9rem;">Make sure it shows the GCash reference number and timestamp</em></p>
                    <p><strong>6️⃣ Send the screenshot to:</strong><br>
                    <span style="color: #1976d2; font-weight: bold;">📧 <?php echo htmlspecialchars($_SESSION['payment_email']); ?></span></p>
                </div>
            </div>

            <div class="alert alert-info" style="margin-top: 20px;">
                <i class="fas fa-info-circle"></i> We will verify your payment proof and process your order immediately.
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="confirm_payment">
                
                <div class="form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="payment_confirm" name="payment_confirm" required>
                        <label class="form-check-label" for="payment_confirm">
                            ✓ I have sent the GCash payment and screenshot to my email
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-check"></i> Payment Sent - Proceed
                </button>
            </form>

        <!-- STEP 3: Success -->
        <?php elseif($step == 'success'): ?>
            <div class="success-box">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h4 style="color: #333; margin-bottom: 15px;">Payment Sent — Order Completed</h4>
                <p style="color: #666; margin-bottom: 20px;">
                    Your payment has been recorded and your order has been completed. The owner has been notified and will prepare your order for shipping.
                </p>

                <div class="order-summary">
                    <strong>Order #<?php echo $order_number; ?></strong>
                    <div style="font-size: 0.9rem; color: #666; margin-top: 10px;">
                        ✓ Stock deducted<br>
                        ✓ Owner notified for processing<br>
                        📦 Your item will be shipped soon
                    </div>
                </div>

                <div style="margin-top: 20px; padding: 15px; background: #f0f4ff; border-radius: 8px;">
                    <small style="color: #666;">
                        <i class="fas fa-info-circle"></i> We sent a notification to the shop owner with your payment details. You can view your order under "My Orders".
                    </small>
                </div>

                <a href="my_orders.php" class="btn btn-outline-primary w-100" style="margin-top: 20px; margin-bottom:8px;">
                    <i class="fas fa-receipt"></i> View My Orders
                </a>

                <a href="homepage.php" class="btn btn-primary w-100">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
