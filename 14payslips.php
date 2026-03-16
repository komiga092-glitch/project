<?php session_start();
include '1db.php';
include 'app_layout.php';
$rows = app_fetch_all($conn, "SELECT s.salary_id,s.salary_month,s.basic_salary,s.allowance,s.deduction,s.net_salary,s.payment_date,COALESCE(e.employee_name, CONCAT('Employee #', s.employee_id)) employee_name FROM salaries s LEFT JOIN employees e ON s.employee_id=e.employee_id ORDER BY s.payment_date DESC, s.salary_id DESC");
app_page_header('Payslips', '14payslips.php'); ?><div class="card page-card p-4">
    <h4 class="section-title mb-3">Salary Payslips</h4>
    <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Employee</th>
                    <th>Month</th>
                    <th>Payment Date</th>
                    <th class="text-end">Basic</th>
                    <th class="text-end">Allowance</th>
                    <th class="text-end">Deduction</th>
                    <th class="text-end">Net</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= (int)$r['salary_id'] ?></td>
                        <td><?= app_e($r['employee_name']) ?></td>
                        <td><?= app_e($r['salary_month']) ?></td>
                        <td><?= app_e($r['payment_date']) ?></td>
                        <td class="text-end"><?= number_format((float)$r['basic_salary'], 2) ?></td>
                        <td class="text-end"><?= number_format((float)$r['allowance'], 2) ?></td>
                        <td class="text-end"><?= number_format((float)$r['deduction'], 2) ?></td>
                        <td class="text-end fw-bold"><?= number_format((float)$r['net_salary'], 2) ?></td>
                    </tr><?php endforeach;
                        if (!$rows): ?><tr>
                        <td colspan="8" class="text-center text-secondary py-4">No payslips found.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div><?php app_page_footer(); ?>