@php
    $inp = 'w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-surface-darker text-sm focus:ring-accent-500 focus:border-accent-500';
    $lbl = 'block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1';
    $c = $certificat ?? null;
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="md:col-span-2">
        <span class="{{ $lbl }}">Modalité de la formation *</span>
        <div class="flex flex-wrap gap-3">
            @foreach(\App\Models\Certificat::MODES_MANUELS as $m)
            <label class="flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 cursor-pointer has-[:checked]:border-accent-500 has-[:checked]:bg-accent-500/10 text-sm font-semibold text-gray-700 dark:text-gray-300">
                <input type="radio" name="mode" value="{{ $m }}" required @checked(old('mode', $c?->mode ?? \App\Models\Certificat::MODE_PRESENTIEL) === $m) class="text-accent-500 focus:ring-accent-500">
                {{ \App\Models\Certificat::MODES[$m] }}
            </label>
            @endforeach
        </div>
        <p class="text-xs text-gray-400 mt-1">« En ligne » : formation à distance organisée par le cabinet. Les certificats « E-learning » sont générés automatiquement quand un apprenant réussit son cours sur la plateforme.</p>
        @error('mode') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="{{ $lbl }}">Formation de la plateforme</label>
        <select name="formation_id" class="{{ $inp }}">
            <option value="">— Aucune (saisir l'intitulé à droite) —</option>
            @foreach($formations as $f)
            <option value="{{ $f->id }}" @selected(old('formation_id', $c?->formation_id) == $f->id)>{{ $f->titre }}{{ $f->duree_heures ? ' (' . $f->duree_heures . ' h)' : '' }}</option>
            @endforeach
        </select>
        @error('formation_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="{{ $lbl }}">… ou intitulé de la formation suivie</label>
        <input type="text" name="formation_titre" value="{{ old('formation_titre', $c?->formation_titre) }}" placeholder="Si la formation n'est pas sur la plateforme" class="{{ $inp }}">
        @error('formation_titre') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="{{ $lbl }}">Volume horaire (heures)</label>
        <input type="number" name="duree_heures" min="1" max="2000" value="{{ old('duree_heures', $c?->duree_heures) }}" placeholder="Par défaut : durée de la formation" class="{{ $inp }}">
        @error('duree_heures') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="{{ $lbl }}">Début de la session</label>
            <input type="date" name="date_debut" value="{{ old('date_debut', $c?->date_debut?->format('Y-m-d')) }}" class="{{ $inp }}">
            @error('date_debut') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="{{ $lbl }}">Fin de la session</label>
            <input type="date" name="date_fin" value="{{ old('date_fin', $c?->date_fin?->format('Y-m-d')) }}" class="{{ $inp }}">
            @error('date_fin') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
