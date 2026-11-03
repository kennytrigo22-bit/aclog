@extends('layouts.admin')
@section('page-title', 'Paramètres')

@section('content')
@php
    $sections = [
        'Identité du site' => [
            ['cle' => 'site_titre', 'description' => 'Titre du site', 'defaut' => 'CABINET ACLOG', 'aide' => 'Affiché dans le menu, le pied de page, les onglets du navigateur et les e-mails.'],
            ['cle' => 'site_slogan', 'description' => 'Slogan', 'defaut' => 'La compétence, rien que la compétence.', 'aide' => 'Affiché juste sous le titre.'],
        ],
        'Informations légales (pied de page et certificats)' => [
            ['cle' => 'legal_rccm', 'description' => 'RCCM', 'defaut' => 'CG-BZV-01-2026-A10-01925'],
            ['cle' => 'legal_scien', 'description' => 'SCIEN', 'defaut' => '2173996'],
            ['cle' => 'legal_sciet', 'description' => 'SCIET', 'defaut' => '2173996017'],
            ['cle' => 'legal_niu', 'description' => 'NIU', 'defaut' => 'P230000004669493'],
        ],
        'Contact' => [
            ['cle' => 'telephone_contact_1', 'description' => 'Téléphone principal', 'defaut' => '+242 06 828 79 15'],
            ['cle' => 'telephone_contact_2', 'description' => 'Téléphone secondaire', 'defaut' => '+242 05 599 73 34'],
            ['cle' => 'email_contact', 'description' => 'Email de contact (reçoit les messages du formulaire)', 'defaut' => 'contact@cabinet-aclog.com'],
            ['cle' => 'adresse', 'description' => 'Adresse du siège', 'defaut' => '4 Rue Abila, Talangai, Brazzaville'],
            ['cle' => 'whatsapp_numero', 'description' => 'Numéro WhatsApp (chiffres uniquement, avec indicatif)', 'defaut' => '242068287915', 'aide' => 'Utilisé par les boutons WhatsApp du site.'],
            ['cle' => 'lien_youtube', 'description' => 'Lien de la chaîne YouTube', 'defaut' => 'https://www.youtube.com/@academiedeslogisticiensdid2613'],
            ['cle' => 'lien_facebook', 'description' => 'Lien de la page Facebook', 'defaut' => 'https://www.facebook.com/profile.php?id=100088676956387'],
        ],
        'Paiement Mobile Money' => [
            ['cle' => 'numero_paiement', 'description' => 'Numéro Mobile Money', 'defaut' => '+242 068 287 915'],
            ['cle' => 'nom_beneficiaire', 'description' => 'Nom du bénéficiaire', 'defaut' => 'Didi Chance AMBIA'],
            ['cle' => 'operateurs_mobile_money', 'description' => 'Opérateurs acceptés', 'defaut' => 'MTN et Airtel'],
            ['cle' => 'delai_validation_paiement', 'description' => 'Délai de validation d\'un paiement (minutes)', 'defaut' => '30'],
            ['cle' => 'delai_remboursement', 'description' => 'Délai de remboursement en cas de rejet (minutes)', 'defaut' => '5'],
            ['cle' => 'info_virement_bancaire', 'description' => 'Information sur le virement bancaire', 'defaut' => 'Paiement par virement bancaire possible. Contactez-nous pour les coordonnées bancaires.'],
        ],
        'Scores et récompenses' => [
            ['cle' => 'score_minimum_defaut', 'description' => 'Score minimum de réussite (%) - tests de niveau', 'defaut' => '70'],
            ['cle' => 'score_minimum_quiz', 'description' => 'Score minimum pour valider un quiz de module (%)', 'defaut' => '70'],
            ['cle' => 'score_minimum_challenge', 'description' => 'Score minimum pour capturer un drapeau CTF (%)', 'defaut' => '70'],
            ['cle' => 'points_test_reussi', 'description' => 'Points par test de niveau réussi', 'defaut' => '2'],
            ['cle' => 'points_flag_capture', 'description' => 'Points par défaut d\'un drapeau CTF', 'defaut' => '5'],
            ['cle' => 'seuil_jetons', 'description' => 'Seuil de points pour la conversion en jetons', 'defaut' => '100'],
            ['cle' => 'valeur_jetons_fcfa', 'description' => 'Valeur d\'une conversion (FCFA)', 'defaut' => '5000'],
        ],
    ];
    $i = 0;
    $inp = 'w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-surface-darker text-sm focus:ring-accent-500 focus:border-accent-500';
@endphp

