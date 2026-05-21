<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 20px;">
    <h2>{{ $listing->title }}</h2>

    <table style="border-collapse: collapse; margin: 14px 0;">
        <tr>
            <td style="padding: 6px 14px; border: 1px solid #ddd;">{{ __('messages.email.old_price') }}</td>
            <td style="padding: 6px 14px; border: 1px solid #ddd;">{{ number_format($oldPrice, 0, '', ' ') }} {{ $listing->currency }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 14px; border: 1px solid #ddd;">{{ __('messages.email.new_price') }}</td>
            <td style="padding: 6px 14px; border: 1px solid #ddd; font-weight: bold; color: {{ $diff < 0 ? '#16a34a' : '#dc2626' }};">
                {{ number_format($newPrice, 0, '', ' ') }} {{ $listing->currency }}
                ({{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 0, '', ' ') }})
            </td>
        </tr>
    </table>

    <p style="margin: 14px 0;">
        <a href="{{ $listing->url }}" style="display: inline-block; padding: 10px 20px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px;">
            {{ __('messages.general.view_listing') }}
        </a>
    </p>

    <hr style="margin: 20px 0; border: none; border-top: 1px solid #eee;">
    <p style="font-size: 12px; color: #999;"><a href="{{ $unsubscribeUrl }}">{{ __('messages.email.unsubscribe_link') }}</a></p>
</body>
</html>
