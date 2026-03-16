<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_voucher'])) {
  $date = $_POST['transaction_date'] ?? '';
  $desc = trim($_POST['description'] ?? '');
  $dr = (int)($_POST['debit_account_id'] ?? 0);
  $cr = (int)($_POST['credit_account_id'] ?? 0);
  $amt = (float)($_POST['amount'] ?? 0);
  if ($date === '' || $desc === '' || $dr <= 0 || $cr <= 0 || $dr === $cr || $amt <= 0) {
    $msg = 'Please fill all fields correctly. Debit and credit accounts must be different.';
    $type = 'danger';
  } else {
    $conn->begin_transaction();
    try {
      $st = $conn->prepare("INSERT INTO transactions (transaction_date, description) VALUES (?,?)");
      $st->bind_param('ss', $date, $desc);
      $st->execute();
      $tid = $conn->insert_id;
      $st2 = $conn->prepare("INSERT INTO transaction_details (transaction_id, account_id, debit, credit) VALUES (?,?,?,?)");
      $zero = 0.0;
      $st2->bind_param('iidd', $tid, $dr, $amt, $zero);
      $st2->execute();
      $st3 = $conn->prepare("INSERT INTO transaction_details (transaction_id, account_id, debit, credit) VALUES (?,?,?,?)");
      $st3->bind_param('iidd', $tid, $cr, $zero, $amt);
      $st3->execute();
      $conn->commit();
      $msg = 'Voucher saved successfully.';
    } catch (Throwable $e) {
      $conn->rollback();
      $msg = 'Error: ' . $e->getMessage();
      $type = 'danger';
    }
  }
}
$accounts = app_fetch_all($conn, "SELECT account_id, account_name, account_type FROM accounts ORDER BY account_name ASC");
$recent = app_fetch_all($conn, "SELECT transaction_id, transaction_date, description FROM transactions ORDER BY transaction_id DESC LIMIT 15");
app_page_header('Voucher Entry', 'voucher_entry.php'); ?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card page-card p-4">
      <h4 class="section-title mb-3">Create Voucher</h4><?php if ($msg): ?><div class="alert alert-<?= $type ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3">
        <div class="col-12"><label class="form-label">Date</label><input class="form-control" type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required></div>
        <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" required></div>
        <div class="col-md-6"><label class="form-label">Debit Account</label><select class="form-select" name="debit_account_id" required>
            <option value="">Select</option><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['account_id'] ?>"><?= app_e($a['account_name']) ?> (<?= app_e($a['account_type']) ?>)</option><?php endforeach; ?>
          </select></div>
        <div class="col-md-6"><label class="form-label">Credit Account</label><select class="form-select" name="credit_account_id" required>
            <option value="">Select</option><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['account_id'] ?>"><?= app_e($a['account_name']) ?> (<?= app_e($a['account_type']) ?>)</option><?php endforeach; ?>
          </select></div>
        <div class="col-12"><label class="form-label">Amount</label><input class="form-control" type="number" step="0.01" name="amount" required></div>
        <div class="col-12"><button class="btn btn-primary px-4" name="save_voucher">Save Voucher</button></div>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card page-card p-4">
      <h4 class="section-title mb-3">Recent Vouchers</h4>
      <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Date</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody><?php foreach ($recent as $r): ?><tr>
                <td><?= (int)$r['transaction_id'] ?></td>
                <td><?= app_e($r['transaction_date']) ?></td>
                <td><?= app_e($r['description']) ?></td>
              </tr><?php endforeach;
                  if (!$recent): ?><tr>
                <td colspan="3" class="text-center text-secondary py-4">No vouchers found.</td>
              </tr><?php endif; ?></tbody>
        </table>
      </div>
    </div>
  </div>
</div><?php app_page_footer(); ?>