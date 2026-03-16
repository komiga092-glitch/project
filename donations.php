<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$msgType = 'success';
$edit_mode = false;
$hasPS = app_column_exists($conn, 'donations', 'payment_source');
$hasBN = app_column_exists($conn, 'donations', 'bank_name');
$hasAN = app_column_exists($conn, 'donations', 'account_number');
$hasTotal = app_column_exists($conn, 'funds', 'total_amount');
$edit = ['donation_id' => '', 'donor_id' => '', 'fund_id' => '', 'amount' => '', 'donation_date' => date('Y-m-d'), 'payment_method' => 'Cash', 'payment_source' => 'Cash', 'bank_name' => '', 'account_number' => '', 'notes' => ''];
function donation_adjust_fund(mysqli $conn, int $fundId, float $delta, bool $hasTotal): void
{
    if ($hasTotal && $fundId > 0) $conn->query("UPDATE funds SET total_amount = COALESCE(total_amount,0) + ($delta) WHERE fund_id=$fundId");
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $old = $conn->query("SELECT fund_id, amount FROM donations WHERE donation_id=$id");
    if ($old && $old->num_rows) {
        $o = $old->fetch_assoc();
        if ($conn->query("DELETE FROM donations WHERE donation_id=$id")) {
            donation_adjust_fund($conn, (int)$o['fund_id'], -(float)$o['amount'], $hasTotal);
            $msg = 'Donation deleted successfully.';
        } else {
            $msg = 'Delete failed: ' . $conn->error;
            $msgType = 'danger';
        }
    }
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $q = $conn->query("SELECT * FROM donations WHERE donation_id=$id");
    if ($q && $q->num_rows) {
        $edit = $q->fetch_assoc() + $edit;
        if (empty($edit['payment_source'])) $edit['payment_source'] = $edit['payment_method'] ?: 'Cash';
        $edit_mode = true;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donor = (int)($_POST['donor_id'] ?? 0);
    $fund = (int)($_POST['fund_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $date = trim($_POST['donation_date'] ?? '');
    $ps = trim($_POST['payment_source'] ?? ($_POST['payment_method'] ?? 'Cash'));
    $notes = trim($_POST['notes'] ?? '');
    $bank = trim($_POST['bank_name'] ?? '');
    $acc = trim($_POST['account_number'] ?? '');
    $pm = $ps;
    if ($donor <= 0 || $fund <= 0 || $amount <= 0 || $date === '') {
        $msg = 'Please fill all required fields.';
        $msgType = 'danger';
    } elseif ($ps === 'Bank' && ($bank === '' || $acc === '')) {
        $msg = 'Bank name and account number are required for Bank payment.';
        $msgType = 'danger';
    } elseif (isset($_POST['add_donation'])) {
        if ($hasPS && $hasBN && $hasAN) {
            $stmt = $conn->prepare("INSERT INTO donations (donor_id, fund_id, amount, donation_date, payment_method, notes, payment_source, bank_name, account_number) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('iidssssss', $donor, $fund, $amount, $date, $pm, $notes, $ps, $bank, $acc);
        } else {
            $stmt = $conn->prepare("INSERT INTO donations (donor_id, fund_id, amount, donation_date, payment_method, notes) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('iidsss', $donor, $fund, $amount, $date, $pm, $notes);
        }
        if ($stmt->execute()) {
            donation_adjust_fund($conn, $fund, $amount, $hasTotal);
            $msg = 'Donation added successfully.';
        } else {
            $msg = 'Error: ' . $stmt->error;
            $msgType = 'danger';
        }
    } elseif (isset($_POST['update_donation'])) {
        $id = (int)($_POST['donation_id'] ?? 0);
        $old = $conn->query("SELECT fund_id, amount FROM donations WHERE donation_id=$id")->fetch_assoc();
        if ($hasPS && $hasBN && $hasAN) {
            $stmt = $conn->prepare("UPDATE donations SET donor_id=?, fund_id=?, amount=?, donation_date=?, payment_method=?, notes=?, payment_source=?, bank_name=?, account_number=? WHERE donation_id=?");
            $stmt->bind_param('iidssssssi', $donor, $fund, $amount, $date, $pm, $notes, $ps, $bank, $acc, $id);
        } else {
            $stmt = $conn->prepare("UPDATE donations SET donor_id=?, fund_id=?, amount=?, donation_date=?, payment_method=?, notes=? WHERE donation_id=?");
            $stmt->bind_param('iidsssi', $donor, $fund, $amount, $date, $pm, $notes, $id);
        }
        if ($stmt->execute()) {
            if ($hasTotal && $old) {
                donation_adjust_fund($conn, (int)$old['fund_id'], -(float)$old['amount'], $hasTotal);
                donation_adjust_fund($conn, $fund, $amount, $hasTotal);
            }
            $msg = 'Donation updated successfully.';
            $edit_mode = false;
        } else {
            $msg = 'Update failed: ' . $stmt->error;
            $msgType = 'danger';
        }
    }
}
$donors = $conn->query("SELECT donor_id, donor_name FROM donors ORDER BY donor_name ASC");
$funds = $conn->query("SELECT fund_id, fund_name FROM funds ORDER BY fund_name ASC");
$list = $conn->query("SELECT dn.*, d.donor_name, f.fund_name FROM donations dn LEFT JOIN donors d ON dn.donor_id=d.donor_id LEFT JOIN funds f ON dn.fund_id=f.fund_id ORDER BY dn.donation_id DESC");
app_page_header('Donation Management', 'donations.php');
?>
<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Donation' : 'Add New Donation' ?></h4><span class="badge text-bg-success">Total: <?= number_format((float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM donations", 0), 2) ?></span>
    </div><?php if ($msg): ?><div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit_mode): ?><input type="hidden" name="donation_id" value="<?= app_e($edit['donation_id']) ?>"><?php endif; ?><div class="col-md-4"><label class="form-label">Donor</label><select class="form-select form-select-lg rounded-4" name="donor_id" required>
                <option value="">Select donor</option><?php $donors->data_seek(0);
                                                        while ($r = $donors->fetch_assoc()): ?><option value="<?= (int)$r['donor_id'] ?>" <?= ((int)$edit['donor_id'] === (int)$r['donor_id']) ? 'selected' : '' ?>><?= app_e($r['donor_name']) ?></option><?php endwhile; ?>
            </select></div>
        <div class="col-md-4"><label class="form-label">Fund</label><select class="form-select form-select-lg rounded-4" name="fund_id" required>
                <option value="">Select fund</option><?php while ($r = $funds->fetch_assoc()): ?><option value="<?= (int)$r['fund_id'] ?>" <?= ((int)$edit['fund_id'] === (int)$r['fund_id']) ? 'selected' : '' ?>><?= app_e($r['fund_name']) ?></option><?php endwhile; ?>
            </select></div>
        <div class="col-md-4"><label class="form-label">Amount</label><input class="form-control form-control-lg rounded-4" type="number" step="0.01" name="amount" required value="<?= app_e($edit['amount']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Donation Date</label><input class="form-control form-control-lg rounded-4" type="date" name="donation_date" required value="<?= app_e($edit['donation_date']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Payment Source</label><select class="form-select form-select-lg rounded-4" id="payment_source" name="payment_source" onchange="toggleBankFields('payment_source','bankBox','bank_name','account_number')">
                <option value="Cash" <?= (($edit['payment_source'] ?? 'Cash') === 'Cash') ? 'selected' : '' ?>>Cash</option>
                <option value="Bank" <?= (($edit['payment_source'] ?? 'Cash') === 'Bank') ? 'selected' : '' ?>>Bank</option>
            </select></div>
        <div class="col-md-4"><label class="form-label">Notes</label><input class="form-control form-control-lg rounded-4" name="notes" value="<?= app_e($edit['notes']) ?>"></div>
        <div class="col-12">
            <div id="bankBox" class="bank-box">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Bank Name</label><input class="form-control rounded-4" id="bank_name" name="bank_name" value="<?= app_e($edit['bank_name'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">Account Number</label><input class="form-control rounded-4" id="account_number" name="account_number" value="<?= app_e($edit['account_number'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
        <div class="col-12 d-flex gap-2"><?php if ($edit_mode): ?><button class="btn btn-success rounded-pill px-4" name="update_donation">Update Donation</button><a class="btn btn-secondary rounded-pill px-4" href="donations.php">Cancel</a><?php else: ?><button class="btn btn-primary rounded-pill px-4" name="add_donation">Save Donation</button><?php endif; ?></div>
    </form>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Donation Records</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Donor</th>
                    <th>Fund</th>
                    <th>Date</th>
                    <th>Payment</th>
                    <th>Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody><?php while ($row = $list->fetch_assoc()): ?><tr>
                        <td><?= (int)$row['donation_id'] ?></td>
                        <td><?= app_e($row['donor_name']) ?></td>
                        <td><?= app_e($row['fund_name']) ?></td>
                        <td><?= app_e($row['donation_date']) ?></td>
                        <td><?= app_e($row['payment_source'] ?? $row['payment_method']) ?></td>
                        <td><?= number_format((float)$row['amount'], 2) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary rounded-pill" href="donations.php?edit=<?= (int)$row['donation_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger rounded-pill" href="donations.php?delete=<?= (int)$row['donation_id'] ?>" onclick="return confirm('Delete this donation?')">Delete</a></td>
                    </tr><?php endwhile; ?></tbody>
        </table>
    </div>
</div>
<script>
    toggleBankFields('payment_source', 'bankBox', 'bank_name', 'account_number');
</script>
<?php app_page_footer(); ?>