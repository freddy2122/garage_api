<p>Votre demande d'inscription a été refusée.</p>

<p><strong>Garage:</strong> {{ $garage->raison_sociale }}</p>

@if($garage->rejection_reason)
<p><strong>Raison:</strong> {{ $garage->rejection_reason }}</p>
@endif
