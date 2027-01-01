<div style="margin: 12px 0; padding: 4px 12px; border: 1px solid #d8d2c4; border-radius: 6px;">
    @foreach ($items as $item)
        @if ($shrine = $shrines->get($item['shrine_id'] ?? null))
            <div style="display: flex; justify-content: space-between; gap: 12px; padding: 6px 0;">
                <span>{{ $shrine->name }}@unless ($shrine->is_published)（非公開）@endunless</span>
                <span>{{ str_repeat('★', (int) ($item['difficulty'] ?? 0)) }}</span>
            </div>
        @endif
    @endforeach
</div>
