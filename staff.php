<?php
/**
 * ============================================
 * ERP-AI-PHP - Staff/HR Management
 * ============================================
 * This file handles employee management operations.
 */

// Include configuration file
require_once 'config.php';

// Require login to access this page
requireLogin();

// Set page title
$pageTitle = 'Staff Management';

// Handle form submissions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$employeeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Add/Edit Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeCode = sanitizeInput($conn, $_POST['employee_code'] ?? '');
    $firstName = sanitizeInput($conn, $_POST['first_name'] ?? '');
    $lastName = sanitizeInput($conn, $_POST['last_name'] ?? '');
    $email = sanitizeInput($conn, $_POST['email'] ?? '');
    $phone = sanitizeInput($conn, $_POST['phone'] ?? '');
    $department = sanitizeInput($conn, $_POST['department'] ?? '');
    $position = sanitizeInput($conn, $_POST['position'] ?? '');
    $salary = (float)($_POST['salary'] ?? 0);
    $hireDate = sanitizeInput($conn, $_POST['hire_date'] ?? date('Y-m-d'));
    $status = sanitizeInput($conn, $_POST['status'] ?? 'active');
    $address = sanitizeInput($conn, $_POST['address'] ?? '');
    
    // Validation
    if (empty($employeeCode) || empty($firstName) || empty($lastName) || empty($email) || empty($department) || empty($position)) {
        setFlashMessage('error', 'Employee Code, Name, Email, Department, and Position are required fields.');
    } else {
        if ($action === 'edit' && $employeeId > 0) {
            // Update existing employee
            $sql = "UPDATE employees SET employee_code = ?, first_name = ?, last_name = ?, email = ?, 
                    phone = ?, department = ?, position = ?, salary = ?, hire_date = ?, status = ?, address = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ssssssdsssi', $employeeCode, $firstName, $lastName, $email, 
                             $phone, $department, $position, $salary, $hireDate, $status, $address, $employeeId);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Employee updated successfully!');
            } else {
                setFlashMessage('error', 'Failed to update employee: ' . $conn->error);
            }
            $stmt->close();
        } else {
            // Add new employee
            $sql = "INSERT INTO employees (employee_code, first_name, last_name, email, phone, department, 
                    position, salary, hire_date, status, address) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ssssssdsss', $employeeCode, $firstName, $lastName, $email, 
                             $phone, $department, $position, $salary, $hireDate, $status, $address);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Employee added successfully!');
            } else {
                setFlashMessage('error', 'Failed to add employee: ' . $conn->error);
            }
            $stmt->close();
        }
        
        header('Location: staff.php');
        exit();
    }
}

// Delete Employee
if ($action === 'delete' && $employeeId > 0) {
    $sql = "DELETE FROM employees WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $employeeId);
    
    if ($stmt->execute()) {
        setFlashMessage('success', 'Employee deleted successfully!');
    } else {
        setFlashMessage('error', 'Failed to delete employee: ' . $conn->error);
    }
    $stmt->close();
    
    header('Location: staff.php');
    exit();
}

// Get employee for editing
$editEmployee = null;
if ($action === 'edit' && $employeeId > 0) {
    $sql = "SELECT * FROM employees WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editEmployee = $result->fetch_assoc();
    $stmt->close();
}

// Get all employees
$employees = [];
$sql = "SELECT * FROM employees ORDER BY last_name ASC, first_name ASC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
}

// Calculate statistics
$totalEmployees = count($employees);
$activeEmployees = 0;
$totalPayroll = 0;

foreach ($employees as $employee) {
    if ($employee['status'] === 'active') {
        $activeEmployees++;
        $totalPayroll += $employee['salary'];
    }
}

// Generate next employee code
$nextEmployeeCode = 'EMP-' . str_pad($totalEmployees + 1, 3, '0', STR_PAD_LEFT);

// Include header
include 'header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><i class="bi bi-people me-2"></i>Staff Management</h1>
        <p class="text-muted mb-0">Manage your workforce and HR records</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal">
        <i class="bi bi-plus-lg me-2"></i>Add Employee
    </button>
</div>

