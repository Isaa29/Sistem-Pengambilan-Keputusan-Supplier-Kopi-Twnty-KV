<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title> Penentuan Supplier Kopi Twnty Kv </title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Supplier Twnty Kv" class="auth-logo">
            <h1>Twnty Select</h1>
            <p>Sistem Pendukung Keputusan Pemilihan Supplier Kopi</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </div>
</div>
</body>
</html>
