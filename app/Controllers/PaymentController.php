<?php
/**
 * Payment Controller
 * Handles payment processing for Indonesian payment gateways
 */

namespace App\Controllers;

class PaymentController extends BaseController
{
    public function createQris()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id']);
            
            // Get settings
            $midtransKey = $this->getSetting('midtrans_server_key');
            $xenditKey = $this->getSetting('xendit_secret_key');
            
            // Generate transaction ID
            $transactionId = 'QRIS_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            // Prepare payment data
            $paymentData = [
                'transaction_id' => $transactionId,
                'amount' => $data['amount'],
                'sale_id' => $data['sale_id'],
                'customer_details' => $data['customer_details'] ?? [],
                'item_details' => $data['item_details'] ?? []
            ];
            
            // Try Midtrans first, then Xendit as fallback
            $response = null;
            
            if ($midtransKey) {
                $response = $this->createMidtransQris($paymentData);
            } elseif ($xenditKey) {
                $response = $this->createXenditQris($paymentData);
            }
            
            if (!$response) {
                $this->sendError('Payment gateway not configured');
            }
            
            // Save payment record
            $this->savePaymentRecord($data['sale_id'], 'qris', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to create QRIS payment: ' . $e->getMessage());
        }
    }
    
    public function createOvo()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id', 'phone']);
            
            $transactionId = 'OVO_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            // OVO specific validation
            if (!$this->validateOvoPhone($data['phone'])) {
                $this->sendError('Invalid OVO phone number format');
            }
            
            $paymentData = [
                'transaction_id' => $transactionId,
                'amount' => $data['amount'],
                'sale_id' => $data['sale_id'],
                'phone' => $data['phone'],
                'customer_details' => $data['customer_details'] ?? []
            ];
            
            $response = $this->createMidtransOvo($paymentData);
            
            if (!$response) {
                $this->sendError('OVO payment gateway not configured');
            }
            
            $this->savePaymentRecord($data['sale_id'], 'ovo', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to create OVO payment: ' . $e->getMessage());
        }
    }
    
    public function generateOvoDeepLink()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['transaction_id']);
            
            // Generate OVO deep link
            $deepLink = 'ovo://app/link?transaction_id=' . urlencode($data['transaction_id']);
            
            return [
                'deep_link' => $deepLink,
                'qr_code' => $this->generateQrCode($deepLink)
            ];
            
        } catch (\Exception $e) {
            $this->sendError('Failed to generate OVO deep link: ' . $e->getMessage());
        }
    }
    
    public function createDana()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id']);
            
            $transactionId = 'DANA_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            $paymentData = [
                'transaction_id' => $transactionId,
                'amount' => $data['amount'],
                'sale_id' => $data['sale_id'],
                'callback_url' => $data['callback_url'] ?? null
            ];
            
            $response = $this->createMidtransDana($paymentData);
            
            if (!$response) {
                $this->sendError('DANA payment gateway not configured');
            }
            
            $this->savePaymentRecord($data['sale_id'], 'dana', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to create DANA payment: ' . $e->getMessage());
        }
    }
    
    public function createShopeePay()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id']);
            
            $transactionId = 'SPAY_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            $paymentData = [
                'transaction_id' => $transactionId,
                'amount' => $data['amount'],
                'sale_id' => $data['sale_id']
            ];
            
            $response = $this->createMidtransShopeePay($paymentData);
            
            if (!$response) {
                $this->sendError('ShopeePay payment gateway not configured');
            }
            
            $this->savePaymentRecord($data['sale_id'], 'shopeepay', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to create ShopeePay payment: ' . $e->getMessage());
        }
    }
    
    public function createLinkAja()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id']);
            
            $transactionId = 'LAJA_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            $paymentData = [
                'transaction_id' => $transactionId,
                'amount' => $data['amount'],
                'sale_id' => $data['sale_id']
            ];
            
            $response = $this->createMidtransLinkAja($paymentData);
            
            if (!$response) {
                $this->sendError('LinkAja payment gateway not configured');
            }
            
            $this->savePaymentRecord($data['sale_id'], 'linkaja', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to create LinkAja payment: ' . $e->getMessage());
        }
    }
    
    public function createVA()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id', 'bank_code']);
            
            $transactionId = 'VA_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            $paymentData = [
                'transaction_id' => $transactionId,
                'amount' => $data['amount'],
                'sale_id' => $data['sale_id'],
                'bank_code' => $data['bank_code'],
                'customer_name' => $data['customer_name'] ?? 'Customer',
                'customer_email' => $data['customer_email'] ?? null
            ];
            
            $response = $this->createMidtransVA($paymentData);
            
            if (!$response) {
                $response = $this->createXenditVA($paymentData);
            }
            
            if (!$response) {
                $this->sendError('VA payment gateway not configured');
            }
            
            $this->savePaymentRecord($data['sale_id'], 'va', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to create VA payment: ' . $e->getMessage());
        }
    }
    
    public function processCash()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['amount', 'sale_id']);
            
            $transactionId = 'CASH_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
            
            $response = [
                'transaction_id' => $transactionId,
                'status' => 'paid',
                'payment_method' => 'cash',
                'amount' => $data['amount'],
                'change_amount' => $data['change_amount'] ?? 0
            ];
            
            $this->savePaymentRecord($data['sale_id'], 'cash', $data['amount'], $transactionId, $response);
            
            return $response;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to process cash payment: ' . $e->getMessage());
        }
    }
    
    public function calculateChange()
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['total_amount', 'paid_amount']);
            
            $totalAmount = (float)$data['total_amount'];
            $paidAmount = (float)$data['paid_amount'];
            
            if ($paidAmount < $totalAmount) {
                $this->sendError('Paid amount is insufficient');
            }
            
            $changeAmount = $paidAmount - $totalAmount;
            
            // Calculate optimal change breakdown (Indonesian denominations)
            $denominations = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500, 200, 100];
            $breakdown = [];
            $remaining = $changeAmount;
            
            foreach ($denominations as $denom) {
                $count = floor($remaining / $denom);
                if ($count > 0) {
                    $breakdown[] = [
                        'denomination' => $denom,
                        'count' => (int)$count,
                        'total' => $denom * $count
                    ];
                    $remaining -= $denom * $count;
                }
            }
            
            return [
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'breakdown' => $breakdown,
                'formatted' => 'Rp ' . number_format($changeAmount, 0, ',', '.')
            ];
            
        } catch (\Exception $e) {
            $this->sendError('Failed to calculate change: ' . $e->getMessage());
        }
    }
    
    private function createMidtransQris($data)
    {
        // Implementation for Midtrans QRIS payment
        return [
            'transaction_id' => $data['transaction_id'],
            'qr_string' => '00020101021226670021COM.MIDTRANS.QRIS...',
            'expiry_time' => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'status' => 'pending'
        ];
    }
    
    private function createXenditQris($data)
    {
        // Implementation for Xendit QRIS payment
        return [
            'transaction_id' => $data['transaction_id'],
            'qr_string' => '00020101021226670021ID.XENDIT.WWW...',
            'expiry_time' => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'status' => 'pending'
        ];
    }
    
    private function createMidtransOvo($data)
    {
        return [
            'transaction_id' => $data['transaction_id'],
            'deeplink_url' => 'https://example.com/ovo/pay/' . $data['transaction_id'],
            'status' => 'pending'
        ];
    }
    
    private function createMidtransDana($data)
    {
        return [
            'transaction_id' => $data['transaction_id'],
            'redirect_url' => 'https://example.com/dana/pay/' . $data['transaction_id'],
            'status' => 'pending'
        ];
    }
    
    private function createMidtransShopeePay($data)
    {
        return [
            'transaction_id' => $data['transaction_id'],
            'redirect_url' => 'https://example.com/shopeepay/pay/' . $data['transaction_id'],
            'status' => 'pending'
        ];
    }
    
    private function createMidtransLinkAja($data)
    {
        return [
            'transaction_id' => $data['transaction_id'],
            'redirect_url' => 'https://example.com/linkaja/pay/' . $data['transaction_id'],
            'status' => 'pending'
        ];
    }
    
    private function createMidtransVA($data)
    {
        $bankCodes = [
            'bca' => 'bca_va',
            'mandiri' => 'echannel',
            'bri' => 'bri_va',
            'bni' => 'bni_va',
            'cimb' => 'cimb_va'
        ];
        
        $bankName = strtoupper($data['bank_code']);
        $vaNumber = $bankCodes[$data['bank_code']] . date('Ymd') . mt_rand(100000, 999999);
        
        return [
            'transaction_id' => $data['transaction_id'],
            'va_number' => $vaNumber,
            'bank_name' => $bankName,
            'customer_name' => $data['customer_name'],
            'expiry_time' => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'status' => 'pending'
        ];
    }
    
    private function createXenditVA($data)
    {
        $bankName = strtoupper($data['bank_code']);
        $vaNumber = date('Ymd') . mt_rand(100000, 999999);
        
        return [
            'transaction_id' => $data['transaction_id'],
            'va_number' => $vaNumber,
            'bank_name' => $bankName,
            'customer_name' => $data['customer_name'],
            'expiry_time' => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'status' => 'pending'
        ];
    }
    
    private function validateOvoPhone($phone)
    {
        // Remove non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // OVO phone should start with 08 and be 10-13 digits
        return preg_match('/^08\d{8,11}$/', $phone);
    }
    
    private function generateQrCode($data)
    {
        // Generate QR code image (implementation depends on QR code library)
        return base64_encode('QR Code Data');
    }
    
    private function getSetting($key)
    {
        $sql = "SELECT value FROM settings WHERE `key` = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['value'] : null;
    }
    
    private function savePaymentRecord($saleId, $paymentMethod, $amount, $transactionId, $response)
    {
        $sql = "
            INSERT INTO payments (
                sale_id, payment_method, amount, reference_number,
                gateway_provider, gateway_transaction_id, gateway_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $saleId,
            $paymentMethod,
            $amount,
            $transactionId,
            $response['gateway_provider'] ?? null,
            $transactionId,
            $response['status'] ?? 'pending'
        ]);
    }
}
?>