<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    public const TYPE_STATUS_UPDATE = 'STATUS_UPDATE';
    public const TYPE_DEPARTED = 'DEPARTED';
    public const TYPE_ARRIVED_HUB = 'ARRIVED_HUB';
    public const TYPE_CUSTOMS_CHECK = 'CUSTOMS_CHECK';
    public const TYPE_IN_TRANSIT = 'IN_TRANSIT';
    public const TYPE_OUT_FOR_DELIVERY = 'OUT_FOR_DELIVERY';
    public const TYPE_DELIVERED = 'DELIVERED';
    public const TYPE_EXCEPTION = 'EXCEPTION';
    public const TYPE_GPS_PING = 'GPS_PING';

    public const SOURCE_MANUAL = 'MANUAL';
    public const SOURCE_GPS_REALTIME = 'GPS_REALTIME';
    public const SOURCE_SIMULATION = 'SIMULATION';

    public const SOURCES = [
        self::SOURCE_MANUAL,
        self::SOURCE_GPS_REALTIME,
        self::SOURCE_SIMULATION,
    ];

    protected $fillable = [
        'shipment_id',
        'location_id',
        'recorded_by',
        'created_by',
        'event_type',
        'tracking_source',
        'is_simulation',
        'status',
        'location_name',
        'location',
        'latitude',
        'longitude',
        'speed_kmh',
        'heading',
        'description',
        'event_time',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'speed_kmh' => 'float',
            'heading' => 'float',
            'is_simulation' => 'boolean',
            'event_time' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TrackingEvent $event): void {
            if (empty($event->location) && ! empty($event->location_name)) {
                $event->location = $event->location_name;
            }
            if (empty($event->location_name) && ! empty($event->location)) {
                $event->location_name = $event->location;
            }
            // Only mirror recorded_by <-> created_by when both are integer user IDs
            if (empty($event->created_by) && is_numeric($event->recorded_by)) {
                $event->created_by = $event->recorded_by;
            }
            if (empty($event->recorded_by) && is_numeric($event->created_by)) {
                $event->recorded_by = $event->created_by;
            }
            if (empty($event->tracking_source)) {
                $event->tracking_source = $event->is_simulation ? self::SOURCE_SIMULATION : self::SOURCE_MANUAL;
            }
        });
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function hubLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
