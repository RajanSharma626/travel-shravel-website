<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleInquiry extends Model
{
    public const STATUSES = ['new', 'contacted', 'converted'];

    protected $fillable = [
        'module',
        'hotel_id',
        'tour_id',
        'name',
        'email',
        'phone',
        'message',
        'status',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
