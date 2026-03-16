from pathlib import Path
p=Path('/mnt/data/sitework')

def write(name, content):
    (p/name).write_text(content, encoding='utf-8')

# Update app_layout with richer nav
write('app_layout.php', r'''<?php
if (session_status() === PHP_SESSION_NONE) session_start();
function app_require_login(): void {
    if (!isset($_SESSION['app_user_id'])) {
        header('Location: login.php');
        exit();
    }
}
function app_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function app_table_exists(mysqli $conn, string $table): bool {
    $table = $conn->real_escape_string($table);
    $q = $conn->query("SHOW TABLES LIKE '$table'");
    return $q && $q->num_rows > 0;
}
function app_column_exists(mysqli $conn, string $table, string $column): bool {
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $q = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $q && $q->num_rows > 0;
}
function app_scalar(mysqli $conn, string $sql, $default = 0) {
    $q = $conn->query($sql);
    if ($q && ($row = $q->fetch_row())) return $row[0] ?? $default;
    return $default;
}
function app_fetch_all(mysqli $conn, string $sql): array {
    $rows = [];
    $q = $conn->query($sql);
    if ($q) while ($r = $q->fetch_assoc()) $rows[] = $r;
    return $rows;
}
function app_page_header(string $title, string $active = ''): void {
    $menu = [
        'Main' => [
            'dashboard.php' => ['Dashboard', 'bi-speedometer2'],
            'donar.php' => ['Donors', 'bi-people'],
            'fund.php' => ['Funds', 'bi-piggy-bank'],
            'donations.php' => ['Donations', 'bi-cash-stack'],
            'employee.php' => ['Employees', 'bi-person-badge'],
            'salary.php' => ['Salary', 'bi-wallet2'],
            'expenses.php' => ['Expenses', 'bi-receipt'],
            'assets.php' => ['Assets', 'bi-building'],
            'liabilities.php' => ['Liabilities', 'bi-exclamation-diamond'],
            'cash_account.php' => ['Cash Book', 'bi-journal-text'],
            'bank_account.php' => ['Bank Book', 'bi-bank'],
        ],
        'Reports' => [
            'accounts.php' => ['Accounts', 'bi-list-ul'],
            'voucher_entry.php' => ['Voucher Entry', 'bi-journal-plus'],
            'journal_entries.php' => ['Journal Entries', 'bi-journals'],
            'general_ledger.php' => ['General Ledger', 'bi-journal-bookmark'],
            'trial_balance.php' => ['Trial Balance', 'bi-table'],
            'income_statement.php' => ['Income Statement', 'bi-graph-up-arrow'],
            'balance_sheet.php' => ['Balance Sheet', 'bi-file-earmark-bar-graph'],
            'receipt_payment_account.php' => ['Receipt & Payment', 'bi-arrow-left-right'],
            'final_report.php' => ['Final Report', 'bi-clipboard-data'],
        ],
        'More' => [
            '6view_donar.php' => ['Donor Directory', 'bi-card-list'],
            '12employee_details.php' => ['Employee Details', 'bi-person-lines-fill'],
            'fundview.php' => ['Fund Summary', 'bi-collection'],
            '8donation_report.php' => ['Donation Report', 'bi-file-earmark-text'],
            '10expence_report.php' => ['Expense Report', 'bi-file-earmark-text'],
            '14payslips.php' => ['Payslips', 'bi-file-earmark-person'],
            'logout.php' => ['Logout', 'bi-box-arrow-right'],
        ],
    ];
    $currentUser = $_SESSION['app_user_name'] ?? 'User';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . app_e($title) . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">';
    echo '<style>
    :root{--brand:#0e335a;--brand2:#123d6a;--accent:#2b7fff;--bg:#eef3f8;--card:#ffffff;}
    *{scrollbar-width:thin;scrollbar-color:#9ab1cf #eaf0f8}
    body{background:linear-gradient(180deg,#eef3f8,#f8fbff);min-height:100vh;color:#18324d;}
    .app-shell{display:flex;min-height:100vh;}
    .app-sidebar{width:295px;background:linear-gradient(180deg,#0a223f,#123d6a);color:#fff;position:fixed;left:0;top:0;bottom:0;overflow:auto;z-index:1040;box-shadow:0 10px 35px rgba(0,0,0,.18);}
    .app-brand{padding:1.15rem 1.1rem;border-bottom:1px solid rgba(255,255,255,.12);position:sticky;top:0;background:linear-gradient(180deg,#0a223f,#123d6a);z-index:5;}
    .app-brand h4{margin:0;font-weight:800;letter-spacing:.3px;}
    .app-brand small{opacity:.82;}
    .menu-label{padding:.75rem 1rem .35rem;font-size:.73rem;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.56);font-weight:700;}
    .nav-link.app-link{color:rgba(255,255,255,.86);border-radius:14px;padding:.78rem .95rem;margin:.22rem .75rem;display:flex;gap:.75rem;align-items:center;font-weight:500;}
    .nav-link.app-link:hover,.nav-link.app-link.active{background:rgba(255,255,255,.12);color:#fff;transform:translateX(2px);}
    .app-content{flex:1;margin-left:295px;padding:1.5rem;}
    .topbar{background:rgba(255,255,255,.88);backdrop-filter:blur(8px);border:1px solid rgba(14,51,90,.08);border-radius:22px;padding:1rem 1.2rem;box-shadow:0 12px 30px rgba(17,38,70,.08);margin-bottom:1.35rem;}
    .page-card,.card{background:#fff;border:none;border-radius:24px;box-shadow:0 14px 34px rgba(17,38,70,.08);} 
    .stat-card{border-radius:22px;border:none;box-shadow:0 14px 34px rgba(17,38,70,.08);} 
    .table thead th{background:#0e335a !important;color:#fff;border:none;white-space:nowrap;}
    .table tbody td{vertical-align:middle;}
    .table-wrap{border-radius:18px;overflow:hidden;}
    .section-title{font-weight:800;color:#0e335a;}
    .mobile-menu-btn{display:none;}
    .form-control,.form-select{border-radius:16px;padding:.8rem .95rem;border:1px solid #d7e1ee;}
    .form-control:focus,.form-select:focus{box-shadow:0 0 0 .25rem rgba(43,127,255,.12);border-color:#7aa8ff;}
    .btn{border-radius:999px;}
    .bank-box{display:none;background:#f8fbff;border:1px dashed #b9c8dc;border-radius:18px;padding:1rem;}
    .metric{font-size:1.8rem;font-weight:800;color:#0e335a;}
    .subtitle{font-size:.92rem;color:#6b7f98;}
    @media (max-width:991.98px){.app-sidebar{transform:translateX(-100%);transition:.25s}.app-sidebar.show{transform:translateX(0)}.app-content{margin-left:0;padding:1rem}.mobile-menu-btn{display:inline-flex}}
    </style>';
    echo '</head><body><div class="app-shell">';
    echo '<aside class="app-sidebar" id="appSidebar"><div class="app-brand"><h4>TrustLedger</h4><small>Professional Accounting Suite</small></div>';
    echo '<div class="px-3 py-2 small text-white-50">Signed in as <strong class="text-white">' . app_e($currentUser) . '</strong></div>';
    echo '<nav class="nav flex-column py-2">';
    foreach ($menu as $group => $links) {
        echo '<div class="menu-label">' . app_e($group) . '</div>';
        foreach ($links as $href => [$label, $icon]) {
            $isActive = $active === $href ? ' active' : '';
            echo '<a class="nav-link app-link' . $isActive . '" href="' . app_e($href) . '"><i class="bi ' . app_e($icon) . '"></i><span>' . app_e($label) . '</span></a>';
        }
    }
    echo '</nav></aside><main class="app-content">';
    echo '<div class="topbar d-flex align-items-center justify-content-between gap-3 flex-wrap">';
    echo '<div class="d-flex align-items-center gap-3"><button class="btn btn-outline-primary mobile-menu-btn" type="button" onclick="document.getElementById(\'appSidebar\').classList.toggle(\'show\')"><i class="bi bi-list"></i></button><div><div class="text-secondary small">Accounting Management</div><h3 class="mb-0 fw-bold">' . app_e($title) . '</h3></div></div>';
    echo '<div class="text-secondary small">' . date('d M Y') . '</div></div>';
}
function app_page_footer(): void {
    echo '</main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '<script>function toggleBankFields(selectId,boxId,nameId,accId){const v=document.getElementById(selectId).value;const box=document.getElementById(boxId);const n=document.getElementById(nameId);const a=document.getElementById(accId);if(v==="Bank"){box.style.display="block"; if(n) n.required=true; if(a) a.required=true;}else{box.style.display="none"; if(n){n.required=false;n.value="";} if(a){a.required=false;a.value="";}}}</script>';
    echo '</body></html>';
}
''')

