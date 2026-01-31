<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Demande extends Model
{
    use HasFactory;

    protected $fillable = [
        'garage_id',
        'client_id',
        'nom_client',
        'telephone_client',
        'service',
        'description',
        'adresse',
        'ville',
        'pays',
        'latitude',
        'longitude',
        'statut',
        'note_interne',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    /**
     * Statuts possibles
     */
    const STATUT_NOUVELLE = 'nouvelle';
    const STATUT_EN_COURS = 'en-cours';
    const STATUT_TERMINEE = 'terminee';
    const STATUT_ANNULEE = 'annulee';

    /**
     * Le garage concerné par la demande
     */
    public function garage(): BelongsTo
    {
        return $this->belongsTo(Garage::class);
    }

    /**
     * Le client concerné par la demande (si connecté)
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope pour les demandes récentes
     */
    public function scopeRecentes($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}
