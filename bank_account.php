<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$type = 'success';
$edit = false;
$row = ['bank_id' => '', 'transaction_date' => date('Y-m-d'), 'bank_name' => '', 'account_number' => '', 'description' => '', 'transaction_type' => 'Credit', 'amount' => ''];
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  if ($conn->query("DELETE FROM bank_account WHERE bank_id=$id")) $msg = 'Bank transaction deleted.';
  else {
    $msg = 'Delete failed: ' . $conn->error;
    $type = 'danger';
  }
}
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $q = $conn->query("SELECT * FROM bank_account WHERE bank_id=$id");
  if ($q && $q->num_rows) {
    $row = $q->fetch_assoc();
    $edit = true;
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $date = $_POST['transaction_date'] ?? '';
  $bank = trim($_POST['bank_name'] ?? '');
  $acc = trim($_POST['account_number'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  $tt = $_POST['transaction_type'] ?? 'Credit';
  $amt = (float)($_POST['amount'] ?? 0);
  if ($date === '' || $bank === '' || $acc === '' || $desc === '' || $amt <= 0) {
    $msg = 'Please fill all required fields.';
    $type = 'danger';
  } elseif (isset($_POST['save_bank'])) {
    $st = $conn->prepare("INSERT INTO bank_account (transaction_date,bank_name,account_number,description,transaction_type,amount) VALUES (?,?,?,?,?,?)");
    $st->bind_param('sssssd', $date, $bank, $acc, $desc, $tt, $amt);
    if ($st->execute()) $msg = 'Bank transaction added successfully.';
    else {
      $msg = 'Error: ' . $st->error;
      $type = 'danger';
    }
  } elseif (isset($_POST['update_bank'])) {
    $id = (int)($_POST['bank_id'] ?? 0);
    $st = $conn->prepare("UPDATE bank_account SET transaction_date=?,bank_name=?,account_number=?,description=?,transaction_type=?,amount=? WHERE bank_id=?");
    $st->bind_param('sssssdi', $date, $bank, $acc, $desc, $tt, $amt, $id);
    if ($st->execute()) {
      $msg = 'Bank transaction updated successfully.';
      $edit = false;
    } else {
      $msg = 'Update failed: ' . $st->error;
      $type = 'danger';
    }
  }
}
$list = app_fetch_all($conn, "SELECT * FROM bank_account ORDER BY transaction_date DESC, bank_id DESC");
$bal = (float)app_scalar($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type='Credit' THEN amount ELSE -amount END),0) FROM bank_account", 0);
app_page_header('Bank Account', 'bank_account.php'); ?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card page-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="section-title mb-0"><?= $edit ? 'Edit Bank Entry' : 'Add Bank Entry' ?></h4><span class="badge text-bg-primary">Balance: <?= number_format($bal, 2) ?></span>
      </div><?php if ($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit): ?><input type="hidden" name="bank_id" value="<?= (int)$row['bank_id'] ?>"><?php endif; ?><div class="col-12"><label class="form-label">Date</label><input class="form-control" type="date" name="transaction_date" required value="<?= app_e($row['transaction_date']) ?>"></div>
        <div class="col-12"><label class="form-label">Bank Name</label><input class="form-control" name="bank_name" required value="<?= app_e($row['bank_name']) ?>"></div>
        <div class="col-12"><label class="form-label">Account Number</label><input class="form-control" name="account_number" required value="<?= app_e($row['account_number']) ?>"></div>
        <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" required value="<?= app_e($row['description']) ?>"></div>
        <div class="col-12"><label class="form-label">Transaction Type</label><select class="form-select" name="transaction_type">
            <option value="Credit" <?= ($row['transaction_type'] === 'Credit' ? 'selected' : '') ?>>Credit</option>
            <option value="Debit" <?= ($row['transaction_type'] === 'Debit' ? 'selected' : '') ?>>Debit</option>
          </select></div>
        <div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" name="amount" required value="<?= app_e($row['amount']) ?>"></div>
        <div class="col-12 d-flex gap-2"><?php if ($edit): ?><button class="btn btn-success px-4" name="update_bank">Update</button><a class="btn btn-secondary px-4" href="bank_account.php">Cancel</a><?php else: ?><button class="btn btn-primary px-4" name="save_bank">Save Entry</button><?php endif; ?></div>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card page-card p-4">
      <h4 class="section-title mb-3">Bank Transactions</h4>
      <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Date</th>
              <th>Bank</th>
              <th>Account</th>
              <th>Description</th>
              <th>Type</th>
              <th class="text-end">Amount</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody><?php foreach ($list as $r): ?><tr>
                <td><?= (int)$r['bank_id'] ?></td>
                <td><?= app_e($r['transaction_date']) ?></td>
                <td><?= app_e($r['bank_name']) ?></td>
                <td><?= app_e($r['account_number']) ?></td>
                <td><?= app_e($r['description']) ?></td>
                <td><span class="badge <?= $r['transaction_type'] === 'Credit' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= app_e($r['transaction_type']) ?></span></td>
                <td class="text-end"><?= number_format((float)$r['amount'], 2) ?></td>
                <td><a class="btn btn-sm btn-outline-primary" href="bank_account.php?edit=<?= (int)$r['bank_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger" href="bank_account.php?delete=<?= (int)$r['bank_id'] ?>" onclick="return confirm('Delete this entry?')">Delete</a></td>
              </tr><?php endforeach;
                  if (!$list): ?><tr>
                <td colspan="8" class="text-center text-secondary py-4">No bank transactions found.</td>
              </tr><?php endif; ?></tbody>
        </table>
      </div>
    </div>
  </div>
</div><?php app_page_footer(); ?>