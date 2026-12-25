@foreach ($alertes as $alerte)
    @php($creneaux = $alerte->data['creneaux'])
    <article class="notice room-notification">
        <div>
            <time datetime="{{ $alerte->created_at->toIso8601String() }}">Notification du {{ $alerte->created_at->format('d/m/Y à H:i') }}</time>
            <strong>Le propriétaire a désactivé la salle « {{ $alerte->data['salle'] }} ».</strong>
            <div>Cette décision bloque les nouvelles demandes. Elle n’annule pas vos réservations.</div>
            <ul>
                @foreach ($creneaux as $creneau)
                    <li>N° {{ $creneau['id'] }} · {{ $creneau['date'] }} de {{ $creneau['debut'] }} à {{ $creneau['fin'] }} · {{ $creneau['statut'] }} lors de la désactivation</li>
                @endforeach
            </ul>
        </div>
        <form method="POST" action="{{ route('notifications.lire', $alerte->id) }}">
            @csrf
            @method('PATCH')
            <button class="btn" type="submit">Marquer comme lue</button>
        </form>
    </article>
@endforeach
