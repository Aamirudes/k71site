<x-layouts.vendor title="Business Services & Team CMS">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Services, Team &amp; Testimonials</h1>
                <p class="text-xs text-slate-500 mt-1">Shared content displayed across Business &amp; Corporate themes.</p>
            </div>
            <a href="{{ route('vendor.themes.index') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">← Back to Themes</a>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-900">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('vendor.themes.cms.business.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf
            <select name="type" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white">
                <option value="service">Service</option>
                <option value="team">Team Member</option>
                <option value="testimonial">Testimonial</option>
                <option value="faq">FAQ</option>
            </select>
            <input name="title" required placeholder="Title / Name *" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="subtitle" placeholder="Subtitle / Role / Company" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="image_url" type="url" placeholder="Image URL (optional)" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <textarea name="description" rows="2" placeholder="Description / Quote / Answer" class="sm:col-span-2 px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"></textarea>
            <button type="submit" class="sm:col-span-2 px-5 py-3 rounded-xl bg-slate-950 text-white text-xs font-extrabold uppercase tracking-wider">Add Item</button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @forelse($items as $item)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold uppercase">{{ $item->type }}</span>
                        <h2 class="font-extrabold text-slate-900 mt-1">{{ $item->title }}</h2>
                        @if($item->subtitle)<div class="text-xs text-slate-500">{{ $item->subtitle }}</div>@endif
                        <p class="text-xs text-slate-600 mt-1">{{ $item->description }}</p>
                    </div>
                    <form method="POST" action="{{ route('vendor.themes.cms.business.destroy', $item) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold">Delete</button>
                    </form>
                </div>
            @empty
                <div class="sm:col-span-2 bg-slate-50 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500">No business items added yet.</div>
            @endforelse
        </div>
    </div>
</x-layouts.vendor>
