<?php session_start();
include 'db.php';
include 'app_layout.php';

$hasTotal = app_column_exists($conn, 'funds', 'total_amount');
$rows = app_fetch_all($conn, "SELECT * FROM funds ORDER BY fund_name ASC");
app_page_header('Fund Summary', 'fundview.php'); ?><div class="card page-card p-4">
    <h4 class="section-title mb-3">Fund Overview</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fund Name</th>
                    <th>Description</th><?php if ($hasTotal): ?><th>Total Amount</th><?php endif; ?>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['fund_id'] ?></td>
                        <td><?= app_e($r['fund_name']) ?></td>
                        <td><?= app_e($r['description']) ?></td><?php if ($hasTotal): ?><td><?= number_format((float)($r['total_amount'] ?? 0), 2) ?></td><?php endif; ?>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="<?= $hasTotal ? 4 : 3 ?>" class="text-center text-secondary py-4">No funds found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>