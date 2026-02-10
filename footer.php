        </div>
    </div>
    
    <!-- Footer -->
    <?php if (isLoggedIn()): ?>
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="mb-3"><?php echo SITE_NAME; ?></h5>
                    <p class="text-muted mb-0">A comprehensive Enterprise Resource Planning system built with PHP and MySQL.</p>
                </div>
                <div class="col-md-3">
                    <h5 class="mb-3">Quick Links</h5>
                    <ul class="list-unstyled footer-links">
                        <li><a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                        <li><a href="inventory.php"><i class="bi bi-box"></i> Inventory</a></li>
                        <li><a href="categories.php"><i class="bi bi-tags"></i> Categories</a></li>
                        <li><a href="sales.php"><i class="bi bi-cart3"></i> Sales</a></li>
                        <li><a href="staff.php"><i class="bi bi-people"></i> Staff</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5 class="mb-3">Support</h5>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#"><i class="bi bi-question-circle"></i> Help Center</a></li>
                        <li><a href="#"><i class="bi bi-book"></i> Documentation</a></li>
                        <li><a href="#"><i class="bi bi-envelope"></i> Contact Us</a></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="mb-0 text-muted">Version 1.0.0</p>
                </div>
            </div>
        </div>
    </footer>
    <?php endif; ?>
    
    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
        
        // Confirm delete actions
        function confirmDelete(message) {
            return confirm(message || 'Are you sure you want to delete this item? This action cannot be undone.');
        }
        
        // Format currency in JavaScript
        function formatCurrency(amount) {
            return '$' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
        }
    </script>
</body>
</html>
