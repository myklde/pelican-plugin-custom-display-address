<?php

namespace CustomDisplayAddress\Models;

use Illuminate\Database\Eloquent\Model;

class DisplayAddressGlobalSetting extends Model
{
    public const SINGLETON_ID = 1;

    protected $table = 'custom_display_address_global_settings';

    protected $fillable = [
        'id',
        'hostname',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
        ];
    }
}
