<section class="section" id="demandes">
    <div class="panel">
        <h2>Demandes de réservation reçues</h2>
        @if (session('decision'))
            <p class="notice success" role="status">{{ session('decision') }}</p>
        @endif
        <form method="GET" action="{{ route('owner') }}#demandes" class="filters">
            <label class="field">Recherche
                <input type="search" name="q" placeholder="Client, salle, objet…" value="{{ $q }}">
            </label>
            <label class="field">Statut
                <select name="statut">
                    <option value="">Tous</option>
                    @foreach (array_keys($statuts) as $option)
                        <option @selected($option === $statut)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Date<input type="date" name="date" value="{{ $date }}"></label>
            <button class="btn" type="submit">Filtrer</button>
            <a class="btn secondary" href="{{ route('owner') }}#demandes">Réinitialiser</a>
        </form>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Client</th><th>Salle</th><th>Date</th><th>Horaire</th>
                        <th>Total</th><th>Statut</th><th>Décision</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($demandes as $r)
                    <tr id="reservation-{{ $r->id }}">
                        <td>
                            <strong>{{ $r->nom }}</strong>
                            <small>{{ $r->email }}</small>
                            <small>{{ $r->telephone }}</small>
                            @if ($r->justificatif)
                                <a class="btn secondary voir-justificatif" aria-haspopup="dialog"
                                   href="{{ route('justificatifs.show', ['reservation' => $r->id, 'apercu' => 1]) }}"
                                   data-type="{{ $r->justificatif->mime }}" data-carte="{{ $r->justificatif->id_carte }}"
                                   data-client="{{ $r->nom }}">Voir le justificatif</a>
                            @endif
                        </td>
                        <td>
                            {{ $r->salle }}<small>{{ $r->participants }} pers.</small>
                            <details>
                                <summary>Détails n° {{ $r->id }}</summary>
                                {{ $r->objet }}<br>{{ $r->equipements }}<br>{{ $r->informations }}
                            </details>
                        </td>
                        <td>{{ $r->date_reservation->format('d/m/Y') }}</td>
                        <td>{{ substr($r->heure_debut, 0, 5) }}–{{ substr($r->heure_fin, 0, 5) }}</td>
                        <td class="total-reservation">
                            @if ($r->totalCentimes() !== null)
                                <strong>{{ number_format($r->totalCentimes() / 100, 2, ',', ' ') }} MAD</strong>
                                @if ($r->statut === 'En attente')
                                    <small>Estimation</small>
                                @endif
                            @else
                                {{ in_array($r->statut, \App\Models\Reservation::OCCUPE, true) ? 'Tarif non défini' : '—' }}
                            @endif
                        </td>
                        <td>
                            <span class="status {{ $statuts[$r->statut] ?? '' }}">{{ $r->statut }}</span>
                            <small>{{ $r->motif_refus }}</small>
                        </td>
                        <td>
                            @if ($r->statut === 'En attente')
                                <form method="POST" class="decisions"
                                      action="{{ route('reservations.decision', ['reservation' => $r->id, 'page' => $demandes->currentPage(), 'q' => $q, 'statut' => $statut, 'date' => $date]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="version" value="{{ $r->version() }}">
                                    <input name="motif" aria-label="Motif du refus" placeholder="Motif du refus (facultatif)" maxlength="300">
                                    <button class="btn" name="action" value="approve">Confirmer</button>
                                    <button class="btn declined" name="action" value="reject">Refuser</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Aucune demande pour cette sélection.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($demandes->hasPages())
            <nav class="filters" aria-label="Pagination des demandes">
                @if ($demandes->previousPageUrl())
                    <a href="{{ $demandes->previousPageUrl() }}">← Précédente</a>
                @endif
                <span>Page {{ $demandes->currentPage() }} sur {{ $demandes->lastPage() }} · {{ $demandes->total() }} demandes</span>
                @if ($demandes->nextPageUrl())
                    <a href="{{ $demandes->nextPageUrl() }}">Suivante →</a>
                @endif
            </nav>
        @endif
    </div>
</section>

<dialog id="justificatif" aria-labelledby="titre-justificatif">
    <header>
        <div>
            <h2 id="titre-justificatif">Justificatif d’identité</h2>
            <span id="identite-client"></span>
        </div>
        <form method="dialog"><button class="btn secondary" autofocus>Fermer</button></form>
    </header>
    <div id="apercu-document"></div>
    <a id="copie-document">Télécharger la copie</a>
</dialog>
