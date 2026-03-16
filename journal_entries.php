<?php
session_start();
include 'db.php';
include 'app_layout.php';

$from = $_GET['from_date'] ?? '';
$to = $_GET['to_date'] ?? '';
$where = [];
if ($from !== '') $where[] = "t.transaction_date >= '" . $conn->real_escape_string($from) . "'";
if ($to !== '') $where[] = "t.transaction_date <= '" . $conn->real_escape_string($to) . "'";
$sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$rows = app_fetch_all($conn, "SELECT t.transaction_id,t.transaction_date,t.description,td.detail_id,td.debit,td.credit,a.account_name,a.account_type FROM transactions t INNER JOIN transaction_details td ON t.transaction_id=td.transaction_id INNER JOIN accounts a ON td.account_id=a.account_id $sqlWhere ORDER BY t.transaction_date DESC, t.transaction_id DESC, td.detail_id ASC");
app_page_header('Journal Entries', 'journal_entries.php'); ?>
<div class="card page-card p-4 mb-4">
    <form class="row g-3">
        <div class="col-md-4"><label class="form-label">From Date</label><input class="form-control" type="date" name="from_date" value="<?= app_e($from) ?>"></div>
        <div class="col-md-4"><label class="form-label">To Date</label><input class="form-control" type="date" name="to_date" value="<?= app_e($to) ?>"></div>
        <div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary px-4">Filter</button><a class="btn btn-outline-secondary px-4" href="journal_entries.php">Reset</a></div>
    </form>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Journal Book</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Txn ID</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Account</th>
                    <th>Type</th>
                    <th class="text-end">Debit</th>
                    <th class="text-end">Credit</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['transaction_id'] ?></td>
                        <td><?= app_e($r['transaction_date']) ?></td>
                        <td><?= app_e($r['description']) ?></td>
                        <td><?= app_e($r['account_name']) ?></td>
                        <td><?= app_e($r['account_type']) ?></td>
                        <td class="text-end"><?= number_format((float)$r['debit'], 2) ?></td>
                        <td class="text-end"><?= number_format((float)$r['credit'], 2) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="7" class="text-center text-secondary py-4">No journal entries found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>