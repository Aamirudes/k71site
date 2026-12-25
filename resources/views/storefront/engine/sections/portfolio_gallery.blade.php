@php
    $cols = max(1, min(3, (int) ($set['columns'] ?? 2)));
    $max = max(2, min(18, (int) ($set['max_items'] ?? 8)));
    $items = $portfolioItems->take($max);
    $pid = 'pf_' . preg_replace('/[^a-z0-9]/i', '', $sec['id']);
    $categories = $items->pluck('category')->filter()->unique()->values();
    $demoProjects = $items->isEmpty() && $forceDemo ? collect([
        ['title' => 'Spatial Experience Architecture', 'category' => '3D / WebGL', 'client' => 'Apex Interactive', 'year' => date('Y'), 'summary' => 'Real-time generative visual identity and interactive spatial canvas.', 'cover' => '', 'url' => '#works'],
        ['title' => 'Monolith Campaign Direction', 'category' => 'Art Direction', 'client' => 'Atelier Forma', 'year' => date('Y'), 'summary' => 'Editorial launch system built with synchronized scroll choreography.', 'cover' => '', 'url' => '#works'],
    ]) : collect();
@endphp

<section id="works" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:end;gap:20px;margin-bottom:32px;">
            <div>
                <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'SELECTED ARCHIVE' }}</span>
                <h2 style="font-size:clamp(28px,3.8vw,48px);" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Projects & Direction' }}</h2>
            </div>

            @if(!empty($set['show_filter']) && $categories->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <button type="button" onclick="window['{{ $pid }}Filter']('all', this)" class="{{ $pid }}-tab k71-btn k71-btn-primary" style="padding:8px 16px;font-size:12px;">All</button>
                    @foreach($categories as $cat)
                        <button type="button" onclick="window['{{ $pid }}Filter']('{{ e(strtolower($cat)) }}', this)" class="{{ $pid }}-tab k71-btn k71-btn-ghost" style="padding:8px 16px;font-size:12px;">{{ $cat }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if($items->isNotEmpty())
            <div class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat({{ $cols }},minmax(0,1fr));gap:26px;">
                @foreach($items as $work)
                    @php
                        $caseUrl = $work->external_url ?: ($vendor ? route('storefront.portfolio.show', ['slug' => $vendor->slug, 'projectSlug' => $work->slug]) . (!empty($isPreview) ? '?preview=1' : '') : '#works');
                    @endphp
                    <article class="k71-card {{ $pid }}-card" data-cat="{{ strtolower($work->category ?: 'all') }}" style="padding:16px;">
                        <div class="k71-media-frame" style="aspect-ratio:16/10;position:relative;">
                            @if($work->cover_image)
                                <img src="{{ $work->cover_image }}" alt="{{ $work->title }}">
                                @if(!empty($set['enable_lightbox']))
                                    <button type="button"
                                            onclick="window.k71Engine.openLightbox('{{ e($work->cover_image) }}', '{{ e($work->title) }}', '{{ e($work->summary) }}')"
                                            style="position:absolute;bottom:12px;right:12px;background:rgba(0,0,0,.72);color:#fff;padding:6px 12px;border-radius:999px;font-size:11px;font-weight:700;">
                                        Fullscreen ↗
                                    </button>
                                @endif
                            @else
                                <div style="width:100%;height:100%;display:grid;place-items:center;font-family:var(--k71-font-h);font-size:28px;font-weight:800;opacity:.2;">PROJECT</div>
                            @endif
                        </div>

                        <div style="padding:18px 4px 4px;">
                            <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--k71-muted);text-transform:uppercase;letter-spacing:.12em;">
                                <span>{{ $work->category ?: 'Creative Study' }}</span>
                                <span>{{ $work->year ?: '' }}</span>
                            </div>
                            <h3 style="font-size:22px;margin-top:8px;">
                                <a href="{{ $caseUrl }}">{{ $work->title }}</a>
                            </h3>
                            @if($work->summary)
                                <p style="font-size:14px;color:var(--k71-muted);margin-top:8px;">{{ $work->summary }}</p>
                            @endif
                            <a href="{{ $caseUrl }}" style="display:inline-block;margin-top:14px;font-size:12px;font-weight:700;color:var(--k71-accent);">View Case Study →</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @elseif($demoProjects->isNotEmpty())
            <div class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:26px;">
                @foreach($demoProjects as $idx => $dp)
                    <article class="k71-card" style="padding:16px;">
                        <div class="k71-media-frame" style="aspect-ratio:16/10;display:grid;place-items:center;">
                            <span style="font-family:var(--k71-font-h);font-size:26px;font-weight:800;opacity:.22;">SHOWCASE 0{{ $idx + 1 }}</span>
                        </div>
                        <div style="padding:18px 4px 4px;">
                            <span style="font-size:11px;color:var(--k71-muted);text-transform:uppercase;letter-spacing:.12em;">{{ $dp['category'] }} · SAMPLE</span>
                            <h3 style="font-size:22px;margin-top:8px;">{{ $dp['title'] }}</h3>
                            <p style="font-size:14px;color:var(--k71-muted);margin-top:8px;">{{ $dp['summary'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="k71-card" style="padding:40px;text-align:center;">
                <p style="font-size:15px;color:var(--k71-muted);">Add case studies in Portfolio Projects Manager to display your live showcase here.</p>
            </div>
        @endif
    </div>

    <script>
    (() => {
        window['{{ $pid }}Filter'] = function(cat, btn) {
            document.querySelectorAll('.{{ $pid }}-tab').forEach(b => {
                b.classList.remove('k71-btn-primary'); b.classList.add('k71-btn-ghost');
            });
            if (btn) { btn.classList.remove('k71-btn-ghost'); btn.classList.add('k71-btn-primary'); }
            document.querySelectorAll('.{{ $pid }}-card').forEach(card => {
                card.style.display = (cat === 'all' || (card.dataset.cat || '') === cat) ? 'block' : 'none';
            });
        };
    })();
    </script>
</section>
