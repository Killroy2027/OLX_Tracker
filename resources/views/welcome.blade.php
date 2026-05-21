@extends('layouts.app')

@section('styles')
    input { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 3px; font-size: 14px; margin-bottom: 12px; box-sizing: border-box; }
    button { padding: 10px 20px; background: #2563eb; color: #fff; border: none; border-radius: 3px; font-size: 14px; cursor: pointer; }
    button:disabled { opacity: 0.5; }
    .ok { color: #166534; }
    .err { color: #991b1b; }
    label { font-weight: bold; display: block; margin-bottom: 3px; font-size: 14px; }
@endsection

@section('content')
    <h1>OLX Price Tracker</h1>
    <p style="color: #888; margin-bottom: 16px;">{{ __('messages.general.subscribe_subtitle') }}</p>

    <div id="msg"></div>

    <form id="form">
        <label for="url">OLX URL</label>
        <input type="url" id="url" name="url" placeholder="https://www.olx.ua/d/..." required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="your@email.com" required>

        <button type="submit" id="btn">{{ __('messages.general.subscribe') }}</button>
    </form>
@endsection

@section('scripts')
<script>
    document.getElementById('form').onsubmit = function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn');
        var msg = document.getElementById('msg');
        btn.disabled = true;
        msg.className = '';
        msg.textContent = '';

        fetch('/api/subscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ url: document.getElementById('url').value, email: document.getElementById('email').value })
        })
        .then(function(r) {
            r.json().then(function(d) {
                if (r.ok) {
                    msg.className = 'ok';
                    msg.textContent = d.message;
                    document.getElementById('form').reset();
                } else {
                    msg.className = 'err';
                    msg.textContent = d.error || Object.values(d.errors || {}).flat().join(' ');
                }
            });
        })
        .catch(function() { msg.className = 'err'; msg.textContent = '{{ __('messages.general.something_went_wrong') }}'; })
        .finally(function() { btn.disabled = false; });
    };
</script>
@endsection
