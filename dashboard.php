<?php
require_once 'config/database.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$shop_name = $_SESSION['shop_name'];

// Get today's sales
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE user_id = ? AND DATE(created_at) = ? AND type = 'sale'");
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$today_sales = $stmt->get_result()->fetch_assoc()['total'];

// Get this month's sales
$current_month = date('Y-m');
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE user_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ? AND type = 'sale'");
$stmt->bind_param("is", $user_id, $current_month);
$stmt->execute();
$month_sales = $stmt->get_result()->fetch_assoc()['total'];

// Get total products
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_products = $stmt->get_result()->fetch_assoc()['count'];

// Get total customers
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM customers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_customers = $stmt->get_result()->fetch_assoc()['count'];

// Get pending credit
$stmt = $conn->prepare("SELECT COALESCE(SUM(balance), 0) as total FROM customers WHERE user_id = ? AND balance > 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pending_credit = $stmt->get_result()->fetch_assoc()['total'];

// Get recent transactions
$stmt = $conn->prepare("
    SELECT t.*, c.name as customer_name 
    FROM transactions t
    LEFT JOIN customers c ON t.customer_id = c.id
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_transactions = $stmt->get_result();

// Get low stock products
$stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ? AND stock <= low_stock_alert ORDER BY stock ASC LIMIT 3");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$low_stock = $stmt->get_result();

/*function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}*/
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($shop_name); ?></title>
    <style>
        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(124, 77, 255, 0.3);
            border-radius: 10px;
            transition: background 0.3s ease;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(124, 77, 255, 0.5);
        }

        [data-theme="dark"] ::-webkit-scrollbar-thumb {
            background: rgba(157, 122, 255, 0.4);
        }

        [data-theme="dark"] ::-webkit-scrollbar-thumb:hover {
            background: rgba(157, 122, 255, 0.6);
        }

        /* Firefox */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(124, 77, 255, 0.3) transparent;
        }

        [data-theme="dark"] * {
            scrollbar-color: rgba(157, 122, 255, 0.4) transparent;
        }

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
            --accent: #4d7cff;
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
            --accent: #7a9dff;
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

        .dashboard {
            display: flex;
            min-height: 100vh;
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
            letter-spacing: -0.3px;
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

        .user-section {
            padding-top: 1.5rem;
            border-top: 2px solid var(--border);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--gradient);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .user-details h4 {
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
            color: var(--text);
        }

        .user-details p {
            font-size: 0.8rem;
            color: var(--text-soft);
        }

        .logout-btn {
            display: block;
            padding: 0.7rem;
            text-align: center;
            background: var(--hover);
            color: var(--text-soft);
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background: var(--danger);
            color: white;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 2rem 2.5rem;
        }

        /* ===== HEADER ===== */
        .header {
            margin-bottom: 2rem;
        }

        .header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            letter-spacing: -0.5px;
            margin-bottom: 0.25rem;
            color: var(--text);
        }

        .header h1 span {
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }

        .header-subtitle {
            color: var(--text-soft);
            font-size: 0.95rem;
        }

        /* ===== STATS GRID ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: var(--surface);
            padding: 1.2rem;
            border-radius: 16px;
            border: 2px solid var(--border);
            transition: all 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
            border-color: var(--primary);
        }

        .stat-card:first-child {
            background: linear-gradient(135deg, var(--primary-soft), transparent);
            border-left: 4px solid var(--primary);
        }

        .stat-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-soft);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            margin-bottom: 0.25rem;
            color: var(--text);
        }

        .stat-footer {
            font-size: 0.7rem;
            color: var(--text-soft);
        }

        /* ===== QUICK METRICS ===== */
        .quick-metrics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .metric {
            background: var(--surface);
            padding: 1rem 1.2rem;
            border-radius: 12px;
            border: 2px solid var(--border);
        }

        .metric-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--text-soft);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
            margin-bottom: 0.4rem;
        }

        .metric-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text);
        }

        .text-warning {
            color: var(--warning);
        }

        /* ===== MONTH PROGRESS ===== */
        .month-progress {
            background: var(--surface);
            padding: 1.2rem;
            border-radius: 16px;
            border: 2px solid var(--border);
            margin-bottom: 2rem;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            color: var(--text);
        }

        .progress-bar {
            height: 8px;
            background: var(--border);
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--gradient);
            border-radius: 10px;
            transition: width 0.3s;
        }

        /* ===== SECTION STYLES ===== */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.2rem;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            position: relative;
            padding-left: 12px;
            color: var(--text);
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 18px;
            background: var(--gradient);
            border-radius: 4px;
        }

        .view-link {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* ===== QUICK ACTIONS ===== */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .action-btn {
            padding: 1.2rem;
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 16px;
            text-align: center;
            text-decoration: none;
            color: var(--text);
            font-weight: 500;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .action-btn:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
            background: var(--hover);
        }

        .action-btn:first-child {
            background: var(--gradient);
            color: white;
            border: none;
        }

        .action-btn:first-child svg {
            color: white;
        }

        .action-btn svg {
            width: 24px;
            height: 24px;
            color: var(--primary);
        }

        /* ===== PRODUCT SUMMARY ===== */
        .product-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.2rem;
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 16px;
            margin-bottom: 1.5rem;
        }

        .total-products .number {
            font-size: 1.5rem;
            font-weight: 700;
            display: block;
            line-height: 1.2;
            color: var(--text);
        }

        .total-products .label {
            font-size: 0.75rem;
            color: var(--text-soft);
        }

        .quick-add {
            padding: 0.5rem 1rem;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: background 0.2s;
        }

        .quick-add:hover {
            background: var(--primary-light);
        }

        /* ===== CUSTOMER SUMMARY ===== */
        .customer-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.2rem;
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 16px;
            margin-bottom: 1.5rem;
        }

        .total-customers .number {
            font-size: 1.5rem;
            font-weight: 700;
            display: block;
            line-height: 1.2;
            color: var(--text);
        }

        .total-customers .label {
            font-size: 0.75rem;
            color: var(--text-soft);
        }

        .credit-amount {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--warning);
        }

        /* ===== TRANSACTIONS ===== */
        .transactions-card {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem 0;
            border-bottom: 2px solid var(--border);
        }

        .transaction-item:last-child {
            border-bottom: none;
        }

        .transaction-info h4 {
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 0.2rem;
            color: var(--text);
        }

        .transaction-info p {
            font-size: 0.75rem;
            color: var(--text-soft);
        }

        .transaction-amount {
            font-weight: 600;
            font-size: 1rem;
            color: var(--text);
        }

        .amount-positive {
            color: var(--success);
        }

        /* ===== LOW STOCK ===== */
        .low-stock-card {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 1.2rem;
        }

        .alert-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem;
            background: rgba(239, 68, 68, 0.1);
            border: 2px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            margin-bottom: 0.5rem;
        }

        .alert-item:last-child {
            margin-bottom: 0;
        }

        .product-name {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text);
        }

        .stock-count {
            font-size: 0.75rem;
            padding: 0.2rem 0.5rem;
            background: var(--danger);
            color: white;
            border-radius: 20px;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 2.5rem 1rem;
        }

        .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--text-soft);
        }

        .empty-state p {
            font-size: 0.85rem;
            color: var(--text-soft);
            margin-bottom: 1rem;
        }

        .btn-empty {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 900px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
            }
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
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

    <div class="dashboard">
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
    <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        Dashboard
    </a>

    <!-- New Sale -->
    <a href="pages/billing.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'billing.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Sale
    </a>

    <!-- Products -->
    <a href="pages/products.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
        </svg>
        Products
    </a>

    <!-- Customers -->
    <a href="pages/customers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        Customers
    </a>

    <!-- ADD EXPENSE - NEW -->
    <a href="pages/add_expense.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_expense.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        Add Expense
    </a>

    <!-- Reports -->
    <a href="pages/reports.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        Reports
    </a>
</nav>

            <div class="user-section">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($shop_name, 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($shop_name); ?></h4>
                        <p><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Welcome back, <span><?php echo htmlspecialchars($_SESSION['username']); ?></span> 👋</h1>
                <p class="header-subtitle"><?php echo date('l, F j, Y'); ?> · Here's your shop summary</p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Today's Sales</div>
                    <div class="stat-value"><?php echo formatCurrency($today_sales); ?></div>
                    <div class="stat-footer">vs yesterday</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">This Month</div>
                    <div class="stat-value"><?php echo formatCurrency($month_sales); ?></div>
                    <div class="stat-footer"><?php echo date('F'); ?> total</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Products</div>
                    <div class="stat-value"><?php echo $total_products; ?></div>
                    <div class="stat-footer">in inventory</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Customers</div>
                    <div class="stat-value"><?php echo $total_customers; ?></div>
                    <div class="stat-footer">registered</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Credit Due</div>
                    <div class="stat-value"><?php echo formatCurrency($pending_credit); ?></div>
                    <div class="stat-footer">from khata</div>
                </div>
            </div>

            <!-- Quick Metrics -->
            <div class="quick-metrics">
                <div class="metric">
                    <span class="metric-label">Avg. Sale</span>
                    <span class="metric-value"><?php echo formatCurrency($month_sales > 0 ? round($month_sales / date('t')) : 0); ?></span>
                </div>
                <div class="metric">
                    <span class="metric-label">Today's Count</span>
                    <span class="metric-value"><?php echo $recent_transactions->num_rows; ?> transactions</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Low Stock</span>
                    <span class="metric-value <?php echo $low_stock->num_rows > 0 ? 'text-warning' : ''; ?>">
                        <?php echo $low_stock->num_rows; ?> items
                    </span>
                </div>
            </div>

            <!-- Month Progress -->
            <div class="month-progress">
                <div class="progress-label">
                    <span>Month progress</span>
                    <span><?php echo date('j'); ?>/<?php echo date('t'); ?> days · <?php echo round((date('j') / date('t')) * 100); ?>%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo (date('j') / date('t')) * 100; ?>%"></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="section-header">
                <h2 class="section-title">Quick Actions</h2>
            </div>
            <div class="quick-actions">
                <a href="pages/billing.php" class="action-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>New Sale</span>
                </a>
                <a href="pages/products.php" class="action-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    <span>Add Product</span>
                </a>
                <a href="pages/customers.php" class="action-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    <span>Add Customer</span>
                </a>
                <a href="pages/reports.php" class="action-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>View Reports</span>
                </a>
            </div>

            <!-- Product Summary -->
            <div class="section-header">
                <h2 class="section-title">Inventory</h2>
                <a href="pages/products.php" class="view-link">View all →</a>
            </div>
            <div class="product-summary">
                <div class="total-products">
                    <span class="number"><?php echo $total_products; ?></span>
                    <span class="label">total products</span>
                </div>
                <a href="pages/products.php" class="quick-add">+ Add Product</a>
            </div>

            <!-- Customer Summary -->
            <div class="section-header">
                <h2 class="section-title">Customers</h2>
                <a href="pages/customers.php" class="view-link">View all →</a>
            </div>
            <div class="customer-summary">
                <div class="total-customers">
                    <span class="number"><?php echo $total_customers; ?></span>
                    <span class="label">total customers</span>
                </div>
                <div class="credit-amount"><?php echo formatCurrency($pending_credit); ?> due</div>
            </div>

            <!-- Recent Transactions -->
            <div class="section-header">
                <h2 class="section-title">Recent Transactions</h2>
            </div>
            <div class="transactions-card">
                <?php if ($recent_transactions->num_rows > 0): ?>
                    <?php while ($t = $recent_transactions->fetch_assoc()): ?>
                        <div class="transaction-item">
                            <div class="transaction-info">
                                <h4>
                                    <?php 
                                    if ($t['type'] == 'sale') echo 'Sale';
                                    elseif ($t['type'] == 'credit_payment') echo 'Payment';
                                    else echo ucfirst($t['type']);
                                    ?>
                                    <?php if ($t['customer_name']): ?> · <?php echo htmlspecialchars($t['customer_name']); ?><?php endif; ?>
                                </h4>
                                <p><?php echo date('M d, h:i A', strtotime($t['created_at'])); ?></p>
                            </div>
                            <div class="transaction-amount <?php echo $t['type'] == 'sale' ? 'amount-positive' : ''; ?>">
                                <?php echo formatCurrency($t['amount']); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No transactions yet</h3>
                        <p>Start by adding your first sale</p>
                        <a href="pages/billing.php" class="btn-empty">Create Sale</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Low Stock Alert -->
            <?php if ($low_stock->num_rows > 0): ?>
                <div class="section-header">
                    <h2 class="section-title">Low Stock Alert</h2>
                </div>
                <div class="low-stock-card">
                    <?php while ($p = $low_stock->fetch_assoc()): ?>
                        <div class="alert-item">
                            <span class="product-name"><?php echo htmlspecialchars($p['name']); ?></span>
                            <span class="stock-count"><?php echo $p['stock']; ?> left</span>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Toggle icons
            document.querySelector('.sun-icon').classList.toggle('hidden');
            document.querySelector('.moon-icon').classList.toggle('hidden');
        }

        // Load saved theme on page load
        window.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            
            // Set correct icon visibility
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