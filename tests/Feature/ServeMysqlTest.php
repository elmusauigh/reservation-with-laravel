<?php

namespace Tests\Feature;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use PDOException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class ServeMysqlTest extends TestCase
{
    private function lancer(string $commande = 'serve'): string
    {
        $sortie = new BufferedOutput();
        Event::dispatch(new CommandStarting($commande, new ArrayInput([]), $sortie));
        return $sortie->fetch();
    }

    public function test_aucune_connexion_hors_du_serveur_mysql_local(): void
    {
        DB::shouldReceive('connection')->never();
        config(['database.default' => 'mysql', 'database.xampp.auto_start' => true]);
        $this->app['env'] = 'production';
        $this->lancer();
        $this->app['env'] = 'local';
        $this->lancer('route:list');
        config(['database.xampp.auto_start' => false]);
        $this->lancer();
        config(['database.default' => 'sqlite', 'database.xampp.auto_start' => true]);
        $this->lancer();
    }

    public function test_serve_reutilise_mysql_et_libere_la_connexion_de_controle(): void
    {
        $base = $this->simulerMysql();
        $base->shouldReceive('getPdo')->once();
        $base->shouldReceive('disconnect')->once();
        $this->assertSame('', $this->lancer());
    }

    public function test_serve_ne_cree_pas_une_base_absente(): void
    {
        $base = $this->simulerMysql();
        $base->shouldReceive('getPdo')->once()->andThrow(new PDOException('Base inconnue', 1049));
        $base->shouldReceive('disconnect')->once();
        $this->assertStringContainsString('composer setup', $this->lancer());
    }

    private function simulerMysql()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Le démarrage de XAMPP est réservé à Windows.');
        }
        $this->app['env'] = 'local';
        config(['database.default' => 'mysql', 'database.xampp.auto_start' => true]);
        $base = Mockery::mock(Connection::class);
        $base->shouldReceive('getConfig')->andReturn(['host' => '127.0.0.1']);
        DB::shouldReceive('connection')->once()->andReturn($base);
        return $base;
    }
}
