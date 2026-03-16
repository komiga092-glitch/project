<?php session_start();
include 'db.php';
include 'app_layout.php';

$rows = app_fetch_all($conn, "SELECT donor_id, donor_name, phone, email, address FROM donors ORDER BY donor_name ASC");
app_page_header('Donor Directory', '6view_donar.php'); ?><div class="card page-card p-4">
    <h4 class="section-title mb-3">All Donors</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['donor_id'] ?></td>
                        <td><?= app_e($r['donor_name']) ?></td>
                        <td><?= app_e($r['phone']) ?></td>
                        <td><?= app_e($r['email']) ?></td>
                        <td><?= app_e($r['address']) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="5" class="text-center text-secondary py-4">No donors found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>