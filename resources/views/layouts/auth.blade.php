<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') - PLANTion</title>
@include('partials.font')
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
  <div class="auth-card">
    <a class="brand" href="{{ route('home') }}">PLANTion</a>
    @yield('content')
  </div>
</body>
</html>
