<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function app_require_login(): void
{
    if (!isset($_SESSION['app_user_id'])) {
        header('Location: login.php');
        exit();
    }
}

function app_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function app_table_exists(mysqli $conn, string $table): bool
{
    $table = $conn->real_escape_string($table);
    $q = $conn->query("SHOW TABLES LIKE '$table'");
    return $q && $q->num_rows > 0;
}

function app_column_exists(mysqli $conn, string $table, string $column): bool
{
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $q = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $q && $q->num_rows > 0;
}

function app_scalar(mysqli $conn, string $sql, $default = 0)
{
    $q = $conn->query($sql);
    if ($q && ($row = $q->fetch_row())) {
        return $row[0] ?? $default;
    }
    return $default;
}

function app_fetch_all(mysqli $conn, string $sql): array
{
    $rows = [];
    $q = $conn->query($sql);
    if ($q) {
        while ($r = $q->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function app_page_header(string $title, string $active = ''): void
{
    $menu = [
        'Main' => [
            'dashboard.php'   => ['Dashboard', 'bi-speedometer2'],
            'donar.php'       => ['Donors', 'bi-people'],
            'fund.php'        => ['Funds', 'bi-piggy-bank'],
            'donations.php'   => ['Donations', 'bi-cash-stack'],
            'employee.php'    => ['Employees', 'bi-person-badge'],
            'salary.php'      => ['Salary', 'bi-wallet2'],
            'epf_etf.php'     => ['EPF & ETF', 'bi-calculator'],
            'expenses.php'    => ['Expenses', 'bi-receipt'],
            'assets.php'      => ['Assets', 'bi-building'],
            'liability.php'   => ['Liabilities', 'bi-exclamation-diamond'],
            'cash_account.php' => ['Cash Book', 'bi-journal-text'],
            'bank_account.php' => ['Bank Book', 'bi-bank'],
        ],
        'Reports' => [
            'accounts.php'            => ['Accounts', 'bi-list-ul'],
            'voucher_entry.php'       => ['Voucher Entry', 'bi-journal-plus'],
            'journal_entries.php'     => ['Journal Entries', 'bi-journals'],
            'general_ledger.php'      => ['General Ledger', 'bi-journal-bookmark'],
            'trial_balance.php'       => ['Trial Balance', 'bi-table'],
            'income_statement.php'    => ['Income Statement', 'bi-graph-up-arrow'],
            'balance_sheet.php'       => ['Balance Sheet', 'bi-file-earmark-bar-graph'],
            'receipt_payment.php'     => ['Receipt & Payment', 'bi-arrow-left-right'],
            'final_report.php'        => ['Final Report', 'bi-clipboard-data'],
        ],
        'More' => [
            '6view_donar.php'         => ['Donor Directory', 'bi-card-list'],
            '12employee_details.php'  => ['Employee Details', 'bi-person-lines-fill'],
            'fundview.php'            => ['Fund Summary', 'bi-collection'],
            '8donation_report.php'    => ['Donation Report', 'bi-file-earmark-text'],
            '10expence_report.php'    => ['Expense Report', 'bi-file-earmark-text'],
            '14payslips.php'          => ['Payslips', 'bi-file-earmark-person'],
            'logout.php'              => ['Logout', 'bi-box-arrow-right'],
        ],
    ];

    $currentUser = $_SESSION['app_user_name'] ?? ($_SESSION['full_name'] ?? 'User');
    $currentFile = basename($_SERVER['PHP_SELF'] ?? '');

    echo '<!doctype html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . app_e($title) . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">';
    echo '<style>
        :root{
            --brand:#0e335a;
            --brand2:#123d6a;
            --accent:#2b7fff;
            --bg:#eef3f8;
            --card:#ffffff;
        }

        *{
            scrollbar-width:thin;
            scrollbar-color:#9ab1cf #eaf0f8;
        }

        body{
            background:linear-gradient(180deg,#eef3f8,#f8fbff);
            min-height:100vh;
            color:#18324d;
            font-family:"Segoe UI", Arial, sans-serif;
        }

        .app-shell{
            display:flex;
            min-height:100vh;
        }

        .app-sidebar{
            width:295px;
            background:linear-gradient(180deg,#0a223f,#123d6a);
            color:#fff;
            position:fixed;
            left:0;
            top:0;
            bottom:0;
            overflow-y:auto;
            overflow-x:hidden;
            z-index:1040;
            box-shadow:0 10px 35px rgba(0,0,0,.18);
        }

        .app-brand{
            padding:1.15rem 1.1rem;
            border-bottom:1px solid rgba(255,255,255,.12);
            position:sticky;
            top:0;
            background:linear-gradient(180deg,#0a223f,#123d6a);
            z-index:5;
        }

        .app-brand h4{
            margin:0;
            font-weight:800;
            letter-spacing:.3px;
        }

        .app-brand small{
            opacity:.82;
        }

        .menu-label{
            padding:.75rem 1rem .35rem;
            font-size:.73rem;
            text-transform:uppercase;
            letter-spacing:.08em;
            color:rgba(255,255,255,.56);
            font-weight:700;
        }

        .nav-link.app-link{
            color:rgba(255,255,255,.86);
            border-radius:14px;
            padding:.78rem .95rem;
            margin:.22rem .75rem;
            display:flex;
            gap:.75rem;
            align-items:center;
            font-weight:500;
            transition:all .2s ease;
        }

        .nav-link.app-link:hover,
        .nav-link.app-link.active{
            background:rgba(255,255,255,.12);
            color:#fff;
            transform:translateX(2px);
        }

        .app-content{
            flex:1;
            margin-left:295px;
            padding:1.5rem;
        }

        .topbar{
            background:rgba(255,255,255,.88);
            backdrop-filter:blur(8px);
            border:1px solid rgba(14,51,90,.08);
            border-radius:22px;
            padding:1rem 1.2rem;
            box-shadow:0 12px 30px rgba(17,38,70,.08);
            margin-bottom:1.35rem;
        }

        .page-card,
        .card{
            background:#fff;
            border:none;
            border-radius:24px;
            box-shadow:0 14px 34px rgba(17,38,70,.08);
        }

        .stat-card{
            border-radius:22px;
            border:none;
            box-shadow:0 14px 34px rgba(17,38,70,.08);
        }

        .table thead th{
            background:#0e335a !important;
            color:#fff;
            border:none;
            white-space:nowrap;
        }

        .table tbody td{
            vertical-align:middle;
        }

        .table-wrap{
            border-radius:18px;
            overflow:hidden;
        }

        .section-title{
            font-weight:800;
            color:#0e335a;
        }

        .mobile-menu-btn{
            display:none;
        }

        .form-control,
        .form-select{
            border-radius:16px;
            padding:.8rem .95rem;
            border:1px solid #d7e1ee;
        }

        .form-control:focus,
        .form-select:focus{
            box-shadow:0 0 0 .25rem rgba(43,127,255,.12);
            border-color:#7aa8ff;
        }

        .btn{
            border-radius:999px;
        }

        .bank-box{
            display:none;
            background:#f8fbff;
            border:1px dashed #b9c8dc;
            border-radius:18px;
            padding:1rem;
        }

        .metric{
            font-size:1.8rem;
            font-weight:800;
            color:#0e335a;
        }

        .subtitle{
            font-size:.92rem;
            color:#6b7f98;
        }

        @media (max-width:991.98px){
            .app-sidebar{
                transform:translateX(-100%);
                transition:.25s;
            }
            .app-sidebar.show{
                transform:translateX(0);
            }
            .app-content{
                margin-left:0;
                padding:1rem;
            }
            .mobile-menu-btn{
                display:inline-flex;
            }
        }
    </style>';
    echo '</head>';
    echo '<body>';
    echo '<div class="app-shell">';

    echo '<aside class="app-sidebar" id="appSidebar">';
    echo '<div class="app-brand">';
    echo '<h4>TrustLedger</h4>';
    echo '<small>Professional Accounting Suite</small>';
    echo '</div>';

    echo '<div class="px-3 py-2 small text-white-50">Signed in as <strong class="text-white">' . app_e($currentUser) . '</strong></div>';

    echo '<nav class="nav flex-column py-2">';
    foreach ($menu as $group => $links) {
        echo '<div class="menu-label">' . app_e($group) . '</div>';

        foreach ($links as $href => [$label, $icon]) {
            $isActive = ($active === $href || $currentFile === $href) ? ' active' : '';
            echo '<a class="nav-link app-link' . $isActive . '" href="' . app_e($href) . '">';
            echo '<i class="bi ' . app_e($icon) . '"></i>';
            echo '<span>' . app_e($label) . '</span>';
            echo '</a>';
        }
    }
    echo '</nav>';
    echo '</aside>';

    echo '<main class="app-content">';
    echo '<div class="topbar d-flex align-items-center justify-content-between gap-3 flex-wrap">';
    echo '<div class="d-flex align-items-center gap-3">';
    echo '<button class="btn btn-outline-primary mobile-menu-btn" type="button" onclick="document.getElementById(\'appSidebar\').classList.toggle(\'show\')">';
    echo '<i class="bi bi-list"></i>';
    echo '</button>';
    echo '<div>';
    echo '<div class="text-secondary small">Accounting Management</div>';
    echo '<h3 class="mb-0 fw-bold">' . app_e($title) . '</h3>';
    echo '</div>';
    echo '</div>';
    echo '<div class="text-secondary small">' . date('d M Y') . '</div>';
    echo '</div>';
}

function app_page_footer(): void
{
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '<script>
        function toggleBankFields(selectId, boxId, nameId, accId){
            const selectEl = document.getElementById(selectId);
            const box = document.getElementById(boxId);
            const n = document.getElementById(nameId);
            const a = document.getElementById(accId);

            if(!selectEl || !box) return;

            const v = selectEl.value;

            if(v === "Bank"){
                box.style.display = "block";
                if(n) n.required = true;
                if(a) a.required = true;
            }else{
                box.style.display = "none";
                if(n){
                    n.required = false;
                    n.value = "";
                }
                if(a){
                    a.required = false;
                    a.value = "";
                }
            }
        }
    </script>';
    echo '</main>';
    echo '</div>';
    echo '</body>';
    echo '</html>';
}
