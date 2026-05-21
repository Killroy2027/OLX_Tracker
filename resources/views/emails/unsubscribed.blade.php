<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 20px;">
    <h2>{{ __('messages.email.unsubscribed_subject', ['title' => $listing->title]) }}</h2>

    <p>{{ __('messages.email.unsubscribed_body') }}</p>

    <p style="margin-top: 14px;"><a href="{{ $listing->url }}">{{ __('messages.general.view_listing') }}</a></p>

    <hr style="margin: 20px 0; border: none; border-top: 1px solid #eee;">
    <p style="font-size: 12px; color: #999;"><a href="/">OLX Price Tracker</a></p>
</body>
</html>
