{{-- Galerie de l'accueil : carrousel (12 derniers elements) et bouton vers la page Galerie. Masquee tant qu'elle est vide. --}}
@if($galerie->isNotEmpty())
<section class="hm gal-sec"><div class="c">
<div class="sh"><small>Galerie</small><h2>Le cabinet en images</h2><p>Sessions de formation, remises de certificats et moments forts du {{ $siteTitre }}.</p></div>
<div class="gal-car" data-gal>
<button type="button" class="gal-nav prev" aria-label="Photos précédentes">‹</button>
<div class="gal-track" tabindex="0" aria-label="Galerie photos">
@foreach($galerie as $m)
@include('public.partials.galerie-media', ['m' => $m])
@endforeach
</div>
<button type="button" class="gal-nav next" aria-label="Photos suivantes">›</button>
</div>
<p class="gal-plus"><a class="btn blue" href="{{ route('galerie') }}">Voir plus{{ $galerieTotal > $galerie->count() ? ' (' . $galerieTotal . ')' : '' }}</a></p>
</div></section>
@include('public.partials.galerie-lightbox')
@endif
