<?php
session_start();
include 'db.php';

$from = $_GET['from_date'] ?? '';
$to = $_GET['to_date'] ?? '';
$dw = '';
$ew = '';
$sw = '';
$pw = '';
if ($from !== '' && $to !== '') {
    $f = $conn->real_escape_string($from);
    $t = $conn->real_escape_string($to);
    $dw = "WHERE donation_date BETWEEN '$f' AND '$t'";
    $ew = "WHERE expense_date BETWEEN '$f' AND '$t'";
    $sw = "WHERE payment_date BETWEEN '$f' AND '$t'";
    $pw = "WHERE record_date BETWEEN '$f' AND '$t'";
}
$income = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM donations $dw", 0);
$expense = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM expenses $ew", 0);
$salary = (float)app_scalar($conn, "SELECT COALESCE(SUM(net_salary),0) FROM salaries $sw", 0);
$epf = app_table_exists($conn, 'epf_etf') ? (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM epf_etf $pw", 0) : 0;
$net = $income - ($expense + $salary + $epf);
app_page_header('Income Statement', 'income_statement.php'); ?>
<div class="card page-card p-4 mb-4">
    <form class="row g-3">
        <div class="col-md-4"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div>
        <div class="col-md-4"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div>
        <div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">Filter</button><a class="btn btn-outline-secondary px-4" href="income_statement.php">Reset</a></div>
    </form>
</div>
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Income</div>
            <div class="metric"><?= number_format($income, 2) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Expenses</div>
            <div class="metric"><?= number_format($expense, 2) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Salaries</div>
            <div class="metric"><?= number_format($salary, 2) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">EPF / ETF</div>
            <div class="metric"><?= number_format($epf, 2) ?></div>
        </div>
    </div>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Statement Summary</h4>
    <div class="table-responsive table-wrap">
        <table class="table mb-0">
            <tbody>
                <tr>
                    <th>Total Income</th>
                    <td class="text-end"><?= number_format($income, 2) ?></td>
                </tr>
                <tr>
                    <th>Total Expenses</th>
                    <td class="text-end"><?= number_format($expense, 2) ?></td>
                </tr>
                <tr>
                    <th>Total Salaries</th>
                    <td class="text-end"><?= number_format($salary, 2) ?></td>
                </tr>
                <tr>
                    <th>Total EPF/ETF</th>
                    <td class="text-end"><?= number_format($epf, 2) ?></td>
                </tr>
                <tr>
                    <th>Net Result</th>
                    <td class="text-end fw-bold <?= $net >= 0 ? 'text-success' : 'text-danger' ?>"><?= number_format($net, 2) ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>