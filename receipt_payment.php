<?php
session_start();
include 'db.php';
include 'app_layout.php';

$from = $_GET['from_date'] ?? '';
$to = $_GET['to_date'] ?? '';
$dw = '';
$ew = '';
$sw = '';
$cw = '';
$bw = '';
if ($from !== '' && $to !== '') {
    $f = $conn->real_escape_string($from);
    $t = $conn->real_escape_string($to);
    $dw = "WHERE donation_date BETWEEN '$f' AND '$t'";
    $ew = "WHERE expense_date BETWEEN '$f' AND '$t'";
    $sw = "WHERE payment_date BETWEEN '$f' AND '$t'";
    $cw = "WHERE transaction_date BETWEEN '$f' AND '$t'";
    $bw = "WHERE transaction_date BETWEEN '$f' AND '$t'";
}
$don = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM donations $dw", 0);
$cashIn = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM cash_account " . ($cw ? "$cw AND transaction_type='Cash In'" : "WHERE transaction_type='Cash In'"), 0);
$bankCr = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM bank_account " . ($bw ? "$bw AND transaction_type='Credit'" : "WHERE transaction_type='Credit'"), 0);
$exp = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM expenses $ew", 0);
$sal = (float)app_scalar($conn, "SELECT COALESCE(SUM(net_salary),0) FROM salaries $sw", 0);
$cashOut = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM cash_account " . ($cw ? "$cw AND transaction_type='Cash Out'" : "WHERE transaction_type='Cash Out'"), 0);
$bankDb = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM bank_account " . ($bw ? "$bw AND transaction_type='Debit'" : "WHERE transaction_type='Debit'"), 0);
$rec = $don + $cashIn + $bankCr;
$pay = $exp + $sal + $cashOut + $bankDb;
app_page_header('Receipt & Payment Account', 'receipt_payment_account.php'); ?>
<div class="card page-card p-4 mb-4">
    <form class="row g-3">
        <div class="col-md-4"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div>
        <div class="col-md-4"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div>
        <div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">Filter</button><a class="btn btn-outline-secondary px-4" href="receipt_payment_account.php">Reset</a></div>
    </form>
</div>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card page-card p-4">
            <h4 class="section-title mb-3">Receipts</h4>
            <table class="table mb-0">
                <tbody>
                    <tr>
                        <th>Donations</th>
                        <td class="text-end"><?= number_format($don, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Cash In</th>
                        <td class="text-end"><?= number_format($cashIn, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Bank Credit</th>
                        <td class="text-end"><?= number_format($bankCr, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Total Receipts</th>
                        <td class="text-end fw-bold"><?= number_format($rec, 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card page-card p-4">
            <h4 class="section-title mb-3">Payments</h4>
            <table class="table mb-0">
                <tbody>
                    <tr>
                        <th>Expenses</th>
                        <td class="text-end"><?= number_format($exp, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Salaries</th>
                        <td class="text-end"><?= number_format($sal, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Cash Out</th>
                        <td class="text-end"><?= number_format($cashOut, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Bank Debit</th>
                        <td class="text-end"><?= number_format($bankDb, 2) ?></td>
                    </tr>
                    <tr>
                        <th>Total Payments</th>
                        <td class="text-end fw-bold"><?= number_format($pay, 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div><?php app_page_footer(); ?>