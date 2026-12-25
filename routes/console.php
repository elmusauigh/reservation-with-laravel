<?php

use App\Models\Salle;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('roomly:setup', function () {
    if (!app()->environment('local')) {
        $this->error('Cette commande prépare une installation locale uniquement.');
        return 1;
    }
    if (!config('app.key') && $this->call('key:generate') !== 0) {
        return 1;
    }
    if (config('database.default') === 'sqlite') {
        $fichier = config('database.connections.sqlite.database');
        if ($fichier !== ':memory:' && !is_file($fichier) && !touch($fichier)) {
            $this->error('Impossible de créer la base SQLite.');
            return 1;
        }
    }
    if ($this->call('migrate', ['--no-interaction' => true]) !== 0) {
        return 1;
    }
    if (!Salle::query()->exists() && $this->call('db:seed') !== 0) {
        return 1;
    }
    $this->info('Roomly est prêt. Lancez php artisan serve puis inscrivez-vous.');
    return 0;
})->purpose('Initialiser Roomly en local, sans remplacer la clé ni les salles existantes');

Artisan::command('roomly:owner {email}', function () {
    $compte = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();
    if (!$compte) {
        $this->error('Compte introuvable. Inscrivez-vous sur Roomly avant de lancer cette commande.');
        return 1;
    }
    if (!$compte->is_owner) {
        $compte->is_owner = true;
        $compte->saveOrFail();
    }
    $this->info('Accès propriétaire activé. Reconnectez-vous ou ouvrez /owner.');
    return 0;
})->purpose('Activer l’accès propriétaire pour un compte existant');
