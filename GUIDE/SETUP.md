# Manson Chua Motor Parts - Installation & Setup Guide

## System Overview
This is a complete Motor Parts Management System with:
- Customer registration and login
- Admin dashboard for inventory management
- Worker POS (Point of Sale) system
- Real-time inventory tracking
- Sales transaction recording

## Installation Steps

### 1. Database Setup
The system uses MySQL. You need to:

**Option A: Automatic Setup (Recommended)**
- Open your browser and go to: `http://localhost/FINAL_PRoject/setup-database.php`
- This will automatically create all necessary tables and insert sample data

**Option B: Manual Setup**
- Create a new MySQL database named `manson_chua_motor_parts`
- Run the SQL queries in `config/db.php` manually

### 2. Database Configuration
Edit `config/db.php` and update these credentials if needed:
```php
define('DB_HOST', 'localhost');     // Your database host
define('DB_USER', 'root');          // Your database username
define('DB_PASS', '');              // Your database password
define('DB_NAME', 'manson_chua_motor_parts');
```

### 3. Access the System

#### Customer Interface
- **Homepage**: `http://localhost/FINAL_PRoject/`
- **Customer Login**: `http://localhost/FINAL_PRoject/pages/public/login.php`
- **Customer Register**: `http://localhost/FINAL_PRoject/pages/public/register.php`

#### Admin/Staff Interface
- **Admin/Worker Login**: `http://localhost/FINAL_PRoject/pages/public/admin-login.php`

## Test Accounts (Created During Setup)

### Admin Account
- **Email**: admin@mansonchua.com
- **Password**: admin123
- **Access**: Full admin dashboard, inventory management, reports

### Worker Account
- **Email**: worker@mansonchua.com
- **Password**: worker123
- **Access**: POS system, sales transactions

## Features & Workflows

### 1. Customer Registration & Login
- Customers can register with personal and address details
- Login with email and password
- Access customer dashboard and product catalog

### 2. Admin Dashboard
- View sales statistics and charts
- Manage inventory
- Track orders and reservations
- User management
- Generate reports

### 3. POS System (Worker Access)
- Search and select products from inventory
- Add items to cart with quantity adjustments
- Apply discounts
- Process payments (Cash, Card, Check, Bank Transfer)
- Calculate change automatically
- Save transaction records

### 4. Inventory Management
- Track product stock levels
- Add/edit/delete products
- Organize by categories:
  - Engines
  - Brakes
  - Tires
  - Chains
  - Accessories

## API Endpoints

### Authentication API (`api/auth.php`)
- **Login Customer**: `POST /api/auth.php?action=login`
- **Login Admin/Worker**: `POST /api/auth.php?action=admin-login`
- **Register Customer**: `POST /api/auth.php?action=register`
- **Logout**: `POST /api/auth.php?action=logout`
- **Check Session**: `GET /api/auth.php?action=check-session`

### Products API (`api/products.php`)
- **List Products**: `GET /api/products.php?action=list&page=1`
- **Search Products**: `GET /api/products.php?action=search&q=engine`
- **By Category**: `GET /api/products.php?action=by-category&category=Engines`

### POS API (`api/pos.php`)
- **Get Products**: `GET /api/pos.php?action=products`
- **Checkout**: `POST /api/pos.php?action=checkout`

## Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify database credentials in `config/db.php`
- Run setup-database.php again

### Login Issues
- Verify email and password match test accounts
- Clear browser cache
- Check browser console for error messages

### POS Not Loading Products
- Ensure database tables are created
- Verify products table has sample data
- Check user has worker or admin role

### Session Expiration
- Default session timeout is 1 hour
- Edit `config/db.php` to change `SESSION_TIMEOUT` value

## File Structure
```
FINAL_PRoject/
├── index.php                    # Homepage
├── config/
│   └── db.php                   # Database configuration & helpers
├── api/
│   ├── auth.php                 # Authentication endpoints
│   ├── products.php             # Product management endpoints
│   └── pos.php                  # POS transaction endpoints
├── pages/
│   ├── public/
│   │   ├── login.php            # Customer login
│   │   ├── register.php         # Customer registration
│   │   └── admin-login.php      # Admin/Worker login
│   ├── admin/
│   │   ├── dashboard.php        # Admin dashboard
│   │   └── inventory.php        # Inventory management
│   ├── manager/
│   │   └── dashboard.php        # Manager dashboard
│   ├── worker/
│   │   └── pos.php              # POS system
│   └── customer/
│       ├── dashboard.php        # Customer dashboard
│       ├── products.php         # Product catalog
│       └── reservation.php      # Reservations
├── js/
│   ├── main.js                  # Main utilities (Toast, AJAX, Modal, Validator)
│   └── dark-mode.js             # Dark mode toggle
├── css/
│   └── main.css                 # Tailwind styles
├── assets/
│   ├── icons/                   # Icon files
│   └── images/                  # Image files
├── setup-database.php           # Database initialization
└── README.md                    # This file
```

## Security Notes
- Passwords are hashed using bcrypt
- Session-based authentication with timeout
- CSRF protection via AJAX headers
- Input validation on server-side
- SQL injection prevention with prepared statements

## Next Steps
1. Run setup-database.php to initialize the system
2. Test login with provided credentials
3. Add more products through the admin panel
4. Start using the POS system

## Support
For issues or questions:
- Check database.error logs
- Verify all files are in correct directories
- Ensure PHP version 7.4+ is installed
- Confirm MySQL server is running

---
**Version**: 1.0  
**Last Updated**: 2026-04-24
