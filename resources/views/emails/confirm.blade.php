<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 20px;">
    <h2>{{ __('messages.email.confirm_subject') }}</h2>

    <p><strong>{{ $listing->title }}</strong></p>

    @if($listing->current_price)
        <p>{{ __('messages.general.current_price') }}: {{ number_format($listing->current_price, 0, '', ' ') }} {{ $listing->currency }}</p>
    @endif

    @if($listing->location)
        <p>{{ $listing->location }}</p>
    @endif

    <p style="margin: 16px 0;">
        <a href="{{ $confirmUrl }}" style="display: inline-block; padding: 10px 20px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px;">
            {{ __('messages.general.subscribe') }}
        </a>
    </p>

    <p><a href="{{ $listing->url }}">{{ __('messages.general.view_listing') }}</a></p>
</body>
</html>
