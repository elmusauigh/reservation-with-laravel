@if (session('demande'))
    <p role="status" class="notice success">
        Demande n° {{ session('demande') }} enregistrée. Elle est en attente de validation par le propriétaire.
    </p>
@elseif (session('annulation'))
    <p role="status" class="notice success">{{ session('annulation') }}</p>
@endif
