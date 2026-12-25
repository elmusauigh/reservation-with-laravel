<section class="admin-grid section">
    <div class="panel" id="salles">
        <h2>Mes salles</h2>
        @if (session('salle_message'))
            <p class="notice success" role="status">{{ session('salle_message') }}</p>
        @endif
        @forelse ($salles as $piece)
            <div class="room-row">
                <div>
                    <strong>{{ $piece->nom }}</strong>
                    <small>{{ $piece->capacite }} places · {{ $piece->equipements }}</small>
                    <small>{{ $piece->tarif_15min === null ? 'Tarif non défini' : number_format($piece->tarif_15min, 2, ',', ' ').' MAD / 15 min' }}</small>
                    <span class="status {{ $piece->active ? 'available' : 'declined' }}">{{ $piece->active ? 'Active' : 'Indisponible' }}</span>
                </div>
                <a class="btn secondary" href="{{ route('owner', ['modifier' => $piece->id]) }}#ajouter">Modifier</a>
                <form method="POST" enctype="multipart/form-data" action="{{ route('photos.store', $piece) }}" class="field photo-form">
                    @csrf
                    @if ($piece->a_photo)
                        <img src="{{ route('salles.photo', $piece) }}" alt="{{ $piece->nom }}" width="110" loading="lazy">
                    @endif
                    <label>Photo JPG ou PNG · 5 Mo maximum
                        <input type="file" accept="image/jpeg,image/png" name="photo" required>
                    </label>
                    <button class="btn secondary" type="submit">Enregistrer la photo</button>
                </form>
                <form method="POST" action="{{ route('salles.active', $piece) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn secondary" name="active" value="{{ $piece->active ? 0 : 1 }}">
                        {{ $piece->active ? 'Désactiver' : 'Activer' }}
                    </button>
                </form>
            </div>
        @empty
            <p>Ajoutez votre première salle pour ouvrir les réservations.</p>
        @endforelse
        <p class="note">Désactiver une salle empêche les nouvelles demandes et conserve les réservations existantes.</p>
    </div>

    <div class="panel" id="ajouter">
        <h2>{{ $edition ? 'Modifier la salle' : 'Ajouter une salle' }}</h2>
        @php
            $champ = fn ($nom, $defaut = '') => is_scalar(old($nom, $defaut)) ? old($nom, $defaut) : '';
            $choix = (array) old('equipment', session()->hasOldInput('nom') ? [] : ($edition?->listeEquipements() ?? []));
        @endphp
        <form method="POST" action="{{ $edition ? route('salles.update', $edition) : route('salles.store') }}">
            @csrf
            @if ($edition)
                @method('PUT')
            @endif
            <div class="form-grid">
                <label class="field full">Nom de la salle *
                    <input name="nom" required maxlength="100" placeholder="Ex. Salle Lumière" value="{{ $champ('nom', $edition?->nom) }}">
                </label>
                <label class="field">Capacité *
                    <input type="number" name="capacite" min="1" max="2147483647" required value="{{ $champ('capacite', $edition?->capacite) }}">
                </label>
                <label class="field">Disponibilité *
                    <select name="active" required>
                        <option value="1">Disponible</option>
                        <option value="0" @selected(!$champ('active', $edition?->active ?? true))>Indisponible</option>
                    </select>
                </label>
                <label class="field full">Tarif par tranche de 15 minutes (MAD)
                    <input type="number" name="tarif_15min" step="0.01" min="0" max="99999999.99" placeholder="Non défini"
                           value="{{ $champ('tarif_15min', $edition?->tarif_15min) }}">
                    <small>Le premier tarif s’applique aussi aux réservations confirmées sans facture. Les factures déjà émises gardent leur tarif.</small>
                </label>
                <div class="field full" role="group" aria-labelledby="titre-equipements">
                    <div class="equipment-heading">
                        <strong id="titre-equipements">Équipements</strong>
                        <label class="equipment-all" hidden><input type="checkbox" id="tous-equipements"> Tous</label>
                    </div>
                    <div class="equipment-options">
                        @foreach (\App\Models\Salle::EQUIPEMENTS as $item)
                            <label><input type="checkbox" name="equipment[]" value="{{ $item }}" @checked(in_array($item, $choix, true))> {{ $item }}</label>
                        @endforeach
                    </div>
                </div>
                <label class="field full">Description
                    <textarea name="description" maxlength="2000">{{ $champ('description', $edition?->description) }}</textarea>
                </label>
            </div>
            <p class="note">* Champs obligatoires</p>
            <button class="btn" type="submit">{{ $edition ? 'Enregistrer les modifications' : 'Ajouter la salle' }}</button>
            @if ($edition)
                <a class="btn secondary" href="{{ route('owner') }}#salles">Annuler</a>
            @endif
        </form>
    </div>
</section>
