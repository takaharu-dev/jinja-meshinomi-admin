<figure style="margin: 12px 0;">
    @if ($url)
        <img src="{{ $url }}" alt="{{ $config['caption'] ?? '' }}" style="width: 100%; margin: 0; border-radius: 6px;">
    @endif
    @if (filled($config['caption'] ?? null))
        <figcaption style="margin-top: 4px; font-size: 13px; opacity: .7;">{{ $config['caption'] }}</figcaption>
    @endif
</figure>
