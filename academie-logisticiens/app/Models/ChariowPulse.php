<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChariowPulse extends Model
{
    public const TRAITE = 'traite';
    public const IGNORE = 'ignore';
    public const NON_RAPPROCHE = 'non_rapproche';

    protected $fillable = ['delivery_id', 'evenement', 'sale_id', 'paiement_id', 'statut', 'message', 'email_client', 'produit', 'payload'];

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class);
    }
}
