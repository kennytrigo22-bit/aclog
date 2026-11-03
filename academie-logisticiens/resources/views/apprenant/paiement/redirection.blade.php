@extends('layouts.apprenant')
@section('page-title', 'Paiement - ' . $formation->titre)

@section('content')
<div class="max-w-lg mx-auto text-center">
    <div class="bg-white dark:bg-surface-dark rounded-2xl p-8 shadow-sm">
        <svg class="w-10 h-10 mx-auto text-accent-500 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
        <h2 class="font-heading text-xl font-bold text-primary-700 dark:text-white mt-4">Redirection vers la page de paiement…</h2>
        <p class="text-gray-500 mt-2 text-sm">Vous allez payer <strong>{{ $formation->titre }}</strong> sur la page sécurisée de Chariow.</p>
        <a id="aller-paiement" href="{{ $url }}" rel="noopener" class="inline-block mt-6 px-6 py-2.5 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition">Continuer vers Chariow</a>
    </div>
</div>
<script>setTimeout(() => { window.location.href = document.getElementById('aller-paiement').href; }, 600);</script>
@endsection
