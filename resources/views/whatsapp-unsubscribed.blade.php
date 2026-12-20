<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('Unsubscribed') }} - {{ $appName }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f8fafc; color: #0f172a; padding: 16px; }
        .card { max-width: 420px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; text-align: center; }
        h1 { font-size: 20px; margin: 0 0 12px; }
        p { color: #475569; line-height: 1.5; margin: 0 0 8px; }
        a { color: #e11d48; }
        .btn { margin-top: 12px; background: #e11d48; color: #fff; border: 0; border-radius: 8px; padding: 10px 18px; font-size: 15px; cursor: pointer; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            .card { background: #1e293b; border-color: #334155; }
            p { color: #cbd5e1; }
        }
    </style>
</head>
<body>
    <div class="card">
        @if ($state === 'invalid')
            <h1>{{ __('This link is not valid') }}</h1>
            <p>{{ __('Please use the link from your latest WhatsApp message, or turn offers off in your profile.') }}</p>
        @elseif ($state === 'confirm')
            <h1>{{ __('Stop offers on WhatsApp?') }}</h1>
            <p>{{ __('You will no longer get offers and reminders from :app on WhatsApp. Order updates will still be sent.', ['app' => $appName]) }}</p>
            <form method="POST" action="{{ url()->full() }}">
                @csrf
                <button type="submit" class="btn">{{ __('Yes, stop these messages') }}</button>
            </form>
        @else
            <h1>{{ __('You are unsubscribed') }}</h1>
            <p>{{ __('You will no longer get offers and reminders from :app on WhatsApp.', ['app' => $appName]) }}</p>
            <p>{{ __('Order updates will still be sent. You can turn offers back on any time from your profile.') }}</p>
        @endif
        <p><a href="{{ url('/') }}">{{ __('Back to the shop') }}</a></p>
    </div>
</body>
</html>
