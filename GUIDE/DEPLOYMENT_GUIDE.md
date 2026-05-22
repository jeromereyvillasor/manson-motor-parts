# 🚀 Hostinger Deployment Guide

## 📁 Mga Files Na Ginawa

### 1. **Database Files**
- `database/complete_schema.sql` - Complete database schema with all tables
- `database/export_data.php` - Export your local data
- `hostinger_deploy.php` - Installer for Hostinger

### 2. **Configuration**
- `.env` - Centralized configuration file

---

## 📋 Step-by-Step Deployment

### Step 1: Export Your Local Data
1. Open browser: `http://localhost/FINAL_PRoject/database/export_data.php`
2. This will download `data_export_YYYY-MM-DD.sql`
3. Save this file to `database/data_export.sql`

### Step 2: Upload to Hostinger
1. Upload ALL files to your Hostinger `public_html` folder
2. Make sure to include:
   - All PHP files
   - `.env` file (update credentials)
   - `database/complete_schema.sql`
   - `database/data_export.sql` (if you have data)
   - `hostinger_deploy.php`

### Step 3: Create Hostinger Database
1. Go to Hostinger Panel → Databases
2. Create MySQL Database
3. Note down: Database name, Username, Password

### Step 4: Run Installer
1. Go to: `http://your-domain.com/hostinger_deploy.php`
2. Update the credentials in that file first:
   ```php
   $dbUser = 'u123456789_manson';  // Your Hostinger DB user
   $dbPass = 'your_password';       // Your Hostinger DB password
   $dbName = 'u123456789_mparts';   // Your Hostinger DB name
   ```
3. Run the installer

### Step 5: Update .env File
Edit `.env` file with Hostinger credentials:
```
DB_HOST=localhost
DB_USER=your_hostinger_db_user
DB_PASS=your_hostinger_db_password
DB_NAME=your_hostinger_db_name
```

### Step 6: Test
- Login: `http://your-domain.com/pages/public/login.php`
- Admin: `admin@mansonchua.com` / `admin123`

---

## ✅ Checklist Before Defense

- [ ] All files uploaded to Hostinger
- [ ] Database created and schema imported
- [ ] .env file updated with correct credentials
- [ ] Login working (admin@mansonchua.com / admin123)
- [ ] Products showing with images
- [ ] POS system working
- [ ] Reservations working
- [ ] Delete `hostinger_deploy.php` for security

---

## 🔑 Default Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@mansonchua.com | admin123 |
| Manager | manager@mansonchua.com | admin123 |
| Worker | worker@mansonchua.com | admin123 |

---

## ⚠️ Important Notes

1. **Database Name**: Make sure your Hostinger DB name matches `.env` file
2. **PHP Version**: Hostinger should use PHP 7.4 or higher
3. **File Permissions**: Set `uploads/` folder to 755 permission
4. **SSL**: Enable SSL in Hostinger for HTTPS

---

## 🆘 If Something Goes Wrong

1. Check error logs in Hostinger Panel → Advanced → Error Logs
2. Verify database connection in `.env`
3. Make sure all tables are created (check via phpMyAdmin)
4. Contact Hostinger support if database connection fails
