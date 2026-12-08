<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - {{ $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    @php $currentTenant = $tenant @endphp
    @include('partials.tenant-theme')

    <script>
      // Apply saved/system theme early (light/dark)
      (function () {
        try {
          const stored = localStorage.getItem('theme');
          const theme = (stored === 'light' || stored === 'dark')
            ? stored
            : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
          document.documentElement.setAttribute('data-bs-theme', theme);
        } catch (e) {}
      })();
    </script>
</head>
<body class="bg-body text-body">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <x-card>
                @php
                    $logoUrl = $tenant->logo_path ? \Illuminate\Support\Facades\Storage::url($tenant->logo_path) : null;
                @endphp

                @if($logoUrl)
                    <div class="text-center mb-3">
                        <img src="{{ $logoUrl }}" alt="Logo" class="img-fluid logo-login">
                    </div>
                @endif
                <h1 class="h4 mb-1">Admin</h1>
                <div class="text-muted mb-4">{{ $tenant->name }}</div>

                <form method="POST" action="{{ route('tenant.admin.login.post', ['tenant' => $tenant->slug]) }}" class="vstack gap-3">
                    @csrf

                    <x-form-field type="email" name="email" label="E-mail" named value="{{ old('email') }}" />

                    <x-form-field type="password" name="password" label="Senha" named />

                    <x-btn type="submit" class="w-100">Entrar</x-btn>
                </form>

                <hr>
                <div class="small text-body-secondary">
                    Acesse com seu usuário administrador desta loja.
                </div>
            </x-card>
        </div>
    </div>
</div>

</body>
</html>