<form method="POST" action="{{ route('admin.parametres.update') }}" class="max-w-2xl space-y-6">
    @csrf

    @foreach($sections as $titre => $champs)
    <div class="bg-white dark:bg-surface-dark rounded-xl p-6 shadow-sm space-y-4">
        <h2 class="font-heading font-bold text-primary-700 dark:text-white border-b dark:border-gray-800 pb-3">{{ $titre }}</h2>
        @foreach($champs as $def)
        @php $param = $parametres->firstWhere('cle', $def['cle']); @endphp
        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ $def['description'] }}</label>
            <input type="hidden" name="parametres[{{ $i }}][cle]" value="{{ $def['cle'] }}">
            <input type="text" name="parametres[{{ $i }}][valeur]" value="{{ old("parametres.$i.valeur", $param ? $param->valeur : $def['defaut']) }}" class="{{ $inp }}">
            @if(!empty($def['aide']))<p class="text-xs text-gray-400 mt-0.5">{{ $def['aide'] }}</p>@endif
        </div>
        @php $i++; @endphp
        @endforeach
    </div>
    @endforeach

    <button type="submit" class="px-6 py-3 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition">Enregistrer les paramètres</button>
</form>

{{-- Paiement en ligne Chariow --}}
@php
    $cleApi = $chariow->cleApi();
    $secretPulse = $chariow->secretPulse();
