@extends('layouts.app')

@section('title', __('messages.general.error'))

@section('content')
    <h1 style="color: #991b1b;">{{ $error }}</h1>
    <p><a href="/">OLX Price Tracker</a></p>
@endsection
