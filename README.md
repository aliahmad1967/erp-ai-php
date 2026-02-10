# ERP-AI-PHP

A foundational, functional ERP (Enterprise Resource Planning) system built with Procedural PHP and MySQL, designed to run on XAMPP (Apache/MySQL).

## Features

- **User Authentication**: Login/Logout with role-based access (Admin, Manager, Staff)
- **Dashboard**: Summary statistics and recent activities
- **Inventory Management**: Full CRUD operations for products
- **Sales/Invoicing**: Transaction logging and payment tracking
- **Staff/HR**: Employee management with department and position tracking

## Requirements

- XAMPP (or any WAMP/LAMP stack)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser

## Installation

### Step 1: Copy Files to XAMPP

Copy all project files to your XAMPP htdocs directory:

```
C:\xampp\htdocs\erp-ai-php\
```

### Step 2: Import Database

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click on "New" to create a new database
3. Name the database: `erp-ai-php_db`
4. Click "Create"
5. Select the `erp-ai-php_db` database
6. Click on "Import" tab
7. Choose the `database.sql` file from the project folder
8. Click "Go" to import

The database will be created with the following tables:

- `users` - User accounts with roles
- `products` - Inventory items
- `sales` - Sales transactions
- `sale_items` - Individual items in each sale
- `employees` - Employee records

### Step 3: Configure Database Connection

The database connection is already configured in [`config.php`](config.php:1). If your MySQL credentials differ from the default, update the following lines:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'erp-ai-php_db');
```

### Step 4: Start Apache and MySQL

1. Open XAMPP Control Panel
2. Start Apache
3. Start MySQL

### Step 5: Access the Application

Open your web browser and navigate to:

```
http://localhost/erp-ai-php/
```

You will be redirected to the login page.

## Demo Credentials

Use the following credentials to log in:

| Username | Password | Role          |
| -------- | -------- | ------------- |
| admin    | admin    | Administrator |
| manager1 | admin    | Manager       |
| staff1   | admin    | Staff         |

**Note**: All demo accounts use `admin` as the password for simplicity.

## Project Structure

```
erp-ai-php/
├── config.php          # Database configuration and helper functions
├── header.php          # HTML header with Bootstrap 5 navigation
├── footer.php          # HTML footer with scripts
├── login.php           # User login page
├── logout.php          # User logout handler
├── index.php           # Dashboard
├── inventory.php       # Inventory management (CRUD)
├── sales.php           # Sales and invoicing
├── staff.php           # Employee/HR management
├── database.sql        # Database schema and dummy data
└── README.md           # This file
```

## Module Descriptions

### Dashboard ([`index.php`](index.php:1))

- Overview statistics (products, sales, revenue, employees)
- Low stock alerts
- Pending payment notifications
- Recent sales, low stock items, and new hires

### Inventory Management ([`inventory.php`](inventory.php:1))

- Add, edit, and delete products
- Track SKU, name, description, category
- Monitor quantity and reorder levels
- Supplier information
- Stock status indicators (In Stock, Warning, Low Stock)

### Sales Management ([`sales.php`](sales.php:1))

- Record new sales transactions
- Auto-generate invoice numbers
- Track customer information
- Multiple payment methods (Cash, Credit Card, Bank Transfer, Check)
- Payment status tracking (Pending, Paid, Partial, Cancelled)
- Sales statistics and revenue reports

### Staff/HR Management ([`staff.php`](staff.php:1))

- Add, edit, and delete employees
- Employee code generation
- Department and position tracking
- Salary information
- Employment status (Active, Inactive, On Leave, Terminated)
- Hire date tracking
- Payroll calculations

## User Roles

### Administrator

- Full access to all modules
- Can manage users (future feature)
- Can delete any record

### Manager

- Full access to all modules
- Cannot delete records (future restriction)

### Staff

- View-only access (future restriction)
- Limited editing capabilities

## Security Notes

⚠️ **Important**: This is a foundational ERP system for educational purposes. For production use, consider implementing:

1. **Password Hashing**: Currently using MD5 for simplicity. Use `password_hash()` and `password_verify()` in production.
2. **SQL Injection Protection**: Using prepared statements, but validate all inputs.
3. **CSRF Protection**: Add CSRF tokens for form submissions.
4. **Session Security**: Implement secure session handling with HTTPS.
5. **Input Validation**: Add comprehensive server-side validation.
6. **Error Handling**: Implement proper error logging and user-friendly error messages.

## Browser Compatibility

- Chrome (recommended)
- Firefox
- Edge
- Safari

## Troubleshooting

### Database Connection Error

- Ensure MySQL is running in XAMPP
- Verify database credentials in [`config.php`](config.php:1)
- Confirm the database `erp-ai-php_db` exists

### Page Not Found (404)

- Verify files are in the correct directory: `C:\xampp\htdocs\erp-ai-php\`
- Check that Apache is running
- Clear browser cache

### Login Not Working

- Verify the database was imported correctly
- Check that the `users` table has data
- Ensure session is enabled in PHP configuration

## Future Enhancements

Potential features for future development:

- User management (add/edit/delete users)
- Role-based access control enforcement
- Advanced reporting and analytics
- PDF invoice generation
- Email notifications
- File uploads for product images
- Multi-language support
- API endpoints for mobile app integration
- Backup and restore functionality

## License

This project is provided as-is for educational purposes.

## Support

For issues or questions, please refer to the code comments or contact the development team.

---

**Version**: 1.0.0  
**Last Updated**: 2024
