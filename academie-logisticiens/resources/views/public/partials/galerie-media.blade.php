{{-- Une photo ou une video de la galerie, en taille moyenne. $m : GalerieMedia --}}
<figure class="gal-it">
@if($m->estVideo())
<video controls preload="metadata" playsinline><source src="{{ $m->url }}" type="{{ $m->type_mime }}"></video>
@else
<button type="button" class="gal-zoom" data-src="{{ $m->url }}" data-titre="{{ $m->titre }}" aria-label="Agrandir{{ $m->titre ? ' : ' . $m->titre : ' la photo' }}"><img src="{{ $m->url }}" alt="{{ $m->titre ?: 'Photo de la galerie ' . $siteTitre }}" loading="lazy" decoding="async"></button>
@endif
@if($m->titre)<figcaption>{{ $m->titre }}</figcaption>@endif
</figure>
