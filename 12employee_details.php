<?php session_start();
include 'db.php';
include 'app_layout.php';

$rows = app_fetch_all($conn, "SELECT employee_id, employee_name, nic, phone, email, position, basic_salary, join_date FROM employees ORDER BY employee_name ASC");
app_page_header('Employee Details', '12employee_details.php'); ?><div class="card page-card p-4">
    <h4 class="section-title mb-3">Employee Master List</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>NIC</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Position</th>
                    <th>Basic Salary</th>
                    <th>Join Date</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['employee_id'] ?></td>
                        <td><?= app_e($r['employee_name']) ?></td>
                        <td><?= app_e($r['nic']) ?></td>
                        <td><?= app_e($r['phone']) ?></td>
                        <td><?= app_e($r['email']) ?></td>
                        <td><?= app_e($r['position']) ?></td>
                        <td><?= number_format((float)$r['basic_salary'], 2) ?></td>
                        <td><?= app_e($r['join_date']) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="8" class="text-center text-secondary py-4">No employees found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>