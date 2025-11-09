# Splitwise Plus — Local Demo

This is a demo Splitwise-style app using plain HTML/CSS/JS frontend and PHP + MySQL backend. It's designed to run on XAMPP (Apache + MySQL).

Quick setup
1. Place this folder inside your XAMPP `htdocs` directory (already here: `c:\xampp\htdocs\splitwise-plus`).
2. Ensure MySQL is running on port 3307 (the project default). If your MySQL uses a different port, update `backend/config.php` accordingly.
3. Import the database schema:

   - Open a Windows cmd and run (adjust path to `mysql` if needed):

```bat
REM Import schema into MySQL on port 3307
mysql -u root -p --port=3307 < "c:\xampp\htdocs\splitwise-plus\database\schema.sql"
```

   Or use phpMyAdmin and import `database/schema.sql`.

   To upgrade an existing database, simply re-run `php setup_database.php` from this folder – the script now adds any missing columns/indexes in-place without wiping data.

4. Create a first user:
   - Easiest: open `http://localhost/splitwise-plus/signup.html` and register.
   - Advanced: generate a password hash with PHP and insert into `users` table:

```bat
php -r "echo password_hash('yourpassword', PASSWORD_DEFAULT).PHP_EOL;"
```

5. Start Apache & MySQL in XAMPP and open `http://localhost/splitwise-plus/index.html`.

Notes & features implemented
- Pages: index, signup, login, dashboard, group, about, feedback (JSP page posts to PHP backend).
- Backend endpoints (AJAX JSON): signup.php, login.php, logout.php, addGroup.php, addExpense.php, getExpenses.php, dashboard_data.php, manageFriends.php, getFriendList.php, addFriend.php, wallet.php, topUpWallet.php, settleUp.php, feedback.php, updateProfile.php.
- DB port default is 3307 in `backend/config.php`.
- Uses prepared statements, sessions for authentication, and password_hash for signup.

How things work (high-level)
- Add expense: frontend posts members + split type to `addExpense.php`. Backend inserts expense, splits, transactions and updates wallets.
- Wallet summary & charts: `dashboard_data.php` aggregates wallet totals, category/ monthly breakdown, friend balances, settlements, and live activity feed.

Limitations & next steps
- UI is a clean demo but can be enhanced visually (animations, icons, images) — assets folder is empty by design.
- Some endpoints (friends, groups) are basic; you can extend autosuggest and group member management.
- CSRF tokens and advanced rate-limiting are not fully implemented in this demo.

If you want, I can:
- Add sample seed users and demo data.
- Build richer frontend components (modals for add-expense, friend autosuggest).
- Add tests and a script to auto-import DB and set demo users.
