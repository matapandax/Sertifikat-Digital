<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateDesign extends Model
{
    protected $fillable = [
        'name',
        'template_key',
        'paper_size',
        'orientation',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }
}
