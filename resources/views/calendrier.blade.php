<form class="filters panel" method="GET" action="{{ route('client') }}#espaces">
    <label class="field">Date
        <input type="date" name="jour" value="{{ $jour }}" min="{{ $dateMin }}" required>
    </label>
    <label class="field">Places minimum
        <input type="number" name="places" min="1" value="{{ $places }}" required>
    </label>
    <label class="field">Équipement
        <select name="outil">
            <option value="">Tous</option>
            @foreach (\App\Models\Salle::EQUIPEMENTS as $item)
                <option @selected($outil === $item)>{{ $item }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn" type="submit">Voir les disponibilités</button>
    <a class="btn secondary" href="{{ route('client') }}#espaces">Réinitialiser</a>
</form>

@php
    $lienJour = fn ($j) => route('client', ['jour' => $j->toDateString(), 'places' => $places, 'outil' => $outil]).'#espaces';
@endphp
<div class="week-nav">
    <strong>{{ $date->locale('fr')->translatedFormat('l j F Y') }}</strong>
    <div>
        @if ($premier->toDateString() > $dateMin)
            <a href="{{ $lienJour($premier->subWeek()) }}">← Semaine précédente</a>
        @endif
        <a href="{{ $lienJour($premier->addWeek()) }}">Semaine suivante →</a>
    </div>
</div>
<nav class="days" aria-label="Calendrier des disponibilités">
    @for ($i = 0; $i < 7; $i++)
        @php($j = $premier->addDays($i))
        <a href="{{ $lienJour($j) }}" @if ($j->toDateString() === $jour) aria-current="date" @endif>
            {{ ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'][$j->dayOfWeek] }}
            <strong>{{ $j->format('d/m') }}</strong>
        </a>
    @endfor
</nav>
<p class="note">
    Heure de Casablanca · {{ $salles->count() }} {{ $salles->count() === 1 ? 'salle' : 'salles' }}.
    @auth
        Sélectionnez une plage libre pour préparer une demande. Vous pourrez ajuster sa durée par tranches de 15 minutes.
    @else
        Connectez-vous pour réserver un créneau.
    @endauth
</p>
