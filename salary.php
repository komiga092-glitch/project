<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';
include 'app_layout.php';


$msg = '';
$msgType = 'success';

$has_epf_column = false;
$epfColCheck = $conn->query("SHOW COLUMNS FROM salaries LIKE 'epf_employee'");
if ($epfColCheck && $epfColCheck->num_rows > 0) {
    $has_epf_column = true;
}

$edit_mode = false;
$edit = [
    'salary_id' => '',
    'employee_id' => '',
    'salary_month' => '',
    'basic_salary' => '',
    'allowance' => '0',
    'deduction' => '0',
    'epf_employee' => '0',
    'net_salary' => '0',
    'payment_date' => date('Y-m-d'),
    'payment_source' => 'Cash',
    'bank_name' => '',
    'account_number' => ''
];

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM salaries WHERE salary_id = $id")) {
        $msg = 'Salary record deleted successfully.';
    } else {
        $msg = 'Delete failed: ' . $conn->error;
        $msgType = 'danger';
    }
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $q = $conn->query("SELECT * FROM salaries WHERE salary_id = $id");
    if ($q && $q->num_rows) {
        $row = $q->fetch_assoc();
        $edit = array_merge($edit, $row);

        if (!isset($edit['epf_employee']) || $edit['epf_employee'] === null || $edit['epf_employee'] === '') {
            $edit['epf_employee'] = number_format(((float)$edit['basic_salary'] * 0.08), 2, '.', '');
        }

        if (!isset($edit['net_salary']) || $edit['net_salary'] === null || $edit['net_salary'] === '') {
            $basic = (float)$edit['basic_salary'];
            $allow = (float)$edit['allowance'];
            $ded = (float)$edit['deduction'];
            $epf = (float)$edit['epf_employee'];
            $edit['net_salary'] = number_format($basic + $allow - $ded - $epf, 2, '.', '');
        }

        $edit_mode = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp   = (int)($_POST['employee_id'] ?? 0);
    $month = trim($_POST['salary_month'] ?? '');
    $basic = (float)($_POST['basic_salary'] ?? 0);
    $allow = (float)($_POST['allowance'] ?? 0);
    $ded   = (float)($_POST['deduction'] ?? 0);
    $epf   = round($basic * 0.08, 2);
    $net   = round($basic + $allow - $ded - $epf, 2);
    $date  = trim($_POST['payment_date'] ?? '');
    $ps    = trim($_POST['payment_source'] ?? 'Cash');
    $bank  = trim($_POST['bank_name'] ?? '');
    $acc   = trim($_POST['account_number'] ?? '');

    if ($emp <= 0 || $month === '' || $basic <= 0 || $date === '') {
        $msg = 'Please fill all required fields.';
        $msgType = 'danger';
    } elseif ($ps === 'Bank' && ($bank === '' || $acc === '')) {
        $msg = 'Bank name and account number are required for Bank payment.';
        $msgType = 'danger';
    } elseif (isset($_POST['add_salary'])) {

        if ($has_epf_column) {
            $stmt = $conn->prepare("
                INSERT INTO salaries
                (employee_id, salary_month, basic_salary, allowance, deduction, epf_employee, net_salary, payment_date, payment_source, bank_name, account_number)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->bind_param(
                'isdddddssss',
                $emp,
                $month,
                $basic,
                $allow,
                $ded,
                $epf,
                $net,
                $date,
                $ps,
                $bank,
                $acc
            );
        } else {
            $stmt = $conn->prepare("
                INSERT INTO salaries
                (employee_id, salary_month, basic_salary, allowance, deduction, net_salary, payment_date, payment_source, bank_name, account_number)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->bind_param(
                'isddddssss',
                $emp,
                $month,
                $basic,
                $allow,
                $ded,
                $net,
                $date,
                $ps,
                $bank,
                $acc
            );
        }

        if ($stmt->execute()) {
            $msg = 'Salary added successfully.';
            $msgType = 'success';

            $edit = [
                'salary_id' => '',
                'employee_id' => '',
                'salary_month' => '',
                'basic_salary' => '',
                'allowance' => '0',
                'deduction' => '0',
                'epf_employee' => '0',
                'net_salary' => '0',
                'payment_date' => date('Y-m-d'),
                'payment_source' => 'Cash',
                'bank_name' => '',
                'account_number' => ''
            ];
        } else {
            $msg = 'Error: ' . $stmt->error;
            $msgType = 'danger';
        }
        $stmt->close();

    } elseif (isset($_POST['update_salary'])) {
        $id = (int)($_POST['salary_id'] ?? 0);

        if ($has_epf_column) {
            $stmt = $conn->prepare("
                UPDATE salaries
                SET employee_id=?, salary_month=?, basic_salary=?, allowance=?, deduction=?, epf_employee=?, net_salary=?, payment_date=?, payment_source=?, bank_name=?, account_number=?
                WHERE salary_id=?
            ");
            $stmt->bind_param(
                'isdddddssssi',
                $emp,
                $month,
                $basic,
                $allow,
                $ded,
                $epf,
                $net,
                $date,
                $ps,
                $bank,
                $acc,
                $id
            );
        } else {
            $stmt = $conn->prepare("
                UPDATE salaries
                SET employee_id=?, salary_month=?, basic_salary=?, allowance=?, deduction=?, net_salary=?, payment_date=?, payment_source=?, bank_name=?, account_number=?
                WHERE salary_id=?
            ");
            $stmt->bind_param(
                'isddddssssi',
                $emp,
                $month,
                $basic,
                $allow,
                $ded,
                $net,
                $date,
                $ps,
                $bank,
                $acc,
                $id
            );
        }

        if ($stmt->execute()) {
            $msg = 'Salary updated successfully.';
            $msgType = 'success';
            $edit_mode = false;

            $edit = [
                'salary_id' => '',
                'employee_id' => '',
                'salary_month' => '',
                'basic_salary' => '',
                'allowance' => '0',
                'deduction' => '0',
                'epf_employee' => '0',
                'net_salary' => '0',
                'payment_date' => date('Y-m-d'),
                'payment_source' => 'Cash',
                'bank_name' => '',
                'account_number' => ''
            ];
        } else {
            $msg = 'Update failed: ' . $stmt->error;
            $msgType = 'danger';
        }
        $stmt->close();
    }
}

$employees = $conn->query("
    SELECT employee_id, employee_name, basic_salary
    FROM employees
    ORDER BY employee_name ASC
");
 
$list = $conn->query("
    SELECT s.*, e.employee_name
    FROM salaries s
    LEFT JOIN employees e ON s.employee_id = e.employee_id
    ORDER BY s.salary_id DESC
");

app_page_header('Salary Management', 'salary.php');
?>

<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0"><?= $edit_mode ? 'Edit Salary' : 'Add New Salary' ?></h4>
        <span class="badge text-bg-warning">
            Total: <?= number_format((float)app_scalar($conn, "SELECT COALESCE(SUM(net_salary),0) FROM salaries", 0), 2) ?>
        </span>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div>
    <?php endif; ?>

    <form method="post" class="row g-3" id="salaryForm">
        <?php if ($edit_mode): ?>
            <input type="hidden" name="salary_id" value="<?= app_e($edit['salary_id']) ?>">
        <?php endif; ?>

        <div class="col-md-4">
            <label class="form-label">Employee</label>
            <select class="form-select form-select-lg rounded-4" name="employee_id" id="employee_id" required>
                <option value="">Select employee</option>
                <?php if ($employees): ?>
                    <?php while ($r = $employees->fetch_assoc()): ?>
                        <option
                            value="<?= (int)$r['employee_id'] ?>"
                            data-salary="<?= app_e((string)$r['basic_salary']) ?>"
                            <?= ((int)$edit['employee_id'] === (int)$r['employee_id']) ? 'selected' : '' ?>>
                            <?= app_e($r['employee_name']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Salary Month</label>
            <input
                class="form-control form-control-lg rounded-4"
                name="salary_month"
                placeholder="March 2026"
                required
                value="<?= app_e($edit['salary_month']) ?>">
        </div>

        <div class="col-md-4">
            <label class="form-label">Basic Salary</label>
            <input
                class="form-control form-control-lg rounded-4"
                type="number"
                step="0.01"
                id="basic_salary"
                name="basic_salary"
                required
                value="<?= app_e($edit['basic_salary']) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">EPF (8%)</label>
            <input
                class="form-control form-control-lg rounded-4 bg-light"
                type="number"
                step="0.01"
                id="epf_preview"
                value="<?= app_e($edit['epf_employee']) ?>"
                readonly>
        </div>

        <div class="col-md-3">
            <label class="form-label">Allowance</label>
            <input
                class="form-control form-control-lg rounded-4"
                type="number"
                step="0.01"
                id="allowance"
                name="allowance"
                value="<?= app_e($edit['allowance']) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">Deduction</label>
            <input
                class="form-control form-control-lg rounded-4"
                type="number"
                step="0.01"
                id="deduction"
                name="deduction"
                value="<?= app_e($edit['deduction']) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">Net Salary</label>
            <input
                class="form-control form-control-lg rounded-4 bg-light"
                type="number"
                step="0.01"
                id="net_salary_preview"
                value="<?= app_e($edit['net_salary']) ?>"
                readonly>
        </div>

        <div class="col-md-3">
            <label class="form-label">Payment Date</label>
            <input
                class="form-control form-control-lg rounded-4"
                type="date"
                name="payment_date"
                required
                value="<?= app_e($edit['payment_date']) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">Payment Source</label>
            <select
                class="form-select form-select-lg rounded-4"
                id="payment_source"
                name="payment_source"
                onchange="toggleBankFields('payment_source','bankBox','bank_name','account_number')">
                <option value="Cash" <?= (($edit['payment_source'] ?? 'Cash') === 'Cash') ? 'selected' : '' ?>>Cash</option>
                <option value="Bank" <?= (($edit['payment_source'] ?? 'Cash') === 'Bank') ? 'selected' : '' ?>>Bank</option>
            </select>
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
                            value="<?= app_e($edit['bank_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Account Number</label>
                        <input
                            class="form-control rounded-4"
                            id="account_number"
                            name="account_number"
                            value="<?= app_e($edit['account_number']) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 d-flex gap-2">
            <?php if ($edit_mode): ?>
                <button class="btn btn-success rounded-pill px-4" name="update_salary">Update Salary</button>
                <a class="btn btn-secondary rounded-pill px-4" href="salary.php">Cancel</a>
            <?php else: ?>
                <button class="btn btn-primary rounded-pill px-4" name="add_salary">Save Salary</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card page-card p-4">
    <h4 class="section-title mb-3">Salary Records</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Employee</th>
                    <th>Month</th>
                    <th>Basic</th>
                    <th>EPF</th>
                    <th>Net Salary</th>
                    <th>Date</th>
                    <th>Payment</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list): ?>
                    <?php while ($row = $list->fetch_assoc()): ?>
                        <?php
                        $row_epf = isset($row['epf_employee']) && $row['epf_employee'] !== null
                            ? (float)$row['epf_employee']
                            : ((float)$row['basic_salary'] * 0.08);
                        ?>
                        <tr>
                            <td><?= (int)$row['salary_id'] ?></td>
                            <td><?= app_e($row['employee_name']) ?></td>
                            <td><?= app_e($row['salary_month']) ?></td>
                            <td><?= number_format((float)$row['basic_salary'], 2) ?></td>
                            <td><?= number_format($row_epf, 2) ?></td>
                            <td><?= number_format((float)$row['net_salary'], 2) ?></td>
                            <td><?= app_e($row['payment_date']) ?></td>
                            <td><?= app_e($row['payment_source']) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary rounded-pill" href="salary.php?edit=<?= (int)$row['salary_id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-danger rounded-pill" href="salary.php?delete=<?= (int)$row['salary_id'] ?>" onclick="return confirm('Delete this salary record?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">No salary records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function calculateSalaryValues() {
    const basic = parseFloat(document.getElementById('basic_salary').value) || 0;
    const allowance = parseFloat(document.getElementById('allowance').value) || 0;
    const deduction = parseFloat(document.getElementById('deduction').value) || 0;

    const epf = basic * 0.08;
    const net = basic + allowance - deduction - epf;

    document.getElementById('epf_preview').value = epf.toFixed(2);
    document.getElementById('net_salary_preview').value = net.toFixed(2);
}

function fillBasicSalaryFromEmployee() {
    const emp = document.getElementById('employee_id');
    const opt = emp.options[emp.selectedIndex];
    const salary = parseFloat(opt.getAttribute('data-salary')) || 0;

    document.getElementById('basic_salary').value = salary.toFixed(2);
    calculateSalaryValues();
}

document.addEventListener('DOMContentLoaded', function() {
    toggleBankFields('payment_source', 'bankBox', 'bank_name', 'account_number');

    const emp = document.getElementById('employee_id');
    const basic = document.getElementById('basic_salary');
    const allowance = document.getElementById('allowance');
    const deduction = document.getElementById('deduction');

    if (emp) {
        emp.addEventListener('change', function() {
            fillBasicSalaryFromEmployee();
        });
    }

    if (basic) basic.addEventListener('input', calculateSalaryValues);
    if (allowance) allowance.addEventListener('input', calculateSalaryValues);
    if (deduction) deduction.addEventListener('input', calculateSalaryValues);

    calculateSalaryValues();
});
</script>

<?php app_page_footer(); ?>