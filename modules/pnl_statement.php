<?php require_once __DIR__ . '/../php/modules/pnl_statement_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $is_print_mode ? 'light' : 'dark' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss Statement - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <?php if (!$is_print_mode): ?>
    <!-- External Theme Switcher Engine -->
    <script src="../assets/js/theme.js"></script>
    <?php endif; ?>

    <style>
        /* Inner boxes hover lift effect (screen only) */
        @media screen {
            .inner-pnl-box {
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            .inner-pnl-box:hover {
                transform: translateY(-4px);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
            }
        }

        /* Screen Print-Preview Mode (when ?mode=print) */
        body.print-mode {
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
        }
        body.print-mode .dashboard-layout {
            background: #ffffff !important;
            display: block !important;
            height: auto !important;
        }
        body.print-mode .main-content-wrapper {
            background: #ffffff !important;
            margin-left: 0 !important;
            height: auto !important;
            overflow: visible !important;
        }
        body.print-mode .dashboard-body-content {
            background: #ffffff !important;
            overflow: visible !important;
            padding: 24px !important;
        }
        body.print-mode .card-custom {
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: none !important;
            box-shadow: none !important;
        }
        body.print-mode .sidebar-desktop,
        body.print-mode .top-header,
        body.print-mode .mobile-bottom-nav {
            display: none !important;
        }
        body.print-mode h2,
        body.print-mode h3,
        body.print-mode h4,
        body.print-mode h5 {
            color: #0f172a !important;
        }
        body.print-mode .text-subtle {
            color: #475569 !important;
        }
        body.print-mode hr {
            border-color: #cbd5e1 !important;
            opacity: 0.7 !important;
        }

        /* Pure White Table Styles (Applies to Screen Print-Preview & Global Print) */
        body.print-mode .pnl-statement-table,
        body.print-mode .table,
        body.print-mode .table-dark-custom {
            --bs-table-bg: #ffffff !important;
            --bs-table-accent-bg: transparent !important;
            --bs-table-striped-bg: transparent !important;
            --bs-table-hover-bg: #f8fafc !important;
            --bs-table-color: #0f172a !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            border-collapse: collapse !important;
            width: 100% !important;
        }

        body.print-mode .table-responsive {
            background: #ffffff !important;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        body.print-mode .pnl-statement-table > :not(caption) > * > *,
        body.print-mode .pnl-statement-table td,
        body.print-mode .pnl-statement-table th {
            background-color: #ffffff !important;
            background: #ffffff !important;
            color: #0f172a !important;
            box-shadow: none !important;
            border-bottom: 1px solid #e2e8f0 !important;
            padding: 8px 12px !important;
        }

        body.print-mode .pnl-statement-table thead th {
            background: #f1f5f9 !important;
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            border-bottom: 2px solid #94a3b8 !important;
            padding: 8px 12px !important;
            box-shadow: none !important;
        }

        body.print-mode tr.section-header-row td,
        body.print-mode .pnl-section-title {
            background: #f8fafc !important;
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 12px !important;
            letter-spacing: 0.04em !important;
            border-top: 1px solid #cbd5e1 !important;
            border-bottom: 1px solid #cbd5e1 !important;
            padding: 8px 12px !important;
            box-shadow: none !important;
        }

        body.print-mode .pnl-cat-name {
            color: #0f172a !important;
            font-weight: 500 !important;
        }

        body.print-mode tr.subtotal-row td,
        body.print-mode .subtotal-label {
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
            font-weight: 700 !important;
            border-top: 1px solid #e2e8f0 !important;
            border-bottom: 2px solid #cbd5e1 !important;
            box-shadow: none !important;
        }

        body.print-mode tr.net-profit-row td {
            background: #f8fafc !important;
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            border-top: 2px solid #0f172a !important;
            border-bottom: 2px solid #0f172a !important;
            box-shadow: none !important;
        }

        /* Dedicated Badges & Financial Amounts */
        .badge-income {
            background-color: #dcfce7 !important;
            color: #15803d !important;
            border: 1px solid #86efac !important;
            font-weight: 600 !important;
            font-size: 11px !important;
            padding: 3px 8px !important;
        }
        .badge-expense {
            background-color: #fee2e2 !important;
            color: #b91c1c !important;
            border: 1px solid #fca5a5 !important;
            font-weight: 600 !important;
            font-size: 11px !important;
            padding: 3px 8px !important;
        }
        .amount-income {
            color: #16a34a !important;
            font-weight: 600 !important;
        }
        .amount-expense {
            color: #dc2626 !important;
            font-weight: 600 !important;
        }
        .amount-profit {
            color: #0284c7 !important;
            font-weight: 800 !important;
        }
        .amount-loss {
            color: #d97706 !important;
            font-weight: 800 !important;
        }

        /* ==========================================================
           @MEDIA PRINT RULES (1-PAGE A4 FIT & PURE WHITE THEME)
           ========================================================== */
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 10mm;
            }

            /* Completely hide non-printable UI elements */
            .no-print,
            .sidebar,
            .sidebar-desktop,
            .top-header,
            .mobile-bottom-nav,
            header,
            aside,
            .btn,
            button,
            .modal,
            .modal-backdrop,
            .alert {
                display: none !important;
            }

            /* Sharp single-page typography & clean white backgrounds */
            html, body {
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #0f172a !important;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif !important;
                font-size: 11px !important;
                line-height: 1.3 !important;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body.dashboard-locked,
            body.print-mode {
                overflow: visible !important;
                height: auto !important;
            }

            .dashboard-layout,
            .main-content-wrapper,
            .dashboard-body-content {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                overflow: visible !important;
                width: 100% !important;
            }

            /* Outer Card Box Compression */
            .card.card-custom {
                background: #ffffff !important;
                background-color: #ffffff !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                color: #0f172a !important;
            }

            /* Printable Header */
            .text-center.mb-4 {
                margin-bottom: 8px !important;
            }
            .text-center.mb-4 h2 {
                font-size: 17px !important;
                font-weight: 700 !important;
                margin: 0 0 2px 0 !important;
                color: #0f172a !important;
            }
            .text-center.mb-4 p {
                font-size: 11px !important;
                margin: 0 !important;
                color: #334155 !important;
            }
            .text-center.mb-4 small {
                font-size: 10px !important;
                color: #64748b !important;
            }
            .text-center.mb-4 hr {
                margin: 6px 0 !important;
                border-color: #cbd5e1 !important;
                opacity: 0.8 !important;
            }

            /* Summary Cards (3 Columns Compressed) */
            .row.g-3.mb-4 {
                margin-bottom: 8px !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                gap: 8px !important;
            }
            .row.g-3.mb-4 > [class*="col-"] {
                flex: 1 1 0 !important;
                width: 33.333% !important;
                max-width: 33.333% !important;
                padding: 0 !important;
            }
            .inner-pnl-box {
                padding: 6px 10px !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 6px !important;
                background: #f8fafc !important;
                background-color: #f8fafc !important;
                box-shadow: none !important;
                transform: none !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .inner-pnl-box small {
                font-size: 9px !important;
                font-weight: 700 !important;
                letter-spacing: 0.5px !important;
                color: #475569 !important;
            }
            .inner-pnl-box h3 {
                font-size: 14.5px !important;
                margin-top: 2px !important;
                margin-bottom: 0 !important;
                font-weight: 700 !important;
                color: #0f172a !important;
            }

            /* Statement Table Box */
            .card.card-custom.inner-pnl-box.p-4,
            .pnl-table-card {
                padding: 6px 8px !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 6px !important;
                background: #ffffff !important;
                background-color: #ffffff !important;
                margin: 0 !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .inner-pnl-box h5,
            .pnl-table-title {
                font-size: 11.5px !important;
                margin-bottom: 6px !important;
                font-weight: 700 !important;
                color: #0f172a !important;
            }
            .table-responsive {
                overflow: visible !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 6px !important;
            }

            /* P&L Statement Table in Print */
            .pnl-statement-table,
            .table-dark-custom,
            .table {
                width: 100% !important;
                margin: 0 !important;
                font-size: 10.5px !important;
                border-collapse: collapse !important;
                border: 1px solid #cbd5e1 !important;
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #0f172a !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            /* Reset all table cell backgrounds to pure white & dark text */
            .pnl-statement-table > :not(caption) > * > *,
            .table-dark-custom > :not(caption) > * > *,
            .table > :not(caption) > * > *,
            .pnl-statement-table td,
            .pnl-statement-table th,
            .table th,
            .table td {
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #0f172a !important;
                box-shadow: none !important;
                border-bottom: 1px solid #e2e8f0 !important;
                padding: 4px 6px !important;
                line-height: 1.25 !important;
            }

            /* Table Header (thead th) */
            .pnl-statement-table thead th,
            .table thead th {
                background: #f1f5f9 !important;
                background-color: #f1f5f9 !important;
                color: #0f172a !important;
                font-size: 12px !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                border-bottom: 2px solid #94a3b8 !important;
                padding: 4px 6px !important;
                box-shadow: none !important;
            }

            /* Section Headers ('1. REVENUE / INCOME', '2. OPERATING EXPENSES') */
            tr.section-header-row td,
            .pnl-section-title {
                background: #f8fafc !important;
                background-color: #f8fafc !important;
                color: #0f172a !important;
                font-weight: 800 !important;
                font-size: 11px !important;
                border-top: 1px solid #cbd5e1 !important;
                border-bottom: 1px solid #cbd5e1 !important;
                padding: 4px 6px !important;
                box-shadow: none !important;
            }

            /* Category Names */
            .pnl-cat-name {
                color: #0f172a !important;
                font-weight: 500 !important;
            }

            /* Subtotal Rows */
            tr.subtotal-row td,
            .subtotal-label {
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #0f172a !important;
                font-weight: 700 !important;
                border-top: 1px solid #e2e8f0 !important;
                border-bottom: 2px solid #cbd5e1 !important;
                box-shadow: none !important;
            }

            /* Net Profit Row */
            tr.net-profit-row td {
                background: #f8fafc !important;
                background-color: #f8fafc !important;
                color: #0f172a !important;
                font-weight: 800 !important;
                font-size: 11.5px !important;
                border-top: 2px solid #0f172a !important;
                border-bottom: 2px solid #0f172a !important;
                box-shadow: none !important;
            }

            /* Badges & Amounts in Print */
            .badge-income {
                background-color: #dcfce7 !important;
                color: #15803d !important;
                border: 1px solid #86efac !important;
                font-size: 8.5px !important;
                padding: 1px 4px !important;
                font-weight: 600 !important;
            }
            .badge-expense {
                background-color: #fee2e2 !important;
                color: #b91c1c !important;
                border: 1px solid #fca5a5 !important;
                font-size: 8.5px !important;
                padding: 1px 4px !important;
                font-weight: 600 !important;
            }
            .amount-income {
                color: #16a34a !important;
                font-weight: 600 !important;
            }
            .amount-expense {
                color: #dc2626 !important;
                font-weight: 600 !important;
            }
            .amount-profit {
                color: #0284c7 !important;
                font-weight: 800 !important;
            }
            .amount-loss {
                color: #d97706 !important;
                font-weight: 800 !important;
            }

            /* Strict single-page fit & avoid breaks */
            tr, thead, tbody, table, .card, .inner-pnl-box, .row {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body class="<?= $is_print_mode ? 'print-mode bg-white text-dark' : 'bg-dark text-white dashboard-locked' ?>">

<div class="dashboard-layout">
    <!-- Desktop Sidebar Navigation -->
    <aside class="sidebar-desktop d-none d-md-flex flex-column py-3 px-3">
        <div class="mb-4 px-2 d-flex align-items-center gap-2">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
        </div>
        
        <?= render_sidebar_nav('pnl_statement', false) ?>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content-wrapper">
        <!-- Top Fixed Header -->
        <header class="top-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 d-md-none">
                <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <!-- Google-Style Profile Dropdown Menu -->
                <?= render_profile_dropdown($user_name, $user_email, $initials, false) ?>
            </div>
        </header>

        <!-- Scrollable Inner Body -->
        <main class="dashboard-body-content">
            <?php if ($flash_msg !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_msg_type); ?> alert-dismissible fade show mb-4">
                    <?= $flash_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Outer Main Card Box -->
            <div class="card card-custom p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-4 no-print gap-2">
                    <h4 class="m-0 fw-bold text-white"><i class="fa-solid fa-file-invoice-dollar me-2 text-primary"></i>P&L Financial Statement</h4>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <?php if (!$is_print_mode): ?>
                            <select id="pnlYearSelect" class="form-select form-select-sm bg-dark border-secondary text-white flex-grow-1 flex-sm-grow-0" style="width: auto;">
                                <?php foreach ($available_years as $y): ?>
                                    <option value="<?= $y ?>" <?= (int)$selected_year === $y ? 'selected' : '' ?>>FY <?= $y ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                        <?php if ($is_print_mode): ?>
                            <button onclick="window.print()" class="btn btn-primary btn-sm flex-grow-1 flex-sm-grow-0"><i class="fa-solid fa-print me-1"></i> Print Statement</button>
                        <?php else: ?>
                            <a id="pnlPrintLink" href="pnl_statement.php?mode=print<?= $year_query_param ?>" target="_blank" class="btn btn-primary btn-sm flex-grow-1 flex-sm-grow-0">
                                <i class="fa-solid fa-print me-1"></i> Print Statement
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Printable Header -->
                <div class="text-center mb-4">
                    <h2>XPenz — Profit & Loss Statement</h2>
                    <p class="text-subtle m-0">Financial Year: <strong id="pnlYearDisplay"><?= $selected_year ?></strong></p>
                    <small class="text-subtle">Generated on: <span id="pnlGeneratedAt"><?= date('d M Y, h:i A') ?></span></small>
                    <hr class="border-secondary">
                </div>

                <!-- Summary Boxes (Inner Cards with Hover Effect) -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card card-custom inner-pnl-box p-3 text-center card-income-border border-secondary">
                            <small class="text-subtle text-uppercase">Total Revenue</small>
                            <h3 id="pnlTotalRevenue" class="text-success fw-bold m-0 mt-1">₹<?= number_format($total_revenue, 2) ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-custom inner-pnl-box p-3 text-center card-expense-border border-secondary">
                            <small class="text-subtle text-uppercase">Total Operating Expenses</small>
                            <h3 id="pnlTotalExpense" class="text-danger fw-bold m-0 mt-1">₹<?= number_format($total_operating_expense, 2) ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div id="pnlNetProfitCard" class="card card-custom inner-pnl-box p-3 text-center border-secondary border-start border-4 <?= $net_profit >= 0 ? 'border-primary' : 'border-warning' ?>">
                            <small class="text-subtle text-uppercase">Net Profit / Savings</small>
                            <h3 id="pnlNetProfit" class="<?= $net_profit >= 0 ? 'text-primary' : 'text-warning' ?> fw-bold m-0 mt-1">₹<?= number_format($net_profit, 2) ?></h3>
                        </div>
                    </div>
                </div>

                <!-- Statement Table (Inner Card Box with Hover Effect) -->
                <div class="card card-custom inner-pnl-box p-4 border-secondary pnl-table-card">
                    <h5 class="mb-3 fw-bold pnl-table-title"><i class="fa-solid fa-list-ol text-info me-2"></i>Income & Expense Breakdown</h5>
                    <div class="table-responsive xpenz-table-wrap">
                        <table class="table pnl-statement-table align-middle m-0 xpenz-table-fit" id="pnlStatementTable">
                            <thead>
                                <tr class="table-active">
                                    <th>Category / Account Head</th>
                                    <th class="text-end">Type</th>
                                    <th class="text-end">Amount (INR)</th>
                                </tr>
                            </thead>
                            <tbody id="pnlTableBody">
                                <!-- REVENUE SECTION -->
                                <tr class="section-header-row">
                                    <td colspan="3" class="fw-bold pnl-section-title xpenz-table-full-cell text-start">1. REVENUE / INCOME</td>
                                </tr>
                                <?php if (count($income_breakdown) > 0): ?>
                                    <?php foreach ($income_breakdown as $inc): ?>
                                        <tr class="pnl-data-row">
                                            <td class="ps-4 pnl-cat-name col-desc" data-label="Category"><?= htmlspecialchars($inc['category']) ?></td>
                                            <td class="text-end" data-label="Type"><span class="badge badge-income">Income</span></td>
                                            <td class="text-end amount-income col-amount" data-label="Amount">+ ₹<?= number_format($inc['total'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="ps-4 text-muted xpenz-table-full-cell">No income streams recorded for <?= $selected_year ?>.</td></tr>
                                <?php endif; ?>
                                <tr class="fw-bold subtotal-row">
                                    <td class="ps-4 subtotal-label col-desc" data-label="Subtotal">Total Gross Income</td>
                                    <td class="d-none d-md-table-cell"></td>
                                    <td class="text-end amount-income fw-bold col-amount" data-label="Amount">₹<?= number_format($total_revenue, 2) ?></td>
                                </tr>

                                <!-- EXPENSE SECTION -->
                                <tr class="section-header-row">
                                    <td colspan="3" class="fw-bold pnl-section-title xpenz-table-full-cell text-start">2. OPERATING EXPENSES</td>
                                </tr>
                                <?php if (count($expense_breakdown) > 0): ?>
                                    <?php foreach ($expense_breakdown as $exp): ?>
                                        <tr class="pnl-data-row">
                                            <td class="ps-4 pnl-cat-name col-desc" data-label="Category"><?= htmlspecialchars($exp['category']) ?></td>
                                            <td class="text-end" data-label="Type"><span class="badge badge-expense">Expense</span></td>
                                            <td class="text-end amount-expense col-amount" data-label="Amount">- ₹<?= number_format($exp['total'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="ps-4 text-muted xpenz-table-full-cell">No operating expenses recorded for <?= $selected_year ?>.</td></tr>
                                <?php endif; ?>
                                <tr class="fw-bold subtotal-row">
                                    <td class="ps-4 subtotal-label col-desc" data-label="Subtotal">Total Operating Expenses</td>
                                    <td class="d-none d-md-table-cell"></td>
                                    <td class="text-end amount-expense fw-bold col-amount" data-label="Amount">₹<?= number_format($total_operating_expense, 2) ?></td>
                                </tr>

                                <!-- NET PROFIT SUMMARY -->
                                <tr class="table-active fw-bold fs-5 net-profit-row">
                                    <td class="subtotal-label col-desc" data-label="Summary">NET PROFIT / (LOSS)</td>
                                    <td class="d-none d-md-table-cell"></td>
                                    <td class="text-end col-amount <?= $net_profit >= 0 ? 'amount-profit' : 'amount-loss' ?>" data-label="Net Total">
                                        ₹<?= number_format($net_profit, 2) ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>



<?= render_mobile_nav('pnl_statement', false) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
document.getElementById('pnlYearSelect')?.addEventListener('change', async function () {
    const year = this.value;
    window.history.replaceState({}, '', 'pnl_statement.php?year=' + encodeURIComponent(year));
    const printLink = document.getElementById('pnlPrintLink');
    if (printLink) printLink.href = 'pnl_statement.php?mode=print&year=' + encodeURIComponent(year);

    try {
        const res = await xpenzAjax('pnl_statement.php?ajax=data&year=' + encodeURIComponent(year), { method: 'GET' });
        if (res.status === 'success' && res.data) {
            const d = res.data;
            document.getElementById('pnlYearDisplay').textContent = d.selected_year;
            document.getElementById('pnlGeneratedAt').textContent = d.generated_at;
            document.getElementById('pnlTotalRevenue').textContent = '₹' + xpenzFormatMoney(d.total_revenue);
            document.getElementById('pnlTotalExpense').textContent = '₹' + xpenzFormatMoney(d.total_operating_expense);

            const netEl = document.getElementById('pnlNetProfit');
            const netCard = document.getElementById('pnlNetProfitCard');
            const isPos = Number(d.net_profit) >= 0;
            netEl.textContent = '₹' + xpenzFormatMoney(d.net_profit);
            netEl.className = (isPos ? 'text-primary' : 'text-warning') + ' fw-bold m-0 mt-1';
            if (netCard) {
                netCard.className = 'card card-custom inner-pnl-box p-3 text-center border-secondary border-start border-4 ' + (isPos ? 'border-primary' : 'border-warning');
            }

            const incRows = (d.income_breakdown && d.income_breakdown.length > 0)
                ? d.income_breakdown.map(inc => `
                    <tr class="pnl-data-row">
                        <td class="ps-4 pnl-cat-name col-desc" data-label="Category">${xpenzEscapeHtml(inc.category)}</td>
                        <td class="text-end" data-label="Type"><span class="badge badge-income">Income</span></td>
                        <td class="text-end amount-income col-amount" data-label="Amount">+ ₹${xpenzFormatMoney(inc.total)}</td>
                    </tr>`).join('')
                : `<tr><td colspan="3" class="ps-4 text-muted xpenz-table-full-cell">No income streams recorded for ${xpenzEscapeHtml(d.selected_year)}.</td></tr>`;

            const expRows = (d.expense_breakdown && d.expense_breakdown.length > 0)
                ? d.expense_breakdown.map(exp => `
                    <tr class="pnl-data-row">
                        <td class="ps-4 pnl-cat-name col-desc" data-label="Category">${xpenzEscapeHtml(exp.category)}</td>
                        <td class="text-end" data-label="Type"><span class="badge badge-expense">Expense</span></td>
                        <td class="text-end amount-expense col-amount" data-label="Amount">- ₹${xpenzFormatMoney(exp.total)}</td>
                    </tr>`).join('')
                : `<tr><td colspan="3" class="ps-4 text-muted xpenz-table-full-cell">No operating expenses recorded for ${xpenzEscapeHtml(d.selected_year)}.</td></tr>`;

            document.getElementById('pnlTableBody').innerHTML = `
                <tr class="section-header-row"><td colspan="3" class="fw-bold pnl-section-title xpenz-table-full-cell text-start">1. REVENUE / INCOME</td></tr>
                ${incRows}
                <tr class="fw-bold subtotal-row">
                    <td class="ps-4 subtotal-label col-desc" data-label="Subtotal">Total Gross Income</td>
                    <td class="d-none d-md-table-cell"></td>
                    <td class="text-end amount-income fw-bold col-amount" data-label="Amount">₹${xpenzFormatMoney(d.total_revenue)}</td>
                </tr>
                <tr class="section-header-row"><td colspan="3" class="fw-bold pnl-section-title xpenz-table-full-cell text-start">2. OPERATING EXPENSES</td></tr>
                ${expRows}
                <tr class="fw-bold subtotal-row">
                    <td class="ps-4 subtotal-label col-desc" data-label="Subtotal">Total Operating Expenses</td>
                    <td class="d-none d-md-table-cell"></td>
                    <td class="text-end amount-expense fw-bold col-amount" data-label="Amount">₹${xpenzFormatMoney(d.total_operating_expense)}</td>
                </tr>
                <tr class="table-active fw-bold fs-5 net-profit-row">
                    <td class="subtotal-label col-desc" data-label="Summary">NET PROFIT / (LOSS)</td>
                    <td class="d-none d-md-table-cell"></td>
                    <td class="text-end col-amount ${isPos ? 'amount-profit' : 'amount-loss'}" data-label="Net Total">₹${xpenzFormatMoney(d.net_profit)}</td>
                </tr>`;
            xpenzToast('Loaded P&L Statement for FY ' + d.selected_year, 'success');
        }
    } catch (err) {
        xpenzToast('Failed to load P&L Statement.', 'error');
    }
});
</script>

<?php if ($is_print_mode): ?>
<script>
window.addEventListener('load', function() {
    setTimeout(function() {
        window.print();
    }, 300);
});
</script>
<?php endif; ?>
</body>
</html>