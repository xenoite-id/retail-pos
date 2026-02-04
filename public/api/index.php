<?php
/**
 * API Router for Retail POS System
 * Handles all API requests and routes them to appropriate controllers
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle CORS preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Include necessary files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Controllers/BaseController.php';

// Parse request
$method = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?');
$path_parts = explode('/', trim($uri, '/'));

// Route definitions
$routes = [
    // Product routes
    'GET|/api/products' => 'ProductController@index',
    'GET|/api/products/{id}' => 'ProductController@show',
    'GET|/api/products/search' => 'ProductController@search',
    'GET|/api/products/barcode/{barcode}' => 'ProductController@findByBarcode',
    'GET|/api/products/{id}/price' => 'ProductController@getPrice',
    
    // Sales routes
    'POST|/api/sales' => 'SalesController@store',
    'GET|/api/sales/{id}' => 'SalesController@show',
    'POST|/api/sales/{id}/void' => 'SalesController@void',
    'POST|/api/sales/{id}/return' => 'SalesController@return',
    'GET|/api/sales/{id}/receipt' => 'SalesController@getReceipt',
    
    // Payment routes
    'POST|/api/payment/qris/create' => 'PaymentController@createQris',
    'GET|/api/payment/qris/status/{id}' => 'PaymentController@checkQrisStatus',
    'POST|/api/payment/ovo/create' => 'PaymentController@createOvo',
    'POST|/api/payment/ovo/deeplink' => 'PaymentController@generateOvoDeepLink',
    'POST|/api/payment/dana/create' => 'PaymentController@createDana',
    'POST|/api/payment/shopeepay/create' => 'PaymentController@createShopeePay',
    'POST|/api/payment/linkaja/create' => 'PaymentController@createLinkAja',
    'POST|/api/payment/va/create' => 'PaymentController@createVA',
    'POST|/api/payment/cash/create' => 'PaymentController@processCash',
    'POST|/api/payment/cash/confirm' => 'PaymentController@confirmCash',
    'POST|/api/payment/cash/change' => 'PaymentController@calculateChange',
    
    // Inventory routes
    'GET|/api/inventory/stock' => 'InventoryController@getStock',
    'POST|/api/inventory/mutation' => 'InventoryController@createMutation',
    'POST|/api/inventory/opname' => 'InventoryController@createOpname',
    'GET|/api/inventory/low-stock' => 'InventoryController@getLowStock',
    
    // Reports routes
    'GET|/api/reports/daily' => 'ReportController@dailyReport',
    'GET|/api/reports/profit-loss' => 'ReportController@profitLoss',
    'GET|/api/reports/sales' => 'ReportController@salesReport',
    'GET|/api/reports/inventory' => 'ReportController@inventoryReport'
];

try {
    // Find matching route
    $matched_route = null;
    $params = [];
    
    foreach ($routes as $route => $handler) {
        list($route_method, $route_path) = explode('|', $route);
        
        if ($route_method !== $method) {
            continue;
        }
        
        // Convert route path to regex
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $route_path);
        $pattern = '#^' . $pattern . '$#';
        
        if (preg_match($pattern, $uri, $matches)) {
            $matched_route = $handler;
            // Extract parameters (skip full match)
            array_shift($matches);
            $param_names = [];
            
            // Extract parameter names from route
            preg_match_all('/\{([^}]+)\}/', $route_path, $param_matches);
            $param_names = $param_matches[1];
            
            // Map parameter names to values
            $params = array_combine($param_names, $matches);
            break;
        }
    }
    
    if (!$matched_route) {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        exit;
    }
    
    // Route to controller
    list($controller_name, $method_name) = explode('@', $matched_route);
    $controller_class = "App\\Controllers\\{$controller_name}";
    
    if (!class_exists($controller_class)) {
        http_response_code(500);
        echo json_encode(['error' => 'Controller not found']);
        exit;
    }
    
    $controller = new $controller_class();
    
    if (!method_exists($controller, $method_name)) {
        http_response_code(500);
        echo json_encode(['error' => 'Method not found']);
        exit;
    }
    
    // Call controller method with parameters
    $response = call_user_func_array([$controller, $method_name], $params);
    
    // Send response
    http_response_code(200);
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
?>