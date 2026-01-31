<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Temoignage extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom_client',
        'message',
        'note',
        'garage_id',
        'status',
        'validated_at',
        'rejection_reason',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
        'note' => 'integer',
    ];

    public function garage(): BelongsTo
    {
        return $this->belongsTo(Garage::class);
    }
}
