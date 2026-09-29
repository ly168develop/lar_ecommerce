<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\AdjustInventory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryRequest;
use App\Models\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'low' => ['nullable', 'boolean'],
        ]);

        $inventories = Inventory::query()
            ->with(['product' => fn ($q) => $q->withTrashed()->select('id', 'name', 'sku', 'deleted_at'), 'variant:id,name,sku'])
            ->whereHas('product')
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $term = addcslashes($term, '%_\\');
                $query->where(fn ($q) => $q
                    ->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"))
                    ->orWhereHas('variant', fn ($v) => $v->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")));
            })
            ->when($request->boolean('low'), fn ($q) => $q->whereRaw('quantity - reserved <= low_stock_threshold'))
            ->orderByRaw('quantity - reserved asc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory.index', ['inventories' => $inventories, 'filters' => $filters, 'low' => $request->boolean('low')]);
    }

    public function show(Inventory $inventory): View
    {
        $inventory->load(['product' => fn ($q) => $q->withTrashed(), 'variant']);

        return view('admin.inventory.show', [
            'inventory' => $inventory,
            'transactions' => $inventory->transactions()->with('creator:id,name')->latest('id')->paginate(15),
        ]);
    }

    public function receive(InventoryRequest $request, Inventory $inventory, AdjustInventory $adjust): RedirectResponse
    {
        $adjust->receive($inventory, (int) $request->validated('quantity'), $request->validated('note'), $request->user());

        return back()->with('status', 'Đã nhập hàng vào kho.');
    }

    public function adjust(InventoryRequest $request, Inventory $inventory, AdjustInventory $adjust): RedirectResponse
    {
        $adjust->adjustTo($inventory, (int) $request->validated('new_quantity'), $request->validated('reason'), $request->user());

        return back()->with('status', 'Đã điều chỉnh tồn kho.');
    }

    public function threshold(InventoryRequest $request, Inventory $inventory, AdjustInventory $adjust): RedirectResponse
    {
        $adjust->setThreshold($inventory, (int) $request->validated('low_stock_threshold'));

        return back()->with('status', 'Đã cập nhật ngưỡng cảnh báo.');
    }
}