<!-- Staff Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary me-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $totalEmployees; ?></div>
                        <div class="stat-label">Total Employees</div>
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
                        <i class="bi bi-person-check"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $activeEmployees; ?></div>
                        <div class="stat-label">Active Employees</div>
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
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo formatCurrency($totalPayroll); ?></div>
                        <div class="stat-label">Monthly Payroll</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Employees Table -->
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col">
                <h5 class="mb-0">Employee Directory</h5>
            </div>
            <div class="col-auto">
                <span class="badge bg-primary"><?php echo $totalEmployees; ?> Employees</span>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <div class="text-center py-5">
                <i class="bi bi-person-x display-1 text-muted"></i>
                <h4 class="mt-3 text-muted">No Employees Found</h4>
                <p class="text-muted">Start by adding your first employee to the system.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal">
                    <i class="bi bi-plus-lg me-2"></i>Add First Employee
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Employee Code</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Salary</th>
                            <th>Hire Date</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $employee): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($employee['employee_code']); ?></code>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></strong>
                                    <?php if (!empty($employee['email'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($employee['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($employee['department']); ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($employee['position']); ?>
                                </td>
                                <td>
                                    <strong><?php echo formatCurrency($employee['salary']); ?></strong>
                                </td>
                                <td>
                                    <?php echo formatDate($employee['hire_date'], 'M d, Y'); ?>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = 'bg-secondary';
                                    if ($employee['status'] === 'active') $statusClass = 'bg-success';
                                    elseif ($employee['status'] === 'inactive') $statusClass = 'bg-secondary';
                                    elseif ($employee['status'] === 'on_leave') $statusClass = 'bg-warning text-dark';
                                    elseif ($employee['status'] === 'terminated') $statusClass = 'bg-danger';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $employee['status'])); ?></span>
                                </td>
                                <td class="text-end action-buttons">
                                    <a href="staff.php?action=edit&id=<?php echo $employee['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="staff.php?action=delete&id=<?php echo $employee['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirmDelete('Are you sure you want to delete this employee?');">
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

<!-- Employee Modal (Add/Edit) -->
<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="employeeModalLabel">
                    <?php echo $editEmployee ? 'Edit Employee' : 'Add New Employee'; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="staff.php?action=<?php echo $editEmployee ? 'edit&id=' . $editEmployee['id'] : 'add'; ?>">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_code" class="form-label">Employee Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="employee_code" name="employee_code" required
                                   value="<?php echo $editEmployee ? htmlspecialchars($editEmployee['employee_code']) : $nextEmployeeCode; ?>"
                                   placeholder="e.g., EMP-001">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="hire_date" class="form-label">Hire Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="hire_date" name="hire_date" required
                                   value="<?php echo $editEmployee ? $editEmployee['hire_date'] : date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required
                                   value="<?php echo $editEmployee ? htmlspecialchars($editEmployee['first_name']) : ''; ?>"
                                   placeholder="Enter first name">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required
                                   value="<?php echo $editEmployee ? htmlspecialchars($editEmployee['last_name']) : ''; ?>"
                                   placeholder="Enter last name">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?php echo $editEmployee ? htmlspecialchars($editEmployee['email']) : ''; ?>"
                                   placeholder="employee@example.com">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone"
                                   value="<?php echo $editEmployee ? htmlspecialchars($editEmployee['phone']) : ''; ?>"
                                   placeholder="+1-555-0101">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
                            <select class="form-select" id="department" name="department" required>
                                <option value="">Select Department</option>
                                <option value="Management" <?php echo $editEmployee && $editEmployee['department'] === 'Management' ? 'selected' : ''; ?>>Management</option>
                                <option value="Sales" <?php echo $editEmployee && $editEmployee['department'] === 'Sales' ? 'selected' : ''; ?>>Sales</option>
                                <option value="IT" <?php echo $editEmployee && $editEmployee['department'] === 'IT' ? 'selected' : ''; ?>>IT</option>
                                <option value="HR" <?php echo $editEmployee && $editEmployee['department'] === 'HR' ? 'selected' : ''; ?>>HR</option>
                                <option value="Warehouse" <?php echo $editEmployee && $editEmployee['department'] === 'Warehouse' ? 'selected' : ''; ?>>Warehouse</option>
                                <option value="Finance" <?php echo $editEmployee && $editEmployee['department'] === 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                <option value="Marketing" <?php echo $editEmployee && $editEmployee['department'] === 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                <option value="Other" <?php echo $editEmployee && $editEmployee['department'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="position" class="form-label">Position <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="position" name="position" required
                                   value="<?php echo $editEmployee ? htmlspecialchars($editEmployee['position']) : ''; ?>"
                                   placeholder="e.g., Sales Manager">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="salary" class="form-label">Annual Salary ($) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="salary" name="salary" 
                                   min="0" step="0.01" required
                                   value="<?php echo $editEmployee ? $editEmployee['salary'] : ''; ?>"
                                   placeholder="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo $editEmployee && $editEmployee['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $editEmployee && $editEmployee['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="on_leave" <?php echo $editEmployee && $editEmployee['status'] === 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                                <option value="terminated" <?php echo $editEmployee && $editEmployee['status'] === 'terminated' ? 'selected' : ''; ?>>Terminated</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"
                                  placeholder="Enter employee address"><?php echo $editEmployee ? htmlspecialchars($editEmployee['address']) : ''; ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i><?php echo $editEmployee ? 'Update Employee' : 'Add Employee'; ?>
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