# Auth pages
write('login.php', r'''<?php
session_start(); include '1db.php';
if (isset($_SESSION['app_user_id'])) { header('Location: dashboard.php'); exit(); }
$msg='';
if (isset($_POST['login'])) {
  $email=trim($_POST['email']??''); $password=$_POST['password']??'';
  if($email===''||$password==='') $msg='Please enter email and password.';
  else {
    $stmt=$conn->prepare("SELECT user_id, full_name, email, password FROM app_users WHERE email=? LIMIT 1");
    $stmt->bind_param('s',$email); $stmt->execute(); $res=$stmt->get_result();
    if($res && $res->num_rows===1){ $u=$res->fetch_assoc(); if(password_verify($password,$u['password'])){ $_SESSION['app_user_id']=(int)$u['user_id']; $_SESSION['app_user_name']=$u['full_name']; $_SESSION['app_user_email']=$u['email']; header('Location: dashboard.php'); exit(); }}
    $msg='Invalid email or password.';
  }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#071d39,#0e335a,#1c5c96)}.card{width:100%;max-width:460px;border:none;border-radius:28px;box-shadow:0 30px 70px rgba(0,0,0,.22)}.brand{font-weight:800;color:#0e335a}.form-control{border-radius:16px;padding:.9rem 1rem}.btn{border-radius:999px;padding:.85rem 1rem}</style></head><body><div class="card p-4 p-md-5"><div class="text-center mb-4"><div class="brand h2 mb-1">TrustLedger</div><div class="text-secondary">Professional Accounting Workspace</div></div><?php if($msg): ?><div class="alert alert-danger rounded-4"><?= htmlspecialchars($msg) ?></div><?php endif; ?><form method="post"><div class="mb-3"><label class="form-label fw-semibold">Email Address</label><input class="form-control" type="email" name="email" required></div><div class="mb-3"><label class="form-label fw-semibold">Password</label><input class="form-control" type="password" name="password" required></div><button class="btn btn-primary w-100" name="login">Sign In</button></form><div class="text-center mt-4">New user? <a class="fw-semibold text-decoration-none" href="register.php">Create account</a></div></div></body></html>
''')
write('register.php', r'''<?php
session_start(); include '1db.php';
if (isset($_SESSION['app_user_id'])) { header('Location: dashboard.php'); exit(); }
$msg=''; $type='danger';
if (isset($_POST['register'])) {
  $full=trim($_POST['full_name']??''); $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $confirm=$_POST['confirm_password']??'';
  if($full===''||$email===''||$pass==='') $msg='Please complete all required fields.';
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)) $msg='Please enter a valid email address.';
  elseif(strlen($pass)<6) $msg='Password must be at least 6 characters.';
  elseif($pass!==$confirm) $msg='Passwords do not match.';
  else {
    $stmt=$conn->prepare("SELECT user_id FROM app_users WHERE email=? LIMIT 1"); $stmt->bind_param('s',$email); $stmt->execute(); $r=$stmt->get_result();
    if($r && $r->num_rows) $msg='An account with this email already exists.';
    else {
      $hash=password_hash($pass,PASSWORD_DEFAULT); $ins=$conn->prepare("INSERT INTO app_users (full_name,email,password) VALUES (?,?,?)"); $ins->bind_param('sss',$full,$email,$hash);
      if($ins->execute()){ $msg='Account created successfully. You can log in now.'; $type='success'; }
      else $msg='Error: '.$ins->error;
    }
  }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Register</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#071d39,#0e335a,#1c5c96)}.card{width:100%;max-width:520px;border:none;border-radius:28px;box-shadow:0 30px 70px rgba(0,0,0,.22)}.brand{font-weight:800;color:#0e335a}.form-control{border-radius:16px;padding:.9rem 1rem}.btn{border-radius:999px;padding:.85rem 1rem}</style></head><body><div class="card p-4 p-md-5"><div class="text-center mb-4"><div class="brand h2 mb-1">TrustLedger</div><div class="text-secondary">Create your workspace account</div></div><?php if($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= htmlspecialchars($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><div class="col-12"><label class="form-label fw-semibold">Full Name</label><input class="form-control" type="text" name="full_name" required></div><div class="col-12"><label class="form-label fw-semibold">Email Address</label><input class="form-control" type="email" name="email" required></div><div class="col-md-6"><label class="form-label fw-semibold">Password</label><input class="form-control" type="password" name="password" required></div><div class="col-md-6"><label class="form-label fw-semibold">Confirm Password</label><input class="form-control" type="password" name="confirm_password" required></div><div class="col-12"><button class="btn btn-primary w-100" name="register">Create Account</button></div></form><div class="text-center mt-4">Already registered? <a class="fw-semibold text-decoration-none" href="login.php">Sign in</a></div></div></body></html>
''')
write('index.php', "<?php header('Location: login.php'); exit(); ?>\n")
write('2login.php', "<?php include 'login.php'; ?>\n")
write('3logout.php', "<?php include 'logout.php'; ?>\n")
write('select_workspace.php', "<?php header('Location: dashboard.php'); exit(); ?>\n")

# Generic report pages and views
write('cash_account.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$msg=''; $type='success'; $edit=false; $row=['cash_id'=>'','transaction_date'=>date('Y-m-d'),'description'=>'','transaction_type'=>'Cash In','amount'=>''];
if(isset($_GET['delete'])){ $id=(int)$_GET['delete']; if($conn->query("DELETE FROM cash_account WHERE cash_id=$id")) $msg='Cash transaction deleted.'; else {$msg='Delete failed: '.$conn->error; $type='danger';}}
if(isset($_GET['edit'])){ $id=(int)$_GET['edit']; $q=$conn->query("SELECT * FROM cash_account WHERE cash_id=$id"); if($q&&$q->num_rows){$row=$q->fetch_assoc(); $edit=true;}}
if($_SERVER['REQUEST_METHOD']==='POST'){
  $date=$_POST['transaction_date']??''; $desc=trim($_POST['description']??''); $tt=$_POST['transaction_type']??'Cash In'; $amt=(float)($_POST['amount']??0);
  if($date===''||$desc===''||$amt<=0){$msg='Please fill all required fields.'; $type='danger';}
  elseif(isset($_POST['save_cash'])){ $st=$conn->prepare("INSERT INTO cash_account (transaction_date,description,transaction_type,amount) VALUES (?,?,?,?)"); $st->bind_param('sssd',$date,$desc,$tt,$amt); if($st->execute()) $msg='Cash transaction added successfully.'; else {$msg='Error: '.$st->error; $type='danger';} }
  elseif(isset($_POST['update_cash'])){ $id=(int)($_POST['cash_id']??0); $st=$conn->prepare("UPDATE cash_account SET transaction_date=?,description=?,transaction_type=?,amount=? WHERE cash_id=?"); $st->bind_param('sssdi',$date,$desc,$tt,$amt,$id); if($st->execute()){ $msg='Cash transaction updated successfully.'; $edit=false; } else {$msg='Update failed: '.$st->error; $type='danger';} }
}
$list=app_fetch_all($conn,"SELECT * FROM cash_account ORDER BY transaction_date DESC, cash_id DESC");
$bal=(float)app_scalar($conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='Cash In' THEN amount ELSE -amount END),0) FROM cash_account",0);
app_page_header('Cash Account','cash_account.php'); ?>
<div class="row g-4"><div class="col-lg-4"><div class="card page-card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><h4 class="section-title mb-0"><?= $edit?'Edit Cash Entry':'Add Cash Entry' ?></h4><span class="badge text-bg-primary">Balance: <?= number_format($bal,2) ?></span></div><?php if($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if($edit): ?><input type="hidden" name="cash_id" value="<?= (int)$row['cash_id'] ?>"><?php endif; ?><div class="col-12"><label class="form-label">Date</label><input class="form-control" type="date" name="transaction_date" required value="<?= app_e($row['transaction_date']) ?>"></div><div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" required value="<?= app_e($row['description']) ?>"></div><div class="col-12"><label class="form-label">Transaction Type</label><select class="form-select" name="transaction_type"><option value="Cash In" <?= ($row['transaction_type']==='Cash In'?'selected':'') ?>>Cash In</option><option value="Cash Out" <?= ($row['transaction_type']==='Cash Out'?'selected':'') ?>>Cash Out</option></select></div><div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" name="amount" required value="<?= app_e($row['amount']) ?>"></div><div class="col-12 d-flex gap-2"><?php if($edit): ?><button class="btn btn-success px-4" name="update_cash">Update</button><a class="btn btn-secondary px-4" href="cash_account.php">Cancel</a><?php else: ?><button class="btn btn-primary px-4" name="save_cash">Save Entry</button><?php endif; ?></div></form></div></div><div class="col-lg-8"><div class="card page-card p-4"><h4 class="section-title mb-3">Cash Transactions</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Date</th><th>Description</th><th>Type</th><th class="text-end">Amount</th><th>Action</th></tr></thead><tbody><?php foreach($list as $r): ?><tr><td><?= (int)$r['cash_id'] ?></td><td><?= app_e($r['transaction_date']) ?></td><td><?= app_e($r['description']) ?></td><td><span class="badge <?= $r['transaction_type']==='Cash In'?'text-bg-success':'text-bg-danger' ?>"><?= app_e($r['transaction_type']) ?></span></td><td class="text-end"><?= number_format((float)$r['amount'],2) ?></td><td><a class="btn btn-sm btn-outline-primary" href="cash_account.php?edit=<?= (int)$r['cash_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger" href="cash_account.php?delete=<?= (int)$r['cash_id'] ?>" onclick="return confirm('Delete this entry?')">Delete</a></td></tr><?php endforeach; if(!$list): ?><tr><td colspan="6" class="text-center text-secondary py-4">No cash transactions found.</td></tr><?php endif; ?></tbody></table></div></div></div></div><?php app_page_footer(); ?>
''')
write('bank_account.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$msg=''; $type='success'; $edit=false; $row=['bank_id'=>'','transaction_date'=>date('Y-m-d'),'bank_name'=>'','account_number'=>'','description'=>'','transaction_type'=>'Credit','amount'=>''];
if(isset($_GET['delete'])){ $id=(int)$_GET['delete']; if($conn->query("DELETE FROM bank_account WHERE bank_id=$id")) $msg='Bank transaction deleted.'; else {$msg='Delete failed: '.$conn->error; $type='danger';}}
if(isset($_GET['edit'])){ $id=(int)$_GET['edit']; $q=$conn->query("SELECT * FROM bank_account WHERE bank_id=$id"); if($q&&$q->num_rows){$row=$q->fetch_assoc(); $edit=true;}}
if($_SERVER['REQUEST_METHOD']==='POST'){
  $date=$_POST['transaction_date']??''; $bank=trim($_POST['bank_name']??''); $acc=trim($_POST['account_number']??''); $desc=trim($_POST['description']??''); $tt=$_POST['transaction_type']??'Credit'; $amt=(float)($_POST['amount']??0);
  if($date===''||$bank===''||$acc===''||$desc===''||$amt<=0){$msg='Please fill all required fields.'; $type='danger';}
  elseif(isset($_POST['save_bank'])){ $st=$conn->prepare("INSERT INTO bank_account (transaction_date,bank_name,account_number,description,transaction_type,amount) VALUES (?,?,?,?,?,?)"); $st->bind_param('sssssd',$date,$bank,$acc,$desc,$tt,$amt); if($st->execute()) $msg='Bank transaction added successfully.'; else {$msg='Error: '.$st->error; $type='danger';} }
  elseif(isset($_POST['update_bank'])){ $id=(int)($_POST['bank_id']??0); $st=$conn->prepare("UPDATE bank_account SET transaction_date=?,bank_name=?,account_number=?,description=?,transaction_type=?,amount=? WHERE bank_id=?"); $st->bind_param('sssssdi',$date,$bank,$acc,$desc,$tt,$amt,$id); if($st->execute()){ $msg='Bank transaction updated successfully.'; $edit=false; } else {$msg='Update failed: '.$st->error; $type='danger';} }
}
$list=app_fetch_all($conn,"SELECT * FROM bank_account ORDER BY transaction_date DESC, bank_id DESC");
$bal=(float)app_scalar($conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='Credit' THEN amount ELSE -amount END),0) FROM bank_account",0);
app_page_header('Bank Account','bank_account.php'); ?>
<div class="row g-4"><div class="col-lg-4"><div class="card page-card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><h4 class="section-title mb-0"><?= $edit?'Edit Bank Entry':'Add Bank Entry' ?></h4><span class="badge text-bg-primary">Balance: <?= number_format($bal,2) ?></span></div><?php if($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if($edit): ?><input type="hidden" name="bank_id" value="<?= (int)$row['bank_id'] ?>"><?php endif; ?><div class="col-12"><label class="form-label">Date</label><input class="form-control" type="date" name="transaction_date" required value="<?= app_e($row['transaction_date']) ?>"></div><div class="col-12"><label class="form-label">Bank Name</label><input class="form-control" name="bank_name" required value="<?= app_e($row['bank_name']) ?>"></div><div class="col-12"><label class="form-label">Account Number</label><input class="form-control" name="account_number" required value="<?= app_e($row['account_number']) ?>"></div><div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" required value="<?= app_e($row['description']) ?>"></div><div class="col-12"><label class="form-label">Transaction Type</label><select class="form-select" name="transaction_type"><option value="Credit" <?= ($row['transaction_type']==='Credit'?'selected':'') ?>>Credit</option><option value="Debit" <?= ($row['transaction_type']==='Debit'?'selected':'') ?>>Debit</option></select></div><div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" name="amount" required value="<?= app_e($row['amount']) ?>"></div><div class="col-12 d-flex gap-2"><?php if($edit): ?><button class="btn btn-success px-4" name="update_bank">Update</button><a class="btn btn-secondary px-4" href="bank_account.php">Cancel</a><?php else: ?><button class="btn btn-primary px-4" name="save_bank">Save Entry</button><?php endif; ?></div></form></div></div><div class="col-lg-8"><div class="card page-card p-4"><h4 class="section-title mb-3">Bank Transactions</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Date</th><th>Bank</th><th>Account</th><th>Description</th><th>Type</th><th class="text-end">Amount</th><th>Action</th></tr></thead><tbody><?php foreach($list as $r): ?><tr><td><?= (int)$r['bank_id'] ?></td><td><?= app_e($r['transaction_date']) ?></td><td><?= app_e($r['bank_name']) ?></td><td><?= app_e($r['account_number']) ?></td><td><?= app_e($r['description']) ?></td><td><span class="badge <?= $r['transaction_type']==='Credit'?'text-bg-success':'text-bg-danger' ?>"><?= app_e($r['transaction_type']) ?></span></td><td class="text-end"><?= number_format((float)$r['amount'],2) ?></td><td><a class="btn btn-sm btn-outline-primary" href="bank_account.php?edit=<?= (int)$r['bank_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger" href="bank_account.php?delete=<?= (int)$r['bank_id'] ?>" onclick="return confirm('Delete this entry?')">Delete</a></td></tr><?php endforeach; if(!$list): ?><tr><td colspan="8" class="text-center text-secondary py-4">No bank transactions found.</td></tr><?php endif; ?></tbody></table></div></div></div></div><?php app_page_footer(); ?>
''')
write('accounts.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$msg=''; $type='success'; $edit=false; $row=['account_id'=>'','account_name'=>'','account_type'=>'Asset'];
if(isset($_GET['delete'])){ $id=(int)$_GET['delete']; if($conn->query("DELETE FROM accounts WHERE account_id=$id")) $msg='Account deleted.'; else {$msg='Delete failed: '.$conn->error; $type='danger';}}
if(isset($_GET['edit'])){ $id=(int)$_GET['edit']; $q=$conn->query("SELECT * FROM accounts WHERE account_id=$id"); if($q&&$q->num_rows){$row=$q->fetch_assoc(); $edit=true;}}
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['account_name']??''); $atype=trim($_POST['account_type']??'Asset');
  if($name===''){ $msg='Account name is required.'; $type='danger'; }
  elseif(isset($_POST['save_account'])){ $st=$conn->prepare("INSERT INTO accounts (account_name,account_type) VALUES (?,?)"); $st->bind_param('ss',$name,$atype); if($st->execute()) $msg='Account created successfully.'; else {$msg='Error: '.$st->error; $type='danger';} }
  elseif(isset($_POST['update_account'])){ $id=(int)($_POST['account_id']??0); $st=$conn->prepare("UPDATE accounts SET account_name=?, account_type=? WHERE account_id=?"); $st->bind_param('ssi',$name,$atype,$id); if($st->execute()){ $msg='Account updated successfully.'; $edit=false; } else {$msg='Update failed: '.$st->error; $type='danger';} }
}
$list=app_fetch_all($conn,"SELECT a.*, COALESCE(SUM(td.debit),0) total_debit, COALESCE(SUM(td.credit),0) total_credit FROM accounts a LEFT JOIN transaction_details td ON a.account_id=td.account_id GROUP BY a.account_id ORDER BY a.account_name ASC");
app_page_header('Chart of Accounts','accounts.php'); ?>
<div class="row g-4"><div class="col-lg-4"><div class="card page-card p-4"><h4 class="section-title mb-3"><?= $edit?'Edit Account':'Add Account' ?></h4><?php if($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if($edit): ?><input type="hidden" name="account_id" value="<?= (int)$row['account_id'] ?>"><?php endif; ?><div class="col-12"><label class="form-label">Account Name</label><input class="form-control" name="account_name" required value="<?= app_e($row['account_name']) ?>"></div><div class="col-12"><label class="form-label">Account Type</label><select class="form-select" name="account_type"><?php foreach(['Asset','Liability','Equity','Income','Expense'] as $t): ?><option value="<?= $t ?>" <?= ($row['account_type']===$t?'selected':'') ?>><?= $t ?></option><?php endforeach; ?></select></div><div class="col-12 d-flex gap-2"><?php if($edit): ?><button class="btn btn-success px-4" name="update_account">Update</button><a class="btn btn-secondary px-4" href="accounts.php">Cancel</a><?php else: ?><button class="btn btn-primary px-4" name="save_account">Save Account</button><?php endif; ?></div></form></div></div><div class="col-lg-8"><div class="card page-card p-4"><h4 class="section-title mb-3">Account List</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Account Name</th><th>Type</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th>Action</th></tr></thead><tbody><?php foreach($list as $r): ?><tr><td><?= (int)$r['account_id'] ?></td><td><?= app_e($r['account_name']) ?></td><td><?= app_e($r['account_type']) ?></td><td class="text-end"><?= number_format((float)$r['total_debit'],2) ?></td><td class="text-end"><?= number_format((float)$r['total_credit'],2) ?></td><td><a class="btn btn-sm btn-outline-primary" href="accounts.php?edit=<?= (int)$r['account_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger" href="accounts.php?delete=<?= (int)$r['account_id'] ?>" onclick="return confirm('Delete this account?')">Delete</a></td></tr><?php endforeach; if(!$list): ?><tr><td colspan="6" class="text-center text-secondary py-4">No accounts found.</td></tr><?php endif; ?></tbody></table></div></div></div></div><?php app_page_footer(); ?>
''')
write('voucher_entry.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$msg=''; $type='success';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_voucher'])){
  $date=$_POST['transaction_date']??''; $desc=trim($_POST['description']??''); $dr=(int)($_POST['debit_account_id']??0); $cr=(int)($_POST['credit_account_id']??0); $amt=(float)($_POST['amount']??0);
  if($date===''||$desc===''||$dr<=0||$cr<=0||$dr===$cr||$amt<=0){$msg='Please fill all fields correctly. Debit and credit accounts must be different.'; $type='danger';}
  else {
    $conn->begin_transaction();
    try{
      $st=$conn->prepare("INSERT INTO transactions (transaction_date, description) VALUES (?,?)"); $st->bind_param('ss',$date,$desc); $st->execute(); $tid=$conn->insert_id;
      $st2=$conn->prepare("INSERT INTO transaction_details (transaction_id, account_id, debit, credit) VALUES (?,?,?,?)"); $zero=0.0; $st2->bind_param('iidd',$tid,$dr,$amt,$zero); $st2->execute();
      $st3=$conn->prepare("INSERT INTO transaction_details (transaction_id, account_id, debit, credit) VALUES (?,?,?,?)"); $st3->bind_param('iidd',$tid,$cr,$zero,$amt); $st3->execute();
      $conn->commit(); $msg='Voucher saved successfully.';
    } catch(Throwable $e){ $conn->rollback(); $msg='Error: '.$e->getMessage(); $type='danger'; }
  }
}
$accounts=app_fetch_all($conn,"SELECT account_id, account_name, account_type FROM accounts ORDER BY account_name ASC");
$recent=app_fetch_all($conn,"SELECT transaction_id, transaction_date, description FROM transactions ORDER BY transaction_id DESC LIMIT 15");
app_page_header('Voucher Entry','voucher_entry.php'); ?>
<div class="row g-4"><div class="col-lg-5"><div class="card page-card p-4"><h4 class="section-title mb-3">Create Voucher</h4><?php if($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><div class="col-12"><label class="form-label">Date</label><input class="form-control" type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required></div><div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" required></div><div class="col-md-6"><label class="form-label">Debit Account</label><select class="form-select" name="debit_account_id" required><option value="">Select</option><?php foreach($accounts as $a): ?><option value="<?= (int)$a['account_id'] ?>"><?= app_e($a['account_name']) ?> (<?= app_e($a['account_type']) ?>)</option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">Credit Account</label><select class="form-select" name="credit_account_id" required><option value="">Select</option><?php foreach($accounts as $a): ?><option value="<?= (int)$a['account_id'] ?>"><?= app_e($a['account_name']) ?> (<?= app_e($a['account_type']) ?>)</option><?php endforeach; ?></select></div><div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" name="amount" required></div><div class="col-12"><button class="btn btn-primary px-4" name="save_voucher">Save Voucher</button></div></form></div></div><div class="col-lg-7"><div class="card page-card p-4"><h4 class="section-title mb-3">Recent Vouchers</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Date</th><th>Description</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><?= (int)$r['transaction_id'] ?></td><td><?= app_e($r['transaction_date']) ?></td><td><?= app_e($r['description']) ?></td></tr><?php endforeach; if(!$recent): ?><tr><td colspan="3" class="text-center text-secondary py-4">No vouchers found.</td></tr><?php endif; ?></tbody></table></div></div></div></div><?php app_page_footer(); ?>
''')
write('journal_entries.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$from=$_GET['from_date']??''; $to=$_GET['to_date']??''; $where=[];
if($from!=='') $where[]="t.transaction_date >= '".$conn->real_escape_string($from)."'";
if($to!=='') $where[]="t.transaction_date <= '".$conn->real_escape_string($to)."'";
$sqlWhere=$where?('WHERE '.implode(' AND ',$where)):'';
$rows=app_fetch_all($conn,"SELECT t.transaction_id,t.transaction_date,t.description,td.detail_id,td.debit,td.credit,a.account_name,a.account_type FROM transactions t INNER JOIN transaction_details td ON t.transaction_id=td.transaction_id INNER JOIN accounts a ON td.account_id=a.account_id $sqlWhere ORDER BY t.transaction_date DESC, t.transaction_id DESC, td.detail_id ASC");
app_page_header('Journal Entries','journal_entries.php'); ?>
<div class="card page-card p-4 mb-4"><form class="row g-3"><div class="col-md-4"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div><div class="col-md-4"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div><div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">Filter</button><a class="btn btn-outline-secondary px-4" href="journal_entries.php">Reset</a></div></form></div><div class="card page-card p-4"><h4 class="section-title mb-3">Journal Book</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>Txn ID</th><th>Date</th><th>Description</th><th>Account</th><th>Type</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['transaction_id'] ?></td><td><?= app_e($r['transaction_date']) ?></td><td><?= app_e($r['description']) ?></td><td><?= app_e($r['account_name']) ?></td><td><?= app_e($r['account_type']) ?></td><td class="text-end"><?= number_format((float)$r['debit'],2) ?></td><td class="text-end"><?= number_format((float)$r['credit'],2) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-4">No journal entries found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>
''')
write('general_ledger.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$acc=(int)($_GET['account_id']??0); $from=$_GET['from_date']??''; $to=$_GET['to_date']??'';
$accounts=app_fetch_all($conn,"SELECT account_id, account_name, account_type FROM accounts ORDER BY account_name ASC");
$selected=null; foreach($accounts as $a){ if((int)$a['account_id']===$acc){ $selected=$a; break; }}
$rows=[]; $balance=0.0;
if($acc>0){ $where=["td.account_id=$acc"]; if($from!=='') $where[]="t.transaction_date >= '".$conn->real_escape_string($from)."'"; if($to!=='') $where[]="t.transaction_date <= '".$conn->real_escape_string($to)."'"; $sqlWhere='WHERE '.implode(' AND ',$where); $rows=app_fetch_all($conn,"SELECT t.transaction_id,t.transaction_date,t.description,td.debit,td.credit FROM transaction_details td INNER JOIN transactions t ON td.transaction_id=t.transaction_id $sqlWhere ORDER BY t.transaction_date ASC, t.transaction_id ASC"); }
app_page_header('General Ledger','general_ledger.php'); ?>
<div class="card page-card p-4 mb-4"><form class="row g-3"><div class="col-md-5"><label class="form-label">Account</label><select class="form-select" name="account_id"><option value="0">Select account</option><?php foreach($accounts as $a): ?><option value="<?= (int)$a['account_id'] ?>" <?= $acc==(int)$a['account_id']?'selected':'' ?>><?= app_e($a['account_name']) ?> (<?= app_e($a['account_type']) ?>)</option><?php endforeach; ?></select></div><div class="col-md-3"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div><div class="col-md-3"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div><div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100">Go</button></div></form></div><?php if($selected): ?><div class="card page-card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><h4 class="section-title mb-1"><?= app_e($selected['account_name']) ?></h4><div class="subtitle"><?= app_e($selected['account_type']) ?></div></div></div><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>Date</th><th>Txn ID</th><th>Description</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr></thead><tbody><?php foreach($rows as $r): $balance += ((float)$r['debit'] - (float)$r['credit']); ?><tr><td><?= app_e($r['transaction_date']) ?></td><td><?= (int)$r['transaction_id'] ?></td><td><?= app_e($r['description']) ?></td><td class="text-end"><?= number_format((float)$r['debit'],2) ?></td><td class="text-end"><?= number_format((float)$r['credit'],2) ?></td><td class="text-end"><?= number_format($balance,2) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">No ledger entries found.</td></tr><?php endif; ?></tbody></table></div></div><?php else: ?><div class="card page-card p-5 text-center"><div class="metric">0</div><div class="subtitle">Select an account to view ledger details.</div></div><?php endif; ?><?php app_page_footer(); ?>
''')
write('trial_balance.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$rows=app_fetch_all($conn,"SELECT a.account_name,a.account_type,COALESCE(SUM(td.debit),0) total_debit,COALESCE(SUM(td.credit),0) total_credit FROM accounts a LEFT JOIN transaction_details td ON a.account_id=td.account_id GROUP BY a.account_id ORDER BY a.account_name ASC");
$td=0; $tc=0; foreach($rows as $r){ $td+=(float)$r['total_debit']; $tc+=(float)$r['total_credit']; }
app_page_header('Trial Balance','trial_balance.php'); ?>
<div class="row g-4 mb-4"><div class="col-md-6"><div class="card stat-card p-4"><div class="subtitle">Total Debit</div><div class="metric"><?= number_format($td,2) ?></div></div></div><div class="col-md-6"><div class="card stat-card p-4"><div class="subtitle">Total Credit</div><div class="metric"><?= number_format($tc,2) ?></div></div></div></div><div class="card page-card p-4"><h4 class="section-title mb-3">Trial Balance Statement</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>Account Name</th><th>Type</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= app_e($r['account_name']) ?></td><td><?= app_e($r['account_type']) ?></td><td class="text-end"><?= number_format((float)$r['total_debit'],2) ?></td><td class="text-end"><?= number_format((float)$r['total_credit'],2) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="4" class="text-center text-secondary py-4">No trial balance data available.</td></tr><?php endif; ?></tbody><tfoot><tr><th colspan="2" class="text-end">Totals</th><th class="text-end"><?= number_format($td,2) ?></th><th class="text-end"><?= number_format($tc,2) ?></th></tr></tfoot></table></div></div><?php app_page_footer(); ?>
''')
write('income_statement.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$from=$_GET['from_date']??''; $to=$_GET['to_date']??''; $dw=''; $ew=''; $sw=''; $pw='';
if($from!=='' && $to!==''){ $f=$conn->real_escape_string($from); $t=$conn->real_escape_string($to); $dw="WHERE donation_date BETWEEN '$f' AND '$t'"; $ew="WHERE expense_date BETWEEN '$f' AND '$t'"; $sw="WHERE payment_date BETWEEN '$f' AND '$t'"; $pw="WHERE record_date BETWEEN '$f' AND '$t'"; }
$income=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM donations $dw",0); $expense=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM expenses $ew",0); $salary=(float)app_scalar($conn,"SELECT COALESCE(SUM(net_salary),0) FROM salaries $sw",0); $epf=app_table_exists($conn,'epf_etf') ? (float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM epf_etf $pw",0) : 0; $net=$income-($expense+$salary+$epf);
app_page_header('Income Statement','income_statement.php'); ?>
<div class="card page-card p-4 mb-4"><form class="row g-3"><div class="col-md-4"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div><div class="col-md-4"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div><div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">Filter</button><a class="btn btn-outline-secondary px-4" href="income_statement.php">Reset</a></div></form></div><div class="row g-4 mb-4"><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Income</div><div class="metric"><?= number_format($income,2) ?></div></div></div><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Expenses</div><div class="metric"><?= number_format($expense,2) ?></div></div></div><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Salaries</div><div class="metric"><?= number_format($salary,2) ?></div></div></div><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">EPF / ETF</div><div class="metric"><?= number_format($epf,2) ?></div></div></div></div><div class="card page-card p-4"><h4 class="section-title mb-3">Statement Summary</h4><div class="table-responsive table-wrap"><table class="table mb-0"><tbody><tr><th>Total Income</th><td class="text-end"><?= number_format($income,2) ?></td></tr><tr><th>Total Expenses</th><td class="text-end"><?= number_format($expense,2) ?></td></tr><tr><th>Total Salaries</th><td class="text-end"><?= number_format($salary,2) ?></td></tr><tr><th>Total EPF/ETF</th><td class="text-end"><?= number_format($epf,2) ?></td></tr><tr><th>Net Result</th><td class="text-end fw-bold <?= $net>=0?'text-success':'text-danger' ?>"><?= number_format($net,2) ?></td></tr></tbody></table></div></div><?php app_page_footer(); ?>
''')
write('balance_sheet.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$asOn=$_GET['as_on_date']??date('Y-m-d'); $d=$conn->real_escape_string($asOn);
$cash=(float)app_scalar($conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='Cash In' THEN amount ELSE -amount END),0) FROM cash_account WHERE transaction_date <= '$d'",0);
$bank=(float)app_scalar($conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='Credit' THEN amount ELSE -amount END),0) FROM bank_account WHERE transaction_date <= '$d'",0);
$assets=(float)app_scalar($conn,"SELECT COALESCE(SUM(cost_value),0) FROM assets WHERE purchase_date <= '$d'",0);
$liab=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM liabilities WHERE liability_date <= '$d'",0);
$income=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM donations WHERE donation_date <= '$d'",0);
$expense=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date <= '$d'",0);
$salary=(float)app_scalar($conn,"SELECT COALESCE(SUM(net_salary),0) FROM salaries WHERE payment_date <= '$d'",0);
$equity=$income-($expense+$salary+$liab);
$totalAssets=$cash+$bank+$assets;
$totalLE=$liab+$equity;
app_page_header('Balance Sheet','balance_sheet.php'); ?>
<div class="card page-card p-4 mb-4"><form class="row g-3"><div class="col-md-4"><label class="form-label">As On Date</label><input class="form-control" type="date" name="as_on_date" value="<?= app_e($asOn) ?>"></div><div class="col-md-8 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">View</button><a class="btn btn-outline-secondary px-4" href="balance_sheet.php">Today</a></div></form></div><div class="row g-4"><div class="col-lg-6"><div class="card page-card p-4"><h4 class="section-title mb-3">Assets</h4><div class="table-responsive table-wrap"><table class="table mb-0"><tbody><tr><th>Cash</th><td class="text-end"><?= number_format($cash,2) ?></td></tr><tr><th>Bank</th><td class="text-end"><?= number_format($bank,2) ?></td></tr><tr><th>Fixed Assets</th><td class="text-end"><?= number_format($assets,2) ?></td></tr><tr><th>Total Assets</th><td class="text-end fw-bold"><?= number_format($totalAssets,2) ?></td></tr></tbody></table></div></div></div><div class="col-lg-6"><div class="card page-card p-4"><h4 class="section-title mb-3">Liabilities & Equity</h4><div class="table-responsive table-wrap"><table class="table mb-0"><tbody><tr><th>Liabilities</th><td class="text-end"><?= number_format($liab,2) ?></td></tr><tr><th>Equity / Accumulated Fund</th><td class="text-end"><?= number_format($equity,2) ?></td></tr><tr><th>Total</th><td class="text-end fw-bold"><?= number_format($totalLE,2) ?></td></tr></tbody></table></div></div></div></div><?php app_page_footer(); ?>
''')
write('receipt_payment_account.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$from=$_GET['from_date']??''; $to=$_GET['to_date']??'';
$dw=''; $ew=''; $sw=''; $cw=''; $bw='';
if($from!=='' && $to!==''){ $f=$conn->real_escape_string($from); $t=$conn->real_escape_string($to); $dw="WHERE donation_date BETWEEN '$f' AND '$t'"; $ew="WHERE expense_date BETWEEN '$f' AND '$t'"; $sw="WHERE payment_date BETWEEN '$f' AND '$t'"; $cw="WHERE transaction_date BETWEEN '$f' AND '$t'"; $bw="WHERE transaction_date BETWEEN '$f' AND '$t'"; }
$don=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM donations $dw",0); $cashIn=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM cash_account ".($cw?"$cw AND transaction_type='Cash In'":"WHERE transaction_type='Cash In'"),0); $bankCr=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM bank_account ".($bw?"$bw AND transaction_type='Credit'":"WHERE transaction_type='Credit'"),0);
$exp=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM expenses $ew",0); $sal=(float)app_scalar($conn,"SELECT COALESCE(SUM(net_salary),0) FROM salaries $sw",0); $cashOut=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM cash_account ".($cw?"$cw AND transaction_type='Cash Out'":"WHERE transaction_type='Cash Out'"),0); $bankDb=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM bank_account ".($bw?"$bw AND transaction_type='Debit'":"WHERE transaction_type='Debit'"),0);
$rec=$don+$cashIn+$bankCr; $pay=$exp+$sal+$cashOut+$bankDb;
app_page_header('Receipt & Payment Account','receipt_payment_account.php'); ?>
<div class="card page-card p-4 mb-4"><form class="row g-3"><div class="col-md-4"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div><div class="col-md-4"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div><div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">Filter</button><a class="btn btn-outline-secondary px-4" href="receipt_payment_account.php">Reset</a></div></form></div><div class="row g-4"><div class="col-lg-6"><div class="card page-card p-4"><h4 class="section-title mb-3">Receipts</h4><table class="table mb-0"><tbody><tr><th>Donations</th><td class="text-end"><?= number_format($don,2) ?></td></tr><tr><th>Cash In</th><td class="text-end"><?= number_format($cashIn,2) ?></td></tr><tr><th>Bank Credit</th><td class="text-end"><?= number_format($bankCr,2) ?></td></tr><tr><th>Total Receipts</th><td class="text-end fw-bold"><?= number_format($rec,2) ?></td></tr></tbody></table></div></div><div class="col-lg-6"><div class="card page-card p-4"><h4 class="section-title mb-3">Payments</h4><table class="table mb-0"><tbody><tr><th>Expenses</th><td class="text-end"><?= number_format($exp,2) ?></td></tr><tr><th>Salaries</th><td class="text-end"><?= number_format($sal,2) ?></td></tr><tr><th>Cash Out</th><td class="text-end"><?= number_format($cashOut,2) ?></td></tr><tr><th>Bank Debit</th><td class="text-end"><?= number_format($bankDb,2) ?></td></tr><tr><th>Total Payments</th><td class="text-end fw-bold"><?= number_format($pay,2) ?></td></tr></tbody></table></div></div></div><?php app_page_footer(); ?>
''')
write('final_report.php', r'''<?php
session_start(); include '1db.php'; include 'app_layout.php'; app_require_login();
$asOn=$_GET['as_on_date']??date('Y-m-d'); $d=$conn->real_escape_string($asOn);
$income=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM donations WHERE donation_date <= '$d'",0); $expense=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date <= '$d'",0); $salary=(float)app_scalar($conn,"SELECT COALESCE(SUM(net_salary),0) FROM salaries WHERE payment_date <= '$d'",0); $epf=app_table_exists($conn,'epf_etf') ? (float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM epf_etf WHERE record_date <= '$d'",0) : 0; $net=$income-($expense+$salary+$epf);
$cash=(float)app_scalar($conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='Cash In' THEN amount ELSE -amount END),0) FROM cash_account WHERE transaction_date <= '$d'",0); $bank=(float)app_scalar($conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='Credit' THEN amount ELSE -amount END),0) FROM bank_account WHERE transaction_date <= '$d'",0); $assets=(float)app_scalar($conn,"SELECT COALESCE(SUM(cost_value),0) FROM assets WHERE purchase_date <= '$d'",0); $liab=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM liabilities WHERE liability_date <= '$d'",0);
app_page_header('Final Financial Report','final_report.php'); ?>
<div class="card page-card p-4 mb-4"><form class="row g-3"><div class="col-md-4"><label class="form-label">As On Date</label><input class="form-control" type="date" name="as_on_date" value="<?= app_e($asOn) ?>"></div><div class="col-md-8 d-flex align-items-end"><button class="btn btn-primary px-4">Refresh Report</button></div></form></div><div class="row g-4 mb-4"><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Total Income</div><div class="metric"><?= number_format($income,2) ?></div></div></div><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Total Expenditure</div><div class="metric"><?= number_format($expense+$salary+$epf,2) ?></div></div></div><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Net Result</div><div class="metric <?= $net>=0?'text-success':'text-danger' ?>"><?= number_format($net,2) ?></div></div></div><div class="col-md-3"><div class="card stat-card p-4"><div class="subtitle">Total Assets</div><div class="metric"><?= number_format($cash+$bank+$assets,2) ?></div></div></div></div><div class="row g-4"><div class="col-lg-6"><div class="card page-card p-4"><h4 class="section-title mb-3">Performance Summary</h4><table class="table mb-0"><tbody><tr><th>Donations / Income</th><td class="text-end"><?= number_format($income,2) ?></td></tr><tr><th>Expenses</th><td class="text-end"><?= number_format($expense,2) ?></td></tr><tr><th>Salaries</th><td class="text-end"><?= number_format($salary,2) ?></td></tr><tr><th>EPF / ETF</th><td class="text-end"><?= number_format($epf,2) ?></td></tr><tr><th>Net Surplus / Deficit</th><td class="text-end fw-bold <?= $net>=0?'text-success':'text-danger' ?>"><?= number_format($net,2) ?></td></tr></tbody></table></div></div><div class="col-lg-6"><div class="card page-card p-4"><h4 class="section-title mb-3">Financial Position</h4><table class="table mb-0"><tbody><tr><th>Cash Balance</th><td class="text-end"><?= number_format($cash,2) ?></td></tr><tr><th>Bank Balance</th><td class="text-end"><?= number_format($bank,2) ?></td></tr><tr><th>Asset Value</th><td class="text-end"><?= number_format($assets,2) ?></td></tr><tr><th>Liabilities</th><td class="text-end"><?= number_format($liab,2) ?></td></tr></tbody></table></div></div></div><?php app_page_footer(); ?>
''')

