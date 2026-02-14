<?php
// pages/billing.php
require_once '../config/database.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get all products for selection
$stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ? AND stock > 0 ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$products = $stmt->get_result();

// Get all customers for selection
$stmt = $conn->prepare("SELECT * FROM customers WHERE user_id = ? ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$customers = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Sale - ByaparDesk</title>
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

        /* ===== BILLING CONTAINER ===== */
        .billing-container {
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

        /* ===== MAIN BILLING AREA ===== */
        .billing-main {
            flex: 1;
            margin-left: 260px;
            padding: 2rem;
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
            background: var(--bg);
            min-height: 100vh;
        }

        /* ===== PRODUCTS SECTION ===== */
        .products-section {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 24px;
            padding: 1.5rem;
            height: fit-content;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text);
        }

        .section-header span {
            color: var(--text-soft);
            font-size: 0.875rem;
            background: var(--bg);
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            border: 1px solid var(--border);
        }

        .search-box {
            margin-bottom: 1.5rem;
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

        /* ===== PRODUCTS GRID ===== */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 1rem;
            max-height: calc(100vh - 250px);
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .product-item {
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 20px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }

        .product-item:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .product-image {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 16px;
            margin-bottom: 0.75rem;
            background: var(--surface);
        }

        .product-image-placeholder {
            width: 100%;
            height: 120px;
            background: var(--surface);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
        }

        .product-image-placeholder svg {
            width: 48px;
            height: 48px;
            color: var(--text-soft);
        }

        .product-item-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--text);
            font-size: 0.9375rem;
        }

        .product-item-price {
            color: var(--primary);
            font-weight: 700;
            font-size: 1.125rem;
            margin-bottom: 0.125rem;
        }

        .product-item-stock {
            font-size: 0.75rem;
            color: var(--text-soft);
        }

        /* ===== CART SECTION ===== */
        .cart-section {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 24px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .cart-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }

        .cart-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 1rem;
        }

        .customer-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 12px;
            color: var(--text);
            font-size: 0.875rem;
            cursor: pointer;
        }

        .customer-select:focus {
            outline: none;
            border-color: var(--primary);
        }

        /* ===== CART ITEMS ===== */
        .cart-items {
            flex: 1;
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 1.5rem;
            padding-right: 0.5rem;
        }

        .cart-item {
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 1rem;
            margin-bottom: 0.75rem;
        }

        .cart-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .cart-item-name {
            font-weight: 600;
            color: var(--text);
            font-size: 0.9375rem;
        }

        .remove-item {
            background: none;
            border: none;
            color: var(--text-soft);
            font-size: 1.25rem;
            cursor: pointer;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .remove-item:hover {
            background: var(--danger);
            color: white;
        }

        .cart-item-controls {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .qty-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 30px;
            padding: 0.25rem;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            color: var(--text);
            transition: all 0.2s;
        }

        .qty-btn:hover {
            background: var(--primary);
            color: white;
        }

        .qty-display {
            min-width: 30px;
            text-align: center;
            font-weight: 600;
            color: var(--text);
        }

        .cart-item-total {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.125rem;
        }

        .item-details {
            font-size: 0.75rem;
            color: var(--text-soft);
            margin-top: 0.25rem;
        }

        .item-details span {
            color: var(--primary);
        }

        /* ===== CART SUMMARY ===== */
        .cart-summary {
            border-top: 2px solid var(--border);
            padding-top: 1rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            color: var(--text-soft);
            font-size: 0.9375rem;
        }

        .summary-row.total {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text);
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid var(--border);
        }

        .summary-row.total span:last-child {
            color: var(--primary);
        }

        .payment-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: 12px;
            color: var(--text);
            font-size: 0.875rem;
            margin: 1rem 0;
            cursor: pointer;
        }

        .payment-select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .checkout-btn {
            width: 100%;
            padding: 1rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 16px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .checkout-btn:hover:not(:disabled) {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .checkout-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .clear-btn {
            width: 100%;
            padding: 0.875rem;
            background: transparent;
            border: 2px solid var(--border);
            border-radius: 16px;
            color: var(--text-soft);
            font-weight: 500;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: all 0.2s;
        }

        .clear-btn:hover {
            border-color: var(--danger);
            color: var(--danger);
        }

        /* ===== EMPTY CART ===== */
        .empty-cart {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-soft);
        }

        .empty-cart svg {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            opacity: 0.3;
            stroke: currentColor;
        }

        .empty-cart p {
            font-size: 0.9375rem;
            margin-bottom: 0.25rem;
        }

        .empty-cart small {
            font-size: 0.8125rem;
            color: var(--text-soft);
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
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: 24px;
            padding: 2rem;
            max-width: 400px;
            width: 100%;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-soft);
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--success);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
        }

        .success-icon svg {
            width: 48px;
            height: 48px;
            color: white;
        }

        .sale-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin: 1rem 0;
        }

        .modal-btn {
            width: 100%;
            padding: 1rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 1rem;
        }

        .modal-btn:hover {
            background: var(--primary-light);
        }

        /* ===== CUSTOM SCROLLBAR ===== */
        .products-grid::-webkit-scrollbar,
        .cart-items::-webkit-scrollbar {
            width: 6px;
        }

        .products-grid::-webkit-scrollbar-track,
        .cart-items::-webkit-scrollbar-track {
            background: var(--bg);
            border-radius: 10px;
        }

        .products-grid::-webkit-scrollbar-thumb,
        .cart-items::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

        .products-grid::-webkit-scrollbar-thumb:hover,
        .cart-items::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1000px) {
            .billing-main {
                grid-template-columns: 1fr;
                margin-left: 0;
                padding: 1rem;
            }
            .sidebar {
                display: none;
            }
        }/* ===== GLOBAL CUSTOM SCROLLBAR ===== */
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

    <div class="billing-container">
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

        <!-- Main Billing Area -->
        <div class="billing-main">
            <!-- Products Section -->
            <div class="products-section">
                <div class="section-header">
                    <h1>Products</h1>
                    <span><?php echo $products->num_rows; ?> items</span>
                </div>

                <div class="search-box">
                    <input type="text" id="searchInput" class="search-input" placeholder="🔍 Search products...">
                </div>

                <div class="products-grid" id="productsGrid">
                    <?php if ($products->num_rows > 0): ?>
                        <?php while ($product = $products->fetch_assoc()): ?>
                            <div class="product-item" onclick='addToCart(<?php echo json_encode($product); ?>)'>
                                <?php if ($product['image_path']): ?>
                                    <img src="../<?php echo htmlspecialchars($product['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="product-image">
                                <?php else: ?>
                                    <div class="product-image-placeholder">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <div class="product-item-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                <div class="product-item-price">₹<?php echo number_format($product['price'], 2); ?></div>
                                <div class="product-item-stock">Stock: <?php echo $product['stock']; ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: var(--text-soft);">
                            <p>No products found</p>
                            <a href="add_product.php" style="color: var(--primary);">Add your first product</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cart Section -->
            <div class="cart-section">
                <div class="cart-header">
                    <h2>Shopping Cart</h2>
                    <select id="customerId" class="customer-select">
                        <option value="">Walk-in Customer</option>
                        <?php while ($customer = $customers->fetch_assoc()): ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['name']); ?>
                                <?php if ($customer['balance'] > 0): ?>
                                    (Due: ₹<?php echo number_format($customer['balance'], 2); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="cart-items" id="cartItems">
                    <div class="empty-cart">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <p>Cart is empty</p>
                        <small>Click on products to add them</small>
                    </div>
                </div>

                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">₹0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Discount:</span>
                        <span id="discount">₹0.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span id="total">₹0.00</span>
                    </div>

                    <select id="paymentMethod" class="payment-select">
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                        <option value="credit">Credit (Khata)</option>
                    </select>

                    <button class="checkout-btn" onclick="checkout()" id="checkoutBtn" disabled>
                        Complete Sale
                    </button>
                    <button class="clear-btn" onclick="clearCart()">
                        Clear Cart
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Sale Completed!</h2>
                <button class="close-modal" onclick="closeSuccessModal()">&times;</button>
            </div>
            <div style="text-align: center;">
                <div class="success-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p style="color: var(--text-soft); margin-bottom: 0.5rem;">Sale amount</p>
                <div class="sale-amount" id="saleAmount">₹0.00</div>
                <button class="modal-btn" onclick="closeSuccessModal()">New Sale</button>
            </div>
        </div>
    </div>

    <script>
        // Keyboard shortcut: Ctrl+Enter to checkout
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        const checkoutBtn = document.getElementById('checkoutBtn');
        if (!checkoutBtn.disabled) {
            checkout();
        }
    }
});
        let cart = [];

        function addToCart(product) {
            const existingItem = cart.find(item => item.id === product.id);
            
            if (existingItem) {
                if (existingItem.quantity < product.stock) {
                    existingItem.quantity++;
                } else {
                    alert('Not enough stock!');
                    return;
                }
            } else {
                cart.push({
                    id: product.id,
                    name: product.name,
                    price: parseFloat(product.price),
                    discount: parseFloat(product.discount_percent) || 0,
                    stock: parseInt(product.stock),
                    quantity: 1
                });
            }
            
            renderCart();
        }

        function removeFromCart(productId) {
            cart = cart.filter(item => item.id !== productId);
            renderCart();
        }

        function updateQuantity(productId, change) {
            const item = cart.find(item => item.id === productId);
            if (item) {
                const newQty = item.quantity + change;
                if (newQty > 0 && newQty <= item.stock) {
                    item.quantity = newQty;
                } else if (newQty <= 0) {
                    removeFromCart(productId);
                    return;
                } else {
                    alert('Not enough stock!');
                    return;
                }
            }
            renderCart();
        }

        function calculateItemTotal(item) {
            const price = item.price;
            const discount = (price * item.discount) / 100;
            return (price - discount) * item.quantity;
        }

        function renderCart() {
            const cartItems = document.getElementById('cartItems');
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="empty-cart">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <p>Cart is empty</p>
                        <small>Click on products to add them</small>
                    </div>
                `;
                document.getElementById('checkoutBtn').disabled = true;
            } else {
                let html = '';
                let subtotal = 0;
                let totalDiscount = 0;

                cart.forEach(item => {
                    const itemTotal = calculateItemTotal(item);
                    const itemDiscount = (item.price * item.discount / 100) * item.quantity;
                    subtotal += item.price * item.quantity;
                    totalDiscount += itemDiscount;

                    html += `
                        <div class="cart-item">
                            <div class="cart-item-header">
                                <span class="cart-item-name">${item.name}</span>
                                <button class="remove-item" onclick="removeFromCart(${item.id})">&times;</button>
                            </div>
                            <div class="cart-item-controls">
                                <div class="qty-control">
                                    <button class="qty-btn" onclick="updateQuantity(${item.id}, -1)">−</button>
                                    <span class="qty-display">${item.quantity}</span>
                                    <button class="qty-btn" onclick="updateQuantity(${item.id}, 1)">+</button>
                                </div>
                                <div class="cart-item-total">₹${itemTotal.toFixed(2)}</div>
                            </div>
                            <div class="item-details">
                                ₹${item.price.toFixed(2)} × ${item.quantity}
                                ${item.discount > 0 ? `<span> (${item.discount}% off)</span>` : ''}
                            </div>
                        </div>
                    `;
                });

                cartItems.innerHTML = html;
                document.getElementById('checkoutBtn').disabled = false;

                const total = subtotal - totalDiscount;
                document.getElementById('subtotal').innerHTML = `₹${subtotal.toFixed(2)}`;
                document.getElementById('discount').innerHTML = `₹${totalDiscount.toFixed(2)}`;
                document.getElementById('total').innerHTML = `₹${total.toFixed(2)}`;
            }
        }

        function clearCart() {
            if (cart.length > 0 && confirm('Clear all items from cart?')) {
                cart = [];
                renderCart();
            }
        }

        async function checkout() {
            if (cart.length === 0) {
                alert('Cart is empty!');
                return;
            }

            const customerId = document.getElementById('customerId').value;
            const paymentMethod = document.getElementById('paymentMethod').value;

            let subtotal = 0;
            let totalDiscount = 0;
            cart.forEach(item => {
                subtotal += item.price * item.quantity;
                totalDiscount += (item.price * item.discount / 100) * item.quantity;
            });
            const total = subtotal - totalDiscount;

            const saleData = {
                customer_id: customerId || null,
                payment_method: paymentMethod,
                total: total,
                items: cart
            };

            try {
                const response = await fetch('../api/sales.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(saleData)
                });

                const result = await response.json();

                if (result.success) {
                    document.getElementById('saleAmount').textContent = `₹${total.toFixed(2)}`;
                    document.getElementById('successModal').classList.add('active');
                    cart = [];
                    renderCart();
                    document.getElementById('customerId').value = '';
                    document.getElementById('paymentMethod').value = 'cash';
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error processing sale: ' + error.message);
            }
        }

        function closeSuccessModal() {
            document.getElementById('successModal').classList.remove('active');
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const search = e.target.value.toLowerCase();
            const products = document.querySelectorAll('.product-item');
            
            products.forEach(product => {
                const name = product.querySelector('.product-item-name').textContent.toLowerCase();
                if (name.includes(search)) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });
        });

        // Close modal on outside click
        document.getElementById('successModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSuccessModal();
            }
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