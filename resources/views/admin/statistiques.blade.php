<section class="stats" aria-label="Vue d’ensemble">
    <div class="panel"><strong>{{ $salles->count() }}</strong>Salles enregistrées</div>
    <div class="panel"><strong>{{ $pending }}</strong>Demandes à traiter</div>
    <div class="panel"><strong>{{ $ouvertes }}</strong>Salles ouvertes à la réservation</div>
</section>

<section class="panel revenue" id="revenus">
    <div class="revenue-total">
        <h2>Revenus totaux</h2>
        <strong>{{ number_format($revenuTotal / 100, 2, ',', ' ') }} MAD</strong>
        <p>Montant des réservations confirmées, toutes dates confondues.</p>
        @if ($sansTarif)
            <small>Réservations sans tarif exclues du total · {{ $sansTarif }}</small>
        @endif
    </div>
    <div>
        <h3>Revenus par salle</h3>
        @forelse ($revenus as $nom => $revenu)
            <div class="revenue-row">
                <span>{{ $nom }}
                    @if ($revenu['sans_tarif'])
                        <small>{{ $revenu['sans_tarif'] }} sans tarif</small>
                    @endif
                </span>
                <strong>{{ number_format($revenu['centimes'] / 100, 2, ',', ' ') }} MAD</strong>
                <div aria-hidden="true"><i style="width:{{ $revenuTotal ? 100 * $revenu['centimes'] / $revenuTotal : 0 }}%"></i></div>
            </div>
        @empty
            <p>Aucune salle enregistrée.</p>
        @endforelse
    </div>
</section>
<section class="panel metrics">
    <h2>Réservations par mois</h2>
    <p>Demandes confirmées sur le total des demandes, par date de réunion.</p>
    @foreach ($mois as $periode => [$total, $confirmees])
        <div>
            <time>{{ $periode }}</time>
            <span aria-hidden="true">
                <i style="width:{{ 100 * $total / $maximum }}%">
                    <b style="width:{{ $total ? 100 * $confirmees / $total : 0 }}%"></b>
                </i>
            </span>
            <strong>{{ $confirmees }} / {{ $total }}</strong>
        </div>
    @endforeach
</section>
