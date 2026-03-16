<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php';
include 'app_layout.php';


function table_exists($conn, $table)
{
    $table = mysqli_real_escape_string($conn, $table);
    $q = $conn->query("SHOW TABLES LIKE '$table'");
    return $q && $q->num_rows > 0;
}

function col_exists($conn, $table, $col)
{
    $table = mysqli_real_escape_string($conn, $table);
    $col = mysqli_real_escape_string($conn, $col);
    $q = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
    return $q && $q->num_rows > 0;
}

$msg = '';
$msgType = 'success';

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$selected_year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

if ($selected_month < 1 || $selected_month > 12) $selected_month = (int)date('m');
if ($selected_year < 2000 || $selected_year > 2100) $selected_year = (int)date('Y');

$has_salaries = table_exists($conn, 'salaries');
$has_employees = table_exists($conn, 'employees');

$rows = [];
$total_basic = 0;
$total_allowance = 0;
$total_deduction = 0;
$total_net = 0;
$total_emp_epf = 0;
$total_employer_epf = 0;
$total_etf = 0;
$total_company_contribution = 0;

if ($has_salaries && $has_employees) {
    $employee_name_col = col_exists($conn, 'employees', 'employee_name') ? 'employee_name' : 'name';

    $sql = "
        SELECT
            s.salary_id,
            s.employee_id,
            s.salary_month,
            s.basic_salary,
            s.allowance,
            s.deduction,
            s.net_salary,
            s.payment_date,
            s.payment_source,
            e.`$employee_name_col` AS employee_name
        FROM salaries s
        LEFT JOIN employees e ON s.employee_id = e.employee_id
        WHERE MONTH(s.payment_date) = ? AND YEAR(s.payment_date) = ?
        ORDER BY s.payment_date DESC, s.salary_id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $selected_month, $selected_year);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($r = $result->fetch_assoc()) {
        $basic = (float)($r['basic_salary'] ?? 0);
        $allow = (float)($r['allowance'] ?? 0);
        $ded   = (float)($r['deduction'] ?? 0);
        $net   = (float)($r['net_salary'] ?? 0);

        $emp_epf = round($basic * 0.08, 2);       // employee contribution
        $employer_epf = round($basic * 0.12, 2);  // employer contribution
        $etf = round($basic * 0.03, 2);           // employer ETF
        $company_contribution = $employer_epf + $etf;

        $r['emp_epf'] = $emp_epf;
        $r['employer_epf'] = $employer_epf;
        $r['etf'] = $etf;
        $r['company_contribution'] = $company_contribution;

        $rows[] = $r;

        $total_basic += $basic;
        $total_allowance += $allow;
        $total_deduction += $ded;
        $total_net += $net;
        $total_emp_epf += $emp_epf;
        $total_employer_epf += $employer_epf;
        $total_etf += $etf;
        $total_company_contribution += $company_contribution;
    }

    $stmt->close();
} else {
    $msg = 'Required tables (salaries / employees) not found.';
    $msgType = 'danger';
}

$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

app_page_header('EPF / ETF Report', 'epf_etf.php');
?>

