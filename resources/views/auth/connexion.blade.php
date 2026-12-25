@extends('layouts.app')

@section('title', 'Connexion')

@section('content')

<div class="success-page login-page">

    <div class="success-card">

        <h1>Connexion</h1>

        @if (session('success'))
            <div class="notice success" role="status">{{ session('success') }}</div>
        @else
            <p>Connectez-vous pour gérer vos réservations.</p>
        @endif

        @if ($errors->any())
            <div class="notice error" role="alert" id="login-errors">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email"
                       value="{{ old('email') }}" placeholder="nom@exemple.com"
                       autocomplete="username" maxlength="150" required
                       @error('email') aria-describedby="login-errors" @enderror>
            </div>

            <div class="field">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe"
                       autocomplete="current-password" required
                       @error('mot_de_passe') aria-describedby="login-errors" @enderror>
            </div>

            <button class="btn" type="submit">Se connecter</button>
        </form>

        <p>
            Vous n'avez pas encore de compte ?
            <a href="{{ route('register') }}">
                Créer un compte
            </a>

        </p>

        <a href="{{ route('client') }}">Retour à l'accueil</a>

    </div>

</div>

@endsection
