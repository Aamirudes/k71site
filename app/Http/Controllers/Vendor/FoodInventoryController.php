<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\MenuItemIngredient;
use App\Models\Product;
use App\Services\Food\FoodInventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FoodInventoryController extends Controller
{
    public function __construct(private readonly FoodInventoryService $inventory)
    {}

    public function index(Request $request): View
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $ingredients = Ingredient::where('vendor_id', $vendor->id)->orderBy('name')->get();
        $dishes = Product::withoutGlobalScopes()
            ->where('vendor_id', $vendor->id)
            ->where('vertical', 'food')
            ->with('recipeIngredients.ingredient')
            ->orderBy('title')
            ->get();
        $recentMovements = InventoryMovement::with(['ingredient', 'actor'])
            ->where('vendor_id', $vendor->id)
            ->latest('id')
            ->take(30)
            ->get();

        return view('vendor.food.inventory', compact('vendor', 'ingredients', 'dishes', 'recentMovements'));
    }

    public function storeIngredient(Request $request)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'unit' => 'required|string|in:g,kg,ml,l,pcs',
            'initial_stock' => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|numeric|min:0',
            'cost_per_unit_rupees' => 'nullable|numeric|min:0',
            'supplier_name' => 'nullable|string|max:120',
            'supplier_contact' => 'nullable|string|max:80',
        ]);

        $ing = Ingredient::create([
            'vendor_id' => $vendor->id,
            'name' => trim($validated['name']),
            'unit' => $validated['unit'],
            'current_stock' => 0,
            'low_stock_threshold' => (float) $validated['low_stock_threshold'],
            'cost_per_unit_paise' => isset($validated['cost_per_unit_rupees']) ? (int) round(((float) $validated['cost_per_unit_rupees']) * 100) : 0,
            'supplier_name' => $validated['supplier_name'] ?? null,
            'supplier_contact' => $validated['supplier_contact'] ?? null,
            'is_active' => true,
        ]);

        if ((float) $validated['initial_stock'] > 0) {
            $ing = $this->inventory->adjustIngredientStock(
                $ing,
                (float) $validated['initial_stock'],
                'purchase',
                auth()->id(),
                'Opening stock'
            );
        }

        return $request->expectsJson()
            ? response()->json(['success' => true, 'ingredient' => $ing], 201)
            : back()->with('success', "Ingredient '{$ing->name}' added.");
    }

    public function adjustStock(Request $request, Ingredient $ingredient)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $ingredient->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'movement_type' => 'required|string|in:purchase,adjustment,waste,spoilage',
            'quantity' => 'required|numeric',
            'note' => 'nullable|string|max:255',
            'unit_cost_rupees' => 'nullable|numeric|min:0',
        ]);

        $qty = (float) $validated['quantity'];
        $delta = in_array($validated['movement_type'], ['waste', 'spoilage'], true) ? -abs($qty) : $qty;
        $unitCost = isset($validated['unit_cost_rupees']) ? (int) round(((float) $validated['unit_cost_rupees']) * 100) : null;

        $updated = $this->inventory->adjustIngredientStock(
            $ingredient,
            $delta,
            $validated['movement_type'],
            auth()->id(),
            $validated['note'] ?? null,
            $unitCost
        );

        return $request->expectsJson()
            ? response()->json(['success' => true, 'ingredient' => $updated])
            : back()->with('success', "Stock updated for {$updated->name}. Current: {$updated->current_stock} {$updated->unit}.");
    }

    public function attachRecipe(Request $request, Product $product)
    {
        $vendor = $request->attributes->get('restaurant_vendor');
        if ((int) $product->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'ingredient_id' => 'required|integer',
            'quantity_required' => 'required|numeric|min:0.001',
        ]);

        $ing = Ingredient::where('vendor_id', $vendor->id)->findOrFail($validated['ingredient_id']);

        $link = MenuItemIngredient::updateOrCreate(
            ['product_id' => $product->id, 'ingredient_id' => $ing->id],
            ['quantity_required' => (float) $validated['quantity_required']]
        );

        return $request->expectsJson()
            ? response()->json(['success' => true, 'recipe_link' => $link])
            : back()->with('success', "Recipe updated for {$product->title}.");
    }
}
