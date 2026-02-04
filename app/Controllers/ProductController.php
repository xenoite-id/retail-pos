<?php
/**
 * Product Controller
 * Handles product-related operations
 */

namespace App\Controllers;

class ProductController extends BaseController
{
    public function index()
    {
        try {
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 20;
            $search = $_GET['search'] ?? '';
            $category_id = $_GET['category_id'] ?? '';
            
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT p.*, c.name as category_name,
                       GROUP_CONCAT(
                           CONCAT(pp.price_type, ':', pp.price, ':', pp.min_quantity)
                           SEPARATOR '|'
                       ) as prices
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_prices pp ON p.id = pp.product_id AND pp.is_active = 1
                WHERE p.is_active = 1
            ";
            
            $params = [];
            
            if ($search) {
                $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
                $searchParam = "%{$search}%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }
            
            if ($category_id) {
                $sql .= " AND p.category_id = ?";
                $params[] = $category_id;
            }
            
            $sql .= " GROUP BY p.id ORDER BY p.name LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            // Format prices
            foreach ($products as &$product) {
                $product['prices'] = $this->formatProductPrices($product['prices']);
            }
            
            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM products p WHERE p.is_active = 1";
            $countParams = [];
            
            if ($search) {
                $countSql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
                $searchParam = "%{$search}%";
                $countParams = [$searchParam, $searchParam, $searchParam];
            }
            
            if ($category_id) {
                $countSql .= " AND p.category_id = ?";
                $countParams[] = $category_id;
            }
            
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return [
                'data' => $products,
                'pagination' => [
                    'page' => (int)$page,
                    'limit' => (int)$limit,
                    'total' => (int)$total,
                    'pages' => ceil($total / $limit)
                ]
            ];
            
        } catch (\Exception $e) {
            $this->sendError('Failed to fetch products: ' . $e->getMessage());
        }
    }
    
    public function show($id)
    {
        try {
            $sql = "
                SELECT p.*, c.name as category_name,
                       GROUP_CONCAT(
                           CONCAT(pp.price_type, ':', pp.price, ':', pp.min_quantity)
                           SEPARATOR '|'
                       ) as prices
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_prices pp ON p.id = pp.product_id AND pp.is_active = 1
                WHERE p.id = ? AND p.is_active = 1
                GROUP BY p.id
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                $this->sendError('Product not found', 404);
            }
            
            // Get stock information
            $stockSql = "
                SELECT s.quantity, s.reserved_quantity, w.name as warehouse_name, w.code as warehouse_code
                FROM stock s
                JOIN warehouses w ON s.warehouse_id = w.id
                WHERE s.product_id = ? AND w.is_active = 1
            ";
            
            $stockStmt = $this->db->prepare($stockSql);
            $stockStmt->execute([$id]);
            $stocks = $stockStmt->fetchAll();
            
            $product['prices'] = $this->formatProductPrices($product['prices']);
            $product['stocks'] = $stocks;
            
            return $product;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to fetch product: ' . $e->getMessage());
        }
    }
    
    public function search()
    {
        try {
            $q = $_GET['q'] ?? '';
            $limit = $_GET['limit'] ?? 10;
            
            if (empty($q)) {
                $this->sendError('Search query is required');
            }
            
            $sql = "
                SELECT p.id, p.name, p.sku, p.barcode, p.unit,
                       pp.price, pp.price_type
                FROM products p
                LEFT JOIN product_prices pp ON p.id = pp.product_id AND pp.is_active = 1
                WHERE p.is_active = 1 
                  AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)
                ORDER BY 
                    CASE WHEN p.barcode = ? THEN 1
                         WHEN p.sku = ? THEN 2
                         ELSE 3 END,
                    p.name
                LIMIT ?
            ";
            
            $searchParam = "%{$q}%";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$searchParam, $searchParam, $searchParam, $q, $q, $limit]);
            $results = $stmt->fetchAll();
            
            return [
                'query' => $q,
                'results' => $results
            ];
            
        } catch (\Exception $e) {
            $this->sendError('Search failed: ' . $e->getMessage());
        }
    }
    
    public function findByBarcode($barcode)
    {
        try {
            $sql = "
                SELECT p.*, c.name as category_name,
                       pp.price, pp.price_type, pp.min_quantity
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_prices pp ON p.id = pp.product_id AND pp.is_active = 1
                WHERE p.barcode = ? AND p.is_active = 1
                ORDER BY pp.min_quantity ASC
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$barcode]);
            $results = $stmt->fetchAll();
            
            if (empty($results)) {
                $this->sendError('Product with this barcode not found', 404);
            }
            
            // Group by price type
            $product = [
                'id' => $results[0]['id'],
                'name' => $results[0]['name'],
                'sku' => $results[0]['sku'],
                'barcode' => $results[0]['barcode'],
                'unit' => $results[0]['unit'],
                'category_name' => $results[0]['category_name']
            ];
            
            $prices = [];
            foreach ($results as $result) {
                $prices[] = [
                    'type' => $result['price_type'],
                    'price' => $result['price'],
                    'min_quantity' => $result['min_quantity']
                ];
            }
            
            $product['prices'] = $prices;
            
            return $product;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to find product by barcode: ' . $e->getMessage());
        }
    }
    
    public function getPrice($id)
    {
        try {
            $quantity = $_GET['quantity'] ?? 1;
            $price_type = $_GET['price_type'] ?? 'retail';
            
            $sql = "
                SELECT pp.price, pp.price_type, pp.min_quantity
                FROM product_prices pp
                WHERE pp.product_id = ? 
                  AND pp.is_active = 1
                  AND pp.price_type = ?
                  AND pp.min_quantity <= ?
                ORDER BY pp.min_quantity DESC
                LIMIT 1
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id, $price_type, $quantity]);
            $price = $stmt->fetch();
            
            if (!$price) {
                // Try to get default retail price
                $defaultSql = "
                    SELECT pp.price, pp.price_type, pp.min_quantity
                    FROM product_prices pp
                    WHERE pp.product_id = ? 
                      AND pp.is_active = 1
                      AND pp.price_type = 'retail'
                    ORDER BY pp.min_quantity ASC
                    LIMIT 1
                ";
                
                $defaultStmt = $this->db->prepare($defaultSql);
                $defaultStmt->execute([$id]);
                $price = $defaultStmt->fetch();
            }
            
            if (!$price) {
                $this->sendError('No price found for this product', 404);
            }
            
            return $price;
            
        } catch (\Exception $e) {
            $this->sendError('Failed to get product price: ' . $e->getMessage());
        }
    }
    
    private function formatProductPrices($priceString)
    {
        if (empty($priceString)) {
            return [];
        }
        
        $prices = [];
        $priceItems = explode('|', $priceString);
        
        foreach ($priceItems as $item) {
            list($type, $price, $minQty) = explode(':', $item);
            $prices[] = [
                'type' => $type,
                'price' => (float)$price,
                'min_quantity' => (int)$minQty
            ];
        }
        
        return $prices;
    }
}
?>