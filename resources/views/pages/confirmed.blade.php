@extends('layouts.app')

@section('title', __('messages.subscription.confirmed'))

@section('content')
    <h1 style="color: #166534;">{{ __('messages.subscription.confirmed') }}</h1>
    <p>{{ $listing->title }}</p>
    <p>{{ __('messages.general.current_price') }}: {{ number_format($listing->current_price, 0, '', ' ') }} {{ $listing->currency }}</p>
    <br>
    <a href="{{ $listing->url }}">{{ __('messages.general.view_listing') }}</a>
@endsection
