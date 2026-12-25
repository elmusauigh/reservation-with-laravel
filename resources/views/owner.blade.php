@extends('layouts.app')

@section('title', 'Administration')

@section('content')
<div class="container">
    <section class="admin-hero" id="dashboard">
        <div class="eyebrow">Espace propriétaire</div>
        <h1>Tableau de bord</h1>
        <p>Bienvenue, {{ auth()->user()->nom }}. Consultez les demandes et gérez vos salles.</p>
        <nav class="admin-links" aria-label="Administration">
            <a href="#demandes">Demandes ({{ $pending }} en attente)</a>
            <a href="#salles">Mes salles</a>
            <a href="{{ route('owner') }}#ajouter">Ajouter une salle</a>
            <a href="#revenus">Revenus et statistiques</a>
            <a href="{{ route('client') }}">Voir le site client ↗</a>
        </nav>
        @if ($errors->any())
            <div class="notice error" role="alert">
                @foreach ($errors->all() as $erreur)
                    <div>{{ $erreur }}</div>
                @endforeach
            </div>
        @endif
    </section>
    @include('admin.statistiques')
    @include('admin.salles')
    @include('admin.demandes')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/equipements.js') }}" defer></script>
    <script src="{{ asset('js/justificatif.js') }}" defer></script>
@endpush
