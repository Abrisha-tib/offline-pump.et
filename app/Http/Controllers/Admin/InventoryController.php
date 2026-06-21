<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventorySerial;
use App\Models\InventoryStockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

        $query = InventoryItem::with('category');

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('stock')) {
            $query->when($request->stock === 'low', fn ($q) => $q->whereColumn('current_stock', '<=', 'reorder_level'))
                ->when($request->stock === 'out', fn ($q) => $q->where('current_stock', '<=', 0));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $items = $query->orderBy('name')->paginate($perPage)->withQueryString();
        $categories = InventoryCategory::orderBy('name')->get();

        return view('admin.inventory.index', compact('items', 'categories', 'perPage'));
    }

    public function create(): View
    {
        $categories = InventoryCategory::orderBy('name')->get();

        return view('admin.inventory.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:inventory_categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'unit_cost' => 'nullable|numeric|min:0',
            'reorder_level' => 'required|integer|min:0',
            'initial_stock' => 'required|integer|min:0',
        ]);

        $item = InventoryItem::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'sku' => $validated['sku'],
            'description' => $validated['description'],
            'unit_cost' => $validated['unit_cost'],
            'reorder_level' => $validated['reorder_level'],
            'current_stock' => $validated['initial_stock'],
            'created_by' => auth()->id(),
        ]);

        if ($validated['initial_stock'] > 0) {
            InventoryStockMovement::create([
                'item_id' => $item->id,
                'type' => 'purchase',
                'quantity' => $validated['initial_stock'],
                'balance_after' => $validated['initial_stock'],
                'notes' => 'Initial stock entry',
                'created_by' => auth()->id(),
            ]);
        }

        return redirect()->route('inventory.index')->with('status', __('inventory.messages.created'));
    }

    public function show($id): View
    {
        $item = InventoryItem::with(['category', 'movements.customer', 'movements.creator'])
            ->findOrFail($id);

        return view('admin.inventory.show', compact('item'));
    }

    public function edit($id): View
    {
        $item = InventoryItem::findOrFail($id);
        $categories = InventoryCategory::orderBy('name')->get();

        return view('admin.inventory.edit', compact('item', 'categories'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $item = InventoryItem::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'required|exists:inventory_categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'unit_cost' => 'nullable|numeric|min:0',
            'reorder_level' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $item->update($validated);

        return redirect()->route('inventory.index')->with('status', __('inventory.messages.updated'));
    }

    public function adjustStock(Request $request, $id): RedirectResponse
    {
        $item = InventoryItem::findOrFail($id);

        $validated = $request->validate([
            'adjustment' => 'required|integer|not_in:0',
            'type' => 'required|in:purchase,return,damage,adjustment',
            'notes' => 'nullable|string|max:500',
        ]);

        $quantity = $validated['adjustment'];
        // Damage and return remove stock; purchase adds stock
        if (in_array($validated['type'], ['damage', 'return'])) {
            $quantity = -abs($quantity);
        }

        $newStock = $item->current_stock + $quantity;
        if ($newStock < 0) {
            return redirect()->back()->with('error', __('inventory.messages.insufficient_stock'));
        }

        $item->update(['current_stock' => $newStock]);

        InventoryStockMovement::create([
            'item_id' => $item->id,
            'type' => $validated['type'],
            'quantity' => $quantity,
            'balance_after' => $newStock,
            'notes' => $validated['notes'],
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('inventory.show', $item)->with('status', __('inventory.messages.stock_adjusted'));
    }

    public function destroy($id): RedirectResponse
    {
        $item = InventoryItem::findOrFail($id);

        if ($item->movements()->exists()) {
            return redirect()->back()->with('error', __('inventory.messages.has_movements'));
        }

        $item->delete();

        return redirect()->route('inventory.index')->with('status', __('inventory.messages.deleted'));
    }

    // Categories
    public function categories(Request $request): View
    {
        $query = InventoryCategory::withCount('items')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tracking')) {
            $query->where('tracking_type', $request->tracking);
        }

        $categories = $query->paginate(15)->withQueryString();

        return view('admin.inventory.categories', compact('categories'));
    }

    public function showCategory(int $id): View
    {
        $category = InventoryCategory::withCount('items')->findOrFail($id);
        $items = InventoryItem::where('category_id', $category->id)
            ->orderBy('name')
            ->paginate(15);

        return view('admin.inventory.category-show', compact('category', 'items'));
    }

    public function createCategory(): View
    {
        return view('admin.inventory.category-create');
    }

    public function editCategory(int $id): View
    {
        $category = InventoryCategory::findOrFail($id);
        return view('admin.inventory.category-edit', compact('category'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'tracking_type' => 'required|in:quantity,serial',
            'unit' => 'nullable|string|max:50',
        ]);

        InventoryCategory::create([
            'name' => $validated['name'],
            'slug' => \Illuminate\Support\Str::slug($validated['name']),
            'description' => $validated['description'],
            'tracking_type' => $validated['tracking_type'],
            'unit' => $validated['unit'],
        ]);

        return redirect()->route('inventory.categories')->with('status', __('inventory.messages.category_created'));    }

    public function updateCategory(Request $request, $id): RedirectResponse
    {
        $category = InventoryCategory::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'tracking_type' => 'required|in:quantity,serial',
            'unit' => 'nullable|string|max:50',
        ]);

        $category->update($validated);

        return redirect()->route('inventory.categories')->with('status', __('inventory.messages.category_updated'));
    }

    public function destroyCategory($id): RedirectResponse
    {
        $category = InventoryCategory::findOrFail($id);

        if ($category->items()->exists()) {
            return redirect()->back()->with('error', __('inventory.messages.category_has_items'));
        }

        $category->delete();

        return redirect()->route('inventory.categories')->with('status', __('inventory.messages.category_deleted'));
    }

    // --- Serials ---
    public function serials(Request $request, $id): View
    {
        $item = InventoryItem::with('category')->findOrFail($id);

        $serials = $item->serials()
            ->with('customer')
            ->orderBy('serial_number')
            ->paginate(15);

        $inStockCount = $item->serials()
            ->where('status', 'in_stock')
            ->count();

        return view('admin.inventory.serials', compact('item', 'serials', 'inStockCount'));
    }

    public function storeSerial(Request $request, $id): RedirectResponse
    {
        $item = InventoryItem::findOrFail($id);

        $validated = $request->validate([
            'serial_numbers' => 'required|string',
            'warranty_expiry' => 'nullable|date',
        ]);

        $serials = array_filter(array_map('trim', explode("\n", $validated['serial_numbers'])));
        $created = 0;

        foreach ($serials as $serialNumber) {
            if (InventorySerial::where('serial_number', $serialNumber)->exists()) {
                continue;
            }
            InventorySerial::create([
                'item_id' => $item->id,
                'serial_number' => $serialNumber,
                'status' => 'in_stock',
                'warranty_expiry' => $validated['warranty_expiry'],
                'created_by' => auth()->id(),
            ]);
            $created++;
        }

        $oldStock = $item->current_stock;
        $item->syncStockFromSerials();
        $newStock = $item->fresh()->current_stock;
        $delta = $newStock - $oldStock;

        if ($delta != 0) {
            InventoryStockMovement::create([
                'item_id' => $item->id,
                'type' => 'purchase',
                'quantity' => $delta,
                'balance_after' => $newStock,
                'notes' => 'Added ' . $created . ' serial(s): ' . implode(', ', array_slice($serials, 0, 5)),
                'created_by' => auth()->id(),
            ]);
        }

        return redirect()->route('inventory.serials', $item)->with('status', $created . ' serial(s) added.');
    }

    public function updateSerialStatus(Request $request, $id): RedirectResponse
    {
        $serial = InventorySerial::with('item')->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:in_stock,installed,damaged,returned,disposed',
            'notes' => 'nullable|string|max:500',
        ]);

        $oldStatus = $serial->status;
        $item = $serial->item;
        $oldStock = $item->current_stock;

        $serial->update($validated);

        // If status changed from installed to something else, clear customer link
        if ($oldStatus === 'installed' && $validated['status'] !== 'installed') {
            $serial->update(['customer_id' => null, 'installation_date' => null]);
        }

        $item->syncStockFromSerials();
        $newStock = $item->fresh()->current_stock;
        $delta = $newStock - $oldStock;

        if ($delta != 0) {
            $movementType = $delta > 0 ? 'return' : 'damage';
            InventoryStockMovement::create([
                'item_id' => $item->id,
                'type' => $movementType,
                'quantity' => $delta,
                'balance_after' => $newStock,
                'notes' => 'Serial ' . $serial->serial_number . ' changed from ' . $oldStatus . ' to ' . $validated['status'],
                'created_by' => auth()->id(),
            ]);
        }

        return redirect()->route('inventory.serials', $item)->with('status', 'Serial status updated.');
    }
}
