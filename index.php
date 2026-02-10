<?php
/**
 * ============================================
 * ERP-AI-PHP - Dashboard
 * ============================================
 * This file displays the main dashboard with
 * summary statistics and recent activities.
 */

// Include configuration file
require_once 'config.php';

// Require login to access this page
requireLogin();

// Set page title
$pageTitle = 'Dashboard';

// Get dashboard statistics
$stats = [];

// Total products count
$sql = "SELECT COUNT(*) as count FROM products";
$result = $conn->query($sql);
$stats['total_products'] = $result->fetch_assoc()['count'];

// Total sales count
$sql = "SELECT COUNT(*) as count FROM sales";
$result = $conn->query($sql);
$stats['total_sales'] = $result->fetch_assoc()['count'];

// Total employees count
$sql = "SELECT COUNT(*) as count FROM employees";
$result = $conn->query($sql);
$stats['total_employees'] = $result->fetch_assoc()['count'];

// Total revenue
$sql = "SELECT SUM(total_amount) as total FROM sales WHERE payment_status = 'paid'";
$result = $conn->query($sql);
$stats['total_revenue'] = $result->fetch_assoc()['total'] ?? 0;

// Low stock products (quantity below reorder level)
$sql = "SELECT COUNT(*) as count FROM products WHERE quantity <= reorder_level";
$result = $conn->query($sql);
$stats['low_stock'] = $result->fetch_assoc()['count'];

// Pending payments
$sql = "SELECT COUNT(*) as count FROM sales WHERE payment_status = 'pending'";
$result = $conn->query($sql);
$stats['pending_payments'] = $result->fetch_assoc()['count'];

// Get recent sales (last 5)
$recentSales = [];
$sql = "SELECT s.*, u.full_name as created_by_name 
        FROM sales s 
        LEFT JOIN users u ON s.created_by = u.id 
        ORDER BY s.sale_date DESC, s.created_at DESC 
        LIMIT 5";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentSales[] = $row;
    }
}

// Get low stock products (first 5)
$lowStockProducts = [];
$sql = "SELECT * FROM products WHERE quantity <= reorder_level ORDER BY quantity ASC LIMIT 5";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $lowStockProducts[] = $row;
    }
}

// Get recent employees (last 5)
$recentEmployees = [];
$sql = "SELECT * FROM employees ORDER BY hire_date DESC LIMIT 5";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentEmployees[] = $row;
    }
}

// Include header
include 'header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0">Dashboard</h1>
        <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
    </div>
    <div>
        <span class="badge bg-primary fs-6"><?php echo date('l, F j, Y'); ?></span>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="bi bi-box"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $stats['total_products']; ?></div>
                        <div class="stat-label">Total Products</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon success me-3">
                        <i class="bi bi-cart-check"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $stats['total_sales']; ?></div>
                        <div class="stat-label">Total Sales</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon warning me-3">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo formatCurrency($stats['total_revenue']); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $stats['total_employees']; ?></div>
                        <div class="stat-label">Total Employees</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alert Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon warning me-3">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $stats['low_stock']; ?></div>
                        <div class="stat-label">Low Stock Items</div>
                    </div>
                </div>
                <?php if ($stats['low_stock'] > 0): ?>
                    <a href="inventory.php" class="btn btn-sm btn-warning mt-2">View Items</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="bi bi-clock"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $stats['pending_payments']; ?></div>
                        <div class="stat-label">Pending Payments</div>
                    </div>
                </div>
                <?php if ($stats['pending_payments'] > 0): ?>
                    <a href="sales.php" class="btn btn-sm btn-primary mt-2">View Sales</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities -->
<div class="row g-4">
    <!-- Recent Sales -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cart3 me-2"></i>Recent Sales</span>
                <a href="sales.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentSales)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-cart-x display-4"></i>
                        <p class="mb-0 mt-2">No sales recorded yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Invoice</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentSales as $sale): ?>
                                    <tr>
                                        <td>
                                            <small class="text-muted"><?php echo htmlspecialchars($sale['invoice_number']); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($sale['customer_name']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo formatCurrency($sale['total_amount']); ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Products -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-box-seam me-2"></i>Low Stock Alert</span>
                <a href="inventory.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($lowStockProducts)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle display-4 text-success"></i>
                        <p class="mb-0 mt-2">All products are well stocked</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockProducts as $product): ?>
                                    <tr>
                                        <td>
                                            <small><?php echo htmlspecialchars($product['name']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-danger"><?php echo $product['quantity']; ?></span>
                                        </td>
                                        <td>
                                            <small class="text-danger">Reorder</small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Employees -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-badge me-2"></i>Recent Hires</span>
                <a href="staff.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentEmployees)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-people display-4"></i>
                        <p class="mb-0 mt-2">No employees added yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentEmployees as $employee): ?>
                                    <tr>
                                        <td>
                                            <small><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></small>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($employee['position']); ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = 'bg-success';
                                            if ($employee['status'] === 'inactive') $statusClass = 'bg-secondary';
                                            elseif ($employee['status'] === 'on_leave') $statusClass = 'bg-warning';
                                            elseif ($employee['status'] === 'terminated') $statusClass = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($employee['status']); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'footer.php';
?>
