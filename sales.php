<?php
/**
 * ============================================
 * ERP-AI-PHP - Sales Management
 * ============================================
 * This file handles sales and invoicing operations.
 */

// Include configuration file
require_once 'config.php';

// Require login to access this page
requireLogin();

// Set page title
$pageTitle = 'Sales Management';

// Handle form submissions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$saleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Add/Edit Sale
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoiceNumber = sanitizeInput($conn, $_POST['invoice_number'] ?? '');
    $customerName = sanitizeInput($conn, $_POST['customer_name'] ?? '');
    $customerEmail = sanitizeInput($conn, $_POST['customer_email'] ?? '');
    $totalAmount = (float)($_POST['total_amount'] ?? 0);
    $paymentMethod = sanitizeInput($conn, $_POST['payment_method'] ?? 'cash');
    $paymentStatus = sanitizeInput($conn, $_POST['payment_status'] ?? 'pending');
    $saleDate = sanitizeInput($conn, $_POST['sale_date'] ?? date('Y-m-d'));
    $notes = sanitizeInput($conn, $_POST['notes'] ?? '');
    
    // Validation
    if (empty($invoiceNumber) || empty($customerName) || $totalAmount <= 0) {
        setFlashMessage('error', 'Invoice Number, Customer Name, and Total Amount are required fields.');
    } else {
        if ($action === 'edit' && $saleId > 0) {
            // Update existing sale
            $sql = "UPDATE sales SET invoice_number = ?, customer_name = ?, customer_email = ?, 
                    total_amount = ?, payment_method = ?, payment_status = ?, sale_date = ?, notes = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sssdsssi', $invoiceNumber, $customerName, $customerEmail, 
                             $totalAmount, $paymentMethod, $paymentStatus, $saleDate, $notes, $saleId);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Sale updated successfully!');
            } else {
                setFlashMessage('error', 'Failed to update sale: ' . $conn->error);
            }
            $stmt->close();
        } else {
            // Add new sale
            $userId = $_SESSION['user_id'];
            $sql = "INSERT INTO sales (invoice_number, customer_name, customer_email, total_amount, 
                    payment_method, payment_status, sale_date, notes, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sssdsssi', $invoiceNumber, $customerName, $customerEmail, 
                             $totalAmount, $paymentMethod, $paymentStatus, $saleDate, $notes, $userId);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Sale recorded successfully!');
            } else {
                setFlashMessage('error', 'Failed to record sale: ' . $conn->error);
            }
            $stmt->close();
        }
        
        header('Location: sales.php');
        exit();
    }
}

// Delete Sale
if ($action === 'delete' && $saleId > 0) {
    $sql = "DELETE FROM sales WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $saleId);
    
    if ($stmt->execute()) {
        setFlashMessage('success', 'Sale deleted successfully!');
    } else {
        setFlashMessage('error', 'Failed to delete sale: ' . $conn->error);
    }
    $stmt->close();
    
    header('Location: sales.php');
    exit();
}

// Get sale for editing
$editSale = null;
if ($action === 'edit' && $saleId > 0) {
    $sql = "SELECT * FROM sales WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $saleId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editSale = $result->fetch_assoc();
    $stmt->close();
}

// Get all sales
$sales = [];
$sql = "SELECT s.*, u.full_name as created_by_name 
        FROM sales s 
        LEFT JOIN users u ON s.created_by = u.id 
        ORDER BY s.sale_date DESC, s.created_at DESC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
}

// Calculate statistics
$totalSales = count($sales);
$totalRevenue = 0;
$paidRevenue = 0;
$pendingRevenue = 0;

foreach ($sales as $sale) {
    $totalRevenue += $sale['total_amount'];
    if ($sale['payment_status'] === 'paid') {
        $paidRevenue += $sale['total_amount'];
    } elseif ($sale['payment_status'] === 'pending') {
        $pendingRevenue += $sale['total_amount'];
    }
}

// Generate next invoice number
$nextInvoiceNumber = 'INV-' . date('Y') . '-' . str_pad($totalSales + 1, 3, '0', STR_PAD_LEFT);

// Include header
include 'header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><i class="bi bi-cart3 me-2"></i>Sales Management</h1>
        <p class="text-muted mb-0">Track sales and manage invoices</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#saleModal">
        <i class="bi bi-plus-lg me-2"></i>New Sale
    </button>
</div>

