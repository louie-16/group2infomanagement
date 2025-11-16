<?php
/**
 * send_outbox.php
 * Reads data/email_outbox.json and attempts to deliver queued messages.
 * Usage (CLI or browser): `php send_outbox.php`
 *
 * The script supports a simulation mode (recommended initially) controlled
 * by `mail_config.php`. When `simulate` is true, messages are not actually
 * sent but marked as sent with a timestamp.
 */

$configFile = __DIR__ . '/mail_config.php';
if (!file_exists($configFile)) {
    echo "Missing mail_config.php. Create it and configure.\n";
    exit(1);
}
$config = require $configFile;

$outboxFile = __DIR__ . '/data/email_outbox.json';
if (!file_exists($outboxFile)) {
    echo "Outbox file not found: {$outboxFile}\n";
    exit(0);
}

$raw = file_get_contents($outboxFile);
$outbox = json_decode($raw, true);
if (!is_array($outbox)) {
    echo "Outbox file invalid JSON or empty.\n";
    exit(1);
}

$changed = false;
foreach ($outbox as &$entry) {
    $status = $entry['status'] ?? 'queued';
    if ($status !== 'queued') {
        continue; // only process queued items
    }

    $entry['attempts'] = isset($entry['attempts']) ? (int)$entry['attempts'] : 0;

    if (!empty($config['simulate'])) {
        $entry['status'] = 'sent';
        $entry['sent_at'] = date('c');
        $entry['delivered_via'] = 'simulated';
        $entry['attempts']++;
        $changed = true;
        echo "Simulated send to {$entry['to']} (order: " . ($entry['order_number'] ?? '-') . ")\n";
        continue;
    }

    // Build headers and send using PHP mail()
    $to = $entry['to'];
    $subject = $entry['subject'] ?? 'Notification';
    $body = $entry['body'] ?? '';

    $fromName = $config['from_name'] ?? 'No Reply';
    $fromEmail = $config['from_email'] ?? 'no-reply@example.com';
    $headers = [];
    $headers[] = 'From: ' . $fromName . ' <' . $fromEmail . '>';
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=UTF-8';

    $ok = @mail($to, $subject, $body, implode("\r\n", $headers));
    $entry['attempts']++;
    if ($ok) {
        $entry['status'] = 'sent';
        $entry['sent_at'] = date('c');
        $entry['delivered_via'] = 'php_mail';
        $changed = true;
        echo "Sent: {$to}\n";
    } else {
        $entry['last_error'] = 'mail() returned false';
        if ($entry['attempts'] >= ($config['max_attempts'] ?? 3)) {
            $entry['status'] = 'failed';
        }
        $changed = true;
        echo "Failed: {$to} (attempts: {$entry['attempts']})\n";
    }
}
unset($entry);

if ($changed) {
    file_put_contents($outboxFile, json_encode($outbox, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    echo "Outbox updated.\n";
} else {
    echo "No queued messages found.\n";
}

// If run in a browser, provide a small end marker
if (php_sapi_name() !== 'cli') {
    echo "<pre>Done</pre>";
}
