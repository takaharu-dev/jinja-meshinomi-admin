@php
    /** @var \App\Models\Feature $feature */
    $paragraphs = fn (?string $text): array => array_values(array_filter(array_map('trim', preg_split('/\R{2,}/u', (string) $text))));
    $published = $feature->items->filter(fn ($item) => $item->shrine->is_published);
@endphp

{{-- 公開前に文章の流れを読むための画面。見た目は本体サイトと同じではない --}}
<div style="line-height: 1.9;">
    @if ($photo = $feature->photos->first())
        <img src="{{ $photo->url() }}" alt="{{ $photo->caption }}" style="width: 100%; border-radius: 6px;">
    @endif

    <h2 style="margin: 16px 0 4px; font-size: 22px; font-weight: 700;">{{ $feature->displayTitle($published->count()) }}</h2>
    <p style="opacity: .7;">{{ $feature->summary }}</p>

    @if ($feature->is_article)
        <div class="fi-prose" style="margin-top: 14px;">
            {!! \Filament\Forms\Components\RichEditor\RichContentRenderer::make($feature->content)->customBlocks(\App\Support\FeatureArticle::BLOCKS)->toHtml() !!}
        </div>
    @else
    @foreach ($paragraphs($feature->lead) as $p)
        <p style="margin-top: 14px; white-space: pre-line;">{{ $p }}</p>
    @endforeach

    @foreach ($feature->items as $item)
        <h3 style="margin: 32px 0 4px; font-size: 17px; font-weight: 700;">
            {{ $item->shrine->name }}@if ($item->heading)｜{{ $item->heading }}@endif
        </h3>
        <p style="font-size: 13px; opacity: .7;">
            {{ $item->shrine->area->label }}
            @if ($item->difficulty)／きつさ {{ str_repeat('★', $item->difficulty) }}@endif
            @unless ($item->shrine->is_published)／非公開の神社なので、本体サイトには出ません@endunless
        </p>
        @foreach ($paragraphs($item->body) as $p)
            <p style="margin-top: 12px; white-space: pre-line;">{{ $p }}</p>
        @endforeach
    @endforeach

    @if ($closing = $paragraphs($feature->closing))
        <div style="margin-top: 32px;">
            @foreach ($closing as $p)
                <p style="margin-top: 12px; white-space: pre-line;">{{ $p }}</p>
            @endforeach
        </div>
    @endif
    @endif
</div>
