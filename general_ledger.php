<?php
session_start();
include 'db.php';
include 'app_layout.php';

$acc = (int)($_GET['account_id'] ?? 0);
$from = $_GET['from_date'] ?? '';
$to = $_GET['to_date'] ?? '';
$accounts = app_fetch_all($conn, "SELECT account_id, account_name, account_type FROM accounts ORDER BY account_name ASC");
$selected = null;
foreach ($accounts as $a) {
    if ((int)$a['account_id'] === $acc) {
        $selected = $a;
        break;
    }
}
$rows = [];
$balance = 0.0;
if ($acc > 0) {
    $where = ["td.account_id=$acc"];
    if ($from !== '') $where[] = "t.transaction_date >= '" . $conn->real_escape_string($from) . "'";
    if ($to !== '') $where[] = "t.transaction_date <= '" . $conn->real_escape_string($to) . "'";
    $sqlWhere = 'WHERE ' . implode(' AND ', $where);
    $rows = app_fetch_all($conn, "SELECT t.transaction_id,t.transaction_date,t.description,td.debit,td.credit FROM transaction_details td INNER JOIN transactions t ON td.transaction_id=t.transaction_id $sqlWhere ORDER BY t.transaction_date ASC, t.transaction_id ASC");
}
app_page_header('General Ledger', 'general_ledger.php'); ?>
<div class="card page-card p-4 mb-4">
    <form class="row g-3">
        <div class="col-md-5"><label class="form-label">Account</label><select class="form-select" name="account_id">
                <option value="0">Select account</option><?php foreach ($accounts as $a): ?><option value="<?= (int)$a['account_id'] ?>" <?= $acc == (int)$a['account_id'] ? 'selected' : '' ?>><?= app_e($a['account_name']) ?> (<?= app_e($a['account_type']) ?>)</option><?php endforeach; ?>
            </select></div>
        <div class="col-md-3"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div>
        <div class="col-md-3"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div>
        <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100">Go</button></div>
    </form>
</div><?php if ($selected): ?><div class="card page-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="section-title mb-1"><?= app_e($selected['account_name']) ?></h4>
                <div class="subtitle"><?= app_e($selected['account_type']) ?></div>
            </div>
        </div>
        <div class="table-responsive table-wrap">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Txn ID</th>
                        <th>Description</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                        <th class="text-end">Balance</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($rows as $r): $balance += ((float)$r['debit'] - (float)$r['credit']); ?><tr>
                            <td><?= app_e($r['transaction_date']) ?></td>
                            <td><?= (int)$r['transaction_id'] ?></td>
                            <td><?= app_e($r['description']) ?></td>
                            <td class="text-end"><?= number_format((float)$r['debit'], 2) ?></td>
                            <td class="text-end"><?= number_format((float)$r['credit'], 2) ?></td>
                            <td class="text-end"><?= number_format($balance, 2) ?></td>
                        </tr><?php endforeach;
                            if (!$rows): ?><tr>
                            <td colspan="6" class="text-center text-secondary py-4">No ledger entries found.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </div><?php else: ?><div class="card page-card p-5 text-center">
        <div class="metric">0</div>
        <div class="subtitle">Select an account to view ledger details.</div>
    </div><?php endif; ?><?php app_page_footer(); ?>