<?php
/**
 * E-Wallet Payment Gateway Webhook Handler
 * Handles notifications from OVO, DANA, ShopeePay, LinkAja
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
    
    // Get payment type from URL
    $path_parts = explode('/', trim($_SERVER['REQUEST_URI'], '/'));
    $payment_type = $path_parts[1] ?? 'unknown'; // ovo, dana, shopeepay, linkaja
    
    // Log webhook data
    log_webhook($payment_type, $webhook_data);
    
    // Verify webhook signature
    $is_valid = verify_ewallet_signature($payment_type, $webhook_data);
    
    if (!$is_valid) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }
    
    // Extract transaction details
    $transaction_id = $webhook_data['order_id'] ?? $webhook_data['transaction_id'] ?? null;
    $status = $webhook_data['status'] ?? $webhook_data['transaction_status'] ?? null;
    
    if (!$transaction_id || !$status) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    
    // Process webhook based on payment type
    $processed = process_ewallet_webhook($payment_type, $transaction_id, $status, $webhook_data);
    
    if ($processed) {
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'Webhook processed']);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to process webhook']);
    }
    
} catch (Exception $e) {
    error_log('E-Wallet Webhook Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}

function verify_ewallet_signature($payment_type, $data) {
    // Implement signature verification based on payment type
    switch ($payment_type) {
        case 'ovo':
            // OVO signature verification
            return true;
        case 'dana':
            // DANA signature verification
            return true;
        case 'shopeepay':
            // ShopeePay signature verification
            return true;
        case 'linkaja':
            // LinkAja signature verification
            return true;
        default:
            return false;
    }
}

function process_ewallet_webhook($payment_type, $transaction_id, $status, $webhook_data) {
    // Map webhook status to internal status
    $status_mapping = [
        'SUCCESS' => 'paid',
        'COMPLETED' => 'paid',
        'PAID' => 'paid',
        'PENDING' => 'pending',
        'PROCESSING' => 'pending',
        'FAILED' => 'failed',
        'CANCELLED' => 'cancelled',
        'EXPIRED' => 'expired',
        'REJECTED' => 'failed'
    ];
    
    $internal_status = $status_mapping[strtoupper($status)] ?? 'pending';
    
    // Update payment status in database
    update_payment_status($transaction_id, $internal_status, $payment_type, $webhook_data);
    
    // If payment is successful, update sale status
    if ($internal_status === 'paid') {
        update_sale_payment_status($transaction_id, $webhook_data);
    }
    
    return true;
}

function update_payment_status($transaction_id, $status, $payment_type, $webhook_data) {
    // Implementation to update payment status in database
    // This would connect to your database and update the payments table
    return true;
}

function update_sale_payment_status($transaction_id, $webhook_data) {
    // Update related sale record to mark as fully paid
    // This would update the sales table and potentially trigger receipt printing
    return true;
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
?>