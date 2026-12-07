@extends('layouts.public')

@section('title', 'Galerie - ' . $siteTitre)
@section('description', 'Photos et vidéos du ' . $siteTitre . ' : sessions de formation, remises de certificats et moments forts.')

@section('content')
<div class="pg show">
<div class="phead"><div class="c"><div class="bc"><a href="{{ route('home') }}">Accueil</a> › Galerie</div><h1>Notre <em>galerie</em></h1><p>Sessions de formation, remises de certificats et moments forts du {{ $siteTitre }}.</p></div></div>
<section><div class="c">
@if($medias->isEmpty())
<p class="gal-vide">Les photos de nos formations seront bientôt publiées ici.</p>
@else
<div class="gal-grid">
@foreach($medias as $m)
@include('public.partials.galerie-media', ['m' => $m])
@endforeach
</div>
@endif
</div></section>
</div>
@include('public.partials.galerie-lightbox')
@endsection
