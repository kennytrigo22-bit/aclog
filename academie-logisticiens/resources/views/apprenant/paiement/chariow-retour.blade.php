@extends('layouts.apprenant')
@section('page-title', 'Suivi du paiement')

@section('content')
@php $etat = $paiement->statut; @endphp
<div class="max-w-lg mx-auto text-center" id="suivi-paiement" data-url="{{ route('apprenant.paiement.statut', $paiement) }}" data-statut="{{ $etat }}">
    <div class="bg-white dark:bg-surface-dark rounded-2xl p-8 shadow-sm">
        {{-- En attente --}}
        <div data-etat="en_attente" @class(['hidden' => $etat !== 'en_attente'])>
            <div class="w-16 h-16 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-600 mx-auto flex items-center justify-center">
                <svg class="w-8 h-8 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </div>
            <h2 class="font-heading text-2xl font-bold text-primary-700 dark:text-white mt-4">Vérification du paiement…</h2>
            <p class="text-gray-500 mt-2">Merci ! Nous attendons la confirmation de Chariow pour <strong>{{ $paiement->formation->titre }}</strong>. Patientez quelques instants : la formation sera débloquée automatiquement, cette page se met à jour toute seule.</p>
            <p class="text-xs text-gray-400 mt-4">Vous pouvez aussi fermer cette page : vous recevrez une notification et un e-mail dès la confirmation.</p>
        </div>

        {{-- Valide --}}
        <div data-etat="valide" @class(['hidden' => $etat !== 'valide'])>
            <div class="w-16 h-16 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-600 dark:text-emerald-400 mx-auto flex items-center justify-center">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="font-heading text-2xl font-bold text-primary-700 dark:text-white mt-4">Paiement confirmé !</h2>
            <p class="text-gray-500 mt-2">La formation <strong>{{ $paiement->formation->titre }}</strong> est débloquée. Bonne formation !</p>
            <a href="{{ route('apprenant.cours.index') }}" class="inline-block mt-6 px-6 py-2.5 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition">Commencer la formation</a>
        </div>

        {{-- Echec --}}
        <div data-etat="rejete" @class(['hidden' => $etat !== 'rejete'])>
            <div class="w-16 h-16 rounded-full bg-red-100 dark:bg-red-900/40 text-red-600 mx-auto flex items-center justify-center text-2xl font-bold">!</div>
            <h2 class="font-heading text-2xl font-bold text-primary-700 dark:text-white mt-4">Paiement non abouti</h2>
            <p class="text-gray-500 mt-2">{{ $paiement->note_admin ?: 'Le paiement n\'a pas pu être confirmé.' }} Aucun montant n'a été validé pour cette commande.</p>
            <a href="{{ route('apprenant.paiement.initier', $paiement->formation) }}" class="inline-block mt-6 px-6 py-2.5 rounded-lg bg-primary-700 text-white font-semibold hover:bg-primary-500 transition">Réessayer le paiement</a>
        </div>

        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 mt-6 text-sm text-left">
            <div class="flex justify-between gap-3"><span class="text-gray-500">Commande</span><span class="font-mono text-gray-700 dark:text-gray-300">#{{ $paiement->id }}</span></div>
            <div class="flex justify-between gap-3 mt-2"><span class="text-gray-500">Moyen de paiement</span><span class="font-semibold text-gray-700 dark:text-gray-300">Chariow</span></div>
        </div>
        <a href="{{ route('apprenant.support.index') }}" class="inline-block mt-4 text-xs text-gray-400 hover:text-primary-700 underline">Un problème ? Contacter le support</a>
    </div>
</div>

<script>
(() => {
    const box = document.getElementById('suivi-paiement');
    if (!box || box.dataset.statut !== 'en_attente') return;
    const afficher = (statut) => box.querySelectorAll('[data-etat]').forEach((el) => el.classList.toggle('hidden', el.dataset.etat !== statut));
    let essais = 0;
    const verifier = async () => {
        essais++;
        try {
            const r = await fetch(box.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (r.ok) {
                const d = await r.json();
                if (d.statut !== 'en_attente') { afficher(d.statut); return; }
            }
        } catch (e) { /* reseau : on reessaie */ }
        if (essais < 120) setTimeout(verifier, essais < 12 ? 5000 : 15000);
    };
    setTimeout(verifier, 3000);
})();
</script>
@endsection
