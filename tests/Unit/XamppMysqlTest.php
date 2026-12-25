<?php

namespace Tests\Unit;

use App\Services\XamppMysql;
use PHPUnit\Framework\TestCase;

class XamppMysqlTest extends TestCase
{
    public function test_lit_uniquement_le_port_du_serveur_xampp(): void
    {
        $ini = "[client]\r\nport=3307\r\n[mysqld]\r\n#port=1234\r\n port = 3306 ; local\r\n[mysql]\r\nport=3308";
        $this->assertSame(3306, XamppMysql::portServeur($ini));
        $this->assertNull(XamppMysql::portServeur("[client]\nport=3306"));
    }

    public function test_seule_une_connexion_locale_indisponible_declenche_un_demarrage(): void
    {
        $local = ['host' => '127.0.0.1'];
        $this->assertTrue(XamppMysql::demarragePossible($local, 2002));
        $this->assertTrue(XamppMysql::demarragePossible(['host' => 'localhost'], 2003));
        $this->assertFalse(XamppMysql::demarragePossible(['host' => 'db.example.test'], 2002));
        $this->assertFalse(XamppMysql::demarragePossible($local + ['unix_socket' => '/tmp/mysql.sock'], 2002));
        foreach ([1044, 1045, 1049] as $code) {
            $this->assertFalse(XamppMysql::demarragePossible($local, $code));
        }
    }
}
