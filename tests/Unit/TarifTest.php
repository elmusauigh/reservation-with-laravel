<?php

namespace Tests\Unit;

use App\Models\Reservation;
use PHPUnit\Framework\TestCase;

class TarifTest extends TestCase
{
    public function test_montant_en_centimes_pour_sept_quarts_d_heure(): void
    {
        $r = new Reservation();
        $r->setRawAttributes([
            'heure_debut' => '09:15:00', 'heure_fin' => '11:00:00',
            'statut' => 'Confirmée', 'tarif_15min' => '34.99',
        ]);
        $this->assertSame(7, $r->nombreTranches());
        $this->assertSame(24493, $r->totalCentimes());
    }
}
