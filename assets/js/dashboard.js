document.addEventListener("DOMContentLoaded", function () {
    // Safety Cleanup: Ensure no stuck modal backdrops exist on page load
    document.querySelectorAll('.modal-backdrop').forEach(el => {
        if (!document.querySelector('.modal.show')) {
            el.remove();
        }
    });
    if (!document.querySelector('.modal.show')) {
        document.body.classList.remove('modal-open');
    }

    // --- 1. Smart Expense Toast Logic (Max 3 Times / Day) ---
    const maxShowsPerDay = 3;
    const today = new Date().toISOString().split('T')[0];
    let alertData = JSON.parse(localStorage.getItem('xpenz_alert_tracker')) || { date: '', count: 0 };

    if (alertData.date !== today) {
        alertData = { date: today, count: 0 };
    }

    const popup = document.getElementById('smartExpenseToast');
    if (popup && alertData.count < maxShowsPerDay) {
        setTimeout(() => {
            popup.classList.add('show');
            alertData.count += 1;
            localStorage.setItem('xpenz_alert_tracker', JSON.stringify(alertData));
        }, 1000);

        setTimeout(() => {
            dismissToast();
        }, 8000);
    }

    // --- 2. Chart.js Permanent Dark Theme Color Palette ---
    const textColor = '#e6edf3';
    const gridColor = '#30363d';
    const chartPalette = [
        '#f85149', '#06b6d4', '#eab308', '#3b82f6', '#22c55e', '#a855f7',
        '#f97316', '#ec4899', '#14b8a6', '#84cc16', '#6366f1', '#94a3b8'
    ];

    function renderOrUpdateCharts(labels, values, totalInc, totalExp) {
        const safeLabels = Array.isArray(labels) ? labels : [];
        const safeValues = Array.isArray(values) ? values.map(v => Number(v || 0)) : [];
        const colors = safeLabels.map((_, idx) => chartPalette[idx % chartPalette.length]);
        const hasExpenseData = safeLabels.length > 0 && safeValues.some(v => v > 0);

        const expEmpty = document.getElementById('homeExpenseEmptyState');
        if (expEmpty) expEmpty.classList.toggle('d-none', hasExpenseData);

        const expenseCtx = document.getElementById('expenseChart');
        if (expenseCtx) {
            if (window.xpenzExpenseChart) {
                window.xpenzExpenseChart.data.labels = safeLabels;
                window.xpenzExpenseChart.data.datasets[0].data = safeValues;
                window.xpenzExpenseChart.data.datasets[0].backgroundColor = colors;
                window.xpenzExpenseChart.update();
            } else if (hasExpenseData) {
                window.xpenzExpenseChart = new Chart(expenseCtx, {
                    type: 'doughnut',
                    data: {
                        labels: safeLabels,
                        datasets: [{
                            data: safeValues,
                            backgroundColor: colors,
                            borderWidth: 2,
                            borderColor: '#161b22'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: textColor,
                                    boxWidth: 12,
                                    font: { size: 11 },
                                    padding: 12
                                }
                            }
                        },
                        cutout: '70%'
                    }
                });
            }
        }

        const incVal = Number(totalInc || 0);
        const expVal = Number(totalExp || 0);
        const hasCompareData = incVal > 0 || expVal > 0;
        const cmpEmpty = document.getElementById('homeCompareEmptyState');
        if (cmpEmpty) cmpEmpty.classList.toggle('d-none', hasCompareData);

        const compareCtx = document.getElementById('compareChart');
        if (compareCtx) {
            if (window.xpenzCompareChart) {
                window.xpenzCompareChart.data.datasets[0].data = [incVal, expVal];
                window.xpenzCompareChart.update();
            } else {
                window.xpenzCompareChart = new Chart(compareCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Income', 'Expense'],
                        datasets: [{
                            label: 'Amount (₹)',
                            data: [incVal, expVal],
                            backgroundColor: ['#22c55e', '#ef4444'],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { ticks: { color: textColor }, grid: { display: false } },
                            y: { ticks: { color: textColor }, grid: { color: gridColor } }
                        },
                        plugins: {
                            legend: { display: false }
                        }
                    }
                });
            }
        }
    }

    renderOrUpdateCharts(window.chartLabels || [], window.chartValues || [], window.totalIncome || 0, window.totalExpense || 0);

    // --- 3. Live Dashboard UI Updater ---
    window.xpenzUpdateHomeUI = function (d) {
        if (!d) return;

        const incEl = document.getElementById('homeTotalIncome');
        const expEl = document.getElementById('homeTotalExpense');
        const cashEl = document.getElementById('homeCashBalance');
        const onlineEl = document.getElementById('homeOnlineBalance');

        if (incEl) incEl.textContent = '₹' + xpenzFormatMoney(d.total_income);
        if (expEl) expEl.textContent = '₹' + xpenzFormatMoney(d.total_expense);
        if (cashEl) cashEl.textContent = '₹' + xpenzFormatMoney(d.cash_balance);
        if (onlineEl) onlineEl.textContent = '₹' + xpenzFormatMoney(d.online_balance);

        // Update Monthly Budget Box & Alert Area
        const mb = Number(d.monthly_budget || 0);
        const cme = Number(d.current_month_expense || 0);
        const pct = Number(d.budget_percent || 0);

        const budgetBox = document.getElementById('homeBudgetBox');
        const budgetText = document.getElementById('homeBudgetSummaryText');
        const budgetBar = document.getElementById('homeBudgetProgressBar');
        const alertArea = document.getElementById('homeBudgetAlertArea');

        if (budgetBox) {
            if (mb > 0) {
                budgetBox.classList.remove('d-none');
                if (budgetText) budgetText.textContent = `₹${xpenzFormatMoney(cme)} / ₹${xpenzFormatMoney(mb)}`;
                if (budgetBar) {
                    budgetBar.style.width = pct + '%';
                    budgetBar.className = 'progress-bar ' + (cme > mb ? 'bg-danger' : (cme >= mb * 0.8 ? 'bg-warning' : 'bg-success'));
                }
            } else {
                budgetBox.classList.add('d-none');
            }
        }

        if (alertArea) {
            if (mb > 0 && cme > mb) {
                alertArea.innerHTML = `
                    <div class="alert alert-danger d-flex align-items-center gap-3 rounded-3 mb-4" role="alert">
                        <i class="fa-solid fa-triangle-exclamation fs-4"></i>
                        <div>
                            <strong>Monthly Budget Exceeded!</strong> Spent <strong>₹${xpenzFormatMoney(cme)}</strong> / <strong>₹${xpenzFormatMoney(mb)}</strong>.
                        </div>
                    </div>`;
            } else if (mb > 0 && cme >= mb * 0.8) {
                alertArea.innerHTML = `
                    <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 mb-4 text-dark" role="alert">
                        <i class="fa-solid fa-circle-exclamation fs-4"></i>
                        <div>
                            <strong>Budget Warning!</strong> Used <strong>${pct}%</strong> of budget limit (₹${xpenzFormatMoney(cme)} / ₹${xpenzFormatMoney(mb)}).
                        </div>
                    </div>`;
            } else {
                alertArea.innerHTML = '';
            }
        }

        // Update Today's Activity Table
        const tbody = document.getElementById('homeRecentTbody');
        if (tbody && Array.isArray(d.recent_transactions)) {
            if (d.recent_transactions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted history-empty-cell">No transactions recorded today.</td></tr>';
            } else {
                tbody.innerHTML = d.recent_transactions.map(t => {
                    const pm = (t.payment_method || 'online').toLowerCase();
                    const isCash = pm === 'cash';
                    const isInc = t.type === 'income';
                    return `
                        <tr>
                            <td class="col-date" data-label="Date">${xpenzEscapeHtml(xpenzFormatDate(t.created_at))}</td>
                            <td class="col-desc" data-label="Title">${xpenzEscapeHtml(t.description)}</td>
                            <td data-label="Category"><span class="badge bg-secondary">${xpenzEscapeHtml(t.category)}</span></td>
                            <td data-label="Method"><span class="badge ${isCash ? 'bg-warning text-dark' : 'bg-info text-dark'}">${xpenzEscapeHtml(pm.toUpperCase())}</span></td>
                            <td data-label="Type"><span class="badge ${isInc ? 'bg-success' : 'bg-danger'}">${isInc ? 'Income' : 'Expense'}</span></td>
                            <td class="col-amount" data-label="Amount"><strong class="${isInc ? 'text-success' : 'text-danger'}">${isInc ? '+' : '-'} ₹${xpenzFormatMoney(t.amount)}</strong></td>
                        </tr>`;
                }).join('');
            }
        }

        // Update Charts
        window.chartLabels = d.chart_labels || [];
        window.chartValues = d.chart_values || [];
        window.totalIncome = d.total_income || 0;
        window.totalExpense = d.total_expense || 0;
        renderOrUpdateCharts(window.chartLabels, window.chartValues, window.totalIncome, window.totalExpense);
    };

    window.xpenzRefreshHomeDashboard = async function () {
        try {
            const res = await xpenzAjax('home.php?ajax=dashboard', { method: 'GET' });
            if (res && res.status === 'success' && res.dashboard) {
                window.xpenzUpdateHomeUI(res.dashboard);
            }
        } catch (err) {
            console.error('Dashboard refresh error:', err);
        }
    };

    // --- 4. AJAX Form Handlers on Home Dashboard ---
    const setBudgetForm = document.getElementById('setBudgetForm');
    if (setBudgetForm) {
        setBudgetForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            xpenzSetBtnLoading(btn, true, 'Saving...');
            try {
                const res = await xpenzAjax('home.php', {
                    method: 'POST',
                    body: new FormData(this)
                });
                if (res.status === 'success') {
                    window.xpenzUpdateHomeUI(res.dashboard);
                    if (typeof window.xpenzCloseModal === 'function') window.xpenzCloseModal('setBudgetModal');
                    xpenzToast(res.message || 'Monthly Budget updated successfully!', 'success');
                } else {
                    xpenzToast(res.message || 'Failed to update budget.', 'error');
                }
            } catch (err) {
                xpenzToast('Network error while updating budget.', 'error');
            } finally {
                xpenzSetBtnLoading(btn, false);
            }
        });
    }

    function bindQuickTransactionModal(formId, modalId) {
        const form = document.getElementById(formId);
        if (!form) return;
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const actionUrl = this.getAttribute('action') || 'modules/add_transaction.php';
            xpenzSetBtnLoading(btn, true, 'Saving...');
            try {
                const res = await xpenzAjax(actionUrl, {
                    method: 'POST',
                    body: new FormData(this)
                });
                if (res.status === 'success') {
                    const dateInput = this.querySelector('input[type="date"]');
                    const defaultDate = dateInput ? dateInput.defaultValue : '';
                    this.reset();
                    if (dateInput && defaultDate) dateInput.value = defaultDate;

                    if (typeof window.xpenzCloseModal === 'function') window.xpenzCloseModal(modalId);
                    await window.xpenzRefreshHomeDashboard();
                    xpenzToast(res.message || 'Transaction recorded successfully!', 'success');
                } else {
                    xpenzToast(res.message || 'Failed to record transaction.', 'error');
                }
            } catch (err) {
                xpenzToast('Network error while saving transaction.', 'error');
            } finally {
                xpenzSetBtnLoading(btn, false);
            }
        });
    }

    bindQuickTransactionModal('addIncomeForm', 'addIncomeModal');
    bindQuickTransactionModal('addExpenseForm', 'addExpenseModal');
});

function dismissToast() {
    const popup = document.getElementById('smartExpenseToast');
    if (popup) {
        popup.classList.remove('show');
    }
}

// Non-blocking background reminder email/SMS dispatch (runs once per browser session)
document.addEventListener("DOMContentLoaded", function () {
    const todayKey = 'xpenz_rem_checked_' + new Date().toISOString().split('T')[0];
    if (!sessionStorage.getItem(todayKey)) {
        sessionStorage.setItem(todayKey, '1');
        fetch('modules/check_reminders.php?ajax=1', {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        }).catch(() => {});
    }
});
