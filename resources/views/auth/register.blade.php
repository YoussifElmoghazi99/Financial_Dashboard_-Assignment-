@extends('layouts.app')

@section('title', 'Register — FinanceDash')
@section('body-class', 'auth-body')

@section('content')
<div class="auth-card">

    <h1 class="auth-title">REGISTER</h1>

    <div id="message"></div>

    <div class="form-group">
        <label for="regName">Name</label>
        <input
            type="text"
            id="regName"
            class="form-control"
            placeholder="John Doe"
            autocomplete="name"
        >
    </div>

    <div class="form-group">
        <label for="regEmail">Email</label>
        <input
            type="email"
            id="regEmail"
            class="form-control"
            placeholder="john@example.com"
            autocomplete="email"
        >
    </div>

    <div class="form-group">
        <label for="regPassword">Password</label>
        <input
            type="password"
            id="regPassword"
            class="form-control"
            placeholder="••••••••"
            autocomplete="new-password"
        >
    </div>

    <div class="form-group">
        <label for="regPasswordConfirmation">Confirm Password</label>
        <input
            type="password"
            id="regPasswordConfirmation"
            class="form-control"
            placeholder="••••••••"
            autocomplete="new-password"
            onkeydown="if(event.key==='Enter') window.register(event)"
        >
    </div>

    <button id="registerBtn" class="btn-primary" onclick="window.register(event)">
        REGISTER
    </button>

    <p class="auth-toggle">
        Already have an account?
        <a href="{{ url('/') }}">LOGIN</a>
    </p>

</div>
@endsection
