<?php
// Simple admin viewer for the local email outbox
// WARNING: No authentication is implemented. Protect this in production.

$outboxFile = __DIR__ . '/data/email_outbox.json';
$entries = [];
if(file_exists($outboxFile)){
    $j = @file_get_contents($outboxFile);
    $entries = json_decode($j, true) ?: [];
}

// Handle mark-reviewed action
if(isset($_GET['mark']) && $_GET['mark']){
    $id = $_GET['mark'];
    foreach($entries as &$e){
        if(isset($e['id']) && $e['id'] === $id){
            $e['status'] = 'reviewed';
            $e['reviewed_at'] = date('c');
            break;
        }
    }
    @file_put_contents($outboxFile, json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header('Location: admin_email_outbox.php');
    exit;
}

// Handle clear
// Handle clear (support POST for safer action)
if(($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_outbox'])) || (isset($_GET['clear']) && $_GET['clear'] == '1')){
    @file_put_contents($outboxFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header('Location: admin_email_outbox.php');
    exit;
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Email Outbox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <a href="index.php" class="btn btn-sm btn-outline-secondary">← Return</a>
                <span class="ms-2 h5 m-0 align-middle">Email Outbox</span>
            </div>
            <div>
                <form method="POST" style="display:inline-block;" onsubmit="return confirm('Clear the entire outbox? This cannot be undone.');">
                    <input type="hidden" name="clear_outbox" value="1">
                    <button type="submit" class="btn btn-sm btn-danger">Clear Outbox</button>
                </form>
                <a href="data/email_outbox.json" class="btn btn-sm btn-secondary" target="_blank">Download JSON</a>
            </div>
        </div>

        <?php if(empty($entries)): ?>
            <div class="alert alert-info">Outbox is empty.</div>
        <?php else: ?>
            <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Type</th>
                        <th>To</th>
                        <th>From</th>
                        <th>Subject</th>
                        <th>Order</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach(array_reverse($entries) as $e): ?>
                    <tr>
                        <td style="white-space:nowrap"><?php echo htmlspecialchars($e['timestamp'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($e['type'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($e['to'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($e['from'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($e['subject'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($e['order_number'] ?? ''); ?></td>
                        <td><?php echo isset($e['total']) ? '₱'.number_format($e['total'],2) : ''; ?></td>
                        <td><?php echo htmlspecialchars($e['status'] ?? ''); ?></td>
                        <td style="white-space:nowrap">
                            <a class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" href="#body_<?php echo htmlspecialchars($e['id']); ?>" role="button">View</a>
                            <?php if(($e['status'] ?? '') !== 'reviewed'): ?>
                                <a class="btn btn-sm btn-success" href="admin_email_outbox.php?mark=<?php echo urlencode($e['id']); ?>">Mark Reviewed</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr class="collapse-row">
                        <td colspan="9" style="padding:0; border-top: none;">
                            <div class="collapse" id="body_<?php echo htmlspecialchars($e['id']); ?>">
                                <div class="card card-body">
                                    <pre style="white-space:pre-wrap;"><?php echo htmlspecialchars($e['body'] ?? ''); ?></pre>
                                    <?php if(!empty($e['items'])): ?>
                                        <strong>Items:</strong>
                                        <ul>
                                            <?php foreach($e['items'] as $it): ?>
                                                <li><?php echo htmlspecialchars($it['name'] ?? ''); ?> x<?php echo intval($it['qty'] ?? 0); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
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
</body>
</html>
