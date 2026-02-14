<?php
require_once '../config/database.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];

// Validate input
if (!isset($data['items']) || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'No items in cart']);
    exit();
}

$customer_id = $data['customer_id'] ?? null;
$payment_method = $data['payment_method'] ?? 'cash';
$total = floatval($data['total']);

try {
    // Start transaction
    $conn->begin_transaction();

    // Insert transaction record
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, customer_id, payment_method, description) VALUES (?, 'sale', ?, ?, ?, 'Sale transaction')");
    $stmt->bind_param("idis", $user_id, $total, $customer_id, $payment_method);
    $stmt->execute();
    $transaction_id = $conn->insert_id;

    // Process each item
    foreach ($data['items'] as $item) {
        $product_id = intval($item['id']);
        $quantity = intval($item['quantity']);
        $price = floatval($item['price']);
        $discount = floatval($item['discount']);

        // Insert sale item
        $stmt = $conn->prepare("INSERT INTO sale_items (transaction_id, product_id, quantity, price_per_unit, discount_applied) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiidd", $transaction_id, $product_id, $quantity, $price, $discount);
        $stmt->execute();

        // Update product stock
        $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $product_id, $user_id);
        $stmt->execute();
    }

    // If payment is credit, update customer balance
    if ($payment_method === 'credit' && $customer_id) {
        $stmt = $conn->prepare("UPDATE customers SET balance = balance + ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("dii", $total, $customer_id, $user_id);
        $stmt->execute();
    }

    // Commit transaction
    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Sale completed successfully',
        'transaction_id' => $transaction_id
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error processing sale: ' . $e->getMessage()
    ]);
}
?>