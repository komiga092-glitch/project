<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$type = 'success';
$edit = false;
$row = ['cash_id' => '', 'transaction_date' => date('Y-m-d'), 'description' => '', 'transaction_type' => 'Cash In', 'amount' => ''];
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  if ($conn->query("DELETE FROM cash_account WHERE cash_id=$id")) $msg = 'Cash transaction deleted.';
  else {
    $msg = 'Delete failed: ' . $conn->error;
    $type = 'danger';
  }
}
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $q = $conn->query("SELECT * FROM cash_account WHERE cash_id=$id");
  if ($q && $q->num_rows) {
    $row = $q->fetch_assoc();
    $edit = true;
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $date = $_POST['transaction_date'] ?? '';
  $desc = trim($_POST['description'] ?? '');
  $tt = $_POST['transaction_type'] ?? 'Cash In';
  $amt = (float)($_POST['amount'] ?? 0);
  if ($date === '' || $desc === '' || $amt <= 0) {
    $msg = 'Please fill all required fields.';
    $type = 'danger';
  } elseif (isset($_POST['save_cash'])) {
    $st = $conn->prepare("INSERT INTO cash_account (transaction_date,description,transaction_type,amount) VALUES (?,?,?,?)");
    $st->bind_param('sssd', $date, $desc, $tt, $amt);
    if ($st->execute()) $msg = 'Cash transaction added successfully.';
    else {
      $msg = 'Error: ' . $st->error;
      $type = 'danger';
    }
  } elseif (isset($_POST['update_cash'])) {
    $id = (int)($_POST['cash_id'] ?? 0);
    $st = $conn->prepare("UPDATE cash_account SET transaction_date=?,description=?,transaction_type=?,amount=? WHERE cash_id=?");
    $st->bind_param('sssdi', $date, $desc, $tt, $amt, $id);
    if ($st->execute()) {
      $msg = 'Cash transaction updated successfully.';
      $edit = false;
    } else {
      $msg = 'Update failed: ' . $st->error;
      $type = 'danger';
    }
  }
}
$list = app_fetch_all($conn, "SELECT * FROM cash_account ORDER BY transaction_date DESC, cash_id DESC");
$bal = (float)app_scalar($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type='Cash In' THEN amount ELSE -amount END),0) FROM cash_account", 0);
app_page_header('Cash Account', 'cash_account.php'); ?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card page-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="section-title mb-0"><?= $edit ? 'Edit Cash Entry' : 'Add Cash Entry' ?></h4><span class="badge text-bg-primary">Balance: <?= number_format($bal, 2) ?></span>
      </div><?php if ($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit): ?><input type="hidden" name="cash_id" value="<?= (int)$row['cash_id'] ?>"><?php endif; ?><div class="col-12"><label class="form-label">Date</label><input class="form-control" type="date" name="transaction_date" required value="<?= app_e($row['transaction_date']) ?>"></div>
        <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" required value="<?= app_e($row['description']) ?>"></div>
        <div class="col-12"><label class="form-label">Transaction Type</label><select class="form-select" name="transaction_type">
            <option value="Cash In" <?= ($row['transaction_type'] === 'Cash In' ? 'selected' : '') ?>>Cash In</option>
            <option value="Cash Out" <?= ($row['transaction_type'] === 'Cash Out' ? 'selected' : '') ?>>Cash Out</option>
          </select></div>
        <div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" name="amount" required value="<?= app_e($row['amount']) ?>"></div>
        <div class="col-12 d-flex gap-2"><?php if ($edit): ?><button class="btn btn-success px-4" name="update_cash">Update</button><a class="btn btn-secondary px-4" href="cash_account.php">Cancel</a><?php else: ?><button class="btn btn-primary px-4" name="save_cash">Save Entry</button><?php endif; ?></div>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card page-card p-4">
      <h4 class="section-title mb-3">Cash Transactions</h4>
      <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Date</th>
              <th>Description</th>
              <th>Type</th>
              <th class="text-end">Amount</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody><?php foreach ($list as $r): ?><tr>
                <td><?= (int)$r['cash_id'] ?></td>
                <td><?= app_e($r['transaction_date']) ?></td>
                <td><?= app_e($r['description']) ?></td>
                <td><span class="badge <?= $r['transaction_type'] === 'Cash In' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= app_e($r['transaction_type']) ?></span></td>
                <td class="text-end"><?= number_format((float)$r['amount'], 2) ?></td>
                <td><a class="btn btn-sm btn-outline-primary" href="cash_account.php?edit=<?= (int)$r['cash_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger" href="cash_account.php?delete=<?= (int)$r['cash_id'] ?>" onclick="return confirm('Delete this entry?')">Delete</a></td>
              </tr><?php endforeach;
                  if (!$list): ?><tr>
                <td colspan="6" class="text-center text-secondary py-4">No cash transactions found.</td>
              </tr><?php endif; ?></tbody>
        </table>
      </div>
    </div>
  </div>
</div><?php app_page_footer(); ?>