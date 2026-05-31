<?php

namespace App\Models;

use Database\Factories\DeviceCheckInFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'studio_app_id', 'device_id', 'user_id', 'status',
    'battery_level', 'charging_status', 'network_type',
    'ip_address', 'app_version', 'os_version',
    'health', 'telemetry', 'metadata', 'checked_in_at',
])]
class DeviceCheckIn extends Model
{
    /** @use HasFactory<DeviceCheckInFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'health' => 'array',
            'telemetry' => 'array',
            'metadata' => 'array',
            'checked_in_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
