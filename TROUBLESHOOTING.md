# Splitwise Plus - Troubleshooting Guide

## Current Issues & Solutions

### Issue 1: Login/Signup Buttons Not Working ❌
### Issue 2: DB Connection Error ❌

---

## 🔧 Step-by-Step Fix Instructions

### STEP 1: Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Click **Start** for both:
   - ✅ Apache
   - ✅ MySQL
3. Both should show green "Running" status

**If MySQL won't start:**
- Check if another MySQL instance is running (use port 3307 instead)
- Check XAMPP error logs in the control panel

---

### STEP 2: Create the Database

Open your browser and go to: **http://localhost/phpmyadmin**

**Option A: Import SQL File (Recommended)**
1. Click **Import** tab
2. Choose file: `database/schema.sql` from your project
3. Click **Go**

**Option B: Manual SQL Execution**
1. Click **SQL** tab
2. Copy the entire contents of `database/schema.sql`
3. Paste and click **Go**

**Verify:** You should now see a database called `splitwise_db` in the left sidebar.

---

### STEP 3: Verify Database Port

1. In phpMyAdmin, note the connection info at the top (usually shows the port)
2. XAMPP default is port **3306**
3. If your MySQL runs on a different port (like 3307), update `backend/config.php`:

```php
$DB_PORT = 3307; // Change to your MySQL port
```

---

### STEP 4: Test Database Connection

Open PowerShell in your project folder and run:

```powershell
php .\test_db.php
```

**Expected output:**
```
Connected OK to 127.0.0.1:3306/splitwise_db
```

**If you see an error:**
- Check that MySQL is running in XAMPP
- Verify the port in `backend/config.php` matches your MySQL port
- Check `backend/debug.log` for detailed error messages

---

### STEP 5: Access the App via Localhost (CRITICAL!)

**✅ CORRECT WAY:**
```
http://localhost/splitwise-plus/
```

**❌ WRONG WAY (will NOT work):**
```
file:///F:/Programming/College/iwt_pro/splitwise-plus/index.html
```

**Why?** 
- The `file://` protocol blocks JavaScript from making AJAX requests to backend PHP files
- You MUST serve the app through Apache (XAMPP)

**How to set up:**
1. Copy/move your `splitwise-plus` folder to `C:\xampp\htdocs\`
2. Visit: `http://localhost/splitwise-plus/`

**Alternative (if you want to keep the folder where it is):**
1. Open `C:\xampp\apache\conf\httpd.conf`
2. Find the line: `DocumentRoot "C:/xampp/htdocs"`
3. Change it to: `DocumentRoot "F:/Programming/College/iwt_pro/iwt_pro"`
4. Also update the `<Directory>` line below it
5. Restart Apache in XAMPP
6. Visit: `http://localhost/splitwise-plus/`

---

### STEP 6: Test the Frontend

1. Open: `http://localhost/splitwise-plus/signup.html`
2. Press **F12** to open Developer Tools
3. Click the **Console** tab
4. You should see: `auth.js loaded`

**If you DON'T see "auth.js loaded":**
- Check the Network tab for `auth.js` - is it 404?
- Verify the file exists at: `js/auth.js`
- Make sure you're accessing via `http://localhost/` (not `file://`)

**If you see JavaScript errors:**
- Copy the error message
- Check if `js/auth.js` loaded correctly in the Network tab

---

### STEP 7: Test Signup

1. Fill in the signup form:
   - Name: Test User
   - Email: test@example.com
   - Password: test123

2. Click **Sign Up**

3. Watch the **Network** tab in DevTools:
   - You should see a POST request to `backend/signup.php`
   - Click it to see the Response

**Expected responses:**

✅ **Success:**
```json
{"message":"Signed up"}
```

❌ **DB Connection Error:**
```json
{"error":"DB connection failed: SQLSTATE[HY000] [2002] No connection could be made..."}
```
→ Go back to STEP 1-4

❌ **Database doesn't exist:**
```json
{"error":"DB connection failed: SQLSTATE[HY000] [1049] Unknown database 'splitwise_db'"}
```
→ Go back to STEP 2

---

## 🐛 Additional Debugging

### Check Backend Debug Log

If signup fails, check: `backend/debug.log`

```powershell
cat .\backend\debug.log
```

This will show the actual PHP/MySQL error messages.

---

### Quick Diagnostic Commands (PowerShell)

**Check if MySQL port is listening:**
```powershell
Test-NetConnection -ComputerName 127.0.0.1 -Port 3306
```

**Check MySQL service status:**
```powershell
Get-Service *mysql* | Select-Object Status, Name
```

**Test PHP + MySQL connection:**
```powershell
php .\test_db.php
```

---

## ✅ Verification Checklist

Before reporting issues, verify:

- [ ] XAMPP Apache is running (green in control panel)
- [ ] XAMPP MySQL is running (green in control panel)
- [ ] Database `splitwise_db` exists in phpMyAdmin
- [ ] Accessing app via `http://localhost/splitwise-plus/` (not file://)
- [ ] Browser console shows "auth.js loaded"
- [ ] `php test_db.php` shows "Connected OK"
- [ ] No errors in browser Console (F12)

---

## 🆘 Still Having Issues?

1. **Check browser console** (F12 → Console) for JavaScript errors
2. **Check backend log** at `backend/debug.log`
3. **Check PHP errors** in `C:\xampp\apache\logs\error.log`
4. **Verify file paths** - all files should be relative to project root

---

## Common Error Solutions

### "auth.js loaded" doesn't appear
→ You're accessing via `file://` instead of `http://localhost/`

### POST to backend/signup.php shows 404
→ Apache isn't running or file paths are incorrect

### Connection refused error
→ MySQL isn't running in XAMPP

### Unknown database error
→ Database hasn't been created (run schema.sql)

### Buttons don't work at all
→ JavaScript isn't loading (check console for errors)

---

**Last Updated:** 2025-11-09