<!-- Sales Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $totalSales; ?></div>
                        <div class="stat-label">Total Sales</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon success me-3">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo formatCurrency($paidRevenue); ?></div>
                        <div class="stat-label">Paid Revenue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon warning me-3">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo formatCurrency($pendingRevenue); ?></div>
                        <div class="stat-label">Pending Revenue</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sales Table -->
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col">
                <h5 class="mb-0">Sales History</h5>
            </div>
            <div class="col-auto">
                <span class="badge bg-primary"><?php echo $totalSales; ?> Transactions</span>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($sales)): ?>
            <div class="text-center py-5">
                <i class="bi bi-cart-x display-1 text-muted"></i>
                <h4 class="mt-3 text-muted">No Sales Recorded</h4>
                <p class="text-muted">Start by recording your first sale transaction.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#saleModal">
                    <i class="bi bi-plus-lg me-2"></i>Record First Sale
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($sale['invoice_number']); ?></code>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($sale['customer_name']); ?></strong>
                                    <?php if (!empty($sale['customer_email'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($sale['customer_email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo formatDate($sale['sale_date'], 'M d, Y'); ?>
                                </td>
                                <td>
                                    <strong><?php echo formatCurrency($sale['total_amount']); ?></strong>
                                </td>
                                <td>
                                    <?php
                                    $methodIcons = [
                                        'cash' => 'bi-cash',
                                        'credit_card' => 'bi-credit-card',
                                        'bank_transfer' => 'bi-bank',
                                        'check' => 'bi-file-text'
                                    ];
                                    $methodLabels = [
                                        'cash' => 'Cash',
                                        'credit_card' => 'Credit Card',
                                        'bank_transfer' => 'Bank Transfer',
                                        'check' => 'Check'
                                    ];
                                    ?>
                                    <span class="badge bg-secondary">
                                        <i class="bi <?php echo $methodIcons[$sale['payment_method']] ?? 'bi-cash'; ?> me-1"></i>
                                        <?php echo $methodLabels[$sale['payment_method']] ?? ucfirst($sale['payment_method']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = 'bg-secondary';
                                    if ($sale['payment_status'] === 'paid') $statusClass = 'bg-success';
                                    elseif ($sale['payment_status'] === 'pending') $statusClass = 'bg-warning text-dark';
                                    elseif ($sale['payment_status'] === 'partial') $statusClass = 'bg-info';
                                    elseif ($sale['payment_status'] === 'cancelled') $statusClass = 'bg-danger';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($sale['payment_status']); ?></span>
                                </td>
                                <td class="text-end action-buttons">
                                    <a href="sales.php?action=edit&id=<?php echo $sale['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="sales.php?action=delete&id=<?php echo $sale['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirmDelete('Are you sure you want to delete this sale?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Sale Modal (Add/Edit) -->
<div class="modal fade" id="saleModal" tabindex="-1" aria-labelledby="saleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="saleModalLabel">
                    <?php echo $editSale ? 'Edit Sale' : 'Record New Sale'; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sales.php?action=<?php echo $editSale ? 'edit&id=' . $editSale['id'] : 'add'; ?>">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="invoice_number" class="form-label">Invoice Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="invoice_number" name="invoice_number" required
                                   value="<?php echo $editSale ? htmlspecialchars($editSale['invoice_number']) : $nextInvoiceNumber; ?>"
                                   placeholder="e.g., INV-2024-001">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="sale_date" class="form-label">Sale Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="sale_date" name="sale_date" required
                                   value="<?php echo $editSale ? $editSale['sale_date'] : date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="customer_name" class="form-label">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" required
                                   value="<?php echo $editSale ? htmlspecialchars($editSale['customer_name']) : ''; ?>"
                                   placeholder="Enter customer name">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="customer_email" class="form-label">Customer Email</label>
                            <input type="email" class="form-control" id="customer_email" name="customer_email"
                                   value="<?php echo $editSale ? htmlspecialchars($editSale['customer_email']) : ''; ?>"
                                   placeholder="customer@example.com">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="total_amount" class="form-label">Total Amount ($) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_amount" name="total_amount" 
                                   min="0" step="0.01" required
                                   value="<?php echo $editSale ? $editSale['total_amount'] : ''; ?>"
                                   placeholder="0.00">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="payment_method" class="form-label">Payment Method</label>
                            <select class="form-select" id="payment_method" name="payment_method">
                                <option value="cash" <?php echo $editSale && $editSale['payment_method'] === 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="credit_card" <?php echo $editSale && $editSale['payment_method'] === 'credit_card' ? 'selected' : ''; ?>>Credit Card</option>
                                <option value="bank_transfer" <?php echo $editSale && $editSale['payment_method'] === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                <option value="check" <?php echo $editSale && $editSale['payment_method'] === 'check' ? 'selected' : ''; ?>>Check</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="payment_status" class="form-label">Payment Status</label>
                            <select class="form-select" id="payment_status" name="payment_status">
                                <option value="pending" <?php echo $editSale && $editSale['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $editSale && $editSale['payment_status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="partial" <?php echo $editSale && $editSale['payment_status'] === 'partial' ? 'selected' : ''; ?>>Partial</option>
                                <option value="cancelled" <?php echo $editSale && $editSale['payment_status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"
                                  placeholder="Enter any additional notes"><?php echo $editSale ? htmlspecialchars($editSale['notes']) : ''; ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i><?php echo $editSale ? 'Update Sale' : 'Record Sale'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include footer
include 'footer.php';
?>
