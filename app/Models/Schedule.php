<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    protected $fillable = [
        'schedule_date',
        'image_path',
        'image_data',
        'image_mime',
        'image_size',
        'label',
        'uploaded_by',
    ];

    protected $hidden = [
        'image_data',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date:Y-m-d',
            'image_size' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getImageUrlAttribute(): string
    {
        return route('schedules.image', $this);
    }

    public function getFormattedSizeAttribute(): ?string
    {
        if (! $this->image_size) {
            return null;
        }

        return max(1, (int) round($this->image_size / 1024)) . ' KB';
    }
}
