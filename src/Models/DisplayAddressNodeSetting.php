<?php

namespace CustomDisplayAddress\Models;

use Illuminate\Database\Eloquent\Model;

class DisplayAddressNodeSetting extends Model
{
    protected $table = 'custom_display_address_node_settings';

    protected $fillable = [
        'node_id',
        'hostname',
    ];

    protected function casts(): array
    {
        return [
            'node_id' => 'integer',
        ];
    }
}
