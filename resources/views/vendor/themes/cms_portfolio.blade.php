<x-layouts.vendor title="Portfolio Projects CMS">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Portfolio Projects</h1>
                <p class="text-xs text-slate-500 mt-1">Manage case studies & projects shown across Portfolio & Gallery themes.</p>
            </div>
            <a href="{{ route('vendor.themes.index') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">← Back to Themes</a>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-900">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('vendor.themes.cms.portfolio.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf
            <input name="title" required placeholder="Project Title *" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="category" placeholder="Category (e.g. Branding, 3D Art)" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="client_name" placeholder="Client Name" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="year" placeholder="Year (e.g. 2026)" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="cover_image" type="url" placeholder="Cover Image URL (https://...)" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <input name="external_url" type="url" placeholder="Case Study / Live URL" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            <textarea name="summary" rows="2" placeholder="Short summary" class="sm:col-span-2 px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"></textarea>
            <button type="submit" class="sm:col-span-2 px-5 py-3 rounded-xl bg-slate-950 text-white text-xs font-extrabold uppercase tracking-wider">Add Portfolio Project</button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @forelse($items as $item)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-slate-400">{{ $item->category ?: 'Project' }} {{ $item->year ? '· ' . $item->year : '' }}</div>
                        <h2 class="font-extrabold text-slate-900">{{ $item->title }}</h2>
                        <p class="text-xs text-slate-600 mt-1">{{ $item->summary }}</p>
                    </div>
                    <form method="POST" action="{{ route('vendor.themes.cms.portfolio.destroy', $item) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold">Delete</button>
                    </form>
                </div>
            @empty
                <div class="sm:col-span-2 bg-slate-50 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500">No portfolio projects added yet.</div>
            @endforelse
        </div>
    </div>
</x-layouts.vendor>
