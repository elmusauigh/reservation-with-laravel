<?php

use App\Models\Salle;
use App\Models\User;
use App\Services\XamppMysql;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

// Ne lancer ni migration ni seeder au démarrage du serveur de développement.
Event::listen(CommandStarting::class, function (CommandStarting $event) {
    if ($event->command !== 'serve' || !app()->environment('local')
        || PHP_OS_FAMILY !== 'Windows' || !config('database.xampp.auto_start')
        || !in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
        return;
    }

    $base = DB::connection();
    if (!XamppMysql::connexionLocale($base->getConfig())) {
        return;
    }

    try {
        XamppMysql::connecter($base, fn (string $texte) => $event->output->writeln($texte));
    } catch (PDOException $e) {
        $message = match ((int) ($e->errorInfo[1] ?? $e->getCode())) {
            1049 => 'Base introuvable. Lancez composer setup avant la première utilisation.',
            1044, 1045 => 'Accès MySQL refusé. Vérifiez les identifiants et les droits dans .env.',
            default => extension_loaded('pdo_mysql')
                ? 'MySQL indisponible. Vérifiez XAMPP et le port configuré dans .env.'
                : 'Activez pdo_mysql dans le php.ini utilisé par le terminal.',
        };
        $event->output->writeln("<comment>{$message}</comment>");
    } finally {
        // Le serveur HTTP ouvre ses propres connexions dans un processus distinct.
        $base->disconnect();
    }
});

Artisan::command('roomly:setup', function () {
    if (!app()->environment('local')) {
        $this->error('Cette commande prépare une installation locale uniquement.');
        return 1;
    }
    if (!config('app.key') && $this->call('key:generate') !== 0) {
        return 1;
    }
    $connexion = config('database.default');
    if (in_array($connexion, ['mysql', 'mariadb'], true)) {
        if (!extension_loaded('pdo_mysql')) {
            $this->error('Activez pdo_mysql dans le php.ini utilisé par le terminal (php --ini).');
            return 1;
        }

        $base = DB::connection();
        $nom = $base->getDatabaseName();
        if (!is_string($nom) || trim($nom) === '') {
            $this->error('Renseignez DB_DATABASE dans .env, par exemple roomly.');
            return 1;
        }
        try {
            // Une base existante doit fonctionner même sans droit CREATE DATABASE.
            XamppMysql::connecter($base, fn (string $texte) => $this->line($texte));
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? $e->getCode());
            if ($code !== 1049) {
                $this->error(in_array($code, [1044, 1045], true)
                    ? 'Accès MySQL refusé. Vérifiez DB_USERNAME, DB_PASSWORD et les droits du compte.'
                    : 'Connexion MySQL impossible. Démarrez MySQL dans XAMPP et vérifiez DB_HOST et DB_PORT.');
                return 1;
            }

            // Erreur 1049 : se connecter au même serveur sans sélectionner de base.
            $serveur = DB::build(array_replace($base->getConfig(), [
                'name' => 'roomly_setup', 'database' => '', 'url' => null,
            ]));
            try {
                $serveur->getSchemaBuilder()->createDatabase($nom);
                $this->info("Base MySQL « {$nom} » créée.");
            } catch (PDOException $creation) {
                // Une autre installation a pu créer la base entre les deux appels.
                if ((int) ($creation->errorInfo[1] ?? $creation->getCode()) !== 1007) {
                    $this->error("Impossible de créer « {$nom} ». Vérifiez le nom et le droit CREATE du compte MySQL.");
                    return 1;
                }
            } finally {
                DB::purge('roomly_setup');
            }
            DB::purge($connexion);
        }
    } elseif ($connexion === 'sqlite') {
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
