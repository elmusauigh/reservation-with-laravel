<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Database\UniqueConstraintViolationException;

class AuthController extends Controller
{
    // =====================================
    // 1. AFFICHER LE FORMULAIRE INSCRIPTION
    // =====================================

    public function showRegister()
    {
        return view('auth.inscription');
    }

    // =====================================
    // 2. INSCRIPTION
    // =====================================

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        try {

            User::create([
                'nom' => $data['nom'],
                'email' => $data['email'],
                'mot_de_passe' => $data['mot_de_passe'],
            ]);

        } catch (UniqueConstraintViolationException $exception) {

            return back()
                ->withErrors([
                    'email' => 'Cette adresse email existe déjà.',
                ])
                ->withInput(
                    $request->only('nom', 'email')
                );
        }

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Votre compte a été créé avec succès ! Vous pouvez maintenant vous connecter.'
            );
    }

    // =====================================
    // 3. AFFICHER LE FORMULAIRE CONNEXION
    // =====================================

    public function showLogin()
    {
        return view('auth.connexion');
    }

    // =====================================
    // 4. CONNEXION
    // =====================================

    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        // Limiter les tentatives de connexion

        $key = 'login:' . $data['email'] . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {

            $seconds = RateLimiter::availableIn($key);

            $minutes = (int) ceil($seconds / 60);

            return back()
                ->withErrors([
                    'email' => "Trop de tentatives. Réessayez dans $minutes minute(s).",
                ])
                ->withInput(
                    $request->only('email')
                );
        }

        // Préparer les identifiants

        $credentials = [
            'email' => $data['email'],
            'password' => $data['mot_de_passe'],
        ];

        // Vérifier les identifiants

        if (Auth::attempt($credentials)) {

            // Réinitialiser les tentatives

            RateLimiter::clear($key);

            // Régénérer la session

            $request->session()->regenerate();

            // Récupérer l'utilisateur connecté

            $user = Auth::user();

            // Redirection propriétaire

            if ($user->is_owner) {

                return redirect()
                    ->route('owner')
                    ->with(
                        'success',
                        'Bienvenue dans votre administration.'
                    );
            }

            // Redirection client

            return redirect()
                ->route('client')
                ->with(
                    'success',
                    'Connexion réussie.'
                );
        }

        // Identifiants incorrects

        RateLimiter::hit($key, 900);

        return back()
            ->withErrors([
                'email' => 'Adresse email ou mot de passe incorrect.',
            ])
            ->withInput(
                $request->only('email')
            );
    }

    // =====================================
    // 5. DÉCONNEXION
    // =====================================

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->route('client')
            ->with(
                'success',
                'Vous êtes déconnecté avec succès.'
            );
    }
}