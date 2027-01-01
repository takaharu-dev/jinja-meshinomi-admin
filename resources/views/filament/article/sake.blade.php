<div style="margin: 12px 0; padding: 12px; border: 1px solid #d8d2c4; border-radius: 6px;">
    @if ($sake)
        <div style="font-size: 13px; opacity: .7;">{{ $sake->prefecture->label }}{{ $sake->municipality }}の地酒</div>
        <strong>{{ $sake->name }}</strong>
        <div style="font-size: 13px;">蔵元：{{ $sake->brewery }}</div>
    @else
        地酒が見つかりません。選び直してください
    @endif
</div>
