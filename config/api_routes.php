<?php
/**
 * Payment Gateway API Structure
 * Indonesian Payment Gateway Integration
 */

// API Routes Configuration
return [
    'payment_gateways' => [
        // QRIS Integration
        'qris' => [
            'create_payment' => '/api/payment/qris/create',
            'check_status' => '/api/payment/qris/status/{transaction_id}',
            'webhook' => '/webhooks/qris/notification',
            'providers' => ['midtrans', 'xendit']
        ],
        
        // E-Wallet Integration
        'ovo' => [
            'create_payment' => '/api/payment/ovo/create',
            'check_status' => '/api/payment/ovo/status/{transaction_id}',
            'webhook' => '/webhooks/ovo/notification',
            'deep_link' => '/api/payment/ovo/deeplink'
        ],
        
        'dana' => [
            'create_payment' => '/api/payment/dana/create',
            'check_status' => '/api/payment/dana/status/{transaction_id}',
            'webhook' => '/webhooks/dana/notification'
        ],
        
        'shopeepay' => [
            'create_payment' => '/api/payment/shopeepay/create',
            'check_status' => '/api/payment/shopeepay/status/{transaction_id}',
            'webhook' => '/webhooks/shopeepay/notification'
        ],
        
        'linkaja' => [
            'create_payment' => '/api/payment/linkaja/create',
            'check_status' => '/api/payment/linkaja/status/{transaction_id}',
            'webhook' => '/webhooks/linkaja/notification'
        ],
        
        // Bank Transfer / Virtual Account
        'bank_transfer' => [
            'create_va' => '/api/payment/va/create',
            'check_status' => '/api/payment/va/status/{transaction_id}',
            'webhook' => '/webhooks/va/notification',
            'banks' => ['bca', 'mandiri', 'bri', 'bni', 'cimb']
        ],
        
        // Cash Payment (Manual)
        'cash' => [
            'create_payment' => '/api/payment/cash/create',
            'confirm_payment' => '/api/payment/cash/confirm',
            'calculate_change' => '/api/payment/cash/change'
        ]
    ],
    
    // Core POS API
    'pos' => [
        'sales' => [
            'create' => '/api/sales',
            'show' => '/api/sales/{id}',
            'void' => '/api/sales/{id}/void',
            'return' => '/api/sales/{id}/return',
            'receipt' => '/api/sales/{id}/receipt'
        ],
        
        'products' => [
            'index' => '/api/products',
            'show' => '/api/products/{id}',
            'search' => '/api/products/search',
            'barcode' => '/api/products/barcode/{barcode}',
            'price' => '/api/products/{id}/price'
        ],
        
        'inventory' => [
            'stock' => '/api/inventory/stock',
            'mutation' => '/api/inventory/mutation',
            'opname' => '/api/inventory/opname',
            'low_stock' => '/api/inventory/low-stock'
        ]
    ]
];