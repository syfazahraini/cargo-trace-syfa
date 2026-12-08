<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    public const TYPES = ['PORT', 'AIRPORT', 'WAREHOUSE', 'CITY'];

    /** Transport mode implied by the ORIGIN location type. The destination does not affect it. */
    public function impliedMode(): string
    {
        return match ($this->type) {
            'AIRPORT' => 'AIR',
            'PORT' => 'SEA',
            default => 'LAND',
        };
    }

    protected $fillable = ['name', 'type', 'city', 'country', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }
}
