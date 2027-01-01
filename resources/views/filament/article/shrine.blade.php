<div style="display: flex; gap: 14px; align-items: center; margin: 12px 0; padding: 12px; border: 1px solid #d8d2c4; border-radius: 6px;">
    @if ($shrine)
        @if ($photo = $shrine->photos->first())
            <img src="{{ $photo->url() }}" alt="" style="width: 120px; height: 80px; margin: 0; object-fit: cover; border-radius: 4px;">
        @endif
        <div>
            <strong>{{ $shrine->name }}</strong>
            <div style="font-size: 13px; opacity: .7;">{{ $shrine->area->label }}@unless ($shrine->is_published)／非公開の神社なので、本体サイトには出ません@endunless</div>
            <div style="font-size: 13px;">{{ $shrine->catch }}</div>
        </div>
    @else
        神社が見つかりません。選び直してください
    @endif
</div>
