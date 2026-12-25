<section id="compte" class="section" aria-labelledby="titre-compte">
    <div class="panel account-panel">
        <header class="account-header">
            <div>
                <div class="eyebrow">Mon compte</div>
                <h2 id="titre-compte">Mes réservations <span>({{ $reservations->total() }})</span></h2>
            </div>
            <div class="account-identity">
                <strong>{{ $client->nom }}</strong>
                <span>{{ $client->email }}</span>
            </div>
        </header>

        <div id="alertes-client" aria-live="polite" data-compte="{{ $client->id }}"
             data-url="{{ route('notifications.index') }}">@include('notifications')</div>

        @include('reservation.confirmation')
        @error('compte')
            <p class="notice error" role="alert">{{ $message }}</p>
        @enderror

        @forelse ($reservations as $reservation)
            @php
                $statut = $reservation->statut;
                $couleur = match ($statut) {
                    'Confirmée' => 'available',
                    'En attente' => 'pending',
                    'Refusée' => 'declined',
                    default => 'cancelled',
                };
                $total = $reservation->totalCentimes();
            @endphp

            <article class="account-booking" id="reservation-{{ $reservation->id }}">
                <div class="booking-slot">
                    <time datetime="{{ $reservation->date_reservation->toDateString() }}">
                        {{ $reservation->date_reservation->format('d/m/Y') }}
                    </time>
                    <small>{{ substr($reservation->heure_debut, 0, 5) }} – {{ substr($reservation->heure_fin, 0, 5) }}</small>
                </div>

                <div class="booking-room">
                    <h3>{{ $reservation->salle }}</h3>
                    <span>{{ $reservation->objet }}</span>
                    <small>
                        N° {{ $reservation->id }} · {{ $reservation->participants }}
                        {{ $reservation->participants > 1 ? 'participants' : 'participant' }}
                    </small>
                </div>

                <div class="booking-state">
                    <span class="status {{ $couleur }}">{{ $statut }}</span>
                    @if ($statut === 'Refusée' && $reservation->motif_refus)
                        <small>Motif du refus · {{ $reservation->motif_refus }}</small>
                    @endif
                </div>

                @if (in_array($statut, ['En attente', 'Confirmée'], true))
                    <div class="booking-amount total-reservation">
                        <small>{{ $statut === 'En attente' ? 'Total estimé' : 'Total' }}</small>
                        @if ($total !== null)
                            <strong>{{ number_format($total / 100, 2, ',', ' ') }} MAD</strong>
                        @else
                            <span>Tarif non défini</span>
                        @endif
                    </div>
                @endif

                @if ($statut === 'Confirmée')
                    <form class="booking-document" method="get" action="{{ route('reservation.pdf', $reservation->id) }}"
                          data-document="{{ route('reservation.document', $reservation->id) }}">
                        <button type="submit" class="btn secondary booking-download"
                                aria-label="Télécharger {{ $reservation->tarif_15min === null ? 'la confirmation' : 'la facture' }} PDF de la réservation n° {{ $reservation->id }}">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>
                            </svg>
                            {{ $reservation->tarif_15min === null ? 'Confirmation PDF' : 'Facture PDF' }}
                        </button>
                        <small role="status"></small>
                    </form>
                @endif
                @if ($reservation->modifiable())
                    <div class="booking-actions">
                        <a class="btn secondary" href="{{ route('client', ['edit' => $reservation->id]) }}#reservation">Modifier</a>
                        <details>
                            <summary>Annuler</summary>
                            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn declined" type="submit">Confirmer l’annulation</button>
                            </form>
                        </details>
                    </div>
                @endif
            </article>
        @empty
            <p class="account-empty">
                @if ($reservations->total() === 0)
                    Vous n’avez pas encore de réservation.
                    <a href="#espaces">Découvrir les salles</a>
                @else
                    <a href="{{ $reservations->url(1) }}">Revenir à la première page</a>
                @endif
            </p>
        @endforelse

        @if ($reservations->hasPages() && $reservations->isNotEmpty())
            <nav class="booking-pages" aria-label="Pages de mes réservations">
                @if ($reservations->previousPageUrl())
                    <a rel="prev" href="{{ $reservations->previousPageUrl() }}">← Précédente</a>
                @endif
                <span>Page {{ $reservations->currentPage() }} sur {{ $reservations->lastPage() }}</span>
                @if ($reservations->nextPageUrl())
                    <a rel="next" href="{{ $reservations->nextPageUrl() }}">Suivante →</a>
                @endif
            </nav>
        @endif
    </div>
</section>

@push('scripts')
    <script src="{{ asset('js/notifications.js') }}" defer></script>
    <script src="{{ asset('js/telechargement.js') }}" defer></script>
@endpush
