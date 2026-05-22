# Manson Motorparts Backend (Native PHP + MySQL)

This backend is modular, Laragon-ready, and secured with PDO prepared statements, RBAC, CSRF checks, session timeout, and input validation.

## Folder Structure

- `auth/` - authentication API
- `admin/` - admin/manager APIs (users, products, categories, settings, inventory logs)
- `manager/` - report API
- `worker/` - (use existing UI pages)
- `customer/` - customer-facing product API
- `pos/` - POS checkout and logs API
- `reservations/` - reservation submission and status API
- `includes/` - shared backend core modules
- `config/` - app config
- `database/` - schema, seed, install script
- `uploads/` - product images

## Database

Configured DB name: `manson_motorparts`

### Install

Open in browser:

`http://localhost/FINAL_PRoject/database/install.php`

This will:
1. Create DB and all normalized tables.
2. Seed settings, categories, and sample products.
3. Seed default users.

## Default Accounts

All seeded users use password:

`Password123!`

- `admin@mansonchua.com` (admin)
- `manager@mansonchua.com` (manager)
- `worker@mansonchua.com` (worker)
- `customer@mansonchua.com` (customer)

## Core API Endpoints

### Auth
- `GET /FINAL_PRoject/auth/api.php?action=csrf`
- `POST /FINAL_PRoject/auth/api.php?action=login`
- `POST /FINAL_PRoject/auth/api.php?action=register`
- `POST /FINAL_PRoject/auth/api.php?action=logout`
- `GET /FINAL_PRoject/auth/api.php?action=me`

### Users (Admin)
- `GET /FINAL_PRoject/admin/users.php`
- `POST /FINAL_PRoject/admin/users.php`
- `PUT /FINAL_PRoject/admin/users.php`
- `DELETE /FINAL_PRoject/admin/users.php`

### Categories
- `GET /FINAL_PRoject/admin/categories.php`
- `POST|PUT|DELETE /FINAL_PRoject/admin/categories.php`

### Products
- `GET /FINAL_PRoject/admin/products.php`
- `POST|PUT|DELETE /FINAL_PRoject/admin/products.php`
- `GET /FINAL_PRoject/customer/products.php`

### Reservations
- `GET /FINAL_PRoject/reservations/api.php?action=list`
- `POST /FINAL_PRoject/reservations/api.php?action=create`
- `POST /FINAL_PRoject/reservations/api.php?action=status`

### POS / Sales
- `POST /FINAL_PRoject/pos/api.php?action=checkout`
- `GET /FINAL_PRoject/pos/api.php?action=logs`

### Reports
- `GET /FINAL_PRoject/manager/reports.php?range=daily|weekly|monthly`

### Settings
- `GET /FINAL_PRoject/admin/settings.php`
- `POST|PUT /FINAL_PRoject/admin/settings.php`

## Security Notes

- All DB operations use PDO prepared statements.
- CSRF required for mutating endpoints via header `X-CSRF-Token`.
- Role-based restrictions enforced in each endpoint.
- Session timeout enforced.
- Passwords hashed with `password_hash(..., PASSWORD_BCRYPT)`.

## Next Recommended Steps

1. Integrate existing frontend pages to call these modular APIs.
2. Add PDF invoice generation module in `pos/` using a PDF library.
3. Add SMTP mailer integration for low stock notifications.
4. Add backup/restore script in `admin/`.