<div class="card page-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h4 class="section-title mb-1">EPF / ETF Report</h4>
            <div class="text-muted">
                Employee EPF: <strong>8%</strong> |
                Employer EPF: <strong>12%</strong> |
                ETF: <strong>3%</strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary rounded-pill px-4" onclick="window.print()">Print</button>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-<?= app_e($msgType) ?> rounded-4"><?= app_e($msg) ?></div>
    <?php endif; ?>

    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Month</label>
            <select name="month" class="form-select form-select-lg rounded-4">
                <?php foreach ($month_names as $num => $name): ?>
                    <option value="<?= $num ?>" <?= $selected_month === $num ? 'selected' : '' ?>>
                        <?= app_e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Year</label>
            <select name="year" class="form-select form-select-lg rounded-4">
                <?php for ($y = date('Y') - 5; $y <= date('Y') + 2; $y++): ?>
                    <option value="<?= $y ?>" <?= $selected_year === (int)$y ? 'selected' : '' ?>>
                        <?= $y ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary rounded-pill px-4" type="submit">Filter Report</button>
            <a href="epf_etf.php" class="btn btn-outline-dark rounded-pill px-4">Reset</a>
        </div>
    </form>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">Total Basic Salary</div>
            <h4 class="mb-0"><?= number_format($total_basic, 2) ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">Employee EPF (8%)</div>
            <h4 class="mb-0 text-primary"><?= number_format($total_emp_epf, 2) ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">Employer EPF (12%)</div>
            <h4 class="mb-0 text-success"><?= number_format($total_employer_epf, 2) ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">ETF (3%)</div>
            <h4 class="mb-0 text-warning"><?= number_format($total_etf, 2) ?></h4>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">Total Allowance</div>
            <h4 class="mb-0"><?= number_format($total_allowance, 2) ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">Total Deduction</div>
            <h4 class="mb-0 text-danger"><?= number_format($total_deduction, 2) ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card page-card p-4 h-100">
            <div class="text-muted small mb-1">Company Contribution (12% + 3%)</div>
            <h4 class="mb-0 text-info"><?= number_format($total_company_contribution, 2) ?></h4>
        </div>
    </div>
</div>

<div class="card page-card p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="section-title mb-0">
            Employee EPF / ETF Details - <?= app_e($month_names[$selected_month]) ?> <?= app_e((string)$selected_year) ?>
        </h4>
        <span class="badge text-bg-warning rounded-pill px-3 py-2">
            Records: <?= count($rows) ?>
        </span>
    </div>

    <div class="table-responsive table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Employee</th>
                    <th>Month</th>
                    <th>Basic Salary</th>
                    <th>Allowance</th>
                    <th>Deduction</th>
                    <th>Employee EPF 8%</th>
                    <th>Employer EPF 12%</th>
                    <th>ETF 3%</th>
                    <th>Net Salary</th>
                    <th>Payment Date</th>
                    <th>Payment Source</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= (int)$row['salary_id'] ?></td>
                            <td><?= app_e($row['employee_name'] ?? 'Unknown Employee') ?></td>
                            <td><?= app_e($row['salary_month']) ?></td>
                            <td><?= number_format((float)$row['basic_salary'], 2) ?></td>
                            <td><?= number_format((float)$row['allowance'], 2) ?></td>
                            <td><?= number_format((float)$row['deduction'], 2) ?></td>
                            <td class="text-primary fw-semibold"><?= number_format((float)$row['emp_epf'], 2) ?></td>
                            <td class="text-success fw-semibold"><?= number_format((float)$row['employer_epf'], 2) ?></td>
                            <td class="text-warning fw-semibold"><?= number_format((float)$row['etf'], 2) ?></td>
                            <td class="fw-semibold"><?= number_format((float)$row['net_salary'], 2) ?></td>
                            <td><?= app_e($row['payment_date']) ?></td>
                            <td><?= app_e($row['payment_source']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="12" class="text-center text-muted py-4">No salary records found for the selected month.</td>
                    </tr>
                <?php endif; ?>
            </tbody>

            <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">Total</td>
                        <td><?= number_format($total_basic, 2) ?></td>
                        <td><?= number_format($total_allowance, 2) ?></td>
                        <td><?= number_format($total_deduction, 2) ?></td>
                        <td class="text-primary"><?= number_format($total_emp_epf, 2) ?></td>
                        <td class="text-success"><?= number_format($total_employer_epf, 2) ?></td>
                        <td class="text-warning"><?= number_format($total_etf, 2) ?></td>
                        <td><?= number_format($total_net, 2) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, .btn, form {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    .page-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
}
</style>

<?php app_page_footer(); ?>