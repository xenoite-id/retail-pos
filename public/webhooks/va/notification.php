<?php
/**
 * Virtual Account Payment Gateway Webhook Handler
 * Handles notifications from bank transfer providers (BCA, Mandiri, BRI, etc.)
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
    log_webhook('va', $webhook_data);
    
    // Verify webhook signature
    $is_valid = verify_va_signature($webhook_data);
    
    if (!$is_valid) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }
    
    // Extract transaction details
    $external_id = $webhook_data['external_id'] ?? null;
    $status = $webhook_data['status'] ?? null;
    $bank_code = $webhook_data['bank_code'] ?? null;
    $amount = $webhook_data['amount'] ?? null;
    
    if (!$external_id || !$status) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    
    // Process webhook
    $processed = process_va_webhook($external_id, $status, $bank_code, $amount, $webhook_data);
    
    if ($processed) {
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => 'VA webhook processed']);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to process VA webhook']);
    }
    
} catch (Exception $e) {
    error_log('VA Webhook Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}

function verify_va_signature($data) {
    // Implement signature verification for virtual account providers
    // For Xendit: check X-CALLBACK-TOKEN header
    // For Midtrans: verify with server key
    
    $callback_token = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';
    $expected_token = 'your_expected_token'; // Get from config
    
    return hash_equals($expected_token, $callback_token);
}

function process_va_webhook($external_id, $status, $bank_code, $amount, $webhook_data) {
    // Map webhook status to internal status
    $status_mapping = [
        'COMPLETED' => 'paid',
        'SUCCESS' => 'paid',
        'PAID' => 'paid',
        'PENDING' => 'pending',
        'FAILED' => 'failed',
        'CANCELLED' => 'cancelled',
        'EXPIRED' => 'expired'
    ];
    
    $internal_status = $status_mapping[strtoupper($status)] ?? 'pending';
    
    // Find the payment record by external_id
    $payment_info = find_payment_by_external_id($external_id);
    
    if (!$payment_info) {
        error_log("Payment not found for external_id: $external_id");
        return false;
    }
    
    // Verify amount matches (prevent partial payments)
    if ($amount && $amount != $payment_info['amount']) {
        error_log("Amount mismatch for external_id: $external_id. Expected: {$payment_info['amount']}, Received: $amount");
        return false;
    }
    
    // Update payment status
    update_va_payment_status($payment_info['payment_id'], $internal_status, $bank_code, $webhook_data);
    
    // If payment is successful, update sale status
    if ($internal_status === 'paid') {
        update_sale_payment_status($payment_info['sale_id'], $webhook_data);
    }
    
    return true;
}

function find_payment_by_external_id($external_id) {
    // Query database to find payment record
    // SELECT id, sale_id, amount FROM payments WHERE reference_number = ? AND payment_method = 'va'
    return [
        'payment_id' => '123',
        'sale_id' => '456',
        'amount' => '150000'
    ]; // Placeholder
}

function update_va_payment_status($payment_id, $status, $bank_code, $webhook_data) {
    // Update payment record in database
    // UPDATE payments SET payment_status = ?, gateway_status = ?, updated_at = NOW() WHERE id = ?
    return true;
}

function update_sale_payment_status($sale_id, $webhook_data) {
    // Update sale record if all payments are complete
    // This would check if the sale is fully paid and update status accordingly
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