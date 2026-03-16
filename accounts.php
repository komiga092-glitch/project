<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$type = 'success';
$edit = false;
$row = ['account_id' => '', 'account_name' => '', 'account_type' => 'Asset'];
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  if ($conn->query("DELETE FROM accounts WHERE account_id=$id")) $msg = 'Account deleted.';
  else {
    $msg = 'Delete failed: ' . $conn->error;
    $type = 'danger';
  }
}
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $q = $conn->query("SELECT * FROM accounts WHERE account_id=$id");
  if ($q && $q->num_rows) {
    $row = $q->fetch_assoc();
    $edit = true;
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['account_name'] ?? '');
  $atype = trim($_POST['account_type'] ?? 'Asset');
  if ($name === '') {
    $msg = 'Account name is required.';
    $type = 'danger';
  } elseif (isset($_POST['save_account'])) {
    $st = $conn->prepare("INSERT INTO accounts (account_name,account_type) VALUES (?,?)");
    $st->bind_param('ss', $name, $atype);
    if ($st->execute()) $msg = 'Account created successfully.';
    else {
      $msg = 'Error: ' . $st->error;
      $type = 'danger';
    }
  } elseif (isset($_POST['update_account'])) {
    $id = (int)($_POST['account_id'] ?? 0);
    $st = $conn->prepare("UPDATE accounts SET account_name=?, account_type=? WHERE account_id=?");
    $st->bind_param('ssi', $name, $atype, $id);
    if ($st->execute()) {
      $msg = 'Account updated successfully.';
      $edit = false;
    } else {
      $msg = 'Update failed: ' . $st->error;
      $type = 'danger';
    }
  }
}
$list = app_fetch_all($conn, "SELECT a.*, COALESCE(SUM(td.debit),0) total_debit, COALESCE(SUM(td.credit),0) total_credit FROM accounts a LEFT JOIN transaction_details td ON a.account_id=td.account_id GROUP BY a.account_id ORDER BY a.account_name ASC");
app_page_header('Chart of Accounts', 'accounts.php'); ?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card page-card p-4">
      <h4 class="section-title mb-3"><?= $edit ? 'Edit Account' : 'Add Account' ?></h4><?php if ($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit): ?><input type="hidden" name="account_id" value="<?= (int)$row['account_id'] ?>"><?php endif; ?><div class="col-12"><label class="form-label">Account Name</label><input class="form-control" name="account_name" required value="<?= app_e($row['account_name']) ?>"></div>
        <div class="col-12"><label class="form-label">Account Type</label><select class="form-select" name="account_type"><?php foreach (['Asset', 'Liability', 'Equity', 'Income', 'Expense'] as $t): ?><option value="<?= $t ?>" <?= ($row['account_type'] === $t ? 'selected' : '') ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <div class="col-12 d-flex gap-2"><?php if ($edit): ?><button class="btn btn-success px-4" name="update_account">Update</button><a class="btn btn-secondary px-4" href="accounts.php">Cancel</a><?php else: ?><button class="btn btn-primary px-4" name="save_account">Save Account</button><?php endif; ?></div>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card page-card p-4">
      <h4 class="section-title mb-3">Account List</h4>
      <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Account Name</th>
              <th>Type</th>
              <th class="text-end">Debit</th>
              <th class="text-end">Credit</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody><?php foreach ($list as $r): ?><tr>
                <td><?= (int)$r['account_id'] ?></td>
                <td><?= app_e($r['account_name']) ?></td>
                <td><?= app_e($r['account_type']) ?></td>
                <td class="text-end"><?= number_format((float)$r['total_debit'], 2) ?></td>
                <td class="text-end"><?= number_format((float)$r['total_credit'], 2) ?></td>
                <td><a class="btn btn-sm btn-outline-primary" href="accounts.php?edit=<?= (int)$r['account_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger" href="accounts.php?delete=<?= (int)$r['account_id'] ?>" onclick="return confirm('Delete this account?')">Delete</a></td>
              </tr><?php endforeach;
                  if (!$list): ?><tr>
                <td colspan="6" class="text-center text-secondary py-4">No accounts found.</td>
              </tr><?php endif; ?></tbody>
        </table>
      </div>
    </div>
  </div>
</div><?php app_page_footer(); ?>