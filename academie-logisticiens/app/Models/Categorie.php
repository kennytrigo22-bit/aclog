<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Categorie (filiere) de formation, geree par l'administrateur dans Parametres. */
class Categorie extends Model
{
    protected $fillable = ['cle', 'nom', 'couleur', 'ordre'];

    public function formations(): HasMany
    {
        return $this->hasMany(Formation::class, 'categorie', 'cle');
    }

    public static function ordonnees()
    {
        return static::orderBy('ordre')->orderBy('nom')->get();
    }
}
