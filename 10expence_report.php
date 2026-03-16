<?php session_start();
include 'db.php';
include 'app_layout.php';

$rows = app_fetch_all($conn, "SELECT expense_id, expenses, expense_date, description, payment_source, amount FROM expenses ORDER BY expense_date DESC, expense_id DESC");
$total = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM expenses", 0);
app_page_header('Expense Report', '10expence_report.php'); ?><div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Expenses</div>
            <div class="metric"><?= number_format($total, 2) ?></div>
        </div>
    </div>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Expense Transactions</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Expense</th>
                    <th>Payment</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['expense_id'] ?></td>
                        <td><?= app_e($r['expense_date']) ?></td>
                        <td><?= app_e($r['expenses']) ?></td>
                        <td><?= app_e($r['payment_source']) ?></td>
                        <td><?= app_e($r['description']) ?></td>
                        <td class="text-end"><?= number_format((float)$r['amount'], 2) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="6" class="text-center text-secondary py-4">No expenses found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>