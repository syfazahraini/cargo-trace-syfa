<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    public const TYPES = ['PORT', 'AIRPORT', 'WAREHOUSE', 'CITY'];

    protected $fillable = ['name', 'type', 'city', 'country', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }
}
