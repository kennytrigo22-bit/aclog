@extends('layouts.admin')
@section('page-title', 'Galerie')

@php
    $inp = 'w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-surface-darker text-sm focus:ring-accent-500 focus:border-accent-500';
    $extensions = array_merge(\App\Models\GalerieMedia::EXTENSIONS_IMAGE, \App\Models\GalerieMedia::EXTENSIONS_VIDEO);
@endphp

@section('content')
<div class="max-w-5xl space-y-6">

    {{-- Ajout --}}
    <div class="bg-white dark:bg-surface-dark rounded-xl p-6 shadow-sm">
        <div class="border-b dark:border-gray-800 pb-3 mb-5">
            <h2 class="font-heading font-bold text-primary-700 dark:text-white">Ajouter des photos ou des vidéos</h2>
            <p class="text-xs text-gray-400 mt-1">Elles s'affichent dans le carrousel de la page d'accueil (sous « Nos filières ») et sur la page <a href="{{ route('galerie') }}" target="_blank" class="underline hover:text-primary-700">Galerie</a> du site.</p>
        </div>
        <form method="POST" action="{{ route('admin.galerie.store') }}" enctype="multipart/form-data" class="space-y-4" x-data="{ envoi: false }" @submit="envoi = true">
            @csrf
            <input type="file" name="fichiers[]" multiple required accept=".{{ implode(',.', $extensions) }}" class="{{ $inp }} file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-accent-500 file:text-primary-700 file:font-semibold file:text-sm hover:file:bg-accent-400 file:cursor-pointer">
            <input type="text" name="titre" maxlength="255" placeholder="Légende (facultative, pour un seul fichier) — ex : Remise des certificats, promotion 2026" class="{{ $inp }}">
            <p class="text-xs text-gray-400">Photos JPG, PNG, WEBP et vidéos MP4, WEBM, MOV — jusqu'à 30 fichiers à la fois, 200 Mo maximum chacun (limite de l'hébergement : {{ ini_get('upload_max_filesize') }} par fichier, {{ ini_get('post_max_size') }} par envoi).</p>
            @error('fichiers') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
            @foreach($errors->get('fichiers.*') as $messages)<p class="text-red-500 text-xs">{{ $messages[0] }}</p>@endforeach
            <button type="submit" :disabled="envoi" class="px-6 py-2.5 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition disabled:opacity-50"><span x-text="envoi ? 'Envoi en cours…' : 'Ajouter à la galerie'">Ajouter à la galerie</span></button>
        </form>
    </div>

    {{-- Liste --}}
    <div class="bg-white dark:bg-surface-dark rounded-xl p-6 shadow-sm">
        <h2 class="font-heading font-bold text-primary-700 dark:text-white border-b dark:border-gray-800 pb-3 mb-5">Galerie ({{ $medias->count() }})</h2>

        @if($medias->isEmpty())
        <p class="text-sm text-gray-400 text-center py-8">Aucune photo pour le moment : la section galerie n'apparaît pas sur l'accueil tant qu'elle est vide.</p>
        @else
        <p class="text-xs text-gray-400 mb-4">Ordre : le plus petit numéro s'affiche en premier.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($medias as $m)
            <div class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 {{ $m->actif ? '' : 'opacity-50' }}">
                <div class="aspect-[4/3] bg-gray-100 dark:bg-gray-800 relative">
                    @if($m->estVideo())
                    <video src="{{ $m->url }}" preload="metadata" muted playsinline controls class="w-full h-full object-cover"></video>
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded bg-black/60 text-white text-[11px] font-bold">Vidéo</span>
                    @else
                    <img src="{{ $m->url }}" alt="{{ $m->titre }}" loading="lazy" class="w-full h-full object-cover">
                    @endif
                    @unless($m->actif)<span class="absolute top-2 right-2 px-2 py-0.5 rounded bg-gray-900/70 text-white text-[11px] font-bold">Masqué</span>@endunless
                </div>
                <div class="p-3 space-y-2">
                    <form method="POST" action="{{ route('admin.galerie.update', $m) }}" class="flex gap-2">
                        @csrf @method('PATCH')
                        <input type="text" name="titre" value="{{ $m->titre }}" maxlength="255" placeholder="Légende" aria-label="Légende" class="flex-1 min-w-0 rounded-lg border-gray-200 dark:border-gray-700 dark:bg-surface-darker text-xs">
                        <input type="number" name="ordre" value="{{ $m->ordre }}" min="0" max="9999" aria-label="Ordre" title="Ordre d'affichage" class="w-16 rounded-lg border-gray-200 dark:border-gray-700 dark:bg-surface-darker text-xs">
                        <button type="submit" class="px-2.5 rounded-lg text-xs font-semibold bg-primary-700 text-white hover:bg-primary-500">OK</button>
                    </form>
                    <div class="flex justify-end gap-2">
                        <form method="POST" action="{{ route('admin.galerie.toggle', $m) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-gray-800 hover:bg-gray-200">{{ $m->actif ? 'Masquer' : 'Afficher' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.galerie.destroy', $m) }}" onsubmit="return confirm('Supprimer définitivement cet élément de la galerie ?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20">Supprimer</button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
