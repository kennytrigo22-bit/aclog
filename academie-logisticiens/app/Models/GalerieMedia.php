<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Photo ou video de la galerie (carrousel de l'accueil et page Galerie), ajoutee par l'administrateur. */
class GalerieMedia extends Model
{
    protected $table = 'galerie_medias';

    public const EXTENSIONS_IMAGE = ['jpg', 'jpeg', 'png', 'webp'];
    public const EXTENSIONS_VIDEO = ['mp4', 'webm', 'mov', 'm4v'];

    protected $fillable = ['type', 'fichier', 'titre', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (GalerieMedia $m) => Storage::disk('public')->delete($m->fichier));
    }

    public function scopeVisibles(Builder $query): Builder
    {
        return $query->where('actif', true)->orderBy('ordre')->orderByDesc('id');
    }

    public function estVideo(): bool
    {
        return $this->type === 'video';
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->fichier);
    }

    public function getTypeMimeAttribute(): string
    {
        return match (strtolower(pathinfo($this->fichier, PATHINFO_EXTENSION))) {
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            default => 'video/mp4',
        };
    }
}
