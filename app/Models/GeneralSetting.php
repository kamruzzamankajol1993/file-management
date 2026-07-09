<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'system_name',
        'short_name',
        'logo',
        'icon',
        'max_file_upload_capacity_mb',
        'support_email',
        'support_phone',
        'address',
        'footer_text',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'system_name' => 'Pioneer Dental College & Hospital',
            'short_name' => 'PDC',
            'max_file_upload_capacity_mb' => 25,
            'footer_text' => '© 2026 Pioneer Dental College & Hospital',
        ]);
    }
}
