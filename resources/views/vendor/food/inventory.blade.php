<x-layouts.vendor title="Ingredient Inventory & Recipes">
<div class="max-w-7xl mx-auto space-y-6 pb-16">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold uppercase mb-1">Recipe &amp; Stock Control</span>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900">Ingredient Inventory &amp; Recipe Costing</h1>
        <p class="text-xs text-slate-500 mt-0.5">Track kitchen ingredients, record waste/purchases, and link dish recipes for automatic stock deduction.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">! {{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('vendor.food.inventory.ingredients.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h2 class="text-sm font-black text-slate-900">Add Ingredient</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                <input type="text" name="name" required placeholder="Ingredient (Paneer)" class="col-span-2 sm:col-span-1 min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <select name="unit" class="min-h-[40px] rounded-xl border border-slate-300 px-2.5 text-xs bg-white">
                    <option value="g">grams (g)</option>
                    <option value="kg">kg</option>
                    <option value="ml">ml</option>
                    <option value="l">liters (l)</option>
                    <option value="pcs">pieces (pcs)</option>
                </select>
                <input type="number" step="0.01" min="0" name="initial_stock" required placeholder="Initial Stock" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <input type="number" step="0.01" min="0" name="low_stock_threshold" value="10" required placeholder="Low Alert Threshold" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <input type="number" step="0.01" min="0" name="cost_per_unit_rupees" placeholder="Cost/Unit (₹)" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <input type="text" name="supplier_name" placeholder="Supplier Name" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            </div>
            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">+ Save Ingredient</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-black text-slate-900">Attach Recipe Ingredient to Dish</h2>
            @if($dishes->isNotEmpty() && $ingredients->isNotEmpty())
                <form method="POST" id="recipeAttachForm" action="{{ route('vendor.food.inventory.recipe.attach', $dishes->first()->id) }}" class="space-y-2.5"
                      onsubmit="this.action='/vendor/food/inventory/products/' + document.getElementById('recipeDishId').value + '/recipe';">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <select id="recipeDishId" class="min-h-[40px] rounded-xl border border-slate-300 px-2.5 text-xs bg-white">
                            @foreach($dishes as $d)
                                <option value="{{ $d->id }}">{{ $d->title }}</option>
                            @endforeach
                        </select>
                        <select name="ingredient_id" class="min-h-[40px] rounded-xl border border-slate-300 px-2.5 text-xs bg-white">
                            @foreach($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" min="0.001" name="quantity_required" required placeholder="Qty per dish" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                    </div>
                    <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold">Link Recipe BOM</button>
                </form>
            @else
                <p class="text-xs text-slate-500">Create at least one dish and one ingredient to build recipes.</p>
            @endif
        </div>
    </div>

    {{-- Ingredients Stock Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="text-sm font-black text-slate-900">Current Ingredients Stock</h2>
        <div class="space-y-2.5">
            @forelse($ingredients as $ing)
                @php $isLow = $ing->current_stock <= $ing->low_stock_threshold; @endphp
                <div class="rounded-xl border p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 {{ $isLow ? 'border-rose-300 bg-rose-50/50' : 'border-slate-200 bg-slate-50/50' }}">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-extrabold text-slate-900">{{ $ing->name }}</span>
                            @if($isLow)
                                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase">Low Stock</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            In Stock: <strong>{{ $ing->current_stock }} {{ $ing->unit }}</strong> · Alert below: {{ $ing->low_stock_threshold }} {{ $ing->unit }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('vendor.food.inventory.ingredients.adjust', $ing->id) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <select name="movement_type" class="min-h-[36px] rounded-lg border border-slate-300 px-2.5 text-xs bg-white">
                            <option value="purchase">+ Purchase Restock</option>
                            <option value="waste">- Waste / Spoilage</option>
                            <option value="adjustment">+/- Manual Adjust</option>
                        </select>
                        <input type="number" step="0.01" name="quantity" required placeholder="Qty ({{ $ing->unit }})" class="w-24 min-h-[36px] rounded-lg border border-slate-300 px-2.5 text-xs">
                        <input type="text" name="note" placeholder="Reason" class="min-h-[36px] rounded-lg border border-slate-300 px-2.5 text-xs">
                        <button type="submit" class="min-h-[36px] px-3 rounded-lg bg-slate-900 text-white text-xs font-bold">Update</button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-slate-500">No ingredients tracked yet.</p>
            @endforelse
        </div>
    </div>
</div>
</x-layouts.vendor>
