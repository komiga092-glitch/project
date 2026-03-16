<?php
session_start();
include 'db.php';
include 'app_layout.php';

$rows = app_fetch_all($conn, "SELECT a.account_name,a.account_type,COALESCE(SUM(td.debit),0) total_debit,COALESCE(SUM(td.credit),0) total_credit FROM accounts a LEFT JOIN transaction_details td ON a.account_id=td.account_id GROUP BY a.account_id ORDER BY a.account_name ASC");
$td = 0;
$tc = 0;
foreach ($rows as $r) {
    $td += (float)$r['total_debit'];
    $tc += (float)$r['total_credit'];
}
app_page_header('Trial Balance', 'trial_balance.php'); ?>
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Debit</div>
            <div class="metric"><?= number_format($td, 2) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Credit</div>
            <div class="metric"><?= number_format($tc, 2) ?></div>
        </div>
    </div>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Trial Balance Statement</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Account Name</th>
                    <th>Type</th>
                    <th class="text-end">Debit</th>
                    <th class="text-end">Credit</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= app_e($r['account_name']) ?></td>
                        <td><?= app_e($r['account_type']) ?></td>
                        <td class="text-end"><?= number_format((float)$r['total_debit'], 2) ?></td>
                        <td class="text-end"><?= number_format((float)$r['total_credit'], 2) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="4" class="text-center text-secondary py-4">No trial balance data available.</td>
                    </tr><?php endif; ?></tbody>
            <tfoot>
                <tr>
                    <th colspan="2" class="text-end">Totals</th>
                    <th class="text-end"><?= number_format($td, 2) ?></th>
                    <th class="text-end"><?= number_format($tc, 2) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div><?php app_page_footer(); ?>