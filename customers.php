<?php
// pages/customers.php
require_once '../config/database.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle customer actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        
        // Add Customer
        if ($_POST['action'] == 'add') {
            $name = trim($_POST['name']);
            $phone = trim($_POST['phone']);
            
            $stmt = $conn->prepare("INSERT INTO customers (user_id, name, phone) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $name, $phone);
            
            if ($stmt->execute()) {
                $message = "Customer added successfully!";
                $message_type = "success";
            } else {
                $message = "Error adding customer";
                $message_type = "danger";
            }
        }
        
        // Update Customer
        elseif ($_POST['action'] == 'update') {
            $customer_id = intval($_POST['customer_id']);
            $name = trim($_POST['name']);
            $phone = trim($_POST['phone']);
            
            $stmt = $conn->prepare("UPDATE customers SET name = ?, phone = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ssii", $name, $phone, $customer_id, $user_id);
            
            if ($stmt->execute()) {
                $message = "Customer updated successfully!";
                $message_type = "success";
            }
        }
        
        // Delete Customer
        elseif ($_POST['action'] == 'delete') {
            $customer_id = intval($_POST['customer_id']);
            
            $stmt = $conn->prepare("DELETE FROM customers WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $customer_id, $user_id);
            
            if ($stmt->execute()) {
                $message = "Customer deleted successfully!";
                $message_type = "success";
            }
        }
        
        // Record Payment
        elseif ($_POST['action'] == 'payment') {
            $customer_id = intval($_POST['customer_id']);
            $amount = floatval($_POST['amount']);
            $payment_method = $_POST['payment_method'] ?? 'cash';
            
            if ($amount > 0) {
                $conn->begin_transaction();
                
                try {
                    // Create transaction record
                    $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, customer_id, payment_method, description) VALUES (?, 'credit_payment', ?, ?, ?, 'Credit payment received')");
                    $stmt->bind_param("idis", $user_id, $amount, $customer_id, $payment_method);
                    $stmt->execute();
                    
                    // Update customer balance
                    $stmt = $conn->prepare("UPDATE customers SET balance = balance - ? WHERE id = ? AND user_id = ?");
                    $stmt->bind_param("dii", $amount, $customer_id, $user_id);
                    $stmt->execute();
                    
                    $conn->commit();
                    $message = "Payment recorded successfully!";
                    $message_type = "success";
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Error recording payment";
                    $message_type = "danger";
                }
            }
        }
    }
}

