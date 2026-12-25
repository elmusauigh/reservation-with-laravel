@extends('layouts.app')

@section('title', 'Accueil')

@section('content')

    {{-- Présentation principale --}}

    <section class="hero" id="accueil">

        <div class="container hero-grid">

            <div>

                <div class="eyebrow">
                    Réservation simple et rapide
                </div>

                @auth

                    <h1>
                        Bienvenue, {{ auth()->user()->nom }} !
                    </h1>

                @else

                    <h1>
                        Trouvez l'espace idéal pour votre réunion.
                    </h1>

                @endauth

                <p>
                    Découvrez nos salles, choisissez votre espace
                    et organisez vos réunions en toute simplicité.
                </p>

                <a class="btn" href="#espaces">
                    Découvrir nos espaces
                </a>

                @auth
                    <a class="btn secondary" href="#compte">Mes réservations
                        <span id="nombre-alertes" class="notification-count" aria-live="polite"
                              @if ($alertes->isEmpty()) hidden @endif>{{ $alertes->count() }} {{ $alertes->count() > 1 ? 'notifications' : 'notification' }}</span>
                    </a>
                @else
                    <a class="btn secondary" href="{{ route('register') }}">Créer un compte</a>
                @endauth

            </div>

            <div class="hero-art">

                <div class="window"></div>

                <strong>
                    Un espace adapté à chaque idée.
                </strong>

            </div>

        </div>

    </section>

    <div class="container">

        @auth
            @include('compte')
        @endauth

        {{-- Liste des salles --}}
        <section class="section" id="espaces">

            <div class="eyebrow">
                Nos espaces
            </div>

            <h2>Choisissez votre salle</h2>

            @include('calendrier')

            <div class="cards">

                @forelse ($salles as $salle)

                    <article class="card">

                        @if ($salle->a_photo)
                            <img class="room-img" data-photo-salle
                                 src="{{ route('salles.photo', $salle) }}"
                                 alt="{{ $salle->nom }}"
                                 loading="lazy" decoding="async">
                        @else
                            <div class="room-img empty-photo">Photo à venir</div>
                        @endif

                        <span class="status {{ $plages[$salle->nom] ? 'available' : 'declined' }}">
                            {{ $plages[$salle->nom] ? 'Créneaux libres' : 'Aucun créneau' }}
                        </span>

                        <h3>
                            {{ $salle->nom }}
                        </h3>

                        <strong>

                            @if ($salle->tarif_15min !== null)

                                {{ number_format($salle->tarif_15min, 2, ',', ' ') }}
                                MAD / 15 min

                            @else

                                Tarif non défini

                            @endif

                        </strong>

                        <p>
                            {{ $salle->description }}
                        </p>

                        <div class="meta">

                            👥 {{ $salle->capacite }} personnes

                            @if ($salle->equipements)

                                · {{ $salle->equipements }}

                            @endif

                        </div>

                        <div class="slots">
                            @foreach ($plages[$salle->nom] as [$debut, $fin])
                                <a href="{{ auth()->check() ? route('client', ['jour' => $jour, 'places' => $places, 'outil' => $outil, 'piece' => $salle->id, 'debut' => $debut]).'#reservation' : route('login') }}"
                                   aria-label="{{ $salle->nom }} de {{ $debut }} à {{ $fin }}">
                                    {{ $debut }} – {{ $fin }}
                                </a>
                            @endforeach
                        </div>
                        @guest

                            <p>

                                <a class="btn"
                                   href="{{ route('login') }}">
                                    Se connecter pour réserver
                                </a>

                            </p>

                        @endguest

                    </article>

                @empty

                    <p>
                        Aucune salle ne correspond à ces critères.
                    </p>

                @endforelse

            </div>

        </section>

        @auth
            @include('reservation.formulaire')
        @endauth

    </div>

@endsection

@push('scripts')
    <script src="{{ asset('js/photos.js') }}" defer></script>
    @auth
        <script src="{{ asset('js/equipements.js') }}" defer></script>
        <script src="{{ asset('js/reservation.js') }}" defer></script>
    @endauth
@endpush
