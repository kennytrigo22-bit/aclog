<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FormationRessource extends Model
{
    protected $table = 'formation_ressources';

    public const SUPPORT = 'support';

    /** Extensions acceptees pour les supports de cours. */
    public const EXTENSIONS_SUPPORT = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'odt', 'odp', 'txt', 'mp4', 'webm', 'mov', 'm4v', 'mp3', 'm4a', 'zip'];

    protected $fillable = ['formation_id', 'titre', 'type', 'contenu_html', 'fichier', 'nom_fichier', 'mime', 'taille', 'ordre'];

    protected static function booted(): void
    {
        static::deleting(function (FormationRessource $r) {
            if ($r->fichier) {
                Storage::disk('local')->delete($r->fichier);
            }
        });
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /** Enregistre un fichier envoye comme support de cours de la formation (aucune analyse IA). */
    public static function enregistrerSupport(Formation $formation, UploadedFile $fichier, ?string $titre = null): self
    {
        $nom = $fichier->getClientOriginalName();

        return static::create([
            'formation_id' => $formation->id,
            'type' => self::SUPPORT,
            'titre' => $titre ?: pathinfo($nom, PATHINFO_FILENAME),
            'fichier' => $fichier->store("supports/{$formation->id}", 'local'),
            'nom_fichier' => $nom,
            'mime' => $fichier->getMimeType(),
            'taille' => $fichier->getSize(),
            'ordre' => (int) static::where('formation_id', $formation->id)->max('ordre') + 1,
        ]);
    }

    public function estSupport(): bool
    {
        return $this->type === self::SUPPORT;
    }

    public function getExtensionAttribute(): string
    {
        return strtolower(pathinfo((string) ($this->nom_fichier ?: $this->fichier), PATHINFO_EXTENSION));
    }

    /** Libelle court du type de fichier : PDF, Word, PowerPoint, Vidéo... */
    public function getGenreAttribute(): string
    {
        return match ($this->extension) {
            'pdf' => 'PDF',
            'doc', 'docx', 'odt', 'txt' => 'Word',
            'ppt', 'pptx', 'odp' => 'PowerPoint',
            'xls', 'xlsx' => 'Excel',
            'mp4', 'webm', 'mov', 'm4v' => 'Vidéo',
            'mp3', 'm4a' => 'Audio',
            'zip' => 'Archive',
            default => strtoupper($this->extension ?: 'Fichier'),
        };
    }

    public function getTailleLisibleAttribute(): ?string
    {
        if (!$this->taille) {
            return null;
        }
        $unites = ['o', 'Ko', 'Mo', 'Go'];
        $t = (float) $this->taille;
        $i = 0;
        while ($t >= 1024 && $i < 3) {
            $t /= 1024;
            $i++;
        }

        return number_format($t, $i ? 1 : 0, ',', ' ') . ' ' . $unites[$i];
    }

    public function estPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }
}
