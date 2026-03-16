<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$full_name = $_SESSION['full_name'] ?? 'User';
$today = date('d M Y');

function getTotal($conn, $sql, $field = 'total') {
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return (float)($row[$field] ?? 0);
    }
    return 0;
}

function tableExists($conn, $tableName) {
    $tableName = mysqli_real_escape_string($conn, $tableName);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
    return ($result && mysqli_num_rows($result) > 0);
}

$total_income = tableExists($conn, 'donations')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM donations")
    : 0;

$total_expense = tableExists($conn, 'expenses')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM expenses")
    : 0;

$total_salary = tableExists($conn, 'salaries')
    ? getTotal($conn, "SELECT COALESCE(SUM(net_salary),0) AS total FROM salaries")
    : 0;

$total_assets = tableExists($conn, 'assets')
    ? getTotal($conn, "SELECT COALESCE(SUM(cost_value),0) AS total FROM assets")
    : 0;

$total_liabilities = tableExists($conn, 'liabilities')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM liabilities")
    : 0;

$total_expenditure = $total_expense + $total_salary;
$surplus_deficit = $total_income - $total_expenditure;
$net_position = $total_assets - $total_liabilities;

$total_cash_in = tableExists($conn, 'cash_account')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM cash_account WHERE transaction_type='Cash In'")
    : 0;

$total_cash_out = tableExists($conn, 'cash_account')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM cash_account WHERE transaction_type='Cash Out'")
    : 0;

$cash_balance = $total_cash_in - $total_cash_out;

$total_bank_credit = tableExists($conn, 'bank_account')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM bank_account WHERE transaction_type='Credit'")
    : 0;

