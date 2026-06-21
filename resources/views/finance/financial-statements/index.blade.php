@extends('layouts.app')

@section('title', __('Financial Statements'))

@section('content')
<style>
    .fs-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .fs-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
    }
    /* Tabs */
    .fs-tabs {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        background: #fff;
        position: relative;
    }
    .fs-tabs::after {
        content: '';
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 3px;
        background: #e2e8f0;
        z-index: 0;
    }
    .fs-tab-btn {
        all: unset;
        display: inline-block;
        padding: 0.55rem 1.4rem;
        font-size: 0.85rem;
        font-weight: 600;
        line-height: 1.4;
        color: #94a3b8;
        white-space: nowrap;
        cursor: pointer;
        position: relative;
        z-index: 1;
        transition: color 0.15s;
    }
    .fs-tab-btn::after {
        content: '';
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 3px;
        background: transparent;
        transition: background 0.15s;
    }
    .fs-tab-btn:hover { color: #0f4c81; }
    .fs-tab-btn.active { color: #0f4c81; background: #f8fbff; }
    .fs-tab-btn.active::after { background: #0f4c81; }
    /* Filter bar */
    .fs-filter-bar {
        display: flex;
        align-items: flex-end;
        gap: 1rem;
        padding: 0.9rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        flex-wrap: wrap;
    }
    .fs-filter-group { display: flex; flex-direction: column; gap: 0.25rem; }
    .fs-filter-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
    }
    .fs-filter-group .form-control,
    .fs-filter-group .form-select {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.85rem;
        padding: 0.35rem 0.65rem;
        background: #fff;
        min-width: 140px;
    }
    .fs-filter-group .form-control:focus {
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    /* Tab pane body */
    .fs-tab-body { padding: 1.25rem 1.5rem; }
    /* Section divider (like je-lines-header) */
    .fs-section-divider {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.55rem 0;
        margin: 1rem 0 0.5rem;
        border-bottom: 2px solid #e2e8f0;
    }
    .fs-section-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    /* Report tables */
    .fs-table { width: 100%; border-collapse: collapse; }
    .fs-table th {
        padding: 0.55rem 0.75rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .fs-table td {
        padding: 0.6rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .fs-table tr:last-child td { border-bottom: none; }
    .fs-table tr:not(.fs-net-row):not(.fs-total-row):not(.fs-section-row):not(.fs-subtotal-row):hover td { background: #fafbff; }
    .fs-table .fs-section-row td {
        background: #f8fafc;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        padding: 0.4rem 0.75rem;
        border-bottom: 1px solid #e2e8f0;
    }
    .fs-table .fs-subtotal-row td {
        font-weight: 600;
        color: #1e293b;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .fs-table .fs-total-row td {
        font-weight: 700;
        font-size: 0.9rem;
        color: #0f4c81;
        border-top: 2px solid #0f4c81;
        background: #eff6ff;
    }
    .fs-table .fs-net-row td {
        font-weight: 700;
        font-size: 0.95rem;
        color: #fff;
        background: #0f4c81;
        padding: 0.75rem;
    }
    .fs-num { font-variant-numeric: tabular-nums; text-align: right; }
    /* Negative amounts */
    .fs-negative { color: #dc2626; }
    /* Sticky table header */
    .fs-table-wrap { max-height: 520px; overflow-y: auto; }
    .fs-table thead th { position: sticky; top: 0; z-index: 2; }
    /* Zero state */
    .fs-zero-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3.5rem 1rem;
        color: #94a3b8;
        text-align: center;
    }
    .fs-zero-state .fs-zero-icon {
        width: 56px; height: 56px;
        background: #f1f5f9;
        border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.6rem;
        margin-bottom: 1rem;
        color: #cbd5e1;
    }
    .fs-zero-state p { font-size: 0.85rem; margin: 0.25rem 0 0; max-width: 260px; line-height: 1.5; }
    /* Skeleton shimmer */
    @keyframes shimmer { 0%{background-position:-600px 0} 100%{background-position:600px 0} }
    .skel {
        background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
        background-size: 600px 100%;
        animation: shimmer 1.4s infinite;
        border-radius: 4px;
        display: inline-block;
    }
    .skel-row td { padding: 0.65rem 0.75rem; border-bottom: 1px solid #f1f5f9; }
    /* Print */
    @media print {
        .fs-topbar, .fs-tabs, .fs-filter-bar, .fs-zero-state,
        #tbExportButtons, #isExportButtons, #bsExportButtons,
        .sidebar, .navbar, .btn { display: none !important; }
        .fs-card { border: none !important; border-radius: 0 !important; }
        .fs-table-wrap { max-height: none !important; overflow: visible !important; }
        .fs-tab-pane { display: block !important; }
        .fs-tab-body { padding: 0 !important; }
        .fs-section-divider { margin-top: 1.5rem; }
        body { font-size: 12px; }
        .fs-table td, .fs-table th { padding: 0.35rem 0.5rem; }
    }
    @media (max-width: 767px) {
        .fs-topbar { flex-wrap: wrap; gap: 0.5rem; padding: 0.9rem 1rem; }
        .fs-topbar a { width: 100%; text-align: center; }
        .fs-tab-btn { padding: 0.6rem 0.9rem; font-size: 0.8rem; }
        .fs-tab-btn i { display: none; }
        .fs-filter-bar { gap: 0.6rem; padding: 0.75rem 1rem; }
        .fs-filter-group { width: 100%; }
        .fs-filter-group .form-control { min-width: 100%; }
        .fs-tab-body { padding: 1rem; }
        .tb-col-code, .tb-col-category { display: none; }
    }
</style>
<div class="row justify-content-center">
    <div class="col-12">
        <div class="fs-card">

            <!-- Top bar -->
            <div class="fs-topbar">
                <div>
                    <div class="fw-bold" style="font-size:1.05rem;color:#1e293b;">{{ __('Financial Statements') }}</div>
                    <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;margin-top:1px;">{{ __('Accounting reports and financial analysis') }}</div>
                </div>
                <a href="{{ route('journal-entries.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-journal-text me-1"></i>{{ __('Journal Entries') }}
                </a>
            </div>

            <!-- Tabs -->
            <div class="fs-tabs" id="fsTabs">
                <button class="fs-tab-btn active" data-target="trialBalanceTab">
                    <i class="bi bi-calculator me-1"></i>{{ __('Trial Balance') }}
                </button>
                <button class="fs-tab-btn" data-target="incomeStatementTab">
                    <i class="bi bi-graph-up me-1"></i>{{ __('Income Statement') }}
                </button>
                <button class="fs-tab-btn" data-target="balanceSheetTab">
                    <i class="bi bi-table me-1"></i>{{ __('Balance Sheet') }}
                </button>
            </div>

            <!-- Trial Balance -->
            <div id="trialBalanceTab" class="fs-tab-pane">
                <div class="fs-filter-bar">
                    <div class="fs-filter-group">
                        <span class="fs-filter-label">{{ __('Start Date') }}</span>
                        <input type="date" id="tbStartDate" class="form-control">
                    </div>
                    <div class="fs-filter-group">
                        <span class="fs-filter-label">{{ __('End Date') }}</span>
                        <input type="date" id="tbEndDate" class="form-control">
                    </div>
                    <div class="d-flex gap-2 align-items-end" style="padding-bottom:1px;">
                        <button onclick="generateTrialBalance()" class="btn btn-primary btn-sm">
                            <i class="bi bi-arrow-clockwise me-1"></i>{{ __('Generate') }}
                        </button>
                        <div id="tbExportButtons" style="display:none;" class="d-flex gap-1">
                            <button onclick="downloadTrialBalance('pdf')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</button>
                            <button onclick="downloadTrialBalance('csv')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</button>
                        </div>
                    </div>
                </div>
                <div class="fs-tab-body">
                    <div id="tbZero" class="fs-zero-state">
                        <div class="fs-zero-icon"><i class="bi bi-calculator"></i></div>
                        <strong style="color:#64748b;font-size:0.9rem;">{{ __('Trial Balance') }}</strong>
                        <p>{{ __('Select a start and end date, then click Generate to produce the report.') }}</p>
                    </div>
                    <div id="tbLoading" style="display:none;">
                        <div class="fs-table-wrap">
                            <table class="fs-table">
                                <thead><tr>
                                    <th class="tb-col-code">{{ __('Code') }}</th>
                                    <th>{{ __('Account') }}</th>
                                    <th class="tb-col-category">{{ __('Category') }}</th>
                                    <th class="fs-num">{{ __('Debit') }}</th>
                                    <th class="fs-num">{{ __('Credit') }}</th>
                                    <th class="fs-num">{{ __('Balance') }}</th>
                                </tr></thead>
                                <tbody id="tbSkeleton"></tbody>
                            </table>
                        </div>
                    </div>
                    <div id="tbPreview" style="display:none;">
                        <div class="fs-section-divider">
                            <span class="fs-section-label">{{ __('Trial Balance') }}</span>
                            <span id="tbPeriod" style="font-size:0.78rem;color:#94a3b8;"></span>
                        </div>
                        <div class="fs-table-wrap">
                            <table class="fs-table">
                                <thead>
                                    <tr>
                                        <th class="tb-col-code">{{ __('Code') }}</th>
                                        <th>{{ __('Account') }}</th>
                                        <th class="tb-col-category">{{ __('Category') }}</th>
                                        <th class="fs-num">{{ __('Debit') }}</th>
                                        <th class="fs-num">{{ __('Credit') }}</th>
                                        <th class="fs-num">{{ __('Balance') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="tbTableBody"></tbody>
                                <tfoot id="tbTableFoot"></tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Income Statement -->
            <div id="incomeStatementTab" class="fs-tab-pane" style="display:none;">
                <div class="fs-filter-bar">
                    <div class="fs-filter-group">
                        <span class="fs-filter-label">{{ __('Start Date') }}</span>
                        <input type="date" id="isStartDate" class="form-control">
                    </div>
                    <div class="fs-filter-group">
                        <span class="fs-filter-label">{{ __('End Date') }}</span>
                        <input type="date" id="isEndDate" class="form-control">
                    </div>
                    <div class="d-flex gap-2 align-items-end" style="padding-bottom:1px;">
                        <button onclick="generateIncomeStatement()" class="btn btn-primary btn-sm">
                            <i class="bi bi-arrow-clockwise me-1"></i>{{ __('Generate') }}
                        </button>
                        <div id="isExportButtons" style="display:none;" class="d-flex gap-1">
                            <button onclick="downloadIncomeStatement('pdf')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</button>
                            <button onclick="downloadIncomeStatement('csv')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</button>
                        </div>
                    </div>
                </div>
                <div class="fs-tab-body">
                    <div id="isZero" class="fs-zero-state">
                        <div class="fs-zero-icon"><i class="bi bi-graph-up"></i></div>
                        <strong style="color:#64748b;font-size:0.9rem;">{{ __('Income Statement') }}</strong>
                        <p>{{ __('Select a date range and click Generate to view revenue, expenses, and net income.') }}</p>
                    </div>
                    <div id="isLoading" style="display:none;">
                        <div class="fs-table-wrap">
                            <table class="fs-table"><tbody id="isSkeleton"></tbody></table>
                        </div>
                    </div>
                    <div id="isPreview" style="display:none;">
                        <div class="fs-section-divider">
                            <span class="fs-section-label">{{ __('Income Statement') }}</span>
                            <span id="isPeriod" style="font-size:0.78rem;color:#94a3b8;"></span>
                        </div>
                        <div id="isContent"></div>
                    </div>
                </div>
            </div>

            <!-- Balance Sheet -->
            <div id="balanceSheetTab" class="fs-tab-pane" style="display:none;">
                <div class="fs-filter-bar">
                    <div class="fs-filter-group">
                        <span class="fs-filter-label">{{ __('As of Date') }}</span>
                        <input type="date" id="bsDate" class="form-control">
                    </div>
                    <div class="d-flex gap-2 align-items-end" style="padding-bottom:1px;">
                        <button onclick="generateBalanceSheet()" class="btn btn-primary btn-sm">
                            <i class="bi bi-arrow-clockwise me-1"></i>{{ __('Generate') }}
                        </button>
                        <div id="bsExportButtons" style="display:none;" class="d-flex gap-1">
                            <button onclick="downloadBalanceSheet('pdf')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</button>
                            <button onclick="downloadBalanceSheet('csv')" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</button>
                        </div>
                    </div>
                </div>
                <div class="fs-tab-body">
                    <div id="bsZero" class="fs-zero-state">
                        <div class="fs-zero-icon"><i class="bi bi-table"></i></div>
                        <strong style="color:#64748b;font-size:0.9rem;">{{ __('Balance Sheet') }}</strong>
                        <p>{{ __('Select an as-of date and click Generate to view assets, liabilities, and equity.') }}</p>
                    </div>
                    <div id="bsLoading" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="fs-table-wrap"><table class="fs-table"><tbody id="bsSkeleton1"></tbody></table></div></div>
                            <div class="col-md-6"><div class="fs-table-wrap"><table class="fs-table"><tbody id="bsSkeleton2"></tbody></table></div></div>
                        </div>
                    </div>
                    <div id="bsPreview" style="display:none;">
                        <div class="fs-section-divider">
                            <span class="fs-section-label">{{ __('Balance Sheet') }}</span>
                            <span id="bsDateLabel" style="font-size:0.78rem;color:#94a3b8;"></span>
                        </div>
                        <div id="bsContent"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
// ── Skeleton rows ───────────────────────────────────────────
function skelRows(n, cols) {
    const widths = ['40%','60%','30%','20%','20%','20%'];
    return Array.from({length: n}, () =>
        `<tr class="skel-row">${Array.from({length: cols}, (_,i) =>
            `<td><span class="skel" style="width:${widths[i]||'50%'};height:13px;"></span></td>`
        ).join('')}</tr>`
    ).join('');
}

// ── Zero-state helpers ────────────────────────────────────────
function showZero(prefix) {
    document.getElementById(prefix+'Zero').style.display = 'flex';
    document.getElementById(prefix+'Loading').style.display = 'none';
    document.getElementById(prefix+'Preview').style.display = 'none';
}
function showSkeleton(prefix, cols, rows) {
    document.getElementById(prefix+'Zero').style.display = 'none';
    document.getElementById(prefix+'Loading').style.display = 'block';
    document.getElementById(prefix+'Preview').style.display = 'none';
    const el = document.getElementById(prefix+'Skeleton');
    if (el) el.innerHTML = skelRows(rows, cols);
    if (prefix === 'bs') {
        ['bsSkeleton1','bsSkeleton2'].forEach(id => {
            const el2 = document.getElementById(id);
            if (el2) el2.innerHTML = skelRows(rows, 2);
        });
    }
}
function showPreview(prefix) {
    document.getElementById(prefix+'Zero').style.display = 'none';
    document.getElementById(prefix+'Loading').style.display = 'none';
    document.getElementById(prefix+'Preview').style.display = 'block';
}

// ── Number formatting (with negative parentheses) ─────────────
function formatNumber(num) {
    const n = parseFloat(num);
    const abs = Math.abs(n).toLocaleString('{{ app()->getLocale() }}', {minimumFractionDigits:2, maximumFractionDigits:2});
    return n < 0 ? `<span class="fs-negative">(${abs})</span>` : abs;
}

// ── Keyboard shortcuts ────────────────────────────────────────
document.addEventListener('keydown', function(e) {
    if (e.target.tagName === 'INPUT') return;
    const activeTab = document.querySelector('.fs-tab-btn.active')?.dataset.target;
    if (e.key === 'g' || e.key === 'G') {
        if (activeTab === 'trialBalanceTab') generateTrialBalance();
        else if (activeTab === 'incomeStatementTab') generateIncomeStatement();
        else if (activeTab === 'balanceSheetTab') generateBalanceSheet();
    }
    if ((e.key === 'p' || e.key === 'P') && !e.ctrlKey && !e.metaKey) { window.print(); }
});

// ── Tab switching
document.querySelectorAll('.fs-tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.fs-tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.fs-tab-pane').forEach(p => p.style.display = 'none');
        this.classList.add('active');
        document.getElementById(this.dataset.target).style.display = 'block';
    });
});

// Set default dates
document.addEventListener('turbo:load', function() {
    const today = new Date().toISOString().split('T')[0];
    const firstDayOfMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0];

    document.getElementById('tbEndDate').value = today;
    document.getElementById('tbStartDate').value = firstDayOfMonth;
    document.getElementById('isEndDate').value = today;
    document.getElementById('isStartDate').value = firstDayOfMonth;
    document.getElementById('bsDate').value = today;
});

async function generateTrialBalance() {
    const start = document.getElementById('tbStartDate').value;
    const end = document.getElementById('tbEndDate').value;
    if (!start || !end) { alert('{{ __('Please select both dates') }}'); return; }
    showSkeleton('tb', 6, 8);
    try {
        const response = await fetch(`{{ route('trial-balance.preview') }}?start_date=${start}&end_date=${end}`, { cache: 'no-store' });
        const data = await response.json();
        if (data.success) { renderTrialBalance(data.data); }
        else { showZero('tb'); alert(data.message || '{{ __('Failed to generate report') }}'); }
    } catch (error) { showZero('tb'); alert('{{ __('An error occurred') }}'); }
}

function renderTrialBalance(data) {
    document.getElementById('tbPeriod').textContent = `${data.period.start_date} - ${data.period.end_date}`;

    const tbody = document.getElementById('tbTableBody');
    tbody.innerHTML = data.accounts.map(account => `
        <tr>
            <td class="fw-medium tb-col-code">${account.code}</td>
            <td>${account.account_name}</td>
            <td class="text-capitalize tb-col-category">${account.category}</td>
            <td class="text-end">${account.debit > 0 ? formatNumber(account.debit) : ''}</td>
            <td class="text-end">${account.credit > 0 ? formatNumber(account.credit) : ''}</td>
            <td class="text-end fw-medium ${account.balance >= 0 ? 'text-success' : 'text-danger'}">${formatNumber(account.balance)}</td>
        </tr>
    `).join('');

    const tfoot = document.getElementById('tbTableFoot');
    const statusBadge = data.summary.balanced
        ? '<span class="badge bg-success">{{ __('BALANCED') }}</span>'
        : '<span class="badge bg-danger">{{ __('UNBALANCED') }}</span>';

    tfoot.innerHTML = `
        <tr>
            <td class="tb-col-code"></td>
            <td class="text-end">{{ __('TOTAL') }}</td>
            <td class="tb-col-category"></td>
            <td class="text-end">${formatNumber(data.summary.total_debit)}</td>
            <td class="text-end">${formatNumber(data.summary.total_credit)}</td>
            <td class="text-end">${statusBadge}</td>
        </tr>
    `;

    showPreview('tb');
    document.getElementById('tbExportButtons').style.display = 'flex';
}

async function generateIncomeStatement() {
    const start = document.getElementById('isStartDate').value;
    const end = document.getElementById('isEndDate').value;
    if (!start || !end) { alert('{{ __('Please select both dates') }}'); return; }
    showSkeleton('is', 2, 10);
    try {
        const response = await fetch(`{{ route('income-statement.preview') }}?start_date=${start}&end_date=${end}&_t=${Date.now()}`, { cache: 'no-store' });
        const data = await response.json();
        if (data.success) { renderIncomeStatement(data.data); }
        else { showZero('is'); alert(data.message || '{{ __('Failed to generate report') }}'); }
    } catch (error) { showZero('is'); alert('{{ __('An error occurred') }}'); }
}

function renderIncomeStatement(data) {
    document.getElementById('isPeriod').textContent = `${data.period.start_date} — ${data.period.end_date}`;

    const container = document.getElementById('isContent');

    const lineItem = (code, name, amount) => `
        <tr>
            <td style="padding-left:1.5rem;font-size:0.85rem;color:#374151;">${code} — ${name}</td>
            <td class="fs-num" style="font-size:0.85rem;">${formatNumber(amount)}</td>
        </tr>
    `;

    const sectionRow = (label) => `<tr class="fs-section-row"><td colspan="2">${label}</td></tr>`;
    const subtotalRow = (label, amount) => `
        <tr class="fs-subtotal-row">
            <td>${label}</td>
            <td class="fs-num">${formatNumber(amount)}</td>
        </tr>
    `;
    const totalRow = (label, amount) => `
        <tr class="fs-total-row">
            <td>${label}</td>
            <td class="fs-num">${formatNumber(amount)}</td>
        </tr>
    `;

    let html = `<div class="table-responsive"><table class="fs-table"><tbody>`;

    html += sectionRow('{{ __('Revenue') }}');
    data.revenue.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
    html += subtotalRow('{{ __('Total Revenue') }}', data.revenue.total);

    if (data.cost_of_goods_sold.items.length > 0) {
        html += sectionRow('{{ __('Cost of Goods Sold') }}');
        data.cost_of_goods_sold.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
        html += subtotalRow('{{ __('Total Cost of Goods Sold') }}', data.cost_of_goods_sold.total);
    }

    html += totalRow('{{ __('Gross Profit') }}', data.gross_profit);

    if (data.operating_expenses.items.length > 0) {
        html += sectionRow('{{ __('Operating Expenses') }}');
        data.operating_expenses.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
        html += subtotalRow('{{ __('Total Operating Expenses') }}', data.operating_expenses.total);
    }

    html += totalRow('{{ __('Operating Income') }}', data.operating_income);

    if (data.non_operating_income.total > 0 || data.non_operating_income.items.length > 0) {
        html += sectionRow('{{ __('Non-Operating Income') }}');
        data.non_operating_income.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
        html += subtotalRow('{{ __('Total Non-Operating Income') }}', data.non_operating_income.total);
    }

    if (data.other_expenses.total > 0 || data.other_expenses.items.length > 0) {
        html += sectionRow('{{ __('Other Expenses') }}');
        data.other_expenses.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
        html += subtotalRow('{{ __('Total Other Expenses') }}', data.other_expenses.total);
    }

    html += totalRow('{{ __('Income Before Tax') }}', data.income_before_tax);

    html += `<tr class="fs-net-row"><td>{{ __('NET INCOME') }}</td><td class="fs-num">${formatNumber(data.net_income)}</td></tr>`;

    html += `</tbody></table></div>`;

    container.innerHTML = html;
    showPreview('is');
    document.getElementById('isExportButtons').style.display = 'flex';
}

async function generateBalanceSheet() {
    const date = document.getElementById('bsDate').value;
    if (!date) { alert('{{ __('Please select a date') }}'); return; }
    showSkeleton('bs', 2, 8);
    try {
        const response = await fetch(`{{ route('balance-sheet.preview') }}?as_of_date=${date}&_t=${Date.now()}`, { cache: 'no-store' });
        const data = await response.json();
        if (data.success) { renderBalanceSheet(data.data); }
        else { showZero('bs'); alert(data.message || '{{ __('Failed to generate report') }}'); }
    } catch (error) { showZero('bs'); alert('{{ __('An error occurred') }}'); }
}

function renderBalanceSheet(data) {
    document.getElementById('bsDateLabel').textContent = '{{ __('As of') }}: ' + data.as_of_date;

    const container = document.getElementById('bsContent');

    const lineItem = (code, name, amount) => `
        <tr>
            <td style="padding-left:1.5rem;font-size:0.85rem;color:#374151;">${code} — ${name}</td>
            <td class="fs-num" style="font-size:0.85rem;">${formatNumber(amount)}</td>
        </tr>
    `;
    const sectionRow = (label) => `<tr class="fs-section-row"><td colspan="2">${label}</td></tr>`;
    const subtotalRow = (label, amount) => `<tr class="fs-subtotal-row"><td>${label}</td><td class="fs-num">${formatNumber(amount)}</td></tr>`;
    const totalRow = (label, amount) => `<tr class="fs-total-row"><td>${label}</td><td class="fs-num">${formatNumber(amount)}</td></tr>`;

    let html = `<div class="row">`;

    // Assets column
    html += `<div class="col-md-6"><div class="table-responsive"><table class="fs-table"><tbody>`;
    html += sectionRow('{{ __('Assets') }}');
    html += sectionRow('{{ __('Current Assets') }}');
    data.assets.current.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
    html += subtotalRow('{{ __('Total Current Assets') }}', data.assets.current.total);
    if (data.assets.fixed.items.length > 0) {
        html += sectionRow('{{ __('Fixed Assets') }}');
        data.assets.fixed.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
        html += subtotalRow('{{ __('Total Fixed Assets') }}', data.assets.fixed.total);
    }
    if (data.assets.contra.items.length > 0) {
        html += sectionRow('{{ __('Less: Accumulated Depreciation') }}');
        data.assets.contra.items.forEach(item => {
            html += `<tr><td style="padding-left:1.5rem;font-size:0.85rem;">${item.code} — ${item.name}</td><td class="fs-num" style="color:#dc2626;font-size:0.85rem;">(${formatNumber(Math.abs(item.balance))})</td></tr>`;
        });
        html += `<tr class="fs-subtotal-row"><td>{{ __('Total Accumulated Depreciation') }}</td><td class="fs-num" style="color:#dc2626;">(${formatNumber(Math.abs(data.assets.contra.total))})</td></tr>`;
    }
    html += totalRow('{{ __('TOTAL ASSETS') }}', data.assets.total);
    html += `</tbody></table></div></div>`;

    // Liabilities + Equity column
    html += `<div class="col-md-6"><div class="table-responsive"><table class="fs-table"><tbody>`;
    html += sectionRow('{{ __('Liabilities') }}');
    html += sectionRow('{{ __('Current Liabilities') }}');
    data.liabilities.current.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
    html += subtotalRow('{{ __('Total Current Liabilities') }}', data.liabilities.current.total);
    if (data.liabilities.long_term.items.length > 0) {
        html += sectionRow('{{ __('Long-term Liabilities') }}');
        data.liabilities.long_term.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
        html += subtotalRow('{{ __('Total Long-term Liabilities') }}', data.liabilities.long_term.total);
    }
    html += totalRow('{{ __('TOTAL LIABILITIES') }}', data.liabilities.total);
    html += sectionRow('{{ __('Equity') }}');
    data.equity.items.forEach(item => { html += lineItem(item.code, item.name, item.balance); });
    html += totalRow('{{ __('TOTAL EQUITY') }}', data.equity.total);
    html += `</tbody></table></div></div>`;

    html += `</div>`;

    // Net total row
    const statusBadge = data.balanced
        ? '<span class="badge" style="background:#16a34a;">{{ __('BALANCED') }}</span>'
        : '<span class="badge bg-danger">{{ __('UNBALANCED') }}</span>';
    html += `
        <div class="table-responsive mt-2">
            <table class="fs-table">
                <tbody>
                    <tr class="fs-net-row">
                        <td style="width:50%;">{{ __('TOTAL LIABILITIES & EQUITY') }}</td>
                        <td class="fs-num">${formatNumber(data.total_liabilities_and_equity)}</td>
                    </tr>
                    <tr><td colspan="2" class="text-center py-2">${statusBadge}</td></tr>
                </tbody>
            </table>
        </div>
    `;

    container.innerHTML = html;
    showPreview('bs');
    document.getElementById('bsExportButtons').style.display = 'flex';
}

function downloadTrialBalance(format) {
    const start = document.getElementById('tbStartDate').value;
    const end = document.getElementById('tbEndDate').value;
    window.location.href = `{{ route('trial-balance.download') }}?start_date=${start}&end_date=${end}&format=${format}`;
}

function downloadIncomeStatement(format) {
    const start = document.getElementById('isStartDate').value;
    const end = document.getElementById('isEndDate').value;
    window.location.href = `{{ route('income-statement.download') }}?start_date=${start}&end_date=${end}&format=${format}`;
}

function downloadBalanceSheet(format) {
    const date = document.getElementById('bsDate').value;
    window.location.href = `{{ route('balance-sheet.download') }}?as_of_date=${date}&format=${format}`;
}

// Close modals on outside click
window.onclick = function(event) {
    if (event.target.classList.contains('fixed')) {
        event.target.style.display = 'none';
    }
}
</script>
@endsection
