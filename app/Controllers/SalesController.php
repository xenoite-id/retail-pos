<?php
/**
 * Sales Controller
 * Handles sales transactions and POS operations
 */

namespace App\Controllers;

class SalesController extends BaseController
{
    public function store()
    {
        try {
            $data = $this->getJsonInput();
            
            // Validate required fields
            $this->validateRequired($data, [
                'customer_id', 'warehouse_id', 'items'
            ]);
            
            if (empty($data['items']) || !is_array($data['items'])) {
                $this->sendError('Items array is required and cannot be empty');
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Generate invoice number
            $invoiceNumber = $this->generateInvoiceNumber('POS');
            
            // Calculate totals
            $subtotal = 0;
            $taxAmount = 0;
            $totalAmount = 0;
            
            foreach ($data['items'] as $item) {
                $this->validateRequired($item, ['product_id', 'quantity', 'unit_price']);
                
                $itemSubtotal = $item['quantity'] * $item['unit_price'];
                $itemDiscount = ($item['discount_percentage'] ?? 0) * $itemSubtotal / 100;
                $itemTaxAmount = ($data['tax_percentage'] ?? 11) * ($itemSubtotal - $itemDiscount) / 100;
                $itemTotal = $itemSubtotal - $itemDiscount + $itemTaxAmount;
                
                $subtotal += $itemSubtotal - $itemDiscount;
                $taxAmount += $itemTaxAmount;
                $totalAmount += $itemTotal;
            }
            
            // Apply additional discount
            $additionalDiscount = $data['discount_amount'] ?? 0;
            $totalAmount -= $additionalDiscount;
            
            // Create sale record
            $saleSql = "
                INSERT INTO sales (
                    invoice_number, customer_id, warehouse_id, user_id,
                    sale_date, subtotal, discount_amount, tax_amount,
                    tax_percentage, total_amount, paid_amount, change_amount,
                    payment_status, payment_method, notes, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $saleStmt = $this->db->prepare($saleSql);
            $saleStmt->execute([
                $invoiceNumber,
                $data['customer_id'],
                $data['warehouse_id'],
                1, // TODO: Get actual user ID from session/auth
                date('Y-m-d'),
                $subtotal,
                $additionalDiscount,
                $taxAmount,
                $data['tax_percentage'] ?? 11,
                $totalAmount,
                $data['paid_amount'] ?? 0,
                $data['change_amount'] ?? 0,
                'paid', // TODO: Calculate based on payments
                $data['payment_method'] ?? 'cash',
                $data['notes'] ?? null,
                'completed'
            ]);
            
            $saleId = $this->db->lastInsertId();
            
            // Create sale items
            foreach ($data['items'] as $item) {
                $itemSubtotal = $item['quantity'] * $item['unit_price'];
                $itemDiscount = ($item['discount_percentage'] ?? 0) * $itemSubtotal / 100;
                $itemTaxAmount = ($data['tax_percentage'] ?? 11) * ($itemSubtotal - $itemDiscount) / 100;
                $itemSubtotalAfterDiscount = $itemSubtotal - $itemDiscount;
                
                $saleItemSql = "
                    INSERT INTO sale_items (
                        sale_id, product_id, quantity, unit_price,
                        discount_percentage, discount_amount, tax_amount, subtotal, price_type
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ";
                
                $saleItemStmt = $this->db->prepare($saleItemSql);
                $saleItemStmt->execute([
                    $saleId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['discount_percentage'] ?? 0,
                    $itemDiscount,
                    $itemTaxAmount,
                    $itemSubtotalAfterDiscount,
                    $item['price_type'] ?? 'retail'
                ]);
                
                // Update stock
                $this->updateStock($item['product_id'], $data['warehouse_id'], -$item['quantity'], 'sale', $saleId);
            }
            
            // Create payment records
            if (isset($data['payments']) && is_array($data['payments'])) {
                foreach ($data['payments'] as $payment) {
                    $this->createPayment($saleId, $payment);
                }
            }
            
            $this->db->commit();
            
            // Return complete sale data
            return $this->show($saleId);
            
        } catch (\Exception $e) {
            $this->db->rollBack();
            $this->sendError('Failed to create sale: ' . $e->getMessage());
        }
    }
    
    public function show($id)
    {
        try {
            // Get sale details
            $saleSql = "
                SELECT s.*, c.name as customer_name, c.customer_type,
                       w.name as warehouse_name, u.name as user_name
                FROM sales s
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN warehouses w ON s.warehouse_id = w.id
                LEFT JOIN users u ON s.user_id = u.id
                WHERE s.id = ?
            ";
            
            $saleStmt = $this->db->prepare($saleSql);
            $saleStmt->execute([$id]);
            $sale = $saleStmt->fetch();
            
            if (!$sale) {
                $this->sendError('Sale not found', 404);
            }
            
            // Get sale items
            $itemsSql = "
                SELECT si.*, p.name as product_name, p.sku, p.barcode, p.unit
                FROM sale_items si
                JOIN products p ON si.product_id = p.id
                WHERE si.sale_id = ?
            ";
            
            $itemsStmt = $this->db->prepare($itemsSql);
            $itemsStmt->execute([$id]);
            $items = $itemsStmt->fetchAll();
            
            // Get payments
            $paymentsSql = "
                SELECT * FROM payments WHERE sale_id = ?
            ";
            
            $paymentsStmt = $this->db->prepare($paymentsSql);
            $paymentsStmt->execute([$id]);
            $payments = $paymentsStmt->fetchAll();
            
            $sale['items'] = $items;
            $sale['payments'] = $payments;
            
            return $sale;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to fetch sale: ' . $e->getMessage());
        }
    }
    
    public function void($id)
    {
        try {
            // Check if sale exists and is not already voided
            $saleSql = "SELECT * FROM sales WHERE id = ? AND status != 'voided'";
            $saleStmt = $this->db->prepare($saleSql);
            $saleStmt->execute([$id]);
            $sale = $saleStmt->fetch();
            
            if (!$sale) {
                $this->sendError('Sale not found or already voided', 404);
            }
            
            $this->db->beginTransaction();
            
            // Update sale status
            $updateSql = "UPDATE sales SET status = 'voided', updated_at = NOW() WHERE id = ?";
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->execute([$id]);
            
            // Restore stock for all items
            $itemsSql = "
                SELECT product_id, quantity, warehouse_id
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                WHERE si.sale_id = ?
            ";
            
            $itemsStmt = $this->db->prepare($itemsSql);
            $itemsStmt->execute([$id]);
            $items = $itemsStmt->fetchAll();
            
            foreach ($items as $item) {
                $this->updateStock($item['product_id'], $item['warehouse_id'], $item['quantity'], 'void', $id);
            }
            
            $this->db->commit();
            
            return [
                'message' => 'Sale successfully voided',
                'sale_id' => $id
            ];
            
        } catch (\Exception $e) {
            $this->db->rollBack();
            $this->sendError('Failed to void sale: ' . $e->getMessage());
        }
    }
    
    public function return($id)
    {
        try {
            $data = $this->getJsonInput();
            $this->validateRequired($data, ['items']);
            
            if (empty($data['items']) || !is_array($data['items'])) {
                $this->sendError('Items array is required and cannot be empty');
            }
            
            $this->db->beginTransaction();
            
            // Create return sale record
            $returnInvoice = $this->generateInvoiceNumber('RET');
            
            $saleSql = "
                INSERT INTO sales (
                    invoice_number, customer_id, warehouse_id, user_id,
                    sale_date, subtotal, discount_amount, tax_amount,
                    tax_percentage, total_amount, paid_amount, change_amount,
                    payment_status, payment_method, notes, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $saleStmt = $this->db->prepare($saleSql);
            $saleStmt->execute([
                $returnInvoice,
                $data['customer_id'], // TODO: Get from original sale
                $data['warehouse_id'], // TODO: Get from original sale
                1, // TODO: Get actual user ID
                date('Y-m-d'),
                0, // Returns have negative amounts
                0,
                0,
                11,
                0,
                0,
                0,
                'paid',
                'return',
                $data['notes'] ?? 'Return sale',
                'returned'
            ]);
            
            $returnId = $this->db->lastInsertId();
            
            // Process return items
            foreach ($data['items'] as $item) {
                $this->validateRequired($item, ['product_id', 'quantity', 'unit_price']);
                
                // Create negative sale item
                $itemSql = "
                    INSERT INTO sale_items (
                        sale_id, product_id, quantity, unit_price,
                        discount_percentage, discount_amount, tax_amount, subtotal, price_type
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ";
                
                $itemStmt = $this->db->prepare($itemSql);
                $itemStmt->execute([
                    $returnId,
                    $item['product_id'],
                    -$item['quantity'], // Negative for returns
                    $item['unit_price'],
                    0,
                    0,
                    0,
                    -$item['quantity'] * $item['unit_price'],
                    'retail'
                ]);
                
                // Restore stock
                $this->updateStock(
                    $item['product_id'], 
                    $data['warehouse_id'], 
                    $item['quantity'], 
                    'return', 
                    $returnId
                );
            }
            
            $this->db->commit();
            
            return [
                'message' => 'Return processed successfully',
                'return_id' => $returnId,
                'invoice_number' => $returnInvoice
            ];
            
        } catch (\Exception $e) {
            $this->db->rollBack();
            $this->sendError('Failed to process return: ' . $e->getMessage());
        }
    }
    
    public function getReceipt($id)
    {
        try {
            $saleData = $this->show($id);
            
            // Format receipt data
            $receipt = [
                'company' => [
                    'name' => 'Toko Retail Indonesia', // TODO: Get from settings
                    'address' => 'Jakarta, Indonesia',
                    'phone' => '+62 21 1234 5678'
                ],
                'transaction' => [
                    'invoice_number' => $saleData['invoice_number'],
                    'date' => $saleData['sale_date'],
                    'cashier' => $saleData['user_name']
                ],
                'customer' => [
                    'name' => $saleData['customer_name'],
                    'type' => $saleData['customer_type']
                ],
                'items' => array_map(function($item) {
                    return [
                        'name' => $item['product_name'],
                        'quantity' => abs($item['quantity']),
                        'unit_price' => $item['unit_price'],
                        'discount' => $item['discount_amount'],
                        'subtotal' => abs($item['subtotal'])
                    ];
                }, $saleData['items']),
                'summary' => [
                    'subtotal' => $saleData['subtotal'],
                    'discount' => $saleData['discount_amount'],
                    'tax' => $saleData['tax_amount'],
                    'total' => $saleData['total_amount'],
                    'paid' => $saleData['paid_amount'],
                    'change' => $saleData['change_amount']
                ],
                'payments' => array_map(function($payment) {
                    return [
                        'method' => $payment['payment_method'],
                        'amount' => $payment['amount'],
                        'reference' => $payment['reference_number']
                    ];
                }, $saleData['payments']),
                'footer' => 'Terima Kasih Atas Kunjungan Anda'
            ];
            
            return $receipt;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to generate receipt: ' . $e->getMessage());
        }
    }
    
    private function updateStock($productId, $warehouseId, $quantity, $referenceType, $referenceId)
    {
        // Check if stock record exists
        $stockSql = "SELECT id, quantity FROM stock WHERE product_id = ? AND warehouse_id = ?";
        $stockStmt = $this->db->prepare($stockSql);
        $stockStmt->execute([$productId, $warehouseId]);
        $stock = $stockStmt->fetch();
        
        if ($stock) {
            // Update existing stock
            $newQuantity = $stock['quantity'] + $quantity;
            $updateSql = "UPDATE stock SET quantity = ?, last_updated = NOW() WHERE id = ?";
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->execute([$newQuantity, $stock['id']]);
        } else {
            // Create new stock record
            $insertSql = "
                INSERT INTO stock (product_id, warehouse_id, quantity, last_updated)
                VALUES (?, ?, ?, NOW())
            ";
            $insertStmt = $this->db->prepare($insertSql);
            $insertStmt->execute([$productId, $warehouseId, $quantity]);
        }
        
        // Create stock mutation record
        $mutationSql = "
            INSERT INTO stock_mutations (
                product_id, from_warehouse_id, to_warehouse_id,
                mutation_type, quantity, reference_type, reference_id, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $mutationType = $quantity < 0 ? 'out' : 'in';
        $mutationStmt = $this->db->prepare($mutationSql);
        $mutationStmt->execute([
            $productId,
            $mutationType === 'out' ? $warehouseId : null,
            $mutationType === 'in' ? $warehouseId : null,
            $mutationType,
            abs($quantity),
            $referenceType,
            $referenceId,
            1 // TODO: Get actual user ID
        ]);
    }
    
    private function createPayment($saleId, $payment)
    {
        $paymentSql = "
            INSERT INTO payments (
                sale_id, payment_method, amount, reference_number,
                gateway_provider, gateway_transaction_id, gateway_status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $paymentStmt = $this->db->prepare($paymentSql);
        $paymentStmt->execute([
            $saleId,
            $payment['payment_method'],
            $payment['amount'],
            $payment['reference_number'] ?? null,
            $payment['gateway_provider'] ?? null,
            $payment['gateway_transaction_id'] ?? null,
            $payment['gateway_status'] ?? null,
            $payment['notes'] ?? null
        ]);
    }
}
?>