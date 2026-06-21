@if ($paginator->hasPages())
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
        {{-- Items per page selector --}}
        <div class="d-flex align-items-center gap-2">
            <label for="perPage" class="form-label mb-0 text-muted small">{{ __('pagination.show') }}</label>
            <select id="perPage" name="per_page" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                @foreach([10, 20, 50, 100] as $option)
                    <option value="{{ $option }}" @selected($perPage == $option)>{{ $option }}</option>
                @endforeach
            </select>
            <span class="text-muted small">{{ __('pagination.entries') }}</span>
        </div>

        {{-- Showing X to Y of Z results --}}
        <div class="text-muted small">
            {!! __('pagination.showing', [
                'first' => $paginator->firstItem() ?? 0,
                'last' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total()
            ]) !!}
        </div>

        {{-- Pagination links --}}
        @php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
        @endphp
        <nav aria-label="{{ __('pagination.pagination') }}">
            <ul class="pagination pagination-sm mb-0">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled"><span class="page-link">&lsaquo;</span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}">&lsaquo;</a></li>
                @endif

                {{-- First page --}}
                @if ($current == 1)
                    <li class="page-item active"><span class="page-link">1</span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ $paginator->url(1) }}">1</a></li>
                @endif

                {{-- Second page --}}
                @if ($last >= 2)
                    @if ($current == 2)
                        <li class="page-item active"><span class="page-link">2</span></li>
                    @else
                        <li class="page-item"><a class="page-link" href="{{ $paginator->url(2) }}">2</a></li>
                    @endif
                @endif

                {{-- Ellipsis if needed --}}
                @if ($last > 3)
                    <li class="page-item disabled"><span class="page-link" style="letter-spacing:2px;">....</span></li>
                @elseif ($last == 3)
                    @if ($current == 3)
                        <li class="page-item active"><span class="page-link">3</span></li>
                    @else
                        <li class="page-item"><a class="page-link" href="{{ $paginator->url(3) }}">3</a></li>
                    @endif
                @endif

                {{-- Last page (if not already shown) --}}
                @if ($last > 3)
                    @if ($current == $last)
                        <li class="page-item active"><span class="page-link">{{ $last }}</span></li>
                    @else
                        <li class="page-item"><a class="page-link" href="{{ $paginator->url($last) }}">{{ $last }}</a></li>
                    @endif
                @endif

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}">&rsaquo;</a></li>
                @else
                    <li class="page-item disabled"><span class="page-link">&rsaquo;</span></li>
                @endif
            </ul>
        </nav>
    </div>
@else
    {{-- Single page - still show per page selector --}}
    <div class="d-flex justify-content-start align-items-center gap-2 mt-3">
        <label for="perPage" class="form-label mb-0 text-muted small">{{ __('pagination.show') }}</label>
        <select id="perPage" name="per_page" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
            @foreach([10, 20, 50, 100] as $option)
                <option value="{{ $option }}" @selected($perPage == $option)>{{ $option }}</option>
            @endforeach
        </select>
        <span class="text-muted small">{{ __('pagination.entries') }}</span>
    </div>
@endif
