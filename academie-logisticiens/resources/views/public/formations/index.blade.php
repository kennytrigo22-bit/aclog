@extends('layouts.public')

@section('title', 'Formations & Catalogue - ' . $siteTitre)

@section('content')
@php $total = collect($filieres)->sum(fn ($g) => count($g['items'])); @endphp
<div class="pg show" id="pg-formations"><div class="phead"><div class="c"><div class="bc"><a href="{{ route('home') }}">Accueil</a> › Formations</div><h1>Formations &amp; <em>Catalogue</em></h1><p>Des programmes certifiants en logistique, douane, transit et commerce international, payables en ligne depuis tous les pays (Mobile Money, carte bancaire…) via Chariow.</p></div></div></div>

@if($vedette)
<section class="alt"><div class="c"><div class="sh"><small>Programmes à impact immédiat</small><h2>Formations Phares &amp; Populaires</h2><p>Inscrivez-vous et payez en ligne depuis votre pays : la formation est débloquée automatiquement.</p></div>
<div class="feat"><div class="im" style="background-image:linear-gradient(rgba(10,42,82,.25),rgba(10,42,82,.25)),url('{{ $vedette->image_url }}'),linear-gradient(135deg,#0E3A6B,#3F7BB5)"></div>
<div class="bd">@if($vedette->is_featured)<span class="pill">Populaire</span>@endif<span class="pill" style="background:var(--gs);color:#6B4A10">{{ $vedette->duree_heures ? $vedette->duree_heures . 'h • ' : '' }}{{ $vedette->modules_count }} module{{ $vedette->modules_count > 1 ? 's' : '' }}</span><h3>{{ $vedette->titre }}</h3><p style="color:var(--grey)">{{ $vedette->categorie_nom }} · Certification incluse</p><div class="price">{{ number_format($vedette->prix_effectif, 0, ',', ' ') }} FCFA <small>· certification incluse</small></div>
<a class="btn blue" href="{{ route('formations.show', $vedette) }}">Voir programme</a> <a class="btn gold" href="{{ auth()->check() ? route('apprenant.paiement.initier', $vedette) : route('register') }}">Acheter</a></div></div></div></section>
@endif

<section id="catalogue"><div class="c"><div class="sh"><small>Catalogue complet</small><h2>Toutes nos formations certifiantes</h2><p>{{ $total }} formation{{ $total > 1 ? 's' : '' }} avec certificat de fin de formation. Choisissez votre filière ou recherchez un thème.</p></div>
@php $premiere = collect($filieres)->search(fn ($g) => count($g['items']) > 0); @endphp
<div class="tabs" id="ctabs" data-cur="{{ $premiere === false ? 'all' : $premiere }}"><button type="button" data-g="all">Toutes ({{ $total }})</button>@foreach($filieres as $gi => $g)@continue(count($g['items']) === 0)<button type="button" data-g="{{ $gi }}">{{ $g['nom'] }} ({{ count($g['items']) }})</button>@endforeach</div>
<div class="srch"><span>🔎</span><input id="cq" type="search" placeholder="Rechercher une formation (ex. stocks, douane, Incoterms…)" aria-label="Rechercher une formation"></div>
<div class="cat" id="cgrid">
@foreach($filieres as $gi => $g)
@foreach($g['items'] as $ti => $f)
<article class="fc" style="--k:{{ $g['couleur'] }}" data-g="{{ $gi }}" data-s="{{ mb_strtolower($f['titre'] . ' ' . $f['description'] . ' ' . $g['nom']) }}"><figure class="fim"><img loading="lazy" decoding="async" alt="{{ $f['titre'] }}" src="{{ $f['image'] }}" onerror="this.parentNode.classList.add('noimg');this.remove()"><span class="fdur">{{ $f['badge'] }}</span></figure><div class="tp"><span class="tg">{{ $g['nom'] }}</span><span class="ix">{{ str_pad($ti + 1, 2, '0', STR_PAD_LEFT) }}</span></div><h4>{{ $f['titre'] }}</h4><p>{{ $f['description'] }}</p><div class="mt">{{ $f['meta'] }}</div><div class="bt"><span class="pr">{{ number_format($f['prix'], 0, ',', ' ') }} <small>FCFA</small></span><a class="btn blue" href="{{ $f['url'] }}">{{ $f['bouton'] }}</a></div></article>
@endforeach
@endforeach
<div class="nores" style="display:none">{{ $total ? 'Aucune formation ne correspond à votre recherche.' : 'Les formations seront bientôt publiées.' }}</div>
</div></div></section>

@include('public.partials.cta')
@endsection
