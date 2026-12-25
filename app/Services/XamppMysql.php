<?php

namespace App\Services;

use Illuminate\Database\Connection;
use PDOException;
use Symfony\Component\Process\Process;

final class XamppMysql
{
    /** Connexion partagée par roomly:setup et serve en environnement local. */
    public static function connecter(Connection $base, callable $message): void
    {
        try {
            $base->getPdo();
            return;
        } catch (PDOException $e) {
            if (PHP_OS_FAMILY !== 'Windows' || !config('database.xampp.auto_start')
                || !self::demarragePossible($base->getConfig(), (int) ($e->errorInfo[1] ?? $e->getCode()))) {
                throw $e;
            }
            $racine = (string) config('database.xampp.path');
            if (!preg_match('~^[A-Za-z]:[\\\\/]~', $racine) || !is_file($racine.'/mysql/bin/mysqld.exe')
                || !is_readable($racine.'/mysql/bin/my.ini')) {
                $message('XAMPP introuvable. Vérifiez XAMPP_PATH dans .env.');
                throw $e;
            }
            $ini = file_get_contents($racine.'/mysql/bin/my.ini');
            if (self::portServeur($ini) !== (int) $base->getConfig('port')) {
                $message('DB_PORT ne correspond pas au port [mysqld] de mysql/bin/my.ini.');
                throw $e;
            }

            $message('Démarrage de MySQL avec XAMPP…');
            if (!self::demarrer($racine)) {
                $message('Démarrage automatique indisponible. Utilisez le panneau XAMPP.');
                throw $e;
            }
        }

        // Réessayer uniquement les refus de connexion. L'erreur 1049 est gérée par roomly:setup.
        $limite = microtime(true) + 15;
        do {
            usleep(250000);
            try {
                $base->getPdo();
                return;
            } catch (PDOException $e) {
                if (!in_array((int) ($e->errorInfo[1] ?? $e->getCode()), [2002, 2003], true)) {
                    throw $e;
                }
            }
        } while (microtime(true) < $limite);
        throw $e;
    }

    public static function demarragePossible(array $config, int $erreur): bool
    {
        return in_array($erreur, [2002, 2003], true) && self::connexionLocale($config);
    }

    public static function connexionLocale(array $config): bool
    {
        return in_array($config['host'] ?? null, ['127.0.0.1', 'localhost'], true)
            && empty($config['unix_socket']);
    }

    public static function portServeur(string $ini): ?int
    {
        $serveur = false;
        $port = null;
        foreach (preg_split('/\R/', $ini) as $ligne) {
            if (preg_match('/^\s*\[([^]]+)\]/', $ligne, $section)) {
                $serveur = strtolower(trim($section[1])) === 'mysqld';
            } elseif ($serveur && preg_match('/^\s*port\s*=\s*(\d+)\s*(?:[#;].*)?$/i', $ligne, $valeur)) {
                $port = (int) $valeur[1];
            }
        }
        return $port;
    }

    private static function demarrer(string $racine): bool
    {
        // Le chemin est le dossier de travail, jamais du code PowerShell.
        $script = <<<'PS'
            $ErrorActionPreference = 'Stop'
            $racine = (Get-Location).Path
            $exe = Join-Path $racine 'mysql\bin\mysqld.exe'
            $actif = Get-Process -Name mysqld -ErrorAction SilentlyContinue | Where-Object { $_.Path -eq $exe }
            if (!$actif) {
                Start-Process -FilePath $exe -WorkingDirectory $racine -WindowStyle Hidden -ArgumentList '--defaults-file=mysql\bin\my.ini','--standalone','--bind-address=127.0.0.1'
            }
            PS;
        $powershell = getenv('SystemRoot').'\System32\WindowsPowerShell\v1.0\powershell.exe';
        try {
            $process = new Process([$powershell, '-NoProfile', '-NonInteractive', '-Command', $script], $racine);
            $process->setTimeout(10)->run();
            return $process->isSuccessful();
        } catch (\RuntimeException|\LogicException) {
            return false;
        }
    }
}
