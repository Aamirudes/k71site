<section id="enquire" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div class="k71-split-responsive" style="display:grid;grid-template-columns:.9fr 1.1fr;gap:48px;align-items:start;">
            <div>
                <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'DIRECT LINE' }}</span>
                <h2 style="font-size:clamp(28px,3.8vw,46px);margin-bottom:16px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Start a Conversation' }}</h2>
                <p style="font-size:15px;color:var(--k71-muted);margin-bottom:24px;" data-k71-editable="{{ $sec['id'] }}:subcopy">{{ $set['subcopy'] ?? '' }}</p>

                <div style="display:grid;gap:10px;font-size:13px;color:var(--k71-muted);">
                    @if(!empty($set['contact_email']))
                        <div>Email: <strong style="color:var(--k71-ink);">{{ $set['contact_email'] }}</strong></div>
                    @endif
                    @if(!empty($set['business_hours']))
                        <div>Hours: <strong style="color:var(--k71-ink);" data-k71-editable="{{ $sec['id'] }}:business_hours">{{ $set['business_hours'] }}</strong></div>
                    @endif
                    @if(!empty($set['location_text']))
                        <div>Location: <strong style="color:var(--k71-ink);" data-k71-editable="{{ $sec['id'] }}:location_text">{{ $set['location_text'] }}</strong></div>
                    @endif
                </div>
            </div>

            <div class="k71-card" style="padding:28px;">
                @if(session('success'))
                    <div style="margin-bottom:14px;padding:10px 14px;border-radius:8px;background:#dcfce7;color:#166534;font-size:13px;font-weight:700;">{{ session('success') }}</div>
                @endif
                <form method="POST" action="{{ $enquireUrl ?: '#' }}" style="display:grid;gap:14px;">
                    @csrf
                    <div class="k71-grid-responsive" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <input type="text" name="name" required placeholder="Your Name" style="width:100%;padding:12px 14px;border-radius:var(--k71-radius);border:1px solid var(--k71-border);background:var(--k71-bg);color:var(--k71-ink);font-size:13px;">
                        <input type="email" name="email" required placeholder="Email Address" style="width:100%;padding:12px 14px;border-radius:var(--k71-radius);border:1px solid var(--k71-border);background:var(--k71-bg);color:var(--k71-ink);font-size:13px;">
                    </div>
                    <input type="text" name="subject" required value="Storefront Inquiry" placeholder="Subject" style="width:100%;padding:12px 14px;border-radius:var(--k71-radius);border:1px solid var(--k71-border);background:var(--k71-bg);color:var(--k71-ink);font-size:13px;">
                    <textarea name="message" required rows="4" minlength="10" placeholder="Tell us about your order, project, or requirements..." style="width:100%;padding:12px 14px;border-radius:var(--k71-radius);border:1px solid var(--k71-border);background:var(--k71-bg);color:var(--k71-ink);font-size:13px;resize:vertical;"></textarea>
                    <button type="{{ $isPreview ? 'button' : 'submit' }}"
                            @if($isPreview) onclick="window.k71Engine.showToast('Enquiry submission is active on published storefronts.')" @endif
                            class="k71-btn k71-btn-primary"
                            data-k71-editable="{{ $sec['id'] }}:submit_label">
                        {{ $set['submit_label'] ?? 'Send Enquiry' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
