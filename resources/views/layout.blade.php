<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#143f3b"><title>Smart Vendor Search</title><link rel="stylesheet" href="/app.css?v=3"><link rel="stylesheet" href="/crud.css?v=1"><link rel="stylesheet" href="/corporate.css?v=1"></head>
<body class="{{auth()->check() ? 'directory-page' : 'login-page'}}">
<header><a href="/" class="brand">Smart Vendor Search<span>Vendor Management</span></a>
@auth
<div class="header-right"><nav class="main-nav" aria-label="Navigasi utama">
<a href="/" @class(['nav-active'=>request()->is('/') || request()->is('vendors/*')]) @if(request()->is('/') || request()->is('vendors/*')) aria-current="page" @endif>Vendor</a>
<a href="/categories" @class(['nav-active'=>request()->is('categories*')]) @if(request()->is('categories*')) aria-current="page" @endif>Kategori</a>
<a href="/activity" @class(['nav-active'=>request()->is('activity*')]) @if(request()->is('activity*')) aria-current="page" @endif>Aktivitas</a>
@if(auth()->user()->role==='admin')<a href="/users" @class(['nav-active'=>request()->is('users*')]) @if(request()->is('users*')) aria-current="page" @endif>Pengguna</a>@endif
</nav><div class="account-menu"><span class="account-name">{{auth()->user()->name}}<small>{{auth()->user()->role==='admin'?'Administrator':'Tim SCM'}}</small></span><form method="post" action="/logout">@csrf<button class="secondary logout-button" type="submit">Keluar</button></form></div></div>
@endauth
</header>
<main id="main-content">@if(session('status'))<p class="notice" role="status">{{session('status')}}</p>@endif @if($errors->any())<div class="error" role="alert">{{$errors->first()}}</div>@endif @yield('content')</main>
<script src="/app.js?v=2" defer></script></body></html>
