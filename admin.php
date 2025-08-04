<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['admin_logged_in']) {
    header('Location: admin_login.php');
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cookie_shop";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'delete_order':
            deleteOrder($conn);
            break;
        case 'update_status':
            updateOrderStatus($conn);
            break;
        case 'delete_message':
            deleteMessage($conn);
            break;
        case 'logout':
            session_destroy();
            header('Location: admin_login.php');
            exit;
    }
}

function deleteOrder($conn) {
    $orderId = $_GET['id'] ?? 0;
    if ($orderId) {
        try {
            $conn->beginTransaction();
            
            // Delete order items first
            $stmt = $conn->prepare("DELETE FROM item WHERE order_id = ?");
            $stmt->execute([$orderId]);
            
            // Then delete the order
            $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->execute([$orderId]);
            
            $conn->commit();
            header('Location: admin.php?success=order_deleted');
        } catch(PDOException $e) {
            $conn->rollBack();
            header('Location: admin.php?error=delete_failed');
        }
    }
}

function updateOrderStatus($conn) {
    $orderId = $_POST['order_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    if ($orderId && $status) {
        try {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            header('Location: admin.php?success=status_updated');
        } catch(PDOException $e) {
            header('Location: admin.php?error=update_failed');
        }
    }
}

function deleteMessage($conn) {
    $messageId = $_GET['id'] ?? 0;
    if ($messageId) {
        try {
            $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
            $stmt->execute([$messageId]);
            header('Location: admin.php?success=message_deleted');
        } catch(PDOException $e) {
            header('Location: admin.php?error=delete_failed');
        }
    }
}

// Fetch data for display
try {
    // Orders
    $ordersStmt = $conn->query("SELECT o.*, COUNT(oi.id) as item_count 
                               FROM orders o 
                               LEFT JOIN item oi ON o.id = oi.order_id 
                               GROUP BY o.id 
                               ORDER BY o.order_date DESC");
    $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Messages
    $messagesStmt = $conn->query("SELECT * FROM messages ORDER BY submission_date DESC");
    $messages = $messagesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sweet Delights Cookie Shop</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>Sweet Delights Admin Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
            <a href="admin.php?action=logout" class="logout-btn">Logout</a>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert success">
                <?php 
                switch ($_GET['success']) {
                    case 'order_deleted': echo 'Order deleted successfully'; break;
                    case 'status_updated': echo 'Order status updated successfully'; break;
                    case 'message_deleted': echo 'Message deleted successfully'; break;
                }
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert error">
                <?php 
                switch ($_GET['error']) {
                    case 'delete_failed': echo 'Failed to delete item'; break;
                    case 'update_failed': echo 'Failed to update status'; break;
                }
                ?>
            </div>
        <?php endif; ?>
        
        <div class="admin-section">
            <h2>Recent Orders</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo $order['id']; ?></td>
                        <td><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></td>
                        <td><?php echo $order['item_count']; ?></td>
                        <td>RM<?php echo number_format($order['amount_order'], 2); ?></td>
                        <td>
                            <form action="admin.php" method="post" class="status-form">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <a href="admin.php?action=delete_order&id=<?php echo $order['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure?')">Delete</a>
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="action-btn edit-btn">Details</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="admin-section">
            <h2>Customer Messages</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $message): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($message['name']); ?></td>
                        <td><?php echo htmlspecialchars($message['email']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars(substr($message['message'], 0, 100))); ?>...</td>
                        <td><?php echo date('M j, Y', strtotime($message['submission_date'])); ?></td>
                        <td>
                            <a href="admin.php?action=delete_message&id=<?php echo $message['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure?')">Delete</a>
                            <a href="view_message.php?id=<?php echo $message['id']; ?>" class="action-btn edit-btn">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html
