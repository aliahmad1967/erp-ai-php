<?php
/**
 * ============================================
 * ERP-AI-PHP - Inventory Management
 * ============================================
 * This file handles CRUD operations for products.
 */

// Include configuration file
require_once 'config.php';

// Require login to access this page
requireLogin();

// Set page title
$pageTitle = 'Inventory Management';

// Handle form submissions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get all categories for dropdown
$categories = [];
$sql = "SELECT * FROM categories WHERE status = 'active' ORDER BY name ASC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Add/Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sku = sanitizeInput($conn, $_POST['sku'] ?? '');
    $name = sanitizeInput($conn, $_POST['name'] ?? '');
    $description = sanitizeInput($conn, $_POST['description'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $unitPrice = (float)($_POST['unit_price'] ?? 0);
    $reorderLevel = (int)($_POST['reorder_level'] ?? 10);
    $supplier = sanitizeInput($conn, $_POST['supplier'] ?? '');
    
    // Validation
    if (empty($sku) || empty($name) || $categoryId <= 0) {
        setFlashMessage('error', 'SKU, Name, and Category are required fields.');
    } else {
        if ($action === 'edit' && $productId > 0) {
            // Update existing product
            $sql = "UPDATE products SET sku = ?, name = ?, description = ?, category_id = ?, 
                    quantity = ?, unit_price = ?, reorder_level = ?, supplier = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sssidisi', $sku, $name, $description, $categoryId, 
                             $quantity, $unitPrice, $reorderLevel, $supplier, $productId);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Product updated successfully!');
            } else {
                setFlashMessage('error', 'Failed to update product: ' . $conn->error);
            }
            $stmt->close();
        } else {
            // Add new product
            $sql = "INSERT INTO products (sku, name, description, category_id, quantity, unit_price, reorder_level, supplier) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sssidis', $sku, $name, $description, $categoryId, 
                             $quantity, $unitPrice, $reorderLevel, $supplier);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Product added successfully!');
            } else {
                setFlashMessage('error', 'Failed to add product: ' . $conn->error);
            }
            $stmt->close();
        }
        
        header('Location: inventory.php');
        exit();
    }
}

// Delete Product
if ($action === 'delete' && $productId > 0) {
    $sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $productId);
    
    if ($stmt->execute()) {
        setFlashMessage('success', 'Product deleted successfully!');
    } else {
        setFlashMessage('error', 'Failed to delete product: ' . $conn->error);
    }
    $stmt->close();
    
    header('Location: inventory.php');
    exit();
}

// Get product for editing
$editProduct = null;
if ($action === 'edit' && $productId > 0) {
    $sql = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editProduct = $result->fetch_assoc();
    $stmt->close();
}

// Get all products with category names
$products = [];
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.name ASC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Include header
include 'header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><i class="bi bi-box me-2"></i>Inventory Management</h1>
        <p class="text-muted mb-0">Manage your product inventory</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal">
        <i class="bi bi-plus-lg me-2"></i>Add Product
    </button>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col">
                <h5 class="mb-0">Product List</h5>
            </div>
            <div class="col-auto">
                <span class="badge bg-primary"><?php echo count($products); ?> Products</span>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="bi bi-box-seam display-1 text-muted"></i>
                <h4 class="mt-3 text-muted">No Products Found</h4>
                <p class="text-muted">Start by adding your first product to the inventory.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal">
                    <i class="bi bi-plus-lg me-2"></i>Add First Product
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Supplier</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($product['sku']); ?></code>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    <?php if (!empty($product['description'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span>
                                </td>
                                <td>
                                    <?php if ($product['quantity'] <= $product['reorder_level']): ?>
                                        <span class="badge bg-danger"><?php echo $product['quantity']; ?></span>
                                    <?php elseif ($product['quantity'] <= $product['reorder_level'] * 2): ?>
                                        <span class="badge bg-warning text-dark"><?php echo $product['quantity']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?php echo $product['quantity']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo formatCurrency($product['unit_price']); ?></strong>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($product['supplier'] ?? 'N/A'); ?></small>
                                </td>
                                <td>
                                    <?php if ($product['quantity'] <= $product['reorder_level']): ?>
                                        <span class="badge bg-danger">Low Stock</span>
                                    <?php elseif ($product['quantity'] <= $product['reorder_level'] * 2): ?>
                                        <span class="badge bg-warning text-dark">Warning</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end action-buttons">
                                    <a href="inventory.php?action=edit&id=<?php echo $product['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="inventory.php?action=delete&id=<?php echo $product['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirmDelete('Are you sure you want to delete this product?');">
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

<!-- Product Modal (Add/Edit) -->
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalLabel">
                    <?php echo $editProduct ? 'Edit Product' : 'Add New Product'; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="inventory.php?action=<?php echo $editProduct ? 'edit&id=' . $editProduct['id'] : 'add'; ?>">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="sku" class="form-label">SKU <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sku" name="sku" required
                                   value="<?php echo $editProduct ? htmlspecialchars($editProduct['sku']) : ''; ?>"
                                   placeholder="e.g., SKU-001">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo $editProduct && $editProduct['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($categories)): ?>
                                <small class="text-danger">No categories available. <a href="categories.php">Add categories first</a>.</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required
                               value="<?php echo $editProduct ? htmlspecialchars($editProduct['name']) : ''; ?>"
                               placeholder="Enter product name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  placeholder="Enter product description"><?php echo $editProduct ? htmlspecialchars($editProduct['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="0"
                                   value="<?php echo $editProduct ? $editProduct['quantity'] : 0; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="unit_price" class="form-label">Unit Price ($)</label>
                            <input type="number" class="form-control" id="unit_price" name="unit_price" 
                                   min="0" step="0.01" required
                                   value="<?php echo $editProduct ? $editProduct['unit_price'] : ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="reorder_level" class="form-label">Reorder Level</label>
                            <input type="number" class="form-control" id="reorder_level" name="reorder_level" 
                                   min="0" value="<?php echo $editProduct ? $editProduct['reorder_level'] : 10; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="supplier" class="form-label">Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier"
                               value="<?php echo $editProduct ? htmlspecialchars($editProduct['supplier']) : ''; ?>"
                               placeholder="Enter supplier name">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i><?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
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