$total_bank_debit = tableExists($conn, 'bank_account')
    ? getTotal($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM bank_account WHERE transaction_type='Debit'")
    : 0;

$bank_balance = $total_bank_credit - $total_bank_debit;

$donor_count = tableExists($conn, 'donors')
    ? getTotal($conn, "SELECT COUNT(*) AS total FROM donors")
    : 0;

$employee_count = tableExists($conn, 'employees')
    ? getTotal($conn, "SELECT COUNT(*) AS total FROM employees")
    : 0;

$fund_count = tableExists($conn, 'funds')
    ? getTotal($conn, "SELECT COUNT(*) AS total FROM funds")
    : 0;

$months = [];
$monthly_income = [];
$monthly_expense = [];
$monthly_salary = [];

$currentYear = date('Y');

for ($m = 1; $m <= 12; $m++) {
    $months[] = date("M", mktime(0, 0, 0, $m, 1));

    if (tableExists($conn, 'donations')) {
        $income_q = mysqli_query($conn, "
            SELECT COALESCE(SUM(amount),0) AS total
            FROM donations
            WHERE MONTH(donation_date) = $m AND YEAR(donation_date) = $currentYear
        ");
        $income_row = $income_q ? mysqli_fetch_assoc($income_q) : ['total' => 0];
        $monthly_income[] = (float)$income_row['total'];
    } else {
        $monthly_income[] = 0;
    }

    if (tableExists($conn, 'expenses')) {
        $expense_q = mysqli_query($conn, "
            SELECT COALESCE(SUM(amount),0) AS total
            FROM expenses
            WHERE MONTH(expense_date) = $m AND YEAR(expense_date) = $currentYear
        ");
        $expense_row = $expense_q ? mysqli_fetch_assoc($expense_q) : ['total' => 0];
        $monthly_expense[] = (float)$expense_row['total'];
    } else {
        $monthly_expense[] = 0;
    }

    if (tableExists($conn, 'salaries')) {
        $salary_q = mysqli_query($conn, "
            SELECT COALESCE(SUM(net_salary),0) AS total
            FROM salaries
            WHERE MONTH(payment_date) = $m AND YEAR(payment_date) = $currentYear
        ");
        $salary_row = $salary_q ? mysqli_fetch_assoc($salary_q) : ['total' => 0];
        $monthly_salary[] = (float)$salary_row['total'];
    } else {
        $monthly_salary[] = 0;
    }
}

$recent_transactions = [];

$recent_parts = [];

if (tableExists($conn, 'donations')) {
    $recent_parts[] = "
        SELECT 'Donation' AS source_type, donation_date AS trans_date, 'Donation Received' AS title, amount, 'In' AS flow
        FROM donations
    ";
}

if (tableExists($conn, 'expenses')) {
    $recent_parts[] = "
        SELECT 'Expense' AS source_type, expense_date AS trans_date, COALESCE(expenses, 'Expense') AS title, amount, 'Out' AS flow
        FROM expenses
    ";
}

if (tableExists($conn, 'salaries')) {
    $recent_parts[] = "
        SELECT 'Salary' AS source_type, payment_date AS trans_date, CONCAT('Salary Payment - Employee ID ', employee_id) AS title, net_salary AS amount, 'Out' AS flow
        FROM salaries
    ";
}

if (tableExists($conn, 'assets')) {
    $recent_parts[] = "
        SELECT 'Asset' AS source_type, purchase_date AS trans_date, COALESCE(asset_name, 'Asset Purchase') AS title, cost_value AS amount, 'Out' AS flow
        FROM assets
    ";
}

if (tableExists($conn, 'liabilities')) {
    $recent_parts[] = "
        SELECT 'Liability' AS source_type, liability_date AS trans_date, COALESCE(liability_name, 'Liability Received') AS title, amount, 'In' AS flow
        FROM liabilities
    ";
}

if (!empty($recent_parts)) {
    $recent_sql = implode(" UNION ALL ", $recent_parts) . " ORDER BY trans_date DESC LIMIT 10";
    $recent_result = mysqli_query($conn, $recent_sql);

    if ($recent_result) {
        while ($row = mysqli_fetch_assoc($recent_result)) {
            $recent_transactions[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TrustLedger</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * { box-sizing: border-box; }

        body {
            background: #f4f7fb;
            font-family: "Segoe UI", Arial, sans-serif;
            color: #1c2434;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #0b1f3a, #27394e);
            color: #fff;
            padding: 20px 15px;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar h3 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .sidebar .sub {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            margin-bottom: 25px;
        }

        .sidebar a {
            display: block;
            color: #e8eef8;
            text-decoration: none;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 8px;
            transition: 0.25s;
            font-size: 15px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,0.14);
            color: #fff;
        }

        .main-content {
            margin-left: 260px;
            min-height: 100vh;
        }

        .topbar {
            background: #fff;
            padding: 18px 28px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-wrap {
            padding: 25px;
        }

        .card-box {
            border: none;
            border-radius: 18px;
            box-shadow: 0 8px 22px rgba(14, 30, 66, 0.08);
        }

        .metric-card {
            color: #fff;
            border-radius: 18px;
            padding: 20px;
            min-height: 130px;
        }

        .bg-blue { background: linear-gradient(135deg, #253784, #707f98); }
        .bg-green { background: linear-gradient(135deg,  #253784, #707f98); }
        .bg-red { background: linear-gradient(135deg, #253784, #707f98); }
        .bg-purple { background: linear-gradient(135deg, #253784, #707f98); }

        .metric-title {
            font-size: 14px;
            opacity: 0.92;
            margin-bottom: 10px;
        }

        .metric-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .metric-sub {
            font-size: 13px;
            opacity: 0.9;
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .mini-table td, .mini-table th {
            vertical-align: middle;
            padding: 10px 12px;
        }

        .badge-in {
            background: #d1fae5;
            color: #2f3c61;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-out {
            background: #fee2e2;
            color: #991b1b;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .summary-box {
            border-radius: 16px;
            padding: 18px;
            background: #fff;
            box-shadow: 0 8px 22px rgba(14, 30, 66, 0.08);
            height: 100%;
        }

        .summary-box h6 {
            color: #6c757d;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .summary-box h4 {
            margin: 0;
            font-weight: 700;
        }

        @media (max-width: 991px) {
            .sidebar {
                position: relative;
                overflow: auto;
                width: 100%;
                height: auto;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>TrustLedger</h3>
    <div class="sub">Professional Accounting Suite</div>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="donar.php">Donors</a>
    <a href="fund.php">Funds</a>
    <a href="donations.php">Donations</a>
    <a href="employee.php">Employees</a>
    <a href="salary.php">Salary</a>
    <a href="epf_etf.php">EPF&ETF</a>
    <a href="expenses.php">Expenses</a>
    <a href="assets.php">Assets</a>
    <a href="liability.php">Liabilities</a>
    <a href="cash_account.php">Cash Book</a>
    <a href="bank_account.php">Bank Book</a>
    <a href="general_ledger.php">General Ledger</a>
    <a href="trial_balance.php">Trial Balance</a>
    <a href="income_statement.php">Income Statement</a>
    <a href="balance_sheet.php">Balance Sheet</a>
    <a href="receipt_payment.php">Receipt & Payment</a>
    <a href="final_report.php">Final Report</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main-content">
    <div class="topbar">
        <div>
            <h4 class="mb-1">Accounting Management Dashboard</h4>
            <small class="text-muted"><?= htmlspecialchars($today) ?></small>
        </div>
        <div class="text-end">
            <div class="fw-semibold">Signed in as <?= htmlspecialchars($full_name) ?></div>
        </div>
    </div>

    <div class="page-wrap">
        <div class="row g-4">
            <div class="col-md-6 col-xl-3">
                <div class="metric-card bg-green">
                    <div class="metric-title">Total Income</div>
                    <div class="metric-value">Rs. <?= number_format($total_income, 2) ?></div>
                    <div class="metric-sub">From donations and receipts</div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="metric-card bg-red">
                    <div class="metric-title">Total Expenditure</div>
                    <div class="metric-value">Rs. <?= number_format($total_expenditure, 2) ?></div>
                    <div class="metric-sub">Expenses + salary payments</div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="metric-card bg-blue">
                    <div class="metric-title">Surplus / Deficit</div>
                    <div class="metric-value">Rs. <?= number_format($surplus_deficit, 2) ?></div>
                    <div class="metric-sub"><?= $surplus_deficit >= 0 ? 'Financial surplus' : 'Financial deficit' ?></div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="metric-card bg-purple">
                    <div class="metric-title">Net Position</div>
                    <div class="metric-value">Rs. <?= number_format($net_position, 2) ?></div>
                    <div class="metric-sub">Assets minus liabilities</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-md-4">
                <div class="summary-box">
                    <h6>Total Donors</h6>
                    <h4><?= number_format($donor_count) ?></h4>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-box">
                    <h6>Total Employees</h6>
                    <h4><?= number_format($employee_count) ?></h4>
                </div>
            </div>
            <div class="col-md-4">
                <div class="summary-box">
                    <h6>Total Funds</h6>
                    <h4><?= number_format($fund_count) ?></h4>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-8">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Monthly Financial Overview</div>
                        <canvas id="monthlyChart" height="100"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Income vs Expense</div>
                        <canvas id="incomeExpenseChart" height="220"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-4">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Assets vs Liabilities</div>
                        <canvas id="assetsChart" height="250"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Cash Summary</div>
                        <table class="table mini-table">
                            <tr>
                                <th>Cash In</th>
                                <td class="text-success fw-semibold">Rs. <?= number_format($total_cash_in, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Cash Out</th>
                                <td class="text-danger fw-semibold">Rs. <?= number_format($total_cash_out, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Cash Balance</th>
                                <td class="fw-bold <?= $cash_balance >= 0 ? 'text-primary' : 'text-danger' ?>">
                                    Rs. <?= number_format($cash_balance, 2) ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Bank Summary</div>
                        <table class="table mini-table">
                            <tr>
                                <th>Bank Credit</th>
                                <td class="text-success fw-semibold">Rs. <?= number_format($total_bank_credit, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Bank Debit</th>
                                <td class="text-danger fw-semibold">Rs. <?= number_format($total_bank_debit, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Bank Balance</th>
                                <td class="fw-bold <?= $bank_balance >= 0 ? 'text-primary' : 'text-danger' ?>">
                                    Rs. <?= number_format($bank_balance, 2) ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-7">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Recent Transactions</div>

                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Title</th>
                                        <th>Flow</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($recent_transactions)): ?>
                                        <?php foreach ($recent_transactions as $trans): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($trans['trans_date']) ?></td>
                                                <td><?= htmlspecialchars($trans['source_type']) ?></td>
                                                <td><?= htmlspecialchars($trans['title']) ?></td>
                                                <td>
                                                    <?php if ($trans['flow'] === 'In'): ?>
                                                        <span class="badge-in">Money In</span>
                                                    <?php else: ?>
                                                        <span class="badge-out">Money Out</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end fw-semibold">Rs. <?= number_format((float)$trans['amount'], 2) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No recent transactions found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-box">
                    <div class="card-body">
                        <div class="section-title">Final Statement Mini Report</div>

                        <table class="table mini-table">
                            <tr>
                                <th>Total Income</th>
                                <td class="text-end">Rs. <?= number_format($total_income, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Total Expenses</th>
                                <td class="text-end">Rs. <?= number_format($total_expense, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Total Salaries</th>
                                <td class="text-end">Rs. <?= number_format($total_salary, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Total Expenditure</th>
                                <td class="text-end">Rs. <?= number_format($total_expenditure, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Surplus / Deficit</th>
                                <td class="text-end fw-bold <?= $surplus_deficit >= 0 ? 'text-success' : 'text-danger' ?>">
                                    Rs. <?= number_format($surplus_deficit, 2) ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Total Assets</th>
                                <td class="text-end">Rs. <?= number_format($total_assets, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Total Liabilities</th>
                                <td class="text-end">Rs. <?= number_format($total_liabilities, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Net Position</th>
                                <td class="text-end fw-bold <?= $net_position >= 0 ? 'text-primary' : 'text-danger' ?>">
                                    Rs. <?= number_format($net_position, 2) ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Cash Balance</th>
                                <td class="text-end">Rs. <?= number_format($cash_balance, 2) ?></td>
                            </tr>
                            <tr>
                                <th>Bank Balance</th>
                                <td class="text-end">Rs. <?= number_format($bank_balance, 2) ?></td>
                            </tr>
                        </table>

                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($months) ?>,
        datasets: [
            {
                label: 'Income',
                data: <?= json_encode($monthly_income) ?>,
                borderColor: 'rgba(25, 135, 84, 1)',
                backgroundColor: 'rgba(25, 135, 84, 0.12)',
                fill: true,
                tension: 0.35
            },
            {
                label: 'Expenses',
                data: <?= json_encode($monthly_expense) ?>,
                borderColor: 'rgba(220, 53, 69, 1)',
                backgroundColor: 'rgba(220, 53, 69, 0.10)',
                fill: true,
                tension: 0.35
            },
            {
                label: 'Salaries',
                data: <?= json_encode($monthly_salary) ?>,
                borderColor: 'rgba(255, 193, 7, 1)',
                backgroundColor: 'rgba(255, 193, 7, 0.10)',
                fill: true,
                tension: 0.35
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' }
        },
        interaction: {
            mode: 'index',
            intersect: false
        }
    }
});

const incomeExpenseCtx = document.getElementById('incomeExpenseChart').getContext('2d');
new Chart(incomeExpenseCtx, {
    type: 'bar',
    data: {
        labels: ['Income', 'Expenses', 'Salaries', 'Surplus'],
        datasets: [{
            label: 'Amount',
            data: [
                <?= $total_income ?>,
                <?= $total_expense ?>,
                <?= $total_salary ?>,
                <?= $surplus_deficit ?>
            ],
            backgroundColor: [
                'rgba(22, 37, 95, 0.75)',
                'rgba(108, 34, 41, 0.75)',
                'rgba(19, 64, 57, 0.75)',
                'rgba(96, 79, 23, 0.75)'
            ],
            borderRadius: 12
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        }
    }
});

const assetsCtx = document.getElementById('assetsChart').getContext('2d');
new Chart(assetsCtx, {
    type: 'doughnut',
    data: {
        labels: ['Assets', 'Liabilities'],
        datasets: [{
            data: [<?= $total_assets ?>, <?= $total_liabilities ?>],
            backgroundColor: [
                'rgba(129, 143, 163, 0.8)',
                'rgba(28, 34, 102, 0.8)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true
    }
});
</script>

</body>
</html>