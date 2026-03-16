<?php
session_start();
include 'db.php';
include 'app_layout.php';

$asOn = $_GET['as_on_date'] ?? date('Y-m-d');
$d = $conn->real_escape_string($asOn);
$cash = (float)app_scalar($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type='Cash In' THEN amount ELSE -amount END),0) FROM cash_account WHERE transaction_date <= '$d'", 0);
$bank = (float)app_scalar($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type='Credit' THEN amount ELSE -amount END),0) FROM bank_account WHERE transaction_date <= '$d'", 0);
$assets = (float)app_scalar($conn, "SELECT COALESCE(SUM(cost_value),0) FROM assets WHERE purchase_date <= '$d'", 0);
$liab = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM liabilities WHERE liability_date <= '$d'", 0);
$income = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM donations WHERE donation_date <= '$d'", 0);
$expense = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date <= '$d'", 0);
$salary = (float)app_scalar($conn, "SELECT COALESCE(SUM(net_salary),0) FROM salaries WHERE payment_date <= '$d'", 0);
$equity = $income - ($expense + $salary + $liab);
$totalAssets = $cash + $bank + $assets;
$totalLE = $liab + $equity;
app_page_header('Balance Sheet', 'balance_sheet.php'); ?>
<div class="card page-card p-4 mb-4">
    <form class="row g-3">
        <div class="col-md-4"><label class="form-label">As On Date</label><input class="form-control" type="date" name="as_on_date" value="<?= app_e($asOn) ?>"></div>
        <div class="col-md-8 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">View</button><a class="btn btn-outline-secondary px-4" href="balance_sheet.php">Today</a></div>
    </form>
</div>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card page-card p-4">
            <h4 class="section-title mb-3">Assets</h4>
            <div class="table-responsive table-wrap">
                <table class="table mb-0">
                    <tbody>
                        <tr>
                            <th>Cash</th>
                            <td class="text-end"><?= number_format($cash, 2) ?></td>
                        </tr>
                        <tr>
                            <th>Bank</th>
                            <td class="text-end"><?= number_format($bank, 2) ?></td>
                        </tr>
                        <tr>
                            <th>Fixed Assets</th>
                            <td class="text-end"><?= number_format($assets, 2) ?></td>
                        </tr>
                        <tr>
                            <th>Total Assets</th>
                            <td class="text-end fw-bold"><?= number_format($totalAssets, 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card page-card p-4">
            <h4 class="section-title mb-3">Liabilities & Equity</h4>
            <div class="table-responsive table-wrap">
                <table class="table mb-0">
                    <tbody>
                        <tr>
                            <th>Liabilities</th>
                            <td class="text-end"><?= number_format($liab, 2) ?></td>
                        </tr>
                        <tr>
                            <th>Equity / Accumulated Fund</th>
                            <td class="text-end"><?= number_format($equity, 2) ?></td>
                        </tr>
                        <tr>
                            <th>Total</th>
                            <td class="text-end fw-bold"><?= number_format($totalLE, 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div><?php app_page_footer(); ?>