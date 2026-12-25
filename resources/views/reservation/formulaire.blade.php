@php
    $champ = function ($cle, $defaut = '') {
        $valeur = old($cle, $defaut);
        return is_scalar($valeur) ? $valeur : '';
    };
    $choix = (array) old('equipment', session()->hasOldInput('objet') ? [] : $formulaire['equipment']);
@endphp

<section class="section" id="reservation">
    <div class="section-head">
        <div class="eyebrow">Votre demande</div>
        <h2>{{ $edition ? 'Modifier la réservation n° '.$edition->id : 'Réserver une salle' }}</h2>
    </div>
    <div class="booking">
        <aside class="info">
            <h2>Comment réserver ?</h2>
            <ol>
                <li>Choisissez une salle et le nombre de participants.</li>
                <li>Sélectionnez un jour et les heures de début et de fin, à l’heure de Casablanca.</li>
                <li>Précisez les équipements souhaités. {{ $preuve ? 'Votre justificatif est déjà enregistré.' : 'Joignez votre justificatif pour cette première demande.' }}</li>
                <li>Envoyez la demande au propriétaire.</li>
            </ol>
            <p>Suivez la décision dans <a href="#compte">Mon compte</a>. Après confirmation, vous pourrez télécharger votre PDF.</p>
        </aside>
        <form class="form-card" enctype="multipart/form-data" method="POST"
              data-horaires="{{ route('disponibilites') }}"
              action="{{ $edition ? route('reservations.update', $edition) : route('reservations.store') }}">
            @csrf
            <input type="hidden" name="edit" value="{{ $edition?->id ?? 0 }}">
            @if ($edition)
                @method('PUT')
                <input type="hidden" name="version" value="{{ $edition->version() }}">
                <div class="notice edit-notice">
                    La modification remet la demande en attente de validation.
                    <a class="btn" href="{{ route('client') }}#compte">Quitter</a>
                </div>
            @endif
            @if ($errors->any() && !$errors->has('compte'))
                <div class="notice error" role="alert">
                    @foreach ($errors->all() as $erreur)
                        <div>{{ $erreur }}</div>
                    @endforeach
                    @unless ($preuve)
                        Sélectionnez à nouveau votre justificatif.
                    @endunless
                </div>
            @endif
            <div class="form-grid">
                <label class="field">Nom complet <input value="{{ $client->nom }}" readonly></label>
                <label class="field">Adresse e-mail <input value="{{ $client->email }}" readonly></label>
                <label class="field full">Objet de la réunion *
                    <input name="objet" maxlength="255" required placeholder="Ex. Réunion de projet"
                           value="{{ $champ('objet', $edition?->objet) }}">
                </label>
                <label class="field">Salle souhaitée *
                    <select id="salle" name="salle" required>
                        <option value="">Choisir une salle</option>
                        @foreach ($catalogue as $piece)
                            <option value="{{ $piece->nom }}" data-capacite="{{ $piece->capacite }}"
                                    data-tarif="{{ $piece->tarif_15min }}" data-equipements="{{ $piece->equipements }}"
                                    @selected($champ('salle', $formulaire['salle']) === $piece->nom)>
                                {{ $piece->nom }} · {{ $piece->capacite }} places
                            </option>
                        @endforeach
                    </select>
                </label>
                <div class="field">
                    <label for="participants">Participants *</label>
                    <input type="number" id="participants" name="participants" min="1" required
                           value="{{ $champ('participants', $formulaire['participants']) }}">
                    <small id="aide-places">Selon la capacité de la salle.</small>
                </div>
                <div id="champ-mois" hidden>
                    <label for="mois">Mois de réservation *</label>
                    <input type="month" id="mois" min="{{ substr($dateMin, 0, 7) }}">
                </div>
                <div class="field">
                    <label for="date_reservation">Date de réservation *</label>
                    <input type="date" id="date_reservation" name="date_reservation" required min="{{ $dateMin }}"
                           value="{{ $champ('date_reservation', $formulaire['date_reservation']) }}">
                    <small id="aide-date" role="status">Choisissez une date disponible.</small>
                </div>
                @foreach (['heure_debut' => 'Début', 'heure_fin' => 'Fin'] as $cle => $libelle)
                    <div class="field">
                        <label for="{{ $cle }}">{{ $libelle }} *</label>
                        <select id="{{ $cle }}" name="{{ $cle }}" required>
                            <option value="">Choisir une heure</option>
                            @for ($minute = 0; $minute < 1440; $minute += 15)
                                @php($heure = \App\Services\Disponibilites::heure($minute))
                                <option value="{{ $heure }}" @selected($champ($cle, $formulaire[$cle]) === $heure)>{{ $heure }}</option>
                            @endfor
                        </select>
                        <small id="{{ $cle === 'heure_debut' ? 'aide-debut' : 'aide-fin' }}" role="status"></small>
                    </div>
                @endforeach
                <output id="prix-reservation" for="salle heure_debut heure_fin" hidden aria-live="polite">
                    <span>Total estimé <small id="detail-prix"></small></span>
                    <strong id="prix-total"></strong>
                </output>
                <div class="field full" role="group" aria-labelledby="titre-equipements">
                    <div class="equipment-heading">
                        <strong id="titre-equipements">Équipements souhaités</strong>
                        <label class="equipment-all" hidden><input type="checkbox" id="tous-equipements"> Tous</label>
                    </div>
                    <small id="aide-equipements"></small>
                    <div class="equipment-options">
                        @foreach (\App\Models\Salle::EQUIPEMENTS as $item)
                            <label><input type="checkbox" name="equipment[]" value="{{ $item }}" @checked(in_array($item, $choix, true))> {{ $item }}</label>
                        @endforeach
                    </div>
                </div>
                <label class="field full">Téléphone (facultatif)
                    <input type="tel" autocomplete="tel" name="telephone" maxlength="25" value="{{ $champ('telephone', $edition?->telephone) }}">
                </label>
                <fieldset class="field full identity">
                    <legend>Justificatif d’identité</legend>
                    @if ($preuve)
                        <p>Votre numéro de carte et votre justificatif seront réutilisés automatiquement.</p>
                        <details @if ($errors->has('id_carte') || $errors->has('fichier')) open @endif>
                            <summary>Remplacer mon justificatif</summary>
                            <p>Pour le remplacer, renseignez le numéro de carte et joignez le nouveau document.</p>
                    @else
                        <p>Le propriétaire utilise ce document pour vérifier votre identité.</p>
                    @endif
                    <label for="id_carte">Numéro de carte d’identité {{ $preuve ? '' : '*' }}</label>
                    <input id="id_carte" name="id_carte" maxlength="50" autocomplete="off" @required(!$preuve)>
                    <label for="fichier">Document {{ $preuve ? '' : '*' }}</label>
                    <input type="file" name="fichier" id="fichier" accept="application/pdf,image/jpeg,image/png" @required(!$preuve)>
                    <small>PDF, JPG ou PNG · 5 Mo maximum</small>
                    @if ($preuve)
                        </details>
                    @endif
                </fieldset>
                <label class="field full">Informations complémentaires
                    <textarea name="informations" maxlength="5000">{{ $champ('informations', $edition?->informations) }}</textarea>
                </label>
            </div>
            <p class="note">* Champs obligatoires. La disponibilité sera vérifiée à l’envoi.</p>
            <button class="btn" type="submit">{{ $edition ? 'Enregistrer les modifications' : 'Envoyer ma demande' }}</button>
        </form>
    </div>
</section>
