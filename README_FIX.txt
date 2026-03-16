Fixed items:
1. NGO-based register/workspace flow removed for authentication.
2. Added global account system using app_users table.
3. Added working login.php, logout.php, dashboard.php aliases.
4. Added missing alias files for broken links:
   db.php, donar.php, view_donar.php, donations.php, employee.php,
   salary.php, salary_view.php, liabilities.php, epf_etf.php.
5. Added index.php redirect to login.php.
6. select_workspace.php now redirects directly to dashboard.
7. 1db.php now creates app_users table automatically if it does not exist.

How to use:
- Import/move project into your localhost folder.
- Open: http://localhost/.../login.php
- Create account from register.php
- Login and use dashboard.
