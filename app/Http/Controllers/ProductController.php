<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with('stock')
            ->search($request->query('q'))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'initial_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $stock = Inventory::create([
                'product_id' => $product->id,
                'name' => $product->name.' (filled stock)',
                'type' => 'filled',
                'quantity' => $data['initial_stock'],
                'low_stock_threshold' => $data['low_stock_threshold'],
            ]);

            if ($data['initial_stock'] > 0) {
                InventoryTransaction::create([
                    'inventory_id' => $stock->id,
                    'user_id' => $request->user()->id,
                    'type' => 'stock_in',
                    'quantity' => $data['initial_stock'],
                    'quantity_before' => 0,
                    'quantity_after' => $data['initial_stock'],
                    'notes' => 'Opening stock',
                ]);
            }

            return $product;
        });

        return redirect()->route('products.index')->with('success', "{$product->name} added.");
    }

    public function edit(Product $product): View
    {
        $product->load('stock');

        return view('products.edit', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate($this->rules($product));

        DB::transaction(function () use ($product, $data, $request) {
            $product->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'is_active' => $request->boolean('is_active'),
            ]);

            Inventory::where('product_id', $product->id)->where('type', 'filled')
                ->update(['name' => $product->name.' (filled stock)']);
        });

        return redirect()->route('products.index')->with('success', "{$product->name} saved.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted. Past orders keep their record of it.');
    }

    private function rules(?Product $product = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('products', 'name')->whereNull('deleted_at')->ignore($product?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
        ];
    }
}
