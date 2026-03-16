<?php session_start();
include 'db.php';
include 'app_layout.php';

$rows = app_fetch_all($conn, "SELECT d.donation_id,d.donation_date,d.amount,COALESCE(d.payment_source,d.payment_method) payment_mode,d.notes,dn.donor_name,f.fund_name FROM donations d LEFT JOIN donors dn ON d.donor_id=dn.donor_id LEFT JOIN funds f ON d.fund_id=f.fund_id ORDER BY d.donation_date DESC, d.donation_id DESC");
$total = (float)app_scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM donations", 0);
app_page_header('Donation Report', '8donation_report.php'); ?><div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card p-4">
            <div class="subtitle">Total Donations</div>
            <div class="metric"><?= number_format($total, 2) ?></div>
        </div>
    </div>
</div>
<div class="card page-card p-4">
    <h4 class="section-title mb-3">Donation Transactions</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Donor</th>
                    <th>Fund</th>
                    <th>Payment</th>
                    <th class="text-end">Amount</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['donation_id'] ?></td>
                        <td><?= app_e($r['donation_date']) ?></td>
                        <td><?= app_e($r['donor_name']) ?></td>
                        <td><?= app_e($r['fund_name']) ?></td>
                        <td><?= app_e($r['payment_mode']) ?></td>
                        <td class="text-end"><?= number_format((float)$r['amount'], 2) ?></td>
                        <td><?= app_e($r['notes']) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="7" class="text-center text-secondary py-4">No donations found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>