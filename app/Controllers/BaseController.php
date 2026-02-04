<?php
/**
 * Base Controller Class
 * Provides common functionality for all controllers
 */

namespace App\Controllers;

abstract class BaseController
{
    protected $db;
    
    public function __construct()
    {
        // Initialize database connection
        $this->db = $this->getDatabaseConnection();
    }
    
    protected function getDatabaseConnection()
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $database = $_ENV['DB_DATABASE'] ?? 'retail_pos';
        $username = $_ENV['DB_USERNAME'] ?? 'pos_user';
        $password = $_ENV['DB_PASSWORD'] ?? 'pos_password';
        
        try {
            $pdo = new \PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                $username,
                $password,
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            return $pdo;
        } catch (\PDOException $e) {
            throw new \Exception('Database connection failed: ' . $e->getMessage());
        }
    }
    
    protected function getJsonInput()
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?: [];
    }
    
    protected function sendJsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    protected function sendError($message, $statusCode = 400)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
    
    protected function validateRequired($data, $requiredFields)
    {
        $missing = [];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            $this->sendError('Missing required fields: ' . implode(', ', $missing));
        }
    }
    
    protected function formatCurrency($amount)
    {
        return number_format($amount, 0, ',', '.');
    }
    
    protected function generateInvoiceNumber($prefix = 'INV')
    {
        $date = date('Ymd');
        $time = date('His');
        $random = mt_rand(100, 999);
        return "{$prefix}{$date}{$time}{$random}";
    }
}
?>