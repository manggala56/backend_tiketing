<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusRoute extends Model
{
    protected $table = 'routes';

    protected $fillable = [
        'airport_id',
        'destination_name',
        'destination_area',
        'estimated_minutes',
        'latitude',
        'longitude',
        'is_popular',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'estimated_minutes' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'route_id');
    }
}
