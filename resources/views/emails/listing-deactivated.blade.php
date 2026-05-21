<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 20px;">
    <h2>{{ __('messages.email.listing_deactivated_subject', ['title' => $listing->title]) }}</h2>

    <p>{{ __('messages.email.listing_deactivated_body') }}</p>

    <p style="margin-top: 14px;"><a href="{{ $listing->url }}">{{ __('messages.general.view_listing') }}</a></p>
</body>
</html>
