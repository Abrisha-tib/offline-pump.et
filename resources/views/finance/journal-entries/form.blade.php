@extends('layouts.app')

@section('title', $entry ? __('Edit Journal Entry') : __('New Journal Entry'))
@section('page-title', $entry ? __('Edit Journal Entry') : __('New Journal Entry'))

@section('breadcrumb')
<div class="breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <span class="separator">/</span>
    <a href="{{ route('journal-entries.index') }}">{{ __('Journal Entries') }}</a>
    <span class="separator">/</span>
    <span class="active">{{ $entry ? __('Edit') : __('New Entry') }}</span>
</div>
@endsection

@section('content')
<style>
    .je-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 0;
    }
    .je-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .je-meta {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
    }
    .je-meta-label {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        margin-bottom: 0.35rem;
    }
    .je-meta .form-control {
        border: 1px solid #e2e8f0;
        background: #fff;
        font-size: 0.9rem;
    }
    .je-meta .form-control:focus { border-color: #0f4c81; box-shadow: 0 0 0 3px rgba(15,76,129,0.08); }
    .je-lines-section { padding: 0; }
    .je-lines-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
    }
    .je-lines-header-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    .je-table { width: 100%; border-collapse: collapse; }
    .je-table th {
        padding: 0.6rem 0.75rem;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .je-table td {
        padding: 0;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .je-table tr:last-child td { border-bottom: none; }
    .je-table tr:hover td { background: #fafbff; }
    .je-table td input {
        border: none;
        border-bottom: 1px solid #e2e8f0;
        border-radius: 0;
        background: transparent;
        padding: 0.6rem 0.75rem;
        font-size: 0.875rem;
        width: 100%;
        outline: none;
    }
    .je-table td input:focus {
        background: #eff6ff;
        border-bottom-color: #0f4c81;
        box-shadow: none;
        border-radius: 4px 4px 0 0;
    }
    .je-table td.num-cell input { text-align: right; font-variant-numeric: tabular-nums; }
    .je-table td.num-cell input::placeholder { color: #d1d5db; }
    .line-no {
        color: #cbd5e1;
        font-size: 0.75rem;
        font-variant-numeric: tabular-nums;
        padding: 0 0.5rem 0 0.75rem;
        user-select: none;
        width: 32px;
        text-align: right;
    }
    .remove-btn {
        background: none;
        border: none;
        color: #cbd5e1;
        padding: 0 0.75rem;
        cursor: pointer;
        font-size: 0.9rem;
        transition: color 0.15s;
        display: flex;
        align-items: center;
    }
    .je-table tr:hover .remove-btn { color: #ef4444; }
    .remove-btn:hover { color: #dc2626 !important; }
    .je-totals-row td {
        padding: 0.75rem;
        font-weight: 600;
        font-size: 0.875rem;
        border-top: 2px solid #e2e8f0;
        background: #f8fafc;
    }
    .je-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 1.5rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    .btn-add-line {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border: none;
        background: none;
        color: #0f4c81;
        font-size: 0.875rem;
        font-weight: 500;
        padding: 0.4rem 0.75rem;
        border-radius: 6px;
        cursor: pointer;
        transition: background 0.15s;
    }
    .btn-add-line:hover { background: #eff6ff; }
    .balance-ok { color: #16a34a; font-weight: 600; font-size: 0.82rem; }
    .balance-err { color: #dc2626; font-weight: 600; font-size: 0.82rem; }
    @media (max-width: 767px) {
        .je-meta { padding: 1rem; }
        .je-lines-header { padding: 0.6rem 1rem; }
        .je-footer { padding: 0.75rem 1rem; flex-wrap: wrap; gap: 0.5rem; }
        /* Lines table → card-per-row */
        .je-table thead { display: none; }
        .je-table { display: block; }
        .je-table tbody { display: block; }
        .je-table tbody tr {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-areas:
                "account account"
                "desc    desc"
                "debit   credit"
                ".       remove";
            gap: 0.35rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin: 0.5rem 1rem;
            padding: 0.6rem 0.75rem;
            background: #fff;
        }
        .je-table tbody td { border: none; padding: 0.15rem 0; }
        .je-table tbody td:nth-child(1) { display: none; }          /* line-no */
        .je-table tbody td:nth-child(2) { grid-area: account; }     /* account */
        .je-table tbody td:nth-child(3) { grid-area: desc; }        /* description */
        .je-table tbody td:nth-child(4) { grid-area: debit; }       /* debit */
        .je-table tbody td:nth-child(5) { grid-area: credit; }      /* credit */
        .je-table tbody td:nth-child(6) { grid-area: remove; display: flex; justify-content: flex-end; align-items: center; }
        .je-table tbody td.num-cell input { text-align: left; }
        /* Totals row */
        .je-table tfoot { display: block; }
        .je-table tfoot tr {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.6rem 1rem;
            background: #f8fafc;
            border-top: 2px solid #e2e8f0;
        }
        .je-table tfoot td { border: none; padding: 0.25rem 0.5rem; }
        /* Add line button area */
        .btn-add-line { margin-left: 0.25rem; }
    }
    .account-select-wrapper { position: relative; width: 100%; }
    .account-dropdown {
        position: fixed;
        width: 420px;
        z-index: 9999;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.14);
        max-height: 300px;
        overflow-y: auto;
        display: none;
    }
    .account-dropdown .search-box {
        padding: 0.5rem;
        border-bottom: 1px solid #f1f5f9;
        position: sticky;
        top: 0;
        background: white;
        z-index: 1;
    }
    .account-dropdown .search-box input {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.82rem;
    }
    .account-dropdown .category-header {
        padding: 0.3rem 0.75rem;
        background: #f8fafc;
        font-size: 0.67rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #94a3b8;
    }
    .account-dropdown .account-option {
        padding: 0.45rem 0.75rem;
        cursor: pointer;
        font-size: 0.82rem;
        border-bottom: 1px solid #f8fafc;
        display: flex;
        gap: 0.5rem;
        align-items: baseline;
    }
    .account-dropdown .account-option:hover { background: #eff6ff; }
    .account-dropdown .account-option .code {
        font-weight: 700;
        color: #0f4c81;
        min-width: 38px;
        flex-shrink: 0;
        font-size: 0.78rem;
        font-variant-numeric: tabular-nums;
    }
    .account-dropdown .account-option .name { color: #374151; }
</style>

<div class="row justify-content-center">
    <div class="col-xl-9">

        @if(session('error'))
            <div class="alert alert-danger mb-3">{{ session('error') }}</div>
        @endif
        <div id="formError" class="alert alert-danger mb-3" style="display:none;"></div>

        <div class="je-card">

            <!-- Meta fields -->
            <div class="je-meta">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="je-meta-label">{{ __('Date') }} <span class="text-danger">*</span></div>
                        <input type="date" id="entryDate" class="form-control form-control-sm"
                               value="{{ $entry ? $entry->transaction_date : now()->toDateString() }}">
                    </div>
                    <div class="col-md-3">
                        <div class="je-meta-label">{{ __('Reference No.') }}</div>
                        <input type="text" id="entryReference" class="form-control form-control-sm"
                               placeholder="JE-2026-001"
                               value="{{ $entry->reference ?? '' }}">
                    </div>
                    <div class="col-md-6">
                        <div class="je-meta-label">{{ __('Memo / Notes') }}</div>
                        <input type="text" id="entryNotes" class="form-control form-control-sm"
                               placeholder="{{ __('Brief description of this entry...') }}"
                               value="{{ $entry->notes ?? '' }}">
                    </div>
                </div>
            </div>

            <!-- Lines section -->
            <div class="je-lines-section">
                <div class="je-lines-header">
                    <span class="je-lines-header-label">{{ __('Journal Lines') }}</span>
                    <span id="balanceIndicator"></span>
                </div>

                <div class="table-responsive">
                    <table class="je-table">
                        <thead>
                            <tr>
                                <th style="width:28px"></th>
                                <th style="width:40%">{{ __('Account') }}</th>
                                <th style="width:24%">{{ __('Description') }}</th>
                                <th class="text-end" style="width:14%">{{ __('Debit') }}</th>
                                <th class="text-end" style="width:14%">{{ __('Credit') }}</th>
                                <th style="width:32px"></th>
                            </tr>
                        </thead>
                        <tbody id="journalLines"></tbody>
                        <tfoot>
                            <tr class="je-totals-row">
                                <td></td>
                                <td colspan="2" class="text-end text-uppercase" style="font-size:0.72rem;letter-spacing:0.06em;color:#94a3b8;">{{ __('Total') }}</td>
                                <td class="text-end" style="font-variant-numeric:tabular-nums;"><span id="totalDebit">0.00</span></td>
                                <td class="text-end" style="font-variant-numeric:tabular-nums;"><span id="totalCredit">0.00</span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="padding: 0.6rem 1.5rem; border-top: 1px solid #f1f5f9;">
                    <button type="button" class="btn-add-line" onclick="addLine()">
                        <i class="bi bi-plus-lg"></i>{{ __('Add Line') }}
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <div class="je-footer">
                <a href="{{ route('journal-entries.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-lg me-1"></i>{{ __('Cancel') }}
                </a>
                <button type="button" class="btn btn-primary" id="submitBtn" onclick="submitEntry()">
                    <i class="bi bi-check2-circle me-2"></i>
                    {{ $entry ? __('Update Entry') : __('Save Journal Entry') }}
                </button>
            </div>

        </div>
    </div>
</div>

<script>
const chartOfAccounts = @json($chartOfAccounts);
const editingId = @json($entry->id ?? null);
const prefillLines = @json($entry->entries ?? null);

let lineCount = 0;

document.addEventListener('turbo:load', () => {
    if (prefillLines && prefillLines.length) {
        prefillLines.forEach(line => addLine(line));
    } else {
        addLine(); addLine(); addLine();
    }
    updateTotals();
});

function addLine(prefill = null) {
    const idx = lineCount++;
    const rowNum = document.getElementById('journalLines').children.length + 1;
    const displayVal = prefill ? `${prefill.account_code} - ${prefill.account_name}` : '';
    const debitVal   = prefill && prefill.debit  > 0 ? prefill.debit  : '';
    const creditVal  = prefill && prefill.credit > 0 ? prefill.credit : '';
    const descVal    = prefill ? (prefill.description || '') : '';

    const tr = document.createElement('tr');
    tr.dataset.idx = idx;
    tr.innerHTML = `
        <td class="line-no">${rowNum}</td>
        <td>
            <div class="account-select-wrapper">
                <input type="text" class="account-display"
                       placeholder="{{ __('Search account...') }}"
                       value="${escHtml(displayVal)}"
                       autocomplete="off"
                       oninput="filterInline(${idx}, this.value)"
                       onclick="openDropdown(${idx})"
                       onkeydown="handleAccountKey(event, ${idx})">
                <input type="hidden" class="account-code" value="${escHtml(prefill ? prefill.account_code : '')}">
                <input type="hidden" class="account-name" value="${escHtml(prefill ? prefill.account_name : '')}">
                <div class="account-dropdown" id="drop-${idx}">
                    <div class="search-box">
                        <input type="text" class="form-control form-control-sm" placeholder="{{ __('Search accounts...') }}"
                               oninput="filterDropdown(${idx}, this.value)" onclick="event.stopPropagation()">
                    </div>
                    ${buildDropdownOptions(idx)}
                </div>
            </div>
        </td>
        <td>
            <input type="text" class="desc-input"
                   placeholder="{{ __('Optional description') }}"
                   value="${escHtml(descVal)}">
        </td>
        <td class="num-cell">
            <input type="number" class="debit-input"
                   placeholder="" step="0.01" min="0"
                   value="${debitVal}"
                   oninput="onDebitInput(${idx})"
                   onfocus="this.select()">
        </td>
        <td class="num-cell">
            <input type="number" class="credit-input"
                   placeholder="" step="0.01" min="0"
                   value="${creditVal}"
                   oninput="onCreditInput(${idx})"
                   onfocus="this.select()">
        </td>
        <td>
            <button type="button" class="remove-btn" onclick="removeLine(${idx})" title="{{ __('Remove line') }}">
                <i class="bi bi-x-lg" style="font-size:0.8rem;"></i>
            </button>
        </td>
    `;
    document.getElementById('journalLines').appendChild(tr);
    updateTotals();
    renumberLines();
}

function buildDropdownOptions(idx) {
    let html = '';
    for (const [cat, accounts] of Object.entries(chartOfAccounts)) {
        html += `<div class="category-header">${escHtml(cat)}</div>`;
        for (const [code, name] of Object.entries(accounts)) {
            html += `<div class="account-option" data-code="${escHtml(code)}" data-name="${escHtml(name)}"
                          onclick="selectAccount(${idx}, '${escJs(code)}', '${escJs(name)}')">
                        <span class="code">${escHtml(code)}</span>${escHtml(name)}
                     </div>`;
        }
    }
    return html;
}

function openDropdown(idx) {
    closeAllDropdowns();
    const input = document.querySelector(`tr[data-idx="${idx}"] .account-display`);
    const drop  = document.getElementById(`drop-${idx}`);
    if (!input || !drop) return;
    const rect = input.getBoundingClientRect();
    const vw = window.innerWidth;
    const dropW = Math.min(420, vw - 16);
    drop.style.width = dropW + 'px';
    drop.style.top   = (rect.bottom + window.scrollY + 2) + 'px';
    const left = Math.min(rect.left, vw - dropW - 8);
    drop.style.left  = Math.max(8, left) + 'px';
    drop.style.display = 'block';
}

function closeAllDropdowns() {
    document.querySelectorAll('.account-dropdown').forEach(d => d.style.display = 'none');
}

function filterInline(idx, val) {
    openDropdown(idx);
    filterDropdown(idx, val);
}

function filterDropdown(idx, val) {
    const search = val.toLowerCase();
    const drop = document.getElementById(`drop-${idx}`);
    drop.querySelectorAll('.account-option').forEach(opt => {
        opt.style.display = opt.textContent.toLowerCase().includes(search) ? '' : 'none';
    });
    drop.querySelectorAll('.category-header').forEach(cat => {
        const next = cat.nextElementSibling;
        const anyVisible = [...cat.parentElement.querySelectorAll(`.account-option`)]
            .filter(o => o.previousElementSibling === cat || isSiblingUnderHeader(o, cat))
            .some(o => o.style.display !== 'none');
    });
}

function isSiblingUnderHeader(el, header) {
    let cur = header.nextElementSibling;
    while (cur && !cur.classList.contains('category-header')) {
        if (cur === el) return true;
        cur = cur.nextElementSibling;
    }
    return false;
}

function selectFirstVisible(idx) {
    const drop = document.getElementById(`drop-${idx}`);
    if (!drop) return;
    const opt = drop.querySelector('.account-option:not([style*="display: none"])');
    if (opt) opt.click();
}

function selectAccount(idx, code, name) {
    const tr = document.querySelector(`tr[data-idx="${idx}"]`);
    tr.querySelector('.account-display').value = `${code} - ${name}`;
    tr.querySelector('.account-code').value = code;
    tr.querySelector('.account-name').value = name;
    closeAllDropdowns();
}

function onDebitInput(idx) {
    const tr = document.querySelector(`tr[data-idx="${idx}"]`);
    if (parseFloat(tr.querySelector('.debit-input').value) > 0) {
        tr.querySelector('.credit-input').value = '';
    }
    updateTotals();
}

function onCreditInput(idx) {
    const tr = document.querySelector(`tr[data-idx="${idx}"]`);
    if (parseFloat(tr.querySelector('.credit-input').value) > 0) {
        tr.querySelector('.debit-input').value = '';
    }
    updateTotals();
}

function removeLine(idx) {
    const tr = document.querySelector(`tr[data-idx="${idx}"]`);
    if (tr) tr.remove();
    updateTotals();
    renumberLines();
}

function renumberLines() {
    document.querySelectorAll('#journalLines tr').forEach((tr, i) => {
        const no = tr.querySelector('.line-no');
        if (no) no.textContent = i + 1;
    });
}

function handleAccountKey(e, idx) {
    const drop = document.getElementById(`drop-${idx}`);
    if (e.key === 'Escape') { closeAllDropdowns(); return; }
    if (e.key === 'Tab' && drop.style.display !== 'none') {
        const first = drop.querySelector('.account-option:not([style*="none"])');
        if (first) {
            const code = first.dataset.code;
            const name = first.dataset.name;
            selectAccount(idx, code, name);
        }
        closeAllDropdowns();
    }
}

function updateTotals() {
    let totalDebit = 0, totalCredit = 0;
    document.querySelectorAll('#journalLines tr').forEach(tr => {
        totalDebit  += parseFloat(tr.querySelector('.debit-input').value)  || 0;
        totalCredit += parseFloat(tr.querySelector('.credit-input').value) || 0;
    });

    document.getElementById('totalDebit').textContent  = totalDebit.toFixed(2);
    document.getElementById('totalCredit').textContent = totalCredit.toFixed(2);

    const diff = Math.abs(totalDebit - totalCredit);
    const ind  = document.getElementById('balanceIndicator');
    if (totalDebit === 0 && totalCredit === 0) {
        ind.innerHTML = '';
    } else if (diff < 0.01) {
        ind.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>{{ __('Balanced') }} &mdash; ${totalDebit.toFixed(2)}`;
        ind.className = 'fw-semibold balance-ok';
    } else {
        ind.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i>{{ __('Out of balance by') }} ${diff.toFixed(2)}`;
        ind.className = 'fw-semibold balance-err';
    }
}

async function submitEntry() {
    const date      = document.getElementById('entryDate').value;
    const reference = document.getElementById('entryReference').value;
    const notes     = document.getElementById('entryNotes').value;
    const errorDiv  = document.getElementById('formError');
    const submitBtn = document.getElementById('submitBtn');

    errorDiv.style.display = 'none';

    if (!date) {
        showError('{{ __('Please select a date') }}');
        return;
    }

    const lines = [];
    document.querySelectorAll('#journalLines tr').forEach(tr => {
        const code   = tr.querySelector('.account-code').value;
        const name   = tr.querySelector('.account-name').value;
        const debit  = parseFloat(tr.querySelector('.debit-input').value)  || 0;
        const credit = parseFloat(tr.querySelector('.credit-input').value) || 0;
        const desc   = tr.querySelector('.desc-input').value;
        if (code && (debit > 0 || credit > 0)) {
            lines.push({ account_code: code, account_name: name, debit, credit, description: desc });
        }
    });

    if (lines.length < 2) {
        showError('{{ __('Please add at least 2 lines with accounts and amounts') }}');
        return;
    }

    const totalDebit  = lines.reduce((s, l) => s + l.debit,  0);
    const totalCredit = lines.reduce((s, l) => s + l.credit, 0);

    if (Math.abs(totalDebit - totalCredit) >= 0.01) {
        showError('{{ __('Debits must equal Credits before saving') }}');
        return;
    }

    const url    = editingId ? `{{ url('journal-entries') }}/${editingId}` : '{{ route('journal-entries.store') }}';
    const method = editingId ? 'PATCH' : 'POST';

    submitBtn.disabled = true;
    const origHtml = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>{{ __('Saving...') }}';

    try {
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            },
            body: JSON.stringify({ date, reference, lines, notes }),
        });

        const data = await response.json();

        if (data.success) {
            window.location.href = '{{ route('journal-entries.index') }}';
        } else {
            showError(data.message || '{{ __('Failed to save journal entry') }}');
        }
    } catch (e) {
        showError('{{ __('An error occurred. Please try again.') }}');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = origHtml;
    }
}

function showError(msg) {
    const div = document.getElementById('formError');
    div.textContent = msg;
    div.style.display = 'block';
    div.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function escHtml(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function escJs(str) {
    return String(str ?? '').replace(/\\/g,'\\\\').replace(/'/g,"\\'");
}

// Close dropdowns on outside click or scroll
document.addEventListener('click', e => {
    if (!e.target.closest('.account-select-wrapper') && !e.target.closest('.account-dropdown')) {
        closeAllDropdowns();
    }
});
window.addEventListener('scroll', closeAllDropdowns, true);
</script>
@endsection
