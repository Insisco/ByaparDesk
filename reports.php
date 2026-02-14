<?php
// pages/reports.php
require_once '../config/database.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$shop_name = $_SESSION['shop_name'];

// Date filter handling
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$start_date = '';
$end_date = date('Y-m-d');

switch($filter) {
    case 'today':
        $start_date = date('Y-m-d');
        break;
    case 'yesterday':
        $start_date = date('Y-m-d', strtotime('-1 day'));
        $end_date = date('Y-m-d', strtotime('-1 day'));
        break;
    case 'last7days':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        break;
    case 'last30days':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        break;
    case 'thismonth':
        $start_date = date('Y-m-01');
        break;
    case 'lastmonth':
        $start_date = date('Y-m-01', strtotime('first day of last month'));
        $end_date = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'custom':
        $start_date = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d', strtotime('-30 days'));
        $end_date = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');
        break;
}

// Get total sales for period
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM transactions 
    WHERE user_id = ? AND type = 'sale' 
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$total_sales = $stmt->get_result()->fetch_assoc()['total'];

// Get transaction count
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM transactions 
    WHERE user_id = ? AND type = 'sale' 
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$transaction_count = $stmt->get_result()->fetch_assoc()['count'];

// Get average transaction
$avg_transaction = $transaction_count > 0 ? $total_sales / $transaction_count : 0;