# Themed list/report pages
write('6view_donar.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $rows=app_fetch_all($conn,"SELECT donor_id, donor_name, phone, email, address FROM donors ORDER BY donor_name ASC"); app_page_header('Donor Directory','6view_donar.php'); ?><div class="card page-card p-4"><h4 class="section-title mb-3">All Donors</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['donor_id'] ?></td><td><?= app_e($r['donor_name']) ?></td><td><?= app_e($r['phone']) ?></td><td><?= app_e($r['email']) ?></td><td><?= app_e($r['address']) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="5" class="text-center text-secondary py-4">No donors found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>''')
write('12employee_details.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $rows=app_fetch_all($conn,"SELECT employee_id, employee_name, nic, phone, email, position, basic_salary, join_date FROM employees ORDER BY employee_name ASC"); app_page_header('Employee Details','12employee_details.php'); ?><div class="card page-card p-4"><h4 class="section-title mb-3">Employee Master List</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Name</th><th>NIC</th><th>Phone</th><th>Email</th><th>Position</th><th>Basic Salary</th><th>Join Date</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['employee_id'] ?></td><td><?= app_e($r['employee_name']) ?></td><td><?= app_e($r['nic']) ?></td><td><?= app_e($r['phone']) ?></td><td><?= app_e($r['email']) ?></td><td><?= app_e($r['position']) ?></td><td><?= number_format((float)$r['basic_salary'],2) ?></td><td><?= app_e($r['join_date']) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="8" class="text-center text-secondary py-4">No employees found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>''')
write('fundview.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $hasTotal=app_column_exists($conn,'funds','total_amount'); $rows=app_fetch_all($conn,"SELECT * FROM funds ORDER BY fund_name ASC"); app_page_header('Fund Summary','fundview.php'); ?><div class="card page-card p-4"><h4 class="section-title mb-3">Fund Overview</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Fund Name</th><th>Description</th><?php if($hasTotal): ?><th>Total Amount</th><?php endif; ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['fund_id'] ?></td><td><?= app_e($r['fund_name']) ?></td><td><?= app_e($r['description']) ?></td><?php if($hasTotal): ?><td><?= number_format((float)($r['total_amount']??0),2) ?></td><?php endif; ?></tr><?php endforeach; if(!$rows): ?><tr><td colspan="<?= $hasTotal?4:3 ?>" class="text-center text-secondary py-4">No funds found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>''')
write('8donation_report.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $rows=app_fetch_all($conn,"SELECT d.donation_id,d.donation_date,d.amount,COALESCE(d.payment_source,d.payment_method) payment_mode,d.notes,dn.donor_name,f.fund_name FROM donations d LEFT JOIN donors dn ON d.donor_id=dn.donor_id LEFT JOIN funds f ON d.fund_id=f.fund_id ORDER BY d.donation_date DESC, d.donation_id DESC"); $total=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM donations",0); app_page_header('Donation Report','8donation_report.php'); ?><div class="row g-4 mb-4"><div class="col-md-4"><div class="card stat-card p-4"><div class="subtitle">Total Donations</div><div class="metric"><?= number_format($total,2) ?></div></div></div></div><div class="card page-card p-4"><h4 class="section-title mb-3">Donation Transactions</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Date</th><th>Donor</th><th>Fund</th><th>Payment</th><th class="text-end">Amount</th><th>Notes</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['donation_id'] ?></td><td><?= app_e($r['donation_date']) ?></td><td><?= app_e($r['donor_name']) ?></td><td><?= app_e($r['fund_name']) ?></td><td><?= app_e($r['payment_mode']) ?></td><td class="text-end"><?= number_format((float)$r['amount'],2) ?></td><td><?= app_e($r['notes']) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-4">No donations found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>''')
write('10expence_report.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $rows=app_fetch_all($conn,"SELECT expense_id, expenses, expense_date, description, payment_source, amount FROM expenses ORDER BY expense_date DESC, expense_id DESC"); $total=(float)app_scalar($conn,"SELECT COALESCE(SUM(amount),0) FROM expenses",0); app_page_header('Expense Report','10expence_report.php'); ?><div class="row g-4 mb-4"><div class="col-md-4"><div class="card stat-card p-4"><div class="subtitle">Total Expenses</div><div class="metric"><?= number_format($total,2) ?></div></div></div></div><div class="card page-card p-4"><h4 class="section-title mb-3">Expense Transactions</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Date</th><th>Expense</th><th>Payment</th><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['expense_id'] ?></td><td><?= app_e($r['expense_date']) ?></td><td><?= app_e($r['expenses']) ?></td><td><?= app_e($r['payment_source']) ?></td><td><?= app_e($r['description']) ?></td><td class="text-end"><?= number_format((float)$r['amount'],2) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">No expenses found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>''')
write('14payslips.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $rows=app_fetch_all($conn,"SELECT s.salary_id,s.salary_month,s.basic_salary,s.allowance,s.deduction,s.net_salary,s.payment_date,COALESCE(e.employee_name, CONCAT('Employee #', s.employee_id)) employee_name FROM salaries s LEFT JOIN employees e ON s.employee_id=e.employee_id ORDER BY s.payment_date DESC, s.salary_id DESC"); app_page_header('Payslips','14payslips.php'); ?><div class="card page-card p-4"><h4 class="section-title mb-3">Salary Payslips</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><th>ID</th><th>Employee</th><th>Month</th><th>Payment Date</th><th class="text-end">Basic</th><th class="text-end">Allowance</th><th class="text-end">Deduction</th><th class="text-end">Net</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= (int)$r['salary_id'] ?></td><td><?= app_e($r['employee_name']) ?></td><td><?= app_e($r['salary_month']) ?></td><td><?= app_e($r['payment_date']) ?></td><td class="text-end"><?= number_format((float)$r['basic_salary'],2) ?></td><td class="text-end"><?= number_format((float)$r['allowance'],2) ?></td><td class="text-end"><?= number_format((float)$r['deduction'],2) ?></td><td class="text-end fw-bold"><?= number_format((float)$r['net_salary'],2) ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="8" class="text-center text-secondary py-4">No payslips found.</td></tr><?php endif; ?></tbody></table></div></div><?php app_page_footer(); ?>''')
write('assets_view.php', "<?php include 'assets.php'; ?>\n")
write('liability_view.php', "<?php include 'liability.php'; ?>\n")
write('cash_account_view.php', "<?php include 'cash_account.php'; ?>\n")
write('bank_account_view.php', "<?php include 'bank_account.php'; ?>\n")
write('salary_view.php', "<?php include '14payslips.php'; ?>\n")
write('salaryview.php', "<?php include '14payslips.php'; ?>\n")
write('view_donar.php', "<?php include '6view_donar.php'; ?>\n")
write('doner_report.php', "<?php include '8donation_report.php'; ?>\n")
write('epf&etf.php', r'''<?php session_start(); include '1db.php'; include 'app_layout.php'; app_require_login(); $exists=app_table_exists($conn,'epf_etf'); $rows=$exists?app_fetch_all($conn,"SELECT * FROM epf_etf ORDER BY 1 DESC"):[]; app_page_header('EPF & ETF','epf_etf.php'); ?><div class="card page-card p-4"><?php if(!$exists): ?><div class="alert alert-warning rounded-4">The <strong>epf_etf</strong> table was not found in the database.</div><?php else: ?><h4 class="section-title mb-3">EPF / ETF Records</h4><div class="table-responsive table-wrap"><table class="table table-hover mb-0"><thead><tr><?php if($rows){ foreach(array_keys($rows[0]) as $c) echo '<th>'.app_e(ucwords(str_replace('_',' ',$c))).'</th>'; } ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><?php foreach($r as $v): ?><td><?= app_e($v) ?></td><?php endforeach; ?></tr><?php endforeach; if(!$rows): ?><tr><td class="text-center text-secondary py-4">No EPF / ETF records found.</td></tr><?php endif; ?></tbody></table></div><?php endif; ?></div><?php app_page_footer(); ?>''')
write('epf_etf_payslip.php', "<?php include 'epf&etf.php'; ?>\n")
