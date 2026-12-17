<?php require_once __DIR__ . '/../php/modules/analytics_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visual Analytics - XPenz</title>
    
    <!-- CSS Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <!-- External Theme Lock Engine & Chart.js -->
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .inner-analytics-box {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .inner-analytics-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-dark text-white dashboard-locked">

<div class="dashboard-layout">
    <!-- Desktop Sidebar Navigation -->
    <aside class="sidebar-desktop d-none d-md-flex flex-column py-3 px-3">
        <div class="mb-4 px-2 d-flex align-items-center gap-2">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
        </div>
        <?= render_sidebar_nav('analytics', false) ?>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content-wrapper">
        <!-- Top Fixed Header -->
        <header class="top-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 d-md-none">
                <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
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
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-4 gap-2">
                    <h4 class="m-0 fw-bold text-white"><i class="fa-solid fa-chart-line me-2 text-primary"></i>Visual Analytics &amp; Cash Flow Overview</h4>
                    <div class="d-flex align-items-center gap-2">
                        <select id="analyticsYearSelect" class="form-select form-select-sm bg-dark border-secondary text-white flex-grow-1 flex-sm-grow-0" style="width: auto;">
                            <?php foreach ($available_years as $y): ?>
                                <option value="<?= $y ?>" <?= $selected_year === $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" id="analyticsRefreshBtn" class="btn btn-outline-primary btn-sm" title="Refresh Analytics">
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                    </div>
                </div>

                <!-- Row 1: Income vs Expense Trend + Run-Rate Projections -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="card card-custom inner-analytics-box p-3 h-100 border-secondary">
                            <h5 class="mb-3 fw-bold fs-6"><i class="fa-solid fa-chart-area me-2 text-info"></i>Income vs Expense Trend (<span id="analyticsTrendYear"><?= $selected_year ?></span>)</h5>
                            <div class="chart-stage" style="height: 300px;">
                                <canvas id="annualTrendChart"></canvas>
                                <div id="trendEmptyState" class="chart-empty-state <?= $has_trend_data ? 'd-none' : '' ?>">
                                    <i class="fa-solid fa-chart-line text-secondary fs-3 mb-2"></i>
                                    <p class="text-subtle m-0 small">No data available for this period</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card card-custom inner-analytics-box p-3 h-100 border-secondary">
                            <h5 class="mb-3 fw-bold fs-6"><i class="fa-solid fa-wand-magic-sparkles me-2 text-warning"></i>Smart Run-Rate Projections</h5>
                            <div class="p-2">
                                <small class="text-subtle d-block">Monthly Avg Income</small>
                                <h4 id="analyticsAvgIncome" class="text-success fw-bold">₹<?= number_format($avg_income, 2) ?></h4>
                                <hr class="border-secondary my-3">
                                <small class="text-subtle d-block">Monthly Avg Expense</small>
                                <h4 id="analyticsAvgExpense" class="text-danger fw-bold">₹<?= number_format($avg_expense, 2) ?></h4>
                                <hr class="border-secondary my-3">
                                <small class="text-subtle d-block">Projected Monthly Savings</small>
                                <h4 id="analyticsProjSavings" class="text-primary fw-bold">₹<?= number_format($avg_income - $avg_expense, 2) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Expense by Category + Monthly Overview & 3-Month Projection -->
                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="card card-custom inner-analytics-box p-3 h-100 border-secondary">
                            <h5 class="mb-3 fw-bold fs-6"><i class="fa-solid fa-chart-pie me-2 text-warning"></i>Expense by Category (<span id="analyticsCatYear"><?= $selected_year ?></span>)</h5>
                            <div class="chart-stage" style="height: 290px;">
                                <canvas id="categoryExpenseChart"></canvas>
                                <div id="categoryEmptyState" class="chart-empty-state <?= $has_category_data ? 'd-none' : '' ?>">
                                    <i class="fa-solid fa-tags text-secondary fs-3 mb-2"></i>
                                    <p class="text-subtle m-0 small">No data available for this period</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card card-custom inner-analytics-box p-3 h-100 border-secondary">
                            <h5 class="mb-3 fw-bold fs-6"><i class="fa-solid fa-chart-bar me-2 text-success"></i>Monthly Net Cash Flow (<span id="analyticsCashFlowYear"><?= $selected_year ?></span>)</h5>
                            <div class="chart-stage" style="height: 290px;">
                                <canvas id="cashFlowChart"></canvas>
                                <div id="cashFlowEmptyState" class="chart-empty-state <?= $has_projection_data ? 'd-none' : '' ?>">
                                    <i class="fa-solid fa-chart-column text-secondary fs-3 mb-2"></i>
                                    <p class="text-subtle m-0 small">No data available for this period</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?= render_mobile_nav('analytics', false) ?>

<script src="../assets/js/xpenz_ajax.js"></script>
<script>
    const months = <?= json_encode($months) ?>;
    let incomeData = <?= json_encode($income_data) ?>;
    let expenseData = <?= json_encode($expense_data) ?>;
    let netFlowData = <?= json_encode($net_flow_data) ?>;
    const categoryLabels = <?= json_encode($category_labels) ?>;
    const categoryValues = <?= json_encode($category_values) ?>;
    const textColor = '#e6edf3';
    const gridColor = 'rgba(255, 255, 255, 0.08)';
    const tooltipBase = {
        backgroundColor: '#161b22',
        titleColor: '#ffffff',
        bodyColor: '#e6edf3',
        borderColor: '#30363d',
        borderWidth: 1,
        padding: 10
    };
    const tooltipOptions = Object.assign({}, tooltipBase, {
        callbacks: {
            label: function (ctx) {
                const label = ctx.dataset.label || ctx.label || '';
                const val = (ctx.parsed !== null && typeof ctx.parsed === 'object') ? ctx.parsed.y : ctx.parsed;
                return label + ': ₹' + xpenzFormatMoney(val || 0);
            }
        }
    });

    const categoryPalette = [
        '#58a6ff', '#f85149', '#2ea043', '#d29922', '#a371f7',
        '#39c5cf', '#f778ba', '#ffa657', '#79c0ff', '#56d364',
        '#6366f1', '#94a3b8'
    ];

    // 1. Income vs Expense Trend Chart
    const annualTrendChart = new Chart(document.getElementById('annualTrendChart'), {
        type: 'line',
        data: {
            labels: months,
            datasets: [
                { label: 'Income', data: incomeData, borderColor: '#2ea043', backgroundColor: 'rgba(46, 160, 67, 0.16)', fill: true, tension: 0.35, borderWidth: 2.5, pointRadius: 4, pointHoverRadius: 6 },
                { label: 'Expense', data: expenseData, borderColor: '#f85149', backgroundColor: 'rgba(248, 81, 73, 0.16)', fill: true, tension: 0.35, borderWidth: 2.5, pointRadius: 4, pointHoverRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { ticks: { color: textColor }, grid: { color: gridColor } },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: textColor,
                        callback: function (v) { return '₹' + xpenzFormatMoney(v, 0); }
                    },
                    grid: { color: gridColor }
                }
            },
            plugins: {
                legend: { labels: { color: textColor } },
                tooltip: tooltipOptions
            }
        }
    });

    // 2. Expense by Category Doughnut Chart
    const categoryExpenseChart = new Chart(document.getElementById('categoryExpenseChart'), {
        type: 'doughnut',
        data: {
            labels: categoryLabels,
            datasets: [{
                label: 'Spent',
                data: categoryValues,
                backgroundColor: categoryLabels.map((_, idx) => categoryPalette[idx % categoryPalette.length]),
                borderColor: '#0d1117',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '64%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: textColor, boxWidth: 12, font: { size: 11 }, padding: 10 }
                },
                tooltip: Object.assign({}, tooltipBase, {
                    callbacks: {
                        label: function (ctx) {
                            const val = Number(ctx.parsed || 0);
                            const total = ctx.dataset.data.reduce((sum, n) => sum + Number(n || 0), 0);
                            const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                            return (ctx.label || '') + ': ₹' + xpenzFormatMoney(val) + ' (' + pct + '%)';
                        }
                    }
                })
            }
        }
    });

    // 3. Monthly Net Cash Flow Bar Chart (Income - Expense per month for Selected Year)
    function getNetFlowColors(arr) {
        return (arr || []).map(v => Number(v || 0) >= 0 ? 'rgba(46, 160, 67, 0.85)' : 'rgba(248, 81, 73, 0.85)');
    }

    const cashFlowChart = new Chart(document.getElementById('cashFlowChart'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [{
                label: 'Net Cash Flow',
                data: netFlowData,
                backgroundColor: getNetFlowColors(netFlowData),
                borderRadius: 6,
                maxBarThickness: 36
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { ticks: { color: textColor }, grid: { display: false } },
                y: {
                    ticks: {
                        color: textColor,
                        callback: function (v) {
                            const num = Number(v || 0);
                            return (num < 0 ? '-₹' : '₹') + xpenzFormatMoney(Math.abs(num), 0);
                        }
                    },
                    grid: {
                        color: function (ctx) {
                            return ctx.tick && ctx.tick.value === 0 ? 'rgba(255, 255, 255, 0.25)' : gridColor;
                        }
                    }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: Object.assign({}, tooltipBase, {
                    callbacks: {
                        label: function (ctx) {
                            const idx = ctx.dataIndex;
                            const net = Number(ctx.parsed?.y ?? 0);
                            const inc = Number(incomeData[idx] || 0);
                            const exp = Number(expenseData[idx] || 0);
                            const prefix = net < 0 ? '-₹' : '+₹';
                            return [
                                'Net Flow: ' + prefix + xpenzFormatMoney(Math.abs(net)),
                                'Income: ₹' + xpenzFormatMoney(inc),
                                'Expense: ₹' + xpenzFormatMoney(exp)
                            ];
                        }
                    }
                })
            }
        }
    });

    function toggleEmptyState(elId, hasData) {
        const el = document.getElementById(elId);
        if (el) el.classList.toggle('d-none', !!hasData);
    }

    async function loadAnalyticsAjax(showSuccessToast = false) {
        const year = document.getElementById('analyticsYearSelect')?.value || new Date().getFullYear();
        const refreshBtn = document.getElementById('analyticsRefreshBtn');
        if (showSuccessToast && refreshBtn) xpenzSetBtnLoading(refreshBtn, true, '');

        window.history.replaceState({}, '', 'analytics.php?year=' + encodeURIComponent(year));
        try {
            const res = await xpenzAjax('analytics.php?ajax=data&year=' + encodeURIComponent(year), { method: 'GET' });
            if (res.status === 'success' && res.data) {
                const d = res.data;
                const yrEl = document.getElementById('analyticsTrendYear');
                const catYrEl = document.getElementById('analyticsCatYear');
                const cfYrEl = document.getElementById('analyticsCashFlowYear');
                if (yrEl) yrEl.textContent = d.selected_year;
                if (catYrEl) catYrEl.textContent = d.selected_year;
                if (cfYrEl) cfYrEl.textContent = d.selected_year;

                const avgInc = Number(d.avg_income || 0);
                const avgExp = Number(d.avg_expense || 0);
                document.getElementById('analyticsAvgIncome').textContent = '₹' + xpenzFormatMoney(avgInc);
                document.getElementById('analyticsAvgExpense').textContent = '₹' + xpenzFormatMoney(avgExp);
                document.getElementById('analyticsProjSavings').textContent = '₹' + xpenzFormatMoney(avgInc - avgExp);

                incomeData = d.income_data || [];
                expenseData = d.expense_data || [];
                netFlowData = d.net_flow_data || [];

                annualTrendChart.data.labels = d.months || [];
                annualTrendChart.data.datasets[0].data = incomeData;
                annualTrendChart.data.datasets[1].data = expenseData;
                annualTrendChart.update();
                toggleEmptyState('trendEmptyState', d.has_trend_data);

                const catLbls = d.category_labels || [];
                categoryExpenseChart.data.labels = catLbls;
                categoryExpenseChart.data.datasets[0].data = d.category_values || [];
                categoryExpenseChart.data.datasets[0].backgroundColor = catLbls.map((_, idx) => categoryPalette[idx % categoryPalette.length]);
                categoryExpenseChart.update();
                toggleEmptyState('categoryEmptyState', d.has_category_data);

                cashFlowChart.data.labels = d.months || [];
                cashFlowChart.data.datasets[0].data = netFlowData;
                cashFlowChart.data.datasets[0].backgroundColor = getNetFlowColors(netFlowData);
                cashFlowChart.update();
                toggleEmptyState('cashFlowEmptyState', d.has_projection_data);

                if (showSuccessToast) xpenzToast('Analytics refreshed for ' + d.selected_year + '!', 'success');
            }
        } catch (err) {
            xpenzToast('Failed to load analytics data.', 'error');
        } finally {
            if (showSuccessToast && refreshBtn) xpenzSetBtnLoading(refreshBtn, false);
        }
    }

    document.getElementById('analyticsYearSelect')?.addEventListener('change', function () {
        loadAnalyticsAjax(true);
    });
    document.getElementById('analyticsRefreshBtn')?.addEventListener('click', function () {
        loadAnalyticsAjax(true);
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
</body>
</html>