// Get sales by payment method
$stmt = $conn->prepare("
    SELECT payment_method, COALESCE(SUM(amount), 0) as total, COUNT(*) as count
    FROM transactions 
    WHERE user_id = ? AND type = 'sale' 
    AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY payment_method
");
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$payment_methods = $stmt->get_result();

// Get top 5 selling products
$stmt = $conn->prepare("
    SELECT p.name, p.price, SUM(si.quantity) as total_qty, SUM(si.quantity * si.price_per_unit) as revenue
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    JOIN transactions t ON si.transaction_id = t.id
    WHERE t.user_id = ? AND DATE(t.created_at) BETWEEN ? AND ?
    GROUP BY si.product_id
    ORDER BY total_qty DESC
    LIMIT 5
");
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$top_products = $stmt->get_result();

// Get top 5 customers
$stmt = $conn->prepare("
    SELECT c.name, c.phone, COUNT(t.id) as purchase_count, COALESCE(SUM(t.amount), 0) as total_spent
    FROM customers c
    LEFT JOIN transactions t ON c.id = t.customer_id AND t.type = 'sale'
    WHERE c.user_id = ? AND DATE(t.created_at) BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total_spent DESC
    LIMIT 5
");
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$top_customers = $stmt->get_result();

// Get daily sales for chart (last 7 days)
$stmt = $conn->prepare("
    SELECT DATE(created_at) as date, COALESCE(SUM(amount), 0) as total
    FROM transactions
    WHERE user_id = ? AND type = 'sale' 
    AND DATE(created_at) >= DATE_SUB(?, INTERVAL 6 DAY)
    AND DATE(created_at) <= ?
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$stmt->bind_param("iss", $user_id, $end_date, $end_date);
$stmt->execute();
$daily_sales_result = $stmt->get_result();

// Process daily sales into array
$daily_sales = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days", strtotime($end_date)));
    $daily_sales[$date] = 0;
}
while ($row = $daily_sales_result->fetch_assoc()) {
    $daily_sales[$row['date']] = $row['total'];
}

// Get low stock products
$stmt = $conn->prepare("
    SELECT name, stock, low_stock_alert, price
    FROM products 
    WHERE user_id = ? AND stock <= low_stock_alert 
    ORDER BY stock ASC 
    LIMIT 10
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$low_stock = $stmt->get_result();

// Get credit summary
$stmt = $conn->prepare("
    SELECT COUNT(*) as customer_count, COALESCE(SUM(balance), 0) as total_credit
    FROM customers 
    WHERE user_id = ? AND balance > 0
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$credit_summary = $stmt->get_result()->fetch_assoc();


?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - ByaparDesk</title>
    <style>
        /* ===== THEME VARIABLES ===== */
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
            font-family: -apple-system, BlinkMacSystemFont, 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            transition: background 0.2s, color 0.2s;
        }

        /* ===== SIDEBAR STYLES ===== */
        .sidebar {
            width: 260px;
            background: var(--surface);
            border-right: 2px solid var(--border);
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            transition: background 0.2s, border-color 0.2s;
            z-index: 100;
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
            margin-left: 260px;
            padding: 2rem;
        }

        /* ===== THEME TOGGLE ===== */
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

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
        }

        /* ===== FILTER SECTION ===== */
        .filter-section {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 16px;
            border: 2px solid var(--border);
            margin-bottom: 2rem;
        }

        .filter-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.6rem 1.2rem;
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 10px;
            color: var(--text-soft);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .filter-btn:hover {
            border-color: var(--primary);
            color: var(--text);
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* ===== STATS GRID ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 16px;
            border: 2px solid var(--border);
        }

        .stat-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-soft);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.75rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.5rem;
        }

        .stat-subtitle {
            font-size: 0.85rem;
            color: var(--text-soft);
        }

        /* ===== CHART CARD ===== */
        .chart-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 16px;
            border: 2px solid var(--border);
            margin-bottom: 2rem;
        }

        .chart-header {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text);
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        .bar-chart {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            height: 100%;
            gap: 1rem;
        }

        .bar-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .bar {
            width: 100%;
            background: var(--gradient);
            border-radius: 8px 8px 0 0;
            transition: all 0.3s;
            position: relative;
        }

        .bar:hover {
            opacity: 0.8;
        }

        .bar-value {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
        }

        .bar-label {
            font-size: 0.75rem;
            color: var(--text-soft);
            font-weight: 500;
        }

        /* ===== REPORT GRID ===== */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-card {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
        }

        .report-header {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
            color: var(--text);
        }

        .report-table {
            width: 100%;
        }

        .report-table th {
            text-align: left;
            padding: 0.75rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-soft);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }

        .report-table td {
            padding: 0.75rem 0.5rem;
            font-size: 0.9rem;
            color: var(--text);
            border-bottom: 1px solid var(--border);
        }

        .report-table tr:last-child td {
            border-bottom: none;
        }

        /* ===== BADGES ===== */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .badge-warning {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }

        .badge-danger {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-soft);
        }

        .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.3;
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
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .report-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 640px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .filter-buttons {
                flex-direction: column;
            }
            .filter-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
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
            <a href="../dashboard.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>

            <!-- New Sale -->
            <a href="billing.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                New Sale
            </a>

            <!-- Products -->
            <a href="products.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                Products
            </a>

            <!-- Customers -->
            <a href="customers.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Customers
            </a>

            <!-- Add Expense -->
            <a href="add_expense.php" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Add Expense
            </a>

            <!-- Reports (active) -->
            <a href="reports.php" class="nav-item active">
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
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>
    </aside>

    <!-- Theme Toggle -->
    <button class="theme-toggle" onclick="toggleTheme()">
        <svg class="theme-icon sun-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <svg class="theme-icon moon-icon hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
        </svg>
    </button>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">📊 Business Reports</h1>
        </div>

        <!-- Date Filter -->
        <div class="filter-section">
            <div class="filter-buttons">
                <a href="?filter=today" class="filter-btn <?php echo $filter == 'today' ? 'active' : ''; ?>">Today</a>
                <a href="?filter=yesterday" class="filter-btn <?php echo $filter == 'yesterday' ? 'active' : ''; ?>">Yesterday</a>
                <a href="?filter=last7days" class="filter-btn <?php echo $filter == 'last7days' ? 'active' : ''; ?>">Last 7 Days</a>
                <a href="?filter=last30days" class="filter-btn <?php echo $filter == 'last30days' ? 'active' : ''; ?>">Last 30 Days</a>
                <a href="?filter=thismonth" class="filter-btn <?php echo $filter == 'thismonth' ? 'active' : ''; ?>">This Month</a>
                <a href="?filter=lastmonth" class="filter-btn <?php echo $filter == 'lastmonth' ? 'active' : ''; ?>">Last Month</a>
            </div>
        </div>

        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Sales</div>
                <div class="stat-value"><?php echo formatCurrency($total_sales); ?></div>
                <div class="stat-subtitle"><?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d', strtotime($end_date)); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Transactions</div>
                <div class="stat-value"><?php echo $transaction_count; ?></div>
                <div class="stat-subtitle">Total orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Avg. Transaction</div>
                <div class="stat-value"><?php echo formatCurrency($avg_transaction); ?></div>
                <div class="stat-subtitle">Per sale</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending Credit</div>
                <div class="stat-value"><?php echo formatCurrency($credit_summary['total_credit']); ?></div>
                <div class="stat-subtitle"><?php echo $credit_summary['customer_count']; ?> customers</div>
            </div>
        </div>

        <!-- Sales Chart -->
        <div class="chart-card">
            <div class="chart-header">Daily Sales (Last 7 Days)</div>
            <div class="chart-container">
                <div class="bar-chart">
                    <?php 
                    $max_sale = max($daily_sales);
                    if ($max_sale == 0) $max_sale = 1; // Prevent division by zero
                    foreach ($daily_sales as $date => $amount): 
                        $height = ($amount / $max_sale) * 100;
                    ?>
                        <div class="bar-item">
                            <div class="bar" style="height: <?php echo $height; ?>%;">
                                <span class="bar-value"><?php echo formatCurrency($amount); ?></span>
                            </div>
                            <span class="bar-label"><?php echo date('M d', strtotime($date)); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Reports Grid -->
        <div class="report-grid">
            <!-- Top Products -->
            <div class="report-card">
                <div class="report-header">🔥 Top Selling Products</div>
                <?php if ($top_products->num_rows > 0): ?>
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty Sold</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = $top_products->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td><?php echo $p['total_qty']; ?></td>
                                    <td><?php echo formatCurrency($p['revenue']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📦</div>
                        <p>No sales data for this period</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Top Customers -->
            <div class="report-card">
                <div class="report-header">👥 Top Customers</div>
                <?php if ($top_customers->num_rows > 0): ?>
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($c = $top_customers->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['name']); ?></td>
                                    <td><?php echo $c['purchase_count']; ?></td>
                                    <td><?php echo formatCurrency($c['total_spent']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">👤</div>
                        <p>No customer data for this period</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Payment Methods -->
            <div class="report-card">
                <div class="report-header">💳 Payment Methods</div>
                <?php if ($payment_methods->num_rows > 0): ?>
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Method</th>
                                <th>Transactions</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($pm = $payment_methods->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-success">
                                            <?php echo ucfirst($pm['payment_method'] ?? 'cash'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $pm['count']; ?></td>
                                    <td><?php echo formatCurrency($pm['total']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">💰</div>
                        <p>No payment data for this period</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Low Stock Alert -->
            <div class="report-card">
                <div class="report-header">⚠️ Low Stock Products</div>
                <?php if ($low_stock->num_rows > 0): ?>
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Stock</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($ls = $low_stock->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ls['name']); ?></td>
                                    <td><?php echo $ls['stock']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $ls['stock'] == 0 ? 'badge-danger' : 'badge-warning'; ?>">
                                            <?php echo $ls['stock'] == 0 ? 'Out of Stock' : 'Low Stock'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">✅</div>
                        <p>All products are well stocked!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            document.querySelector('.sun-icon').classList.toggle('hidden');
            document.querySelector('.moon-icon').classList.toggle('hidden');
        }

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