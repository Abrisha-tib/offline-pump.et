@extends('layouts.app')

@section('title', __('Journal Entries'))

@section('content')
<style>
    .je-index-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .je-index-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
        border-radius: 10px 10px 0 0;
    }
    .je-index-filters {
        display: flex;
        align-items: flex-end;
        gap: 1rem;
        padding: 0.9rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        flex-wrap: wrap;
    }
    .je-filter-group { display: flex; flex-direction: column; gap: 0.25rem; }
    .je-filter-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
    }
    .je-filter-group .form-control,
    .je-filter-group .form-select {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.85rem;
        padding: 0.35rem 0.65rem;
        background: #fff;
        min-width: 140px;
    }
    .je-filter-group .form-control:focus,
    .je-filter-group .form-select:focus {
        border-color: #0f4c81;
        box-shadow: 0 0 0 3px rgba(15,76,129,0.08);
    }
    .je-table { width: 100%; border-collapse: collapse; }
    .je-table th {
        padding: 0.6rem 1rem;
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
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #374151;
        vertical-align: middle;
    }
    .je-table tr:last-child td { border-bottom: none; }
    .je-table tr:hover td { background: #fafbff; }
    .je-table .num-col { font-variant-numeric: tabular-nums; text-align: right; }
    .badge-balanced {
        background: #dcfce7;
        color: #166534;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .badge-unbalanced {
        background: #fee2e2;
        color: #991b1b;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .je-action-btn {
        background: none;
        border: none;
        padding: 0.3rem 0.4rem;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1rem;
        transition: background 0.12s, color 0.12s;
        color: #94a3b8;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    .je-action-btn:hover { background: #f1f5f9; }
    .je-action-btn.view:hover  { color: #0f4c81; }
    .je-action-btn.edit:hover  { color: #d97706; }
    .je-action-btn.del:hover   { color: #dc2626; }
    .je-index-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1.5rem;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
        border-radius: 0 0 10px 10px;
    }
    .date-short { display: none; }
    @media (max-width: 767px) {
        .date-full { display: none; }
        .date-short { display: inline; }
        .je-index-topbar { flex-wrap: wrap; gap: 0.75rem; padding: 0.9rem 1rem; }
        .je-index-topbar .d-flex { width: 100%; }
        .je-index-filters { gap: 0.6rem; padding: 0.75rem 1rem; }
        .je-filter-group .form-control,
        .je-filter-group .form-select { min-width: 100%; }
        .je-filter-group { width: 100%; }
        .je-index-filters .d-flex { width: 100%; }
        .je-table th:nth-child(3),
        .je-table td:nth-child(3),
        .je-table th:nth-child(4),
        .je-table td:nth-child(4) { display: none; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-12 col-xl-11">
        <div class="je-index-card">

            <!-- Top bar -->
            <div class="je-index-topbar">
                <div>
                    <div class="fw-bold" style="font-size:1.05rem;color:#1e293b;">{{ __('Journal Entries') }}</div>
                    <div class="d-none d-md-block" style="font-size:0.8rem;color:#94a3b8;margin-top:1px;">{{ __('Record and manage financial journal entries') }}</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('financial-statements.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-file-bar-graph me-1"></i>{{ __('Financial Statements') }}
                    </a>
                    @can('create_journal_entries')
                    <a href="{{ route('journal-entries.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>{{ __('New Entry') }}
                    </a>
                    @endcan
                </div>
            </div>

            <!-- Filters -->
            <div class="je-index-filters">
                <div class="je-filter-group">
                    <span class="je-filter-label">{{ __('Start Date') }}</span>
                    <input type="date" id="filterStart" class="form-control">
                </div>
                <div class="je-filter-group">
                    <span class="je-filter-label">{{ __('End Date') }}</span>
                    <input type="date" id="filterEnd" class="form-control">
                </div>
                <div class="je-filter-group">
                    <span class="je-filter-label">{{ __('Status') }}</span>
                    <select id="filterStatus" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        <option value="Balanced">{{ __('Balanced') }}</option>
                        <option value="Out of Balance">{{ __('Out of Balance') }}</option>
                    </select>
                </div>
                <div class="d-flex gap-2" style="padding-bottom:1px;">
                    <button onclick="loadJournalEntries()" class="btn btn-primary btn-sm">
                        <i class="bi bi-search me-1"></i>{{ __('Apply') }}
                    </button>
                    <button onclick="resetFilters()" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('Reset') }}
                    </button>
                    @can('export_journal_entries')
                    <button onclick="exportJournals()" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-download me-1"></i>{{ __('Export') }}
                    </button>
                    @endcan
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="je-table">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Reference') }}</th>
                            <th class="text-end">{{ __('Debit') }}</th>
                            <th class="text-end">{{ __('Credit') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="journalEntriesTable">
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">{{ __('Loading...') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

<script>
const journalRoutes = {
    show: @json(route('journal-entries.index')) + '/',
    edit: @json(route('journal-entries.index')) + '/',
    destroy: @json(route('journal-entries.index')) + '/',
};
const journalPerms = {
    edit: @json(auth()->user()->can('edit_journal_entries')),
    delete: @json(auth()->user()->can('delete_journal_entries')),
};
</script>

            <!-- Footer / Pagination -->
            <div class="je-index-footer">
                <div id="paginationInfo" class="small text-muted"></div>
                <div id="paginationBtns" class="d-flex gap-1"></div>
            </div>

        </div>
    </div>
<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:40px;height:40px;background:#fee2e2;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-trash text-danger fs-5"></i>
                    </div>
                    <h5 class="modal-title mb-0">{{ __('Delete Journal Entry') }}</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <p class="text-muted mb-0">{{ __('Are you sure you want to delete this journal entry? This action cannot be undone.') }}</p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                    <i class="bi bi-trash me-1"></i>{{ __('Delete Entry') }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('turbo:load', function() {
    const today = new Date();
    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
    const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().split('T')[0];
    document.getElementById('filterStart').value = firstDay;
    document.getElementById('filterEnd').value = lastDay;
    loadJournalEntries();
});

// Handle bfcache restore — always fetch fresh
window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        loadJournalEntries();
    }
});

async function loadJournalEntries(page = 1) {
    const start = document.getElementById('filterStart').value;
    const end = document.getElementById('filterEnd').value;
    const status = document.getElementById('filterStatus').value;

    const params = new URLSearchParams({ page });
    if (start) params.append('start_date', start);
    if (end) params.append('end_date', end);
    if (status) params.append('status', status);

    const url = `{{ route('journal-entries.list') }}?${params}`;

    try {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
        const data = await response.json();

        if (data.success) {
            renderJournalEntries(data.data);
            renderPagination(data.pagination);
        }
    } catch (error) {
        console.error('Failed to load journal entries:', error);
        document.getElementById('journalEntriesTable').innerHTML = `
            <tr>
                <td colspan="6" class="px-6 py-4 text-center text-red-500">
                    {{ __('Failed to load journal entries') }}
                </td>
            </tr>
        `;
    }
}

function renderJournalEntries(entries) {
    const tbody = document.getElementById('journalEntriesTable');

    if (entries.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-4 text-muted">
                    {{ __('No journal entries found') }}
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = entries.map(entry => {
        const statusBadge = entry.status === 'Balanced'
            ? '<span class="badge-balanced">{{ __('Balanced') }}</span>'
            : '<span class="badge-unbalanced">{{ __('Unbalanced') }}</span>';

        return `
            <tr>
                <td><span class="date-full">${formatDate(entry.date)}</span><span class="date-short">${formatDateShort(entry.date)}</span></td>
                <td style="color:#1e293b;font-weight:500;">${entry.reference || '<span class="text-muted">—</span>'}</td>
                <td class="num-col">${formatCurrency(entry.debit_total)}</td>
                <td class="num-col">${formatCurrency(entry.credit_total)}</td>
                <td class="text-center">${statusBadge}</td>
                <td class="text-center" style="white-space:nowrap;">
                    <button onclick="viewEntry(${entry.id})" class="je-action-btn view" title="{{ __('View') }}">
                        <i class="bi bi-eye"></i>
                    </button>
                    ${journalPerms.edit ? `
                        <button onclick="editEntry(${entry.id})" class="je-action-btn edit" title="{{ __('Edit') }}">
                            <i class="bi bi-pencil"></i>
                        </button>
                    ` : ''}
                    ${journalPerms.delete ? `
                        <button onclick="deleteEntry(${entry.id})" class="je-action-btn del" title="{{ __('Delete') }}">
                            <i class="bi bi-trash"></i>
                        </button>
                    ` : ''}
                </td>
            </tr>
        `;
    }).join('');
}

function renderPagination(pagination) {
    const info = document.getElementById('paginationInfo');
    const btns = document.getElementById('paginationBtns');

    if (!pagination || pagination.total === 0) {
        info.textContent = '';
        btns.innerHTML = '';
        return;
    }

    const from = pagination.from ?? 0;
    const to = pagination.to ?? 0;
    info.textContent = `{{ __('Showing') }} ${from}–${to} {{ __('of') }} ${pagination.total} {{ __('entries') }}`;

    const current = pagination.current_page;
    const last = pagination.last_page;
    let html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">';

    // Previous
    if (current > 1) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadJournalEntries(${current - 1}); return false;" aria-label="{{ __('pagination.previous') }}">&lsaquo;</a></li>`;
    } else {
        html += `<li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">&lsaquo;</span></li>`;
    }

    // Page numbers with ellipsis
    const delta = 2;
    const range = [];
    for (let i = 1; i <= last; i++) {
        if (i === 1 || i === last || (i >= current - delta && i <= current + delta)) {
            range.push(i);
        }
    }
    let prev = 0;
    for (const page of range) {
        if (prev && page - prev > 1) {
            html += `<li class="page-item disabled" aria-disabled="true"><span class="page-link">…</span></li>`;
        }
        if (page === current) {
            html += `<li class="page-item active" aria-current="page"><span class="page-link">${page}</span></li>`;
        } else {
            html += `<li class="page-item"><a class="page-link" href="#" onclick="loadJournalEntries(${page}); return false;">${page}</a></li>`;
        }
        prev = page;
    }

    // Next
    if (current < last) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadJournalEntries(${current + 1}); return false;" aria-label="{{ __('pagination.next') }}">&rsaquo;</a></li>`;
    } else {
        html += `<li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">&rsaquo;</span></li>`;
    }

    html += '</ul></nav>';
    btns.innerHTML = html;
}

function viewEntry(id) {
    window.location.href = `${journalRoutes.show}${id}`;
}

function editEntry(id) {
    window.location.href = `${journalRoutes.edit}${id}/edit`;
}

function deleteEntry(id) {
    const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    const confirmBtn = document.getElementById('confirmDeleteBtn');

    const handler = async () => {
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>{{ __('Deleting...') }}';

        try {
            const response = await fetch(`${journalRoutes.destroy}${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });

            const data = await response.json();
            modal.hide();

            if (data.success) {
                loadJournalEntries();
            } else {
                alert(data.message || '{{ __('Failed to delete entry') }}');
            }
        } catch (error) {
            modal.hide();
            alert('{{ __('An error occurred') }}');
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="bi bi-trash me-1"></i>{{ __('Delete Entry') }}';
            confirmBtn.removeEventListener('click', handler);
        }
    };

    confirmBtn.removeEventListener('click', confirmBtn._deleteHandler || (() => {}));
    confirmBtn._deleteHandler = handler;
    confirmBtn.addEventListener('click', handler);

    modal.show();
}

function exportJournals() {
    const start = document.getElementById('filterStart').value;
    const end = document.getElementById('filterEnd').value;

    let url = '{{ route('journal-entries.export', 'csv') }}';
    const params = [];
    if (start) params.push(`start_date=${start}`);
    if (end) params.push(`end_date=${end}`);
    if (params.length) url += '?' + params.join('&');

    window.location.href = url;
}

function resetFilters() {
    document.getElementById('filterStart').value = '';
    document.getElementById('filterEnd').value = '';
    document.getElementById('filterStatus').value = '';
    loadJournalEntries();
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('{{ app()->getLocale() }}', { year: 'numeric', month: 'short', day: 'numeric' });
}

function formatDateShort(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: '2-digit' });
}

function formatCurrency(amount) {
    return parseFloat(amount).toLocaleString('{{ app()->getLocale() }}', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.account-select')) {
        document.querySelectorAll('.account-dropdown-options').forEach(d => d.style.display = 'none');
    }
});
</script>
@endsection
