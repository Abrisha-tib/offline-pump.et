<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Biller;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Support\Tenant as TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Stancl\Tenancy\Exceptions\TenantDatabaseAlreadyExistsException;

class BillerController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $filter = $request->get('filter', 'active');
        $search = $request->get('search');
        $activeFilter = $request->get('active_filter');

        // Get per_page from request or default to 20
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

        $query = Biller::query()
            ->when($filter === 'active', fn($q) => $q->whereNull('deleted_at'))
            ->when($filter === 'trashed', fn($q) => $q->onlyTrashed())
            ->when($filter === 'all', fn($q) => $q->withTrashed())
            ->when($activeFilter !== null && $activeFilter !== '', fn($q) => $q->where('active', (bool)$activeFilter));

        // NOTE: name, biller_code, merchant_id are encrypted via Eloquent Crypt
        // mutators. Raw SQL LIKE/ORDER BY cannot operate on ciphertext, so when
        // search is present we filter in PHP; sorting is always done in PHP.
        if ($search) {
            $allBillers = $query->get();
            $needle = strtolower($search);
            $filtered = $allBillers->filter(function (Biller $b) use ($needle) {
                return str_contains(strtolower((string) $b->name), $needle)
                    || str_contains(strtolower((string) $b->biller_code), $needle)
                    || str_contains(strtolower((string) $b->merchant_id), $needle);
            })->sortBy(fn (Biller $b) => strtolower((string) $b->name));

            $page = (int) $request->get('page', 1);
            $billers = new \Illuminate\Pagination\LengthAwarePaginator(
                $filtered->forPage($page, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            // Without search we can paginate in SQL, but orderBy('name') won't
            // work on encrypted data. For small biller counts this is acceptable.
            $allBillers = $query->get()->sortBy(fn (Biller $b) => strtolower((string) $b->name));
            $page = (int) $request->get('page', 1);
            $billers = new \Illuminate\Pagination\LengthAwarePaginator(
                $allBillers->forPage($page, $perPage)->values(),
                $allBillers->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        return view('super.billers.index', compact('billers', 'filter', 'search', 'activeFilter', 'perPage'));
    }

    public function apiIndex(Request $request)
    {
        $billers = Biller::whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'biller_code', 'active']);

        return response()->json([
            'data' => $billers,
            'success' => true
        ]);
    }

    public function create(): View
    {
        return view('super.billers.create');
    }

    public function show(Biller $biller): View
    {
        // Count tenant-schema records by temporarily switching search_path
        $stats = TenantContext::runAs($biller, function () use ($biller) {
            return [
                'customers' => \App\Models\Customer::withoutGlobalScopes()->count(),
                'bills'     => \App\Models\Bill::withoutGlobalScopes()->count(),
                'payments'  => \App\Models\Payment::withoutGlobalScopes()->count(),
            ];
        });

        // Users live in the public schema and use tenant_id
        $stats['users'] = $biller->users()->count();

        return view('super.billers.show', compact('biller', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'biller_code' => ['required', 'string', 'max:50', $this->uniqueEncryptedBillerCode(), 'regex:/^[A-Z0-9_]+$/'],
            'merchant_id' => ['required', 'string', 'max:255'],
            'active'      => ['nullable', 'boolean'],
        ]);

        $data['active'] = (bool) ($data['active'] ?? false);

        $biller = Biller::create($data);

        // Provision the tenant schema automatically.
        // Tenant::createFromBillerData() creates the stancl Tenant record, which fires
        // TenantCreated → Jobs\CreateDatabase (CREATE SCHEMA t_{slug})
        //               → Jobs\MigrateDatabase (runs database/migrations/tenant/)
        $this->provisionTenantSchema($biller);

        $this->audit->record([
            'user_id'        => $request->user()?->id,
            'action'         => 'biller.created',
            'auditable_type' => Biller::class,
            'auditable_id'   => $biller->id,
            'ip'             => $request->ip(),
            'user_agent'     => $request->userAgent(),
            'meta'           => ['new' => $biller->getAttributes()],
        ]);

        $subdomain = strtolower($biller->biller_code);
        $portalUrl = 'https://' . $subdomain . '.' . config('app.domain');

        return redirect()
            ->route('billers.show', $biller)
            ->with('status', "Biller created and schema provisioned successfully.")
            ->with('portal_url', $portalUrl)
            ->with('portal_label', $subdomain . '.' . config('app.domain'));
    }

    public function edit(Biller $biller): View
    {
        return view('super.billers.edit', compact('biller'));
    }

    public function update(Request $request, Biller $biller): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'biller_code' => ['required', 'string', 'max:255', $this->uniqueEncryptedBillerCode($biller->id)],
            'merchant_id' => ['required', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['active'] = (bool) ($data['active'] ?? false);

        $old = $biller->getAttributes();

        $biller->update($data);

        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'biller_updated',
            'auditable_type' => Biller::class,
            'auditable_id' => $biller->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => [
                'old' => $old,
                'new' => $biller->fresh()?->getAttributes(),
            ],
        ]);

        return redirect()->route('billers.index')->with('status', 'Biller updated');
    }

    public function destroy(Biller $biller): RedirectResponse
    {
        $old = $biller->getAttributes();
        $biller->delete();

        $request = request();
        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'biller_deleted',
            'auditable_type' => Biller::class,
            'auditable_id' => $biller->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => ['old' => $old],
        ]);

        return redirect()->route('billers.index')->with('status', 'Biller moved to trash');
    }

    public function massDestroy(Request $request): RedirectResponse
    {
        $maxIds = (int) config('superadmin.bulk_delete_max_ids', 10);

        $data = $request->validate([
            'biller_ids' => ['required', 'array', "max:{$maxIds}"],
            'biller_ids.*' => ['exists:billers,id'],
        ]);

        $billers = Biller::whereIn('id', $data['biller_ids'])->get();
        $count = 0;

        foreach ($billers as $biller) {
            $old = $biller->getAttributes();
            $biller->delete();
            $count++;

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'biller_mass_deleted',
                'auditable_type' => Biller::class,
                'auditable_id' => $biller->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => ['old' => $old],
            ]);
        }

        return redirect()->route('billers.index')->with('status', "{$count} biller(s) moved to trash");
    }

    public function restore(int $id): RedirectResponse
    {
        $biller = Biller::onlyTrashed()->findOrFail($id);
        $biller->restore();

        $request = request();
        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'biller_restored',
            'auditable_type' => Biller::class,
            'auditable_id' => $biller->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => ['restored' => $biller->getAttributes()],
        ]);

        return redirect()->route('billers.index')->with('status', 'Biller restored');
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $biller = Biller::withTrashed()->findOrFail($id);
        $old = $biller->getAttributes();

        $biller->forceDelete();

        $request = request();
        $this->audit->record([
            'user_id' => $request->user()?->id,
            'action' => 'biller_permanently_deleted',
            'auditable_type' => Biller::class,
            'auditable_id' => $biller->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta' => ['old' => $old],
        ]);

        return redirect()->route('billers.index')->with('status', 'Biller permanently deleted');
    }

    public function massForceDestroy(Request $request): RedirectResponse
    {
        $maxIds = (int) config('superadmin.bulk_delete_max_ids', 10);

        $data = $request->validate([
            'biller_ids' => ['required', 'array', "max:{$maxIds}"],
            'biller_ids.*' => ['integer'],
        ]);

        $billers = Biller::withTrashed()->whereIn('id', $data['biller_ids'])->get();
        $count = 0;

        foreach ($billers as $biller) {
            $old = $biller->getAttributes();
            $biller->forceDelete();
            $count++;

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'biller_mass_permanently_deleted',
                'auditable_type' => Biller::class,
                'auditable_id' => $biller->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => ['old' => $old],
            ]);
        }

        return redirect()->route('billers.index')->with('status', "{$count} biller(s) permanently deleted");
    }

    public function massRestore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'biller_ids' => ['required', 'array'],
            'biller_ids.*' => ['integer'],
        ]);

        $billers = Biller::onlyTrashed()->whereIn('id', $data['biller_ids'])->get();
        $count = 0;

        foreach ($billers as $biller) {
            $biller->restore();
            $count++;

            $this->audit->record([
                'user_id' => $request->user()?->id,
                'action' => 'biller_mass_restored',
                'auditable_type' => Biller::class,
                'auditable_id' => $biller->id,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'meta' => ['restored' => $biller->getAttributes()],
            ]);
        }

        return redirect()->route('billers.index')->with('status', "{$count} biller(s) restored");
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Create the stancl Tenant record for a biller, which automatically triggers
     * CreateDatabase (CREATE SCHEMA t_{slug}) and MigrateDatabase via the
     * TenantCreated event pipeline in TenancyServiceProvider.
     *
     * If the schema already exists (e.g. from a previous partial run) but the
     * tenants row is missing, we insert it directly and skip schema creation so
     * the controller never fails with TenantDatabaseAlreadyExistsException.
     */
    private function provisionTenantSchema(Biller $biller): void
    {
        $slug = \App\Support\BillerCodeIdGenerator::slugify($biller->biller_code);

        // Already fully provisioned — nothing to do.
        $tenant = Tenant::find($slug);
        if ($tenant) {
            // Ensure domain exists even if tenant record exists
            $this->ensureDomainExists($tenant, $biller);
            return;
        }

        try {
            $tenant = Tenant::createFromBillerData($biller->name, $biller->biller_code);
            $this->ensureDomainExists($tenant, $biller);
        } catch (TenantDatabaseAlreadyExistsException) {
            // Schema exists but the tenants row is missing (e.g. partial earlier run).
            // Insert the row directly — no need to re-create or re-migrate the schema.
            Log::warning("Tenant schema t_{$slug} already existed for biller {$biller->biller_code}. Inserting missing tenants row.");

            DB::table('tenants')->insert([
                'id'         => $slug,
                'data'       => json_encode(['biller_code' => strtoupper($biller->biller_code), 'active' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Load the newly inserted tenant and create its domain
            $tenant = Tenant::find($slug);
            if ($tenant) {
                $this->ensureDomainExists($tenant, $biller);
            }
        }
    }

    /**
     * Ensure a domain record exists for the tenant so stancl can resolve it.
     */
    private function ensureDomainExists(Tenant $tenant, Biller $biller): void
    {
        $domain = strtolower($biller->biller_code) . '.' . config('app.domain');

        // Check if domain already exists for this tenant
        $exists = $tenant->domains()->where('domain', $domain)->exists();

        if (! $exists) {
            $tenant->domains()->create(['domain' => $domain]);
            Log::info("Created domain [{$domain}] for tenant [{$tenant->id}].");
        }
    }

    /**
     * Create a closure-based "unique" validation rule for the encrypted biller_code column.
     *
     * The standard `unique:billers,biller_code` rule uses raw SQL WHERE clauses that
     * cannot match against ciphertext stored by Eloquent Crypt mutators.
     */
    private function uniqueEncryptedBillerCode(?int $ignoreId = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId) {
            $needle = strtoupper((string) $value);

            $exists = Biller::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->get()
                ->contains(fn (Biller $b) => strtoupper((string) $b->biller_code) === $needle);

            if ($exists) {
                $fail('The biller code has already been taken.');
            }
        };
    }
}
