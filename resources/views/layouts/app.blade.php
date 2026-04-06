<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token"  content="{{ csrf_token() }}">
    <title>@yield('title', 'FinanceDash')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body class="@yield('body-class', 'auth-body')">

@yield('content')

<!-- Toast container -->
<div id="toastContainer"></div>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')

</body>
</html>
