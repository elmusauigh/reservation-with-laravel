@extends('layouts.app')

@section('title', 'Confirmer la désactivation')

@section('content')
<div class="container">
    <section class="panel room-warning" aria-labelledby="titre-desactivation">
        <div class="eyebrow">Gestion des salles</div>
        <h1 id="titre-desactivation">Désactiver la salle « {{ $salle->nom }} » ?</h1>
        @if ($actualise)
            <p role="alert">Le planning ou la confirmation a changé. Vérifiez les informations à jour.</p>
        @endif
        <div class="notice">
            <strong>Réservations à venir</strong>
            <div>{{ $confirmees }} {{ $confirmees > 1 ? 'réservations confirmées' : 'réservation confirmée' }}</div>
            <div>{{ $attente }} {{ $attente > 1 ? 'demandes en attente' : 'demande en attente' }}</div>
            <div>Prochain créneau le {{ $prochaine->date_reservation->format('d/m/Y') }} à {{ substr($prochaine->heure_debut, 0, 5) }}.</div>
        </div>
        <p>La salle disparaîtra du catalogue. Les clients ne pourront plus la réserver.</p>
        <p><strong>Les réservations existantes seront conservées.</strong> Chaque client concerné recevra une notification dans « Mon compte » avec ses créneaux à venir.</p>
        @if ($edition)
            <p>La confirmation enregistrera aussi vos autres modifications.</p>
        @endif
        <form method="POST" action="{{ route($edition ? 'salles.update' : 'salles.active', $salle) }}">
            @csrf
            @method($edition ? 'PUT' : 'PATCH')
            @foreach ($data as $nom => $valeur)
                @if ($nom !== 'equipment')
                    <input type="hidden" name="{{ $nom }}" value="{{ $nom === 'active' ? 0 : $valeur }}">
                @endif
            @endforeach
            @foreach ($data['equipment'] ?? [] as $item)
                <input type="hidden" name="equipment[]" value="{{ $item }}">
            @endforeach
            <input type="hidden" name="confirmation" value="{{ $confirmation }}">
            <a class="btn secondary" href="{{ route('owner') }}#salles">Annuler</a>
            <button class="btn" type="submit">Désactiver quand même</button>
        </form>
    </section>
</div>
@endsection
