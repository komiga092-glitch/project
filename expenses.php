<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$msgType = 'success';
$edit_mode = false;
$edit = ['expense_id' => '', 'expenses' => '', 'amount' => '', 'expense_date' => date('Y-m-d'), 'description' => '', 'payment_source' => 'Cash', 'bank_name' => '', 'account_number' => ''];
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM expenses WHERE expense_id=$id")) $msg = 'Expense deleted successfully.';
    else {
        $msg = 'Delete failed: ' . $conn->error;
        $msgType = 'danger';
    }
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $q = $conn->query("SELECT * FROM expenses WHERE expense_id=$id");
    if ($q && $q->num_rows) {
        $edit = $q->fetch_assoc() + $edit;
        $edit_mode = true;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['expenses'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $date = trim($_POST['expense_date'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $ps = trim($_POST['payment_source'] ?? 'Cash');
    $bank = trim($_POST['bank_name'] ?? '');
    $acc = trim($_POST['account_number'] ?? '');
    if ($name === '' || $amount <= 0 || $date === '') {
        $msg = 'Please fill all required fields.';
        $msgType = 'danger';
    } elseif ($ps === 'Bank' && ($bank === '' || $acc === '')) {
        $msg = 'Bank name and account number are required for Bank payment.';
        $msgType = 'danger';
    } elseif (isset($_POST['add_expense'])) {
        $stmt = $conn->prepare("INSERT INTO expenses (ngo_id, expenses, amount, expense_date, description, payment_source, bank_name, account_number) VALUES (NULL,?,?,?,?,?,?,?)");
        $stmt->bind_param('sdsssss', $name, $amount, $date, $desc, $ps, $bank, $acc);
        if ($stmt->execute()) $msg = 'Expense added successfully.';
        else {
            $msg = 'Error: ' . $stmt->error;
            $msgType = 'danger';
        }
    } elseif (isset($_POST['update_expense'])) {
        $id = (int)($_POST['expense_id'] ?? 0);
        $stmt = $conn->prepare("UPDATE expenses SET expenses=?, amount=?, expense_date=?, description=?, payment_source=?, bank_name=?, account_number=? WHERE expense_id=?");
        $stmt->bind_param('sdsssssi', $name, $amount, $date, $desc, $ps, $bank, $acc, $id);
        if ($stmt->execute()) {
            $msg = 'Expense updated successfully.';
            $edit_mode = false;
        } else {
            $msg = 'Update failed: ' . $stmt->error;
            $msgType = 'danger';
        }
    }
}
$list = $conn->query("SELECT * FROM expenses ORDER BY expense_id DESC");
app_page_header('Expense Management', 'expenses.php');
?>
<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Expense' : 'Add New Expense' ?></h4><span class="badge text-bg-danger">Total: <?= number_format((float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM expenses", 0), 2) ?></span>
    </div><?php if ($msg): ?><div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div><?php endif; ?><form method="post" class="row g-3"><?php if ($edit_mode): ?><input type="hidden" name="expense_id" value="<?= app_e($edit['expense_id']) ?>"><?php endif; ?><div class="col-md-4"><label class="form-label">Expense Name</label><input class="form-control form-control-lg rounded-4" name="expenses" required value="<?= app_e($edit['expenses']) ?>"></div>
        <div class="col-md-2"><label class="form-label">Amount</label><input class="form-control form-control-lg rounded-4" type="number" step="0.01" name="amount" required value="<?= app_e($edit['amount']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Expense Date</label><input class="form-control form-control-lg rounded-4" type="date" name="expense_date" required value="<?= app_e($edit['expense_date']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Payment Source</label><select class="form-select form-select-lg rounded-4" id="payment_source" name="payment_source" onchange="toggleBankFields('payment_source','bankBox','bank_name','account_number')">
                <option value="Cash" <?= (($edit['payment_source'] ?? 'Cash') === 'Cash') ? 'selected' : '' ?>>Cash</option>
                <option value="Bank" <?= (($edit['payment_source'] ?? 'Cash') === 'Bank') ? 'selected' : '' ?>>Bank</option>
            </select></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control rounded-4" rows="3" name="description"><?= app_e($edit['description']) ?></textarea></div>
        <div class="col-12">
            <div id="bankBox" class="bank-box">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Bank Name</label><input class="form-control rounded-4" id="bank_name" name="bank_name" value="<?= app_e($edit['bank_name']) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Account Number</label><input class="form-control rounded-4" id="account_number" name="account_number" value="<?= app_e($edit['account_number']) ?>"></div>
                </div>
            </div>
        </div>
        <div class="col-12 d-flex gap-2"><?php if ($edit_mode): ?><button class="btn btn-success rounded-pill px-4" name="update_expense">Update Expense</button><a class="btn btn-secondary rounded-pill px-4" href="expenses.php">Cancel</a><?php else: ?><button class="btn btn-primary rounded-pill px-4" name="add_expense">Save Expense</button><?php endif; ?></div>
    </form>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Expense Records</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Expense</th>
                    <th>Date</th>
                    <th>Payment</th>
                    <th>Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody><?php while ($row = $list->fetch_assoc()): ?><tr>
                        <td><?= (int)$row['expense_id'] ?></td>
                        <td><?= app_e($row['expenses']) ?></td>
                        <td><?= app_e($row['expense_date']) ?></td>
                        <td><?= app_e($row['payment_source']) ?></td>
                        <td><?= number_format((float)$row['amount'], 2) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary rounded-pill" href="expenses.php?edit=<?= (int)$row['expense_id'] ?>">Edit</a> <a class="btn btn-sm btn-outline-danger rounded-pill" href="expenses.php?delete=<?= (int)$row['expense_id'] ?>" onclick="return confirm('Delete this expense?')">Delete</a></td>
                    </tr><?php endwhile; ?></tbody>
        </table>
    </div>
</div>
<script>
    toggleBankFields('payment_source', 'bankBox', 'bank_name', 'account_number');
</script><?php app_page_footer(); ?>