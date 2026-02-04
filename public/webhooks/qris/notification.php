<?php
/**
 * QRIS Payment Gateway Webhook Handler
 * Handles notifications from QRIS providers (Midtrans, Xendit)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $input = file_get_contents('php://input');
    $webhook_data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    
    // Log webhook data
    log_webhook('qris', $webhook_data);
    
    // Verify webhook signature (implementation depends on provider)
    $is_valid = verify_webhook_signature($webhook_data);
    
    if (!$is_valid) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }
    
    // Process webhook
    $transaction_id = $webhook_data['transaction_id'] ?? null;
    $status = $webhook_data['transaction_status'] ?? null;
    $payment_type = $webhook_data['payment_type'] ?? 'qris';
    
    if (!$transaction_id || !$status) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    
    // Update payment status in database
    update_payment_status($transaction_id, $status, $payment_type, $webhook_data);
    
    // Respond with success
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Webhook processed']);
    
} catch (Exception $e) {
    error_log('QRIS Webhook Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}

function verify_webhook_signature($data) {
    // Implement signature verification based on provider
    // For Midtrans: check SHA512 with server key
    // For Xendit: check authentication token
    return true; // Simplified for now
}

function log_webhook($provider, $data) {
    $log_dir = __DIR__ . '/../../storage/logs/webhooks/';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . $provider . '_' . date('Y-m-d') . '.log';
    $log_entry = date('Y-m-d H:i:s') . ' - ' . json_encode($data) . "\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

function update_payment_status($transaction_id, $status, $payment_type, $webhook_data) {
    // Implementation to update payment status in database
    // This would connect to your database and update the payments table
    
    // Map webhook status to internal status
    $status_mapping = [
        'capture' => 'paid',
        'settlement' => 'paid',
        'pending' => 'pending',
        'deny' => 'failed',
        'cancel' => 'cancelled',
        'expire' => 'expired'
    ];
    
    $internal_status = $status_mapping[$status] ?? 'pending';
    
    // Update database (implementation depends on your DB layer)
    // Example: UPDATE payments SET status = ?, gateway_status = ? WHERE gateway_transaction_id = ?
    
    return true;
}
?>