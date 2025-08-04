<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database connection - UPDATED with your database name
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "order_list"; // Changed to your database name

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create logs directory if it doesn't exist
    if (!file_exists('logs')) {
        mkdir('logs', 0755, true);
    }
} catch(PDOException $e) {
    error_log(date('Y-m-d H:i:s') . " - Connection failed: " . $e->getMessage() . "\n", 3, "logs/db_errors.log");
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Handle different actions
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

switch ($action) {
    case 'place_order':
        handlePlaceOrder($conn);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function handlePlaceOrder($conn) {
    // Get raw POST data
    $json = file_get_contents('php://input');
    file_put_contents('logs/order_attempts.log', date('Y-m-d H:i:s') . " - Received: " . $json . "\n", FILE_APPEND);

    if (empty($json)) {
        echo json_encode(['success' => false, 'message' => 'No data received']);
        return;
    }

    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
        return;
    }

    $items = $data['items'] ?? [];
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'No items in cart']);
        return;
    }

    $total = 0;
    $orderId = 'ORD' . date('YmdHis') . rand(100, 999);
    $orderDate = date('Y-m-d H:i:s');
    
    try {
        $conn->beginTransaction();
        
        // UPDATED to use your table name 'customer_order'
        $stmt = $conn->prepare("INSERT INTO customer_order (order_id, item, amount_order) VALUES (?, ?, ?)");
        
        foreach ($items as $item) {
            if (!isset($item['name'], $item['price'], $item['quantity'])) {
                throw new Exception("Missing required item fields");
            }
            
            $price = floatval($item['price']);
            $quantity = intval($item['quantity']);
            
            if ($price <= 0 || $quantity <= 0) {
                throw new Exception("Invalid price or quantity");
            }
            
            $amount = $price * $quantity;
            $total += $amount;
            $itemDescription = $item['name'] . ' (x' . $quantity . ')';
            
            if (!$stmt->execute([$orderId, $itemDescription, $amount])) {
                throw new Exception("Failed to insert order item");
            }
        }
        
        $conn->commit();
        
        file_put_contents('logs/order_success.log', date('Y-m-d H:i:s') . " - Order {$orderId} placed successfully. Total: {$total}\n", FILE_APPEND);
        
        echo json_encode([
            'success' => true, 
            'order_id' => $orderId,
            'total' => number_format($total, 2),
            'message' => 'Order placed successfully'
        ]);
    } catch(Exception $e) {
        $conn->rollBack();
        $errorMsg = 'Order failed: ' . $e->getMessage();
        file_put_contents('logs/order_errors.log', date('Y-m-d H:i:s') . " - " . $errorMsg . "\n", FILE_APPEND);
        echo json_encode([
            'success' => false, 
            'message' => $errorMsg,
            'received_data' => $data // For debugging
        ]);
    }
}

// For preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}
?>