<?php
session_start();
include 'db.php';
include 'app_layout.php';

$msg = '';
$msgType = 'success';
$edit_mode = false;
$today = date('Y-m-d');

$edit = [
    'liability_id'    => '',
    'liability_name'  => '',
    'amount'          => '',
    'liability_date'  => date('Y-m-d'),
    'due_date'        => '',
    'description'     => '',
    'payment_source'  => 'Cash',
    'bank_name'       => '',
    'account_number'  => ''
];

/* =========================
   DELETE
========================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM liabilities WHERE liability_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: liability.php?msg=deleted");
        exit;
    } else {
        $msg = 'Delete failed: ' . $stmt->error;
        $msgType = 'danger';
    }
}

/* =========================
   EDIT FETCH
========================= */
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM liabilities WHERE liability_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $q = $stmt->get_result();

    if ($q && $q->num_rows > 0) {
        $edit = array_merge($edit, $q->fetch_assoc());
        $edit_mode = true;
    }
}

/* =========================
   SUCCESS MESSAGE AFTER REDIRECT
========================= */
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $msg = 'Liability added successfully.';
    } elseif ($_GET['msg'] === 'updated') {
        $msg = 'Liability updated successfully.';
    } elseif ($_GET['msg'] === 'deleted') {
        $msg = 'Liability deleted successfully.';
    }
}

/* =========================
   ADD / UPDATE
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['liability_name'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $date   = trim($_POST['liability_date'] ?? '');
    $due    = trim($_POST['due_date'] ?? '');
    $desc   = trim($_POST['description'] ?? '');
    $ps     = trim($_POST['payment_source'] ?? 'Cash');
    $bank   = trim($_POST['bank_name'] ?? '');
    $acc    = trim($_POST['account_number'] ?? '');

    if ($name === '' || $amount <= 0 || $date === '') {
        $msg = 'Please fill all required fields.';
        $msgType = 'danger';
    } elseif ($ps === 'Bank' && ($bank === '' || $acc === '')) {
        $msg = 'Bank name and account number are required for Bank payment.';
        $msgType = 'danger';
    } else {

        /* ADD */
        if (isset($_POST['add_liability'])) {
            $stmt = $conn->prepare("
                INSERT INTO liabilities 
                (liability_name, amount, liability_date, due_date, description, payment_source, bank_name, account_number) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sdssssss", $name, $amount, $date, $due, $desc, $ps, $bank, $acc);

            if ($stmt->execute()) {
                header("Location: liability.php?msg=added");
                exit;
            } else {
                $msg = 'Error: ' . $stmt->error;
                $msgType = 'danger';
            }
        }

        /* UPDATE */
        if (isset($_POST['update_liability'])) {
            $id = (int)($_POST['liability_id'] ?? 0);

            $stmt = $conn->prepare("
                UPDATE liabilities 
                SET liability_name = ?, amount = ?, liability_date = ?, due_date = ?, description = ?, payment_source = ?, bank_name = ?, account_number = ?
                WHERE liability_id = ?
            ");
            $stmt->bind_param("sdssssssi", $name, $amount, $date, $due, $desc, $ps, $bank, $acc, $id);

            if ($stmt->execute()) {
                header("Location: liability.php?msg=updated");
                exit;
            } else {
                $msg = 'Update failed: ' . $stmt->error;
                $msgType = 'danger';
            }
        }
    }
}

/* =========================
   DUE NOTIFICATIONS
========================= */
$notify = $conn->query("
    SELECT liability_name, amount, due_date 
    FROM liabilities
    WHERE due_date IS NOT NULL
      AND due_date <= DATE_ADD('$today', INTERVAL 7 DAY)
    ORDER BY due_date ASC
");

/* =========================
   LIST
========================= */
$list = $conn->query("SELECT * FROM liabilities ORDER BY liability_id DESC");

app_page_header('Liability Management', 'liability.php');
?>

<div class="card page-card p-4 mb-4">
    <h4 class="section-title mb-3">Due Date Notifications</h4>

    <?php if ($notify && $notify->num_rows > 0): ?>
        <?php while ($n = $notify->fetch_assoc()): ?>
            <?php $over = (!empty($n['due_date']) && $n['due_date'] < $today); ?>
            <div class="alert <?= $over ? 'alert-danger' : 'alert-warning' ?> rounded-4 d-flex justify-content-between flex-wrap gap-2">
                <span>
                    <strong><?= app_e($n['liability_name']) ?></strong>
                    - Due <?= app_e($n['due_date']) ?>
                </span>
                <span>
                    <?= number_format((float)$n['amount'], 2) ?>
                    <?= $over ? '(Overdue)' : '(Due Soon)' ?>
                </span>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="text-secondary">No due notifications.</div>
    <?php endif; ?>
</div>

<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Liability' : 'Add New Liability' ?></h4>
        <span class="badge text-bg-secondary">
            Total: <?= number_format((float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM liabilities", 0), 2) ?>
        </span>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-<?= app_e($msgType) ?> rounded-4">
            <?= app_e($msg) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="row g-3">
        <?php if ($edit_mode): ?>
            <input type="hidden" name="liability_id" value="<?= app_e($edit['liability_id']) ?>">
        <?php endif; ?>

        <div class="col-md-4">
            <label class="form-label">Liability Name</label>
            <input 
                class="form-control form-control-lg rounded-4" 
                name="liability_name" 
                required 
                value="<?= app_e($edit['liability_name']) ?>"
            >
        </div>

        <div class="col-md-2">
            <label class="form-label">Amount</label>
            <input 
                class="form-control form-control-lg rounded-4" 
                type="number" 
                step="0.01" 
                name="amount" 
                required 
                value="<?= app_e($edit['amount']) ?>"
            >
        </div>

        <div class="col-md-2">
            <label class="form-label">Liability Date</label>
            <input 
                class="form-control form-control-lg rounded-4" 
                type="date" 
                name="liability_date" 
                required 
                value="<?= app_e($edit['liability_date']) ?>"
            >
        </div>

        <div class="col-md-2">
            <label class="form-label">Due Date</label>
            <input 
                class="form-control form-control-lg rounded-4" 
                type="date" 
                name="due_date" 
                value="<?= app_e($edit['due_date']) ?>"
            >
        </div>

        <div class="col-md-2">
            <label class="form-label">Payment Source</label>
            <select 
                class="form-select form-select-lg rounded-4" 
                id="payment_source" 
                name="payment_source"
                onchange="toggleBankFields('payment_source','bankBox','bank_name','account_number')"
            >
                <option value="Cash" <?= (($edit['payment_source'] ?? 'Cash') === 'Cash') ? 'selected' : '' ?>>Cash</option>
                <option value="Bank" <?= (($edit['payment_source'] ?? 'Cash') === 'Bank') ? 'selected' : '' ?>>Bank</option>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea class="form-control rounded-4" rows="3" name="description"><?= app_e($edit['description']) ?></textarea>
        </div>

        <div class="col-12">
            <div id="bankBox" class="bank-box">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Bank Name</label>
                        <input 
                            class="form-control rounded-4" 
                            id="bank_name" 
                            name="bank_name" 
                            value="<?= app_e($edit['bank_name']) ?>"
                        >
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Account Number</label>
                        <input 
                            class="form-control rounded-4" 
                            id="account_number" 
                            name="account_number" 
                            value="<?= app_e($edit['account_number']) ?>"
                        >
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 d-flex gap-2 flex-wrap">
            <?php if ($edit_mode): ?>
                <button type="submit" name="update_liability" class="btn btn-primary rounded-pill px-4">
                    Update Liability
                </button>
                <a class="btn btn-secondary rounded-pill px-4" href="liability.php">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add_liability" class="btn btn-success rounded-pill px-4">
                    Add Liability
                </button>
                <button type="reset" class="btn btn-light rounded-pill px-4">
                    Reset
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card page-card p-4">
    <h4 class="section-title mb-3">Liability Records</h4>

    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Date</th>
                    <th>Due</th>
                    <th>Payment</th>
                    <th>Amount</th>
                    <th>Description</th>
                    <th>Bank</th>
                    <th>Account No</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): ?>
                    <?php while ($row = $list->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$row['liability_id'] ?></td>
                            <td><?= app_e($row['liability_name']) ?></td>
                            <td><?= app_e($row['liability_date']) ?></td>
                            <td><?= app_e($row['due_date']) ?></td>
                            <td><?= app_e($row['payment_source']) ?></td>
                            <td><?= number_format((float)$row['amount'], 2) ?></td>
                            <td><?= app_e($row['description']) ?></td>
                            <td><?= app_e($row['bank_name']) ?></td>
                            <td><?= app_e($row['account_number']) ?></td>
                            <td class="d-flex gap-1 flex-wrap">
                                <a class="btn btn-sm btn-outline-primary rounded-pill" href="liability.php?edit=<?= (int)$row['liability_id'] ?>">
                                    Edit
                                </a>
                                <a class="btn btn-sm btn-outline-danger rounded-pill" href="liability.php?delete=<?= (int)$row['liability_id'] ?>" onclick="return confirm('Delete this liability?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center text-secondary py-4">No liability records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    toggleBankFields('payment_source', 'bankBox', 'bank_name', 'account_number');
</script>

<?php app_page_footer(); ?>