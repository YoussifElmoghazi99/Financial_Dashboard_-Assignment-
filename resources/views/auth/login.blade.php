@extends('layouts.app')

@section('title', 'Login — FinanceDash')
@section('body-class', 'auth-body')

@section('content')
<div class="auth-card">

    <h1 class="auth-title">LOGIN</h1>

    <div id="message"></div>

    <div class="form-group">
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            class="form-control"
            placeholder="you@example.com"
            autocomplete="email"
        >
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            class="form-control"
            placeholder="••••••••"
            autocomplete="current-password"
            onkeydown="if(event.key==='Enter') window.login(event)"
        >
    </div>

    <button id="loginBtn" class="btn-primary" onclick="window.login(event)">
        LOGIN
    </button>

    <p class="auth-toggle">
        Don't have an account?
        <a href="{{ url('/register') }}">CREATE ACCOUNT</a>
    </p>

</div>
@endsection
