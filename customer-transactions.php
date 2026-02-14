<?php
require_once '../config/database.php';
requireLogin();

header('Content-Type: application/json');

$customer_id = intval($_GET['customer_id'] ?? 0);
$user_id = $_SESSION['user_id'];

if ($customer_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
    exit();
}

// Get customer transactions
$stmt = $conn->prepare("
    SELECT 
        t.id,
        t.type,
        t.amount,
        t.created_at,
        DATE_FORMAT(t.created_at, '%M %d, %Y %h:%i %p') as date
    FROM transactions t
    WHERE t.customer_id = ? AND t.user_id = ?
    ORDER BY t.created_at DESC
    LIMIT 20
");

$stmt->bind_param("ii", $customer_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

echo json_encode([
    'success' => true,
    'transactions' => $transactions
]);
?>