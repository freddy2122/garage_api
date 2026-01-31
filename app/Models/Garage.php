<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Garage extends Model
{
    use HasFactory;

    protected $appends = [
        'audio_url',
        'legal_document_url',
        'photo_url',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'raison_sociale',
        'rccm_ifu',
        'pays',
        'ville',
        'secteur',
        'adresse',
        'telephone',
        'email',
        'services',
        'description',
        'horaires',
        'langue',
        'latitude',
        'longitude',
        'legal_document_path',
        'audio_path',
        'photo_path',
        'status',
        'validated_at',
        'rejection_reason',
        'is_premium',
        'subscription_tier',
        'subscription_status',
        'subscription_start_date',
        'subscription_end_date',
        'actif',
        'approuve',
    ];

    protected $casts = [
        'services' => 'array',
        'validated_at' => 'datetime',
        'is_premium' => 'boolean',
        'actif' => 'boolean',
        'approuve' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'subscription_start_date' => 'date',
        'subscription_end_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $garage) {
            if (is_string($garage->subscription_tier) && $garage->subscription_tier !== '') {
                $garage->subscription_tier = strtolower(trim($garage->subscription_tier));
            }

            // Gestion des abonnements :
            // - 'premium' = abonnement Premium (payant) → is_premium = true
            // - 'standard' = abonnement Standard (payant) → is_premium = false
            // - null = pas d'abonnement → is_premium = false
            if ($garage->subscription_tier === 'premium') {
                $garage->is_premium = true;
            } else {
                // Standard ou pas d'abonnement = pas de badge Premium
                $garage->is_premium = false;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getAudioUrlAttribute(): ?string
    {
        if (!$this->audio_path) {
            return null;
        }

        return url('/api/garages/'.$this->id.'/audio');
    }

    public function getLegalDocumentUrlAttribute(): ?string
    {
        if (!$this->legal_document_path) {
            return null;
        }

        return asset('storage/'.$this->legal_document_path);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path) {
            return null;
        }

        return asset('storage/'.$this->photo_path);
    }
}