// Get all customers
$stmt = $conn->prepare("SELECT * FROM customers WHERE user_id = ? ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$customers = $stmt->get_result();

// Get total credit outstanding
$stmt = $conn->prepare("SELECT COALESCE(SUM(balance), 0) as total FROM customers WHERE user_id = ? AND balance > 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_credit = $stmt->get_result()->fetch_assoc()['total'];


?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - ByaparDesk</title>
    <style>
        /* ===== THEME VARIABLES - LIGHT & DARK ===== */
        :root[data-theme="light"] {
            --bg: #f8fafc;
            --surface: #ffffff;
            --card: #ffffff;
            --text: #1e293b;
            --text-soft: #64748b;
            --text-tertiary: #94a3b8;
            --border: #e2e8f0;
            --primary: #7c4dff;
            --primary-light: #b47cff;
            --primary-soft: #f0eaff;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient: linear-gradient(135deg, #7c4dff, #4d7cff);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --hover: #f1f5f9;
        }

        :root[data-theme="dark"] {
            --bg: #0f172a;
            --surface: #1e293b;
            --card: #1e293b;
            --text: #f1f5f9;
            --text-soft: #94a3b8;
            --text-tertiary: #64748b;
            --border: #334155;
            --primary: #9d7aff;
            --primary-light: #b89fff;
            --primary-soft: #2d2d4a;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient: linear-gradient(135deg, #9d7aff, #7a9dff);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.5);
            --hover: #2d3748;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Inter', 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            transition: background 0.2s, color 0.2s;
        }

        /* ===== THEME TOGGLE BUTTON ===== */
        .theme-toggle {
            position: fixed;
            top: 24px;
            right: 24px;
            width: 48px;
            height: 48px;
            border-radius: 30px;
            background: var(--surface);
            border: 2px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1000;
            box-shadow: var(--shadow);
            transition: all 0.2s;
        }

        .theme-toggle:hover {
            transform: translateY(-2px);
            border-color: var(--primary);
        }

        .theme-toggle svg {
            width: 22px;
            height: 22px;
            color: var(--text);
        }

        .theme-icon.hidden {
            display: none;
        }

        /* ===== PAGE CONTAINER ===== */
        .page-container {
            display: flex;
            min-height: 100vh;
            background: var(--bg);
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            background: var(--surface);
            border-right: 2px solid var(--border);
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            transition: background 0.2s, border-color 0.2s;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--border);
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            background: var(--gradient);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .brand-icon svg {
            width: 22px;
            height: 22px;
            color: white;
        }

        .brand-text {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary);
        }

        .nav {
            flex: 1;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            margin-bottom: 0.25rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-soft);
            font-weight: 500;
            transition: all 0.2s;
        }

        .nav-item:hover {
            background: var(--hover);
            color: var(--text);
        }

        .nav-item.active {
            background: var(--primary-soft);
            color: var(--primary);
        }

        .nav-item svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 2rem;
            background: var(--bg);
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.25rem;
        }

        .page-header p {
            color: var(--text-soft);
            font-size: 0.95rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text);
        }

        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 2px solid rgba(16, 185, 129, 0.3);
            color: var(--success);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            border: 2px solid rgba(239, 68, 68, 0.3);
            color: var(--danger);
        }

        .alert svg {
            width: 20px;
            height: 20px;
            fill: currentColor;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ===== STATS ROW ===== */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 20px;
            border: 2px solid var(--border);
            transition: all 0.2s;
        }

        .stat-card:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow);
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-soft);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
        }

        .stat-value.text-danger {
            color: var(--danger);
        }

        /* ===== CUSTOMERS TABLE ===== */
        .customers-table {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 24px;
            overflow: hidden;
        }

        .table-header {
            padding: 1.5rem;
            border-bottom: 2px solid var(--border);
        }

        .search-box {
            max-width: 400px;
        }

        .search-input {
            width: 100%;
            padding: 0.875rem 1.25rem;
            font-size: 0.9375rem;
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 16px;
            color: var(--text);
            transition: all 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--surface);
        }

        .search-input::placeholder {
            color: var(--text-soft);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: var(--bg);
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-soft);
            border-bottom: 2px solid var(--border);
        }

        td {
            padding: 1.25rem 1.5rem;
            border-bottom: 2px solid var(--border);
            color: var(--text);
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: var(--hover);
        }

        .customer-name {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.25rem;
            color: var(--text);
        }

        .customer-phone {
            font-size: 0.875rem;
            color: var(--text-soft);
        }

        .balance-amount {
            font-weight: 700;
            font-size: 1.125rem;
        }

        .balance-positive {
            color: var(--danger);
        }

        .balance-zero {
            color: var(--success);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 24px;
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-soft);
            width: 40px;
            height: 40px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            background: var(--hover);
            color: var(--text);
        }

        /* ===== FORM ELEMENTS ===== */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 0.9375rem;
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 16px;
            color: var(--text);
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--surface);
        }

        .form-select {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 0.9375rem;
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 16px;
            color: var(--text);
            cursor: pointer;
        }

        .form-select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .d-flex {
            display: flex;
            gap: 1rem;
        }

        .gap-2 {
            gap: 0.5rem;
        }

        /* ===== CUSTOMER DETAILS ===== */
        .customer-detail-card {
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .transaction-history {
            margin-top: 1.5rem;
        }

        .transaction-item {
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .transaction-date {
            font-size: 0.8125rem;
            color: var(--text-soft);
            margin-top: 0.25rem;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state svg {
            width: 80px;
            height: 80px;
            color: var(--text-soft);
            margin-bottom: 1rem;
            stroke: currentColor;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--text-soft);
            margin-bottom: 1.5rem;
        }

        /* ===== UTILITY CLASSES ===== */
        .text-danger {
            color: var(--danger);
        }

        .text-success {
            color: var(--success);
        }

        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1000px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
            }
            .stats-row {
                grid-template-columns: 1fr;
            }
            .action-buttons {
                flex-direction: column;
            }
            td {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Theme Toggle Button -->
    <button class="theme-toggle" onclick="toggleTheme()">
        <svg class="theme-icon sun-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <svg class="theme-icon moon-icon hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
        </svg>
    </button>

    <div class="page-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <div class="brand-text">ByaparDesk</div>
            </div>

            <nav class="nav">
    <!-- Dashboard -->
    <a href="../dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        Dashboard
    </a>

    <!-- New Sale -->
    <a href="billing.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'billing.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Sale
    </a>

    <!-- Products -->
    <a href="products.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
        </svg>
        Products
    </a>

    <!-- Customers -->
    <a href="customers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        Customers
    </a>

    <!-- ADD EXPENSE - NEW ITEM -->
    <a href="add_expense.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_expense.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        Add Expense
    </a>

    <!-- Reports -->
    <a href="reports.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        Reports
    </a>
</nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Customers</h1>
                    <p>Manage your customers and track credit</p>
                </div>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Customer
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <?php if ($message_type == 'success'): ?>
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                        <?php else: ?>
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                        <?php endif; ?>
                    </svg>
                    <span><?php echo $message; ?></span>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-label">Total Customers</div>
                    <div class="stat-value"><?php echo $customers->num_rows; ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Total Credit Outstanding</div>
                    <div class="stat-value text-danger"><?php echo formatCurrency($total_credit); ?></div>
                </div>
            </div>

            <!-- Customers Table -->
            <div class="customers-table">
                <div class="table-header">
                    <div class="search-box">
                        <input type="text" id="searchInput" class="search-input" placeholder="🔍 Search customers by name or phone...">
                    </div>
                </div>

                <?php if ($customers->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Phone</th>
                                <th>Credit Balance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="customersTable">
                            <?php while ($customer = $customers->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="customer-name"><?php echo htmlspecialchars($customer['name']); ?></div>
                                        <div class="customer-phone">ID: #<?php echo $customer['id']; ?></div>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($customer['phone'] ?: '—'); ?></div>
                                    </td>
                                    <td>
                                        <div class="balance-amount <?php echo $customer['balance'] > 0 ? 'balance-positive' : 'balance-zero'; ?>">
                                            <?php echo formatCurrency($customer['balance']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($customer['balance'] > 0): ?>
                                                <button class="btn btn-success btn-sm" onclick='openPaymentModal(<?php echo json_encode($customer); ?>)'>
                                                    Receive Payment
                                                </button>
                                            <?php endif; ?>
                                            <button class="btn btn-outline btn-sm" onclick='viewCustomer(<?php echo json_encode($customer); ?>)'>
                                                View
                                            </button>
                                            <button class="btn btn-outline btn-sm" onclick='editCustomer(<?php echo json_encode($customer); ?>)'>
                                                Edit
                                            </button>
                                            <button class="btn btn-outline btn-sm" style="color: var(--danger);" onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars(addslashes($customer['name'])); ?>')">
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <h3>No customers yet</h3>
                        <p>Start by adding your first customer</p>
                        <button class="btn btn-primary" onclick="openAddModal()">Add Customer</button>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add/Edit Customer Modal -->
    <div id="customerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Customer</h2>
                <button class="close-modal" onclick="closeModal('customerModal')">&times;</button>
            </div>

            <form method="POST" id="customerForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="customer_id" id="customerId">

                <div class="form-group">
                    <label class="form-label">Customer Name</label>
                    <input type="text" name="name" id="customerName" class="form-input" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone" id="customerPhone" class="form-input" placeholder="e.g., 9800000000">
                </div>

                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline" onclick="closeModal('customerModal')" style="flex: 1;">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Save Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Receive Payment</h2>
                <button class="close-modal" onclick="closeModal('paymentModal')">&times;</button>
            </div>

            <form method="POST" id="paymentForm">
                <input type="hidden" name="action" value="payment">
                <input type="hidden" name="customer_id" id="paymentCustomerId">

                <div class="customer-detail-card">
                    <div class="customer-name" id="paymentCustomerName" style="font-size: 1.1rem;"></div>
                    <div style="font-size: 0.875rem; color: var(--text-soft); margin-top: 0.5rem;">
                        Outstanding Credit: <strong id="paymentCustomerBalance" style="color: var(--danger); font-size: 1.1rem;"></strong>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Amount (₹)</label>
                    <input type="number" name="amount" id="paymentAmount" class="form-input" step="0.01" min="0.01" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline" onclick="closeModal('paymentModal')" style="flex: 1;">Cancel</button>
                    <button type="submit" class="btn btn-success" style="flex: 1;">Record Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Customer Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Customer Details</h2>
                <button class="close-modal" onclick="closeModal('viewModal')">&times;</button>
            </div>

            <div class="customer-detail-card">
                <h3 id="viewCustomerName" style="margin-bottom: 0.75rem;"></h3>
                <div style="color: var(--text-soft); margin-bottom: 0.5rem;">
                    <strong>Phone:</strong> <span id="viewCustomerPhone"></span>
                </div>
                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 2px solid var(--border);">
                    <div style="font-size: 0.875rem; color: var(--text-soft); margin-bottom: 0.25rem;">Credit Balance</div>
                    <div style="font-size: 1.5rem; font-weight: 700;" id="viewCustomerBalance"></div>
                </div>
            </div>

            <div id="transactionHistory"></div>

            <button class="btn btn-outline" onclick="closeModal('viewModal')" style="width: 100%; margin-top: 1rem;">Close</button>
        </div>
    </div>

    <!-- Delete Form (hidden) -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="customer_id" id="deleteCustomerId">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Customer';
            document.getElementById('formAction').value = 'add';
            document.getElementById('customerForm').reset();
            document.getElementById('customerId').value = '';
            document.getElementById('customerModal').classList.add('active');
        }

        function editCustomer(customer) {
            document.getElementById('modalTitle').textContent = 'Edit Customer';
            document.getElementById('formAction').value = 'update';
            document.getElementById('customerId').value = customer.id;
            document.getElementById('customerName').value = customer.name;
            document.getElementById('customerPhone').value = customer.phone || '';
            document.getElementById('customerModal').classList.add('active');
        }

        function openPaymentModal(customer) {
            document.getElementById('paymentCustomerId').value = customer.id;
            document.getElementById('paymentCustomerName').textContent = customer.name;
            document.getElementById('paymentCustomerBalance').textContent = formatCurrency(customer.balance);
            document.getElementById('paymentAmount').value = '';
            document.getElementById('paymentAmount').max = customer.balance;
            document.getElementById('paymentModal').classList.add('active');
        }

        async function viewCustomer(customer) {
            document.getElementById('viewCustomerName').textContent = customer.name;
            document.getElementById('viewCustomerPhone').textContent = customer.phone || 'N/A';
            
            const balanceElem = document.getElementById('viewCustomerBalance');
            balanceElem.textContent = formatCurrency(customer.balance);
            balanceElem.style.color = customer.balance > 0 ? 'var(--danger)' : 'var(--success)';

            // Fetch transaction history
            try {
                const response = await fetch(`../api/customer-transactions.php?customer_id=${customer.id}`);
                const result = await response.json();
                
                const historyDiv = document.getElementById('transactionHistory');
                
                if (result.success && result.transactions.length > 0) {
                    let html = '<div class="transaction-history"><h4 style="margin-bottom: 1rem;">Recent Transactions</h4>';
                    
                    result.transactions.forEach(transaction => {
                        const isPayment = transaction.type === 'credit_payment';
                        html += `
                            <div class="transaction-item">
                                <div>
                                    <div style="font-weight: 600;">
                                        ${isPayment ? '💰 Payment Received' : '🛒 Sale'}
                                    </div>
                                    <div class="transaction-date">${transaction.date}</div>
                                </div>
                                <div style="font-weight: 700; color: ${isPayment ? 'var(--success)' : 'var(--danger)'};">
                                    ${isPayment ? '-' : '+'}₹${parseFloat(transaction.amount).toFixed(2)}
                                </div>
                            </div>
                        `;
                    });
                    
                    html += '</div>';
                    historyDiv.innerHTML = html;
                } else {
                    historyDiv.innerHTML = '<div class="transaction-history"><p style="color: var(--text-soft); text-align: center; padding: 2rem;">No transaction history</p></div>';
                }
            } catch (error) {
                console.error('Error fetching transactions:', error);
            }

            document.getElementById('viewModal').classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function deleteCustomer(id, name) {
            if (confirm(`Are you sure you want to delete "${name}"?`)) {
                document.getElementById('deleteCustomerId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }

        function formatCurrency(amount) {
            return '₹' + parseFloat(amount).toFixed(2);
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const search = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#customersTable tr');
            
            rows.forEach(row => {
                const name = row.querySelector('.customer-name')?.textContent.toLowerCase() || '';
                const phone = row.cells[1]?.textContent.toLowerCase() || '';
                
                if (name.includes(search) || phone.includes(search)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Close modals on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Theme toggle function
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            document.querySelector('.sun-icon').classList.toggle('hidden');
            document.querySelector('.moon-icon').classList.toggle('hidden');
        }

        // Load saved theme
        window.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            
            if (savedTheme === 'dark') {
                document.querySelector('.sun-icon').classList.add('hidden');
                document.querySelector('.moon-icon').classList.remove('hidden');
            } else {
                document.querySelector('.sun-icon').classList.remove('hidden');
                document.querySelector('.moon-icon').classList.add('hidden');
            }
        });
    </script>
</body>
</html>