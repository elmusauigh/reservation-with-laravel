@extends('layouts.app')

@section('title', 'Inscription')

@section('content')

<div class="success-page">

    <div class="success-card">

        <div class="success-logo">
            Room<span>ly</span>
        </div>

        <h1>Créer un compte</h1>

        <p>
            Inscrivez-vous pour accéder à votre espace Roomly.
        </p>

        {{-- Affichage des erreurs --}}

        @if ($errors->any())

            <div class="notice error" role="alert">

                @foreach ($errors->all() as $error)

                    <p>{{ $error }}</p>

                @endforeach

            </div>

        @endif

        {{-- Formulaire --}}

        <form method="POST"
              action="{{ route('register.store') }}">

            @csrf

            {{-- Nom --}}

            <div class="field">

                <label for="nom">
                    Nom complet *
                </label>

                <input
                    type="text"
                    id="nom"
                    name="nom"
                    value="{{ old('nom') }}"
                    placeholder="Votre nom complet"
                    maxlength="100"
                    autocomplete="name"
                    required
                >

            </div>

            {{-- Email --}}

            <div class="field">

                <label for="email">
                    Adresse email *
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="nom@exemple.com"
                    maxlength="150"
                    autocomplete="email"
                    required
                >

            </div>

            {{-- Mot de passe --}}

            <div class="field">

                <label for="mot_de_passe">
                    Mot de passe *
                </label>

                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    placeholder="Minimum 8 caractères"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

            </div>

            {{-- Confirmation --}}

            <div class="field">

                <label for="confirmation">
                    Confirmer le mot de passe *
                </label>

                <input
                    type="password"
                    id="confirmation"
                    name="confirmation"
                    placeholder="Confirmez votre mot de passe"
                    autocomplete="new-password"
                    required
                >

            </div>

            <button class="btn" type="submit">
                Créer mon compte
            </button>

        </form>

        <p>

            Vous avez déjà un compte ?

            <a href="{{ route('login') }}">
                Se connecter
            </a>

        </p>

        <a href="{{ route('client') }}"
           class="success-btn">

            Retour à l'accueil

        </a>

    </div>

</div>

@endsection