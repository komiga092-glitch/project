<?php
session_start();
include 'db.php';
include 'app_layout.php';

$asOn = $_GET['as_on_date'] ?? date('Y-m-d');
$d = $conn->real_escape_string($asOn);
$income = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM donations WHERE donation_date <= '$d'", 0);
$expense = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date <= '$d'", 0);
$salary = (float)app_scalar($conn, "SELECT COALESCE(SUM(net_salary),0) FROM salaries WHERE payment_date <= '$d'", 0);
$epf = app_table_exists($conn, 'epf_etf') ? (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM epf_etf WHERE record_date <= '$d'", 0) : 0;
$net = $income - ($expense + $salary + $epf);
$cash = (float)app_scalar($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type='Cash In' THEN amount ELSE -amount END),0) FROM cash_account WHERE transaction_date <= '$d'", 0);
$bank = (float)app_scalar($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type='Credit' THEN amount ELSE -amount END),0) FROM bank_account WHERE transaction_date <= '$d'", 0);
$assets = (float)app_scalar($conn, "SELECT COALESCE(SUM(cost_value),0) FROM assets WHERE purchase_date <= '$d'", 0);
$liab = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM liabilities WHERE liability_date <= '$d'", 0);
app_page_header('Final Financial Report', 'final_report.php'); ?>
<div class="card page-card p-4 mb-4">
    <form class="row g-3">
        <div class="col-md-4"><label class="form-label">As On Date</label><input class="form-control" type="date" name="as_on_date" value="<?= app_e($asOn) ?>"></div>
        <div class="col-md-8 d-flex align-items-end"><button class="btn btn-primary px-4">Refresh Report</button></div>
    </form>
</div>
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Income</div>
            <div class="metric"><?= number_format($income, 2) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Expenditure</div>
            <div class="metric"><?= number_format($expense + $salary + $epf, 2) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Net Result</div>
            <div class="metric <?= $net >= 0 ? 'text-success' : 'text-danger' ?>"><?= number_format($net, 2) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Assets</div>
            <div class="metric"><?= number_format($cash + $bank + $assets, 2) ?></div>
        </div>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card page-card p-4">
            <h4 class="section-title mb-3">Performance Summary</h4>
            <table class="table mb-0">
                <tbody>
                    <tr>
                        <th>Donations / Income</th>
                        <td class="text-end"><?= number_format($income, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Expenses</th>
                        <td class="text-end"><?= number_format($expense, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Salaries</th>
                        <td class="text-end"><?= number_format($salary, 2) ?></td>
                    </tr>
                    <tr>
                        <th>EPF / ETF</th>
                        <td class="text-end"><?= number_format($epf, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Net Surplus / Deficit</th>
                        <td class="text-end fw-bold <?= $net >= 0 ? 'text-success' : 'text-danger' ?>"><?= number_format($net, 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card page-card p-4">
            <h4 class="section-title mb-3">Financial Position</h4>
            <table class="table mb-0">
                <tbody>
                    <tr>
                        <th>Cash Balance</th>
                        <td class="text-end"><?= number_format($cash, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Bank Balance</th>
                        <td class="text-end"><?= number_format($bank, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Asset Value</th>
                        <td class="text-end"><?= number_format($assets, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Liabilities</th>
                        <td class="text-end"><?= number_format($liab, 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div><?php app_page_footer(); ?>