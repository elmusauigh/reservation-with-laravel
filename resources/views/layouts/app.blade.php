<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Roomly - @yield('title')</title>

    <link rel="stylesheet"
          href="{{ asset('css/style.css') }}">

    @stack('styles')

</head>

<body>

    <header class="navbar">

        <div class="container nav-inner">

            <a class="logo" href="{{ route('client') }}">
                Room<span>ly</span>
            </a>

            <nav class="nav-links">

                <a href="{{ route('client') }}">
                    Accueil
                </a>

                <a href="{{ route('client') }}#espaces">
                    Nos espaces
                </a>

                @auth

                    <a href="{{ route('client') }}#reservation">Réserver</a>
                    <a href="{{ route('client') }}#compte">Mon compte</a>

                    @if (auth()->user()->is_owner)

                        <a href="{{ route('owner') }}">
                            Administration
                        </a>

                    @endif

                @endauth

            </nav>

            @auth
                <form method="POST" action="{{ route('logout') }}" class="nav-account">
                    @csrf
                    <span>Bonjour, {{ auth()->user()->nom }}</span>
                    <button type="submit" class="btn secondary">Déconnexion</button>
                </form>
            @else
                @if (request()->routeIs('login'))
                    <a class="btn secondary" href="{{ route('register') }}">Créer un compte</a>
                @else
                    <a class="btn secondary" href="{{ route('login') }}">Se connecter</a>
                @endif
            @endauth

        </div>

    </header>

    <main>

        @if (session('success') && !request()->routeIs('login'))
            <div class="container">
                <div class="notice success" role="status">{{ session('success') }}</div>
            </div>
        @endif

        @yield('content')

    </main>

    <footer class="container">

        <p>
            © {{ date('Y') }} Roomly - Tous droits réservés.
        </p>

    </footer>

    @stack('scripts')

</body>

</html>
