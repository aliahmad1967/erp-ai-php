<?php
/**
 * ============================================
 * ERP-AI-PHP - Categories Management
 * ============================================
 * This file handles CRUD operations for product categories.
 */

// Include configuration file
require_once 'config.php';

// Require login to access this page
requireLogin();

// Set page title
$pageTitle = 'Categories Management';

// Handle form submissions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Add/Edit Category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($conn, $_POST['name'] ?? '');
    $description = sanitizeInput($conn, $_POST['description'] ?? '');
    $status = sanitizeInput($conn, $_POST['status'] ?? 'active');
    
    // Validation
    if (empty($name)) {
        setFlashMessage('error', 'Category name is required.');
    } else {
        if ($action === 'edit' && $categoryId > 0) {
            // Update existing category
            $sql = "UPDATE categories SET name = ?, description = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sssi', $name, $description, $status, $categoryId);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Category updated successfully!');
            } else {
                setFlashMessage('error', 'Failed to update category: ' . $conn->error);
            }
            $stmt->close();
        } else {
            // Add new category
            $sql = "INSERT INTO categories (name, description, status) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sss', $name, $description, $status);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Category added successfully!');
            } else {
                setFlashMessage('error', 'Failed to add category: ' . $conn->error);
            }
            $stmt->close();
        }
        
        header('Location: categories.php');
        exit();
    }
}

// Delete Category
if ($action === 'delete' && $categoryId > 0) {
    // Check if category has products
    $checkSql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param('i', $categoryId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $row = $result->fetch_assoc();
    $checkStmt->close();
    
    if ($row['count'] > 0) {
        setFlashMessage('error', 'Cannot delete category. It has ' . $row['count'] . ' product(s) associated with it.');
    } else {
        $sql = "DELETE FROM categories WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $categoryId);
        
        if ($stmt->execute()) {
            setFlashMessage('success', 'Category deleted successfully!');
        } else {
            setFlashMessage('error', 'Failed to delete category: ' . $conn->error);
        }
        $stmt->close();
    }
    
    header('Location: categories.php');
    exit();
}

// Get category for editing
$editCategory = null;
if ($action === 'edit' && $categoryId > 0) {
    $sql = "SELECT * FROM categories WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editCategory = $result->fetch_assoc();
    $stmt->close();
}

// Get all categories
$categories = [];
$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count 
        FROM categories c 
        ORDER BY c.name ASC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Calculate statistics
$totalCategories = count($categories);
$activeCategories = 0;
$totalProductsInCategories = 0;

foreach ($categories as $category) {
    if ($category['status'] === 'active') {
        $activeCategories++;
    }
    $totalProductsInCategories += $category['product_count'];
}

// Include header
include 'header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><i class="bi bi-tags me-2"></i>Categories Management</h1>
        <p class="text-muted mb-0">Manage product categories for inventory organization</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
        <i class="bi bi-plus-lg me-2"></i>Add Category
    </button>
</div>

<!-- Categories Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="bi bi-tags-fill"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $totalCategories; ?></div>
                        <div class="stat-label">Total Categories</div>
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
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $activeCategories; ?></div>
                        <div class="stat-label">Active Categories</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info me-3">
                        <i class="bi bi-box"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $totalProductsInCategories; ?></div>
                        <div class="stat-label">Products Categorized</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Categories Table -->
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col">
                <h5 class="mb-0">Category List</h5>
            </div>
            <div class="col-auto">
                <span class="badge bg-primary"><?php echo $totalCategories; ?> Categories</span>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($categories)): ?>
            <div class="text-center py-5">
                <i class="bi bi-tags display-1 text-muted"></i>
                <h4 class="mt-3 text-muted">No Categories Found</h4>
                <p class="text-muted">Start by adding your first category to organize your products.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
                    <i class="bi bi-plus-lg me-2"></i>Add First Category
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php 
                                        $desc = htmlspecialchars($category['description'] ?? 'No description');
                                        echo strlen($desc) > 50 ? substr($desc, 0, 50) . '...' : $desc;
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <i class="bi bi-box me-1"></i><?php echo $category['product_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = $category['status'] === 'active' ? 'bg-success' : 'bg-secondary';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($category['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo formatDate($category['created_at'], 'M d, Y'); ?></small>
                                </td>
                                <td class="text-end action-buttons">
                                    <a href="categories.php?action=edit&id=<?php echo $category['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="categories.php?action=delete&id=<?php echo $category['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirmDelete('Are you sure you want to delete this category?<?php echo $category['product_count'] > 0 ? ' This category has ' . $category['product_count'] . ' product(s) and cannot be deleted.' : ''; ?>');"
                                       <?php echo $category['product_count'] > 0 ? 'disabled' : ''; ?>>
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

<!-- Category Modal (Add/Edit) -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalLabel">
                    <?php echo $editCategory ? 'Edit Category' : 'Add New Category'; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="categories.php?action=<?php echo $editCategory ? 'edit&id=' . $editCategory['id'] : 'add'; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required
                               value="<?php echo $editCategory ? htmlspecialchars($editCategory['name']) : ''; ?>"
                               placeholder="e.g., Electronics">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  placeholder="Enter category description"><?php echo $editCategory ? htmlspecialchars($editCategory['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?php echo $editCategory && $editCategory['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $editCategory && $editCategory['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i><?php echo $editCategory ? 'Update Category' : 'Add Category'; ?>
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