@endphp
<div id="chariow" class="max-w-2xl mt-8 bg-white dark:bg-surface-dark rounded-xl p-6 shadow-sm space-y-5 scroll-mt-20">
    <div class="border-b dark:border-gray-800 pb-3">
        <h2 class="font-heading font-bold text-primary-700 dark:text-white">Paiement en ligne Chariow</h2>
        <p class="text-xs text-gray-400 mt-1">Les apprenants paient sur Chariow (Mobile Money, carte bancaire… depuis tous les pays). Dès que Chariow confirme la vente, la formation est débloquée automatiquement, sans validation manuelle.</p>
    </div>

    <form method="POST" action="{{ route('admin.chariow.update') }}" class="space-y-4">
        @csrf
        <label class="flex items-center gap-3">
            <input type="hidden" name="chariow_actif" value="0">
            <input type="checkbox" name="chariow_actif" value="1" @checked($chariow->actif()) class="rounded text-accent-500 focus:ring-accent-500">
            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Activer le paiement par Chariow</span>
        </label>
        <p class="text-xs text-gray-400 -mt-2">S'applique aux formations dont le produit Chariow est renseigné (fiche de la formation, section « Chariow »). Les autres gardent le paiement Mobile Money avec capture.</p>

        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Adresse de la boutique Chariow</label>
            <input type="url" name="chariow_boutique_url" value="{{ old('chariow_boutique_url', \App\Models\Parametre::valeur('chariow_boutique_url', '')) }}" placeholder="https://votre-boutique.mychariow.com" class="{{ $inp }}">
            <p class="text-xs text-gray-400 mt-0.5">Lien de l'icône Chariow dans la barre du haut du site.</p>
            @error('chariow_boutique_url') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Clé API (recommandée)</label>
            <input type="password" name="chariow_api_key" autocomplete="new-password" placeholder="{{ $cleApi ? 'Enregistrée : ' . $chariow->masque($cleApi) . ' — laisser vide pour la conserver' : 'sk_live_…' }}" class="{{ $inp }}">
            <p class="text-xs text-gray-400 mt-0.5">Chariow → Paramètres → Clés API. Droits nécessaires : <code>checkout.write</code> et <code>sales.read</code>. Avec la clé, chaque paiement est relié à son apprenant et l'apprenant revient automatiquement sur le site après paiement.</p>
            @if($cleApi)<label class="inline-flex items-center gap-2 mt-1 text-xs text-gray-500"><input type="checkbox" name="effacer_api_key" value="1" class="rounded"> Supprimer la clé enregistrée</label>@endif
            @error('chariow_api_key') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Secret de signature du Pulse (obligatoire pour le déblocage automatique)</label>
            <input type="password" name="chariow_pulse_secret" autocomplete="new-password" placeholder="{{ $secretPulse ? 'Enregistré : ' . $chariow->masque($secretPulse) . ' — laisser vide pour le conserver' : 'whsec_…' }}" class="{{ $inp }}">
            @if($secretPulse)<label class="inline-flex items-center gap-2 mt-1 text-xs text-gray-500"><input type="checkbox" name="effacer_pulse_secret" value="1" class="rounded"> Supprimer le secret enregistré</label>@endif
            @error('chariow_pulse_secret') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="rounded-lg bg-surface-light dark:bg-surface-darker p-4 text-xs text-gray-600 dark:text-gray-300 space-y-2">
            <p class="font-bold text-primary-700 dark:text-white">À configurer une fois sur Chariow</p>
            <p><strong>1. Pulse (notification de vente)</strong> : Automatisations → Pulses → Ajouter. URL :</p>
            <p><code class="select-all break-all bg-white dark:bg-surface-dark px-2 py-1 rounded block">{{ route('chariow.pulse') }}</code></p>
            <p>Événements : <em>Successful Sale</em> et <em>Failed Sale</em>. Copiez ensuite le secret de signature (whsec_…) dans le champ ci-dessus, puis cliquez « Send test pulse » : le test apparaît dans Admin → Paiements.</p>
            <p><strong>2. Redirection après achat</strong> (sur chaque produit, si vous n'utilisez pas la clé API) :</p>
            <p><code class="select-all break-all bg-white dark:bg-surface-dark px-2 py-1 rounded block">{{ route('apprenant.paiement.chariow.retour-generique') }}</code></p>
            <p>L'apprenant doit payer avec la <strong>même adresse e-mail</strong> que son compte sur le site : c'est elle qui relie la vente à son compte.</p>
        </div>

        <p class="text-xs">État :
            <span class="{{ $chariow->actif() ? 'text-emerald-600' : 'text-gray-400' }} font-semibold">{{ $chariow->actif() ? 'activé' : 'désactivé' }}</span> ·
            clé API <span class="font-semibold {{ $cleApi ? 'text-emerald-600' : 'text-gray-400' }}">{{ $cleApi ? 'enregistrée' : 'absente' }}</span> ·
            secret Pulse <span class="font-semibold {{ $secretPulse ? 'text-emerald-600' : 'text-red-500' }}">{{ $secretPulse ? 'enregistré' : 'absent (déblocage automatique impossible)' }}</span>
        </p>

        <button type="submit" class="px-6 py-2.5 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition">Enregistrer les réglages Chariow</button>
    </form>
</div>

{{-- Categories de formations --}}
<div id="categories" class="max-w-2xl mt-8 bg-white dark:bg-surface-dark rounded-xl p-6 shadow-sm space-y-5 scroll-mt-20">
    <div class="border-b dark:border-gray-800 pb-3">
        <h2 class="font-heading font-bold text-primary-700 dark:text-white">Catégories de formations</h2>
        <p class="text-xs text-gray-400 mt-1">Onglets du catalogue public et choix proposés à la création d'une formation. Ordre croissant ; une catégorie sans formation publiée n'apparaît pas sur le site.</p>
    </div>

    <ul class="space-y-3">
        @forelse($categories as $cat)
        <li class="p-4 rounded-lg bg-surface-light dark:bg-surface-darker">
            <form method="POST" action="{{ route('admin.categories.update', $cat) }}" class="grid grid-cols-[auto_1fr] sm:grid-cols-[auto_1fr_5rem_auto] items-center gap-3">
                @csrf @method('PUT')
                <input type="color" name="couleur" value="{{ $cat->couleur }}" aria-label="Couleur de {{ $cat->nom }}" class="h-10 w-10 rounded border-0 bg-transparent p-0 cursor-pointer">
                <input type="text" name="nom" value="{{ $cat->nom }}" maxlength="120" required aria-label="Nom de la catégorie" class="{{ $inp }}">
                <input type="number" name="ordre" value="{{ $cat->ordre }}" min="0" max="999" aria-label="Ordre" title="Ordre d'affichage" class="{{ $inp }} col-span-1">
                <button type="submit" class="px-3 py-2 rounded-lg text-xs font-semibold bg-primary-700 text-white hover:bg-primary-500">Enregistrer</button>
            </form>
            <div class="flex items-center justify-between gap-3 mt-2 text-xs text-gray-500">
                <span>{{ $cat->formations_count }} formation(s) · identifiant <code>{{ $cat->cle }}</code></span>
                <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" onsubmit="return confirm('Supprimer la catégorie « {{ addslashes($cat->nom) }} » ?')">
                    @csrf @method('DELETE')
                    <button type="submit" @disabled($cat->formations_count > 0) title="{{ $cat->formations_count > 0 ? 'Utilisée par des formations' : 'Supprimer' }}" class="px-3 py-1.5 rounded-lg font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 disabled:opacity-40 disabled:cursor-not-allowed">Supprimer</button>
                </form>
            </div>
        </li>
        @empty
        <li class="text-sm text-gray-400 text-center py-4">Aucune catégorie.</li>
        @endforelse
    </ul>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="flex flex-col sm:flex-row gap-3 border-t dark:border-gray-800 pt-5">
        @csrf
        <input type="color" name="couleur" value="#0E3A6B" aria-label="Couleur" class="h-10 w-10 rounded border-0 bg-transparent p-0 cursor-pointer">
        <input type="text" name="nom" maxlength="120" required placeholder="Nouvelle catégorie (ex : Achats & approvisionnement)" class="{{ $inp }} flex-1">
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition shrink-0">Ajouter</button>
    </form>
    @error('nom', 'categories') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
    @error('couleur', 'categories') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
</div>

{{-- Temoignages de l'accueil (formulaires separes du formulaire des parametres) --}}
<div id="temoignages" class="max-w-2xl mt-8 bg-white dark:bg-surface-dark rounded-xl p-6 shadow-sm space-y-5 scroll-mt-20">
    <div class="border-b dark:border-gray-800 pb-3">
        <h2 class="font-heading font-bold text-primary-700 dark:text-white">Témoignages (page d'accueil)</h2>
        <p class="text-xs text-gray-400 mt-1">Les témoignages affichés s'enchaînent dans la section « Ils témoignent de Brazzaville à Pointe-Noire ». Si aucun n'est affiché, la section disparaît.</p>
    </div>

    @if($temoignages->isEmpty())
    <p class="text-sm text-gray-400 text-center py-4">Aucun témoignage pour le moment.</p>
    @else
    <ul class="space-y-3">
        @foreach($temoignages as $t)
        <li class="flex flex-col sm:flex-row sm:items-start gap-3 p-4 rounded-lg {{ $t->actif ? 'bg-surface-light dark:bg-surface-darker' : 'bg-gray-100 dark:bg-gray-800 opacity-60' }}">
            <div class="flex items-start gap-3 flex-1 min-w-0">
                @if($t->photo_url)
                <img src="{{ $t->photo_url }}" alt="" class="w-11 h-11 rounded-full object-cover shrink-0">
                @else
                <span class="w-11 h-11 rounded-full bg-primary-700 text-accent-400 flex items-center justify-center text-sm font-bold shrink-0">{{ $t->initiales }}</span>
                @endif
                <div class="min-w-0">
                    <p class="text-sm italic text-gray-600 dark:text-gray-300">« {{ $t->citation }} »</p>
                    <p class="text-sm font-semibold text-primary-700 dark:text-white mt-1">{{ $t->nom }}@if($t->fonction)<span class="font-normal text-gray-500"> — {{ $t->fonction }}</span>@endif</p>
                    @unless($t->actif)<p class="text-xs text-gray-500 mt-0.5">Masqué de l'accueil</p>@endunless
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 shrink-0">
                <form method="POST" action="{{ route('admin.temoignages.toggle', $t) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-gray-800 hover:bg-gray-200">{{ $t->actif ? 'Masquer' : 'Afficher' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.temoignages.destroy', $t) }}" onsubmit="return confirm('Supprimer ce témoignage ?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20">Supprimer</button>
                </form>
            </div>
        </li>
        @endforeach
    </ul>
    @endif

    <form method="POST" action="{{ route('admin.temoignages.store') }}" enctype="multipart/form-data" class="space-y-4 border-t dark:border-gray-800 pt-5">
        @csrf
        <h3 class="text-sm font-bold text-accent-600 uppercase tracking-wider">Ajouter un témoignage</h3>
        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Témoignage <span class="text-red-500">*</span></label>
            <textarea name="citation" rows="3" maxlength="600" required placeholder="Ce que dit l'apprenant (sans guillemets)" class="{{ $inp }}">{{ old('citation') }}</textarea>
            @error('citation') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nom <span class="text-red-500">*</span></label>
                <input type="text" name="nom" maxlength="120" required value="{{ old('nom') }}" placeholder="Ex : Clarisse Moukala" class="{{ $inp }}">
                @error('nom') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Fonction / ville</label>
                <input type="text" name="fonction" maxlength="160" value="{{ old('fonction') }}" placeholder="Ex : Superviseur Logistique • Brazzaville" class="{{ $inp }}">
                @error('fonction') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Photo (facultative — sinon les initiales sont affichées)</label>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="{{ $inp }} file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-accent-500 file:text-primary-700 file:font-semibold file:text-sm hover:file:bg-accent-400 file:cursor-pointer">
            @error('photo') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-accent-500 text-primary-700 font-bold hover:bg-accent-400 transition">Ajouter le témoignage</button>
    </form>
</div>
@endsection
