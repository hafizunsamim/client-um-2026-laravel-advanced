<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}Tempah</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @if (file_exists(public_path('build/manifest.json')))
        @vite('resources/js/app.js')
    @endif
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ url('/') }}">Tempah<small>{{ $faculty->name() }}</small></a>
        @auth
            <nav class="nav" aria-label="Main">
                <a href="{{ route('facilities.index') }}" @if(request()->routeIs('facilities.*')) aria-current="page" @endif>Facilities</a>
                <a href="{{ route('bookings.index') }}" @if(request()->routeIs('bookings.*')) aria-current="page" @endif>My bookings</a>
                @can('admin')
                    <a href="{{ route('admin.approvals.index') }}" @if(request()->routeIs('admin.approvals.*')) aria-current="page" @endif>Approvals</a>
                    <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
                @endcan
            </nav>
            <form class="who" method="POST" action="{{ route('logout') }}">
                @csrf
                <span>{{ auth()->user()->name }}</span>
                <button type="submit">Sign out</button>
            </form>
        @endauth
    </div>
</header>
<main>
    @if (session('status'))
        <div class="flash" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
