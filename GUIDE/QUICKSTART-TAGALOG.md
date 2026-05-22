# Manson Chua Motor Parts - Gabay sa Pagsisimula

## Quick Start Guide

### Hakbang 1: Setup Database (Una-unang Gawin!)
1. Buksan ang browser at pumunta sa: `http://localhost/FINAL_PRoject/setup-database.php`
2. Maghintay hanggang makita mo ang "Setup Complete!" message
3. Ito ay lilikha ng lahat ng kailangang tables at maglalagay ng sample data

### Hakbang 2: Login sa System

#### Para sa Admin/Manager/Worker:
1. Pumunta sa: `http://localhost/FINAL_PRoject/pages/public/admin-login.php`
2. Pumili ng role (Admin, Manager, o Worker)
3. Gamitin ang credentials sa ibaba:
   - **Email**: admin@mansonchua.com
   - **Password**: admin123
   
   O para sa Worker:
   - **Email**: worker@mansonchua.com
   - **Password**: worker123

#### Para sa Customer:
1. Pumunta sa: `http://localhost/FINAL_PRoject/pages/public/login.php`
2. Mag-register ng bagong account o gamitin ang existing credentials

### Hakbang 3: Paggamit ng System

#### ADMIN ACCESS (Inventory & Management)
1. Login bilang admin
2. Makikita mo ang:
   - Sales charts at statistics
   - Inventory management
   - Order tracking
   - User management
   - Reports

#### WORKER ACCESS (POS System)
1. Login bilang worker
2. Makikita mo ang:
   - Product catalog
   - Shopping cart
   - Payment options
   - Transaction history

#### CUSTOMER ACCESS
1. Register or login
2. Browse products
3. Mag-reserve o bumili

---

## Default Test Accounts

```
ADMIN:
  Email: admin@mansonchua.com
  Password: admin123

WORKER (POS):
  Email: worker@mansonchua.com
  Password: worker123
```

## Mabilis na Troubleshooting

**Problema: "Database connection failed"**
- Siguraduhin na MySQL ay tumatakbo
- Check ang config/db.php credentials

**Problema: "Login failed"**
- Siguraduhin na tama ang email at password
- I-clear ang browser cache
- Subukan mag-refresh ng page

**Problema: "POS system hindi nagloload ng products"**
- I-run ulit ang setup-database.php
- Check na may products sa database

---

## Mga Files na Importante

- `config/db.php` - Database settings
- `api/auth.php` - Login/Register API
- `api/pos.php` - POS transactions
- `pages/public/admin-login.php` - Admin login
- `pages/worker/pos.php` - POS system

---

**Handa na!** 🎉 

Lahat ay configured na at ready to use. Simulan ang pag-login gamit ang provided credentials.
