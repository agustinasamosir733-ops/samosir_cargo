<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    use HasFactory;

    public const MODE_SEA = 'SEA';
    public const MODE_AIR = 'AIR';
    public const MODE_LAND = 'LAND';
    public const MODE_MULTIMODAL = 'MULTIMODAL';

    protected $fillable = [
        'name',
        'code',
        'mode',
        'contact_email',
        'contact_phone',
        'tracking_url_template',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
