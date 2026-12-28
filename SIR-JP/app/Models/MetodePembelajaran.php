<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MetodePembelajaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'metode_pembelajarans';

    protected $fillable = [
        'nama_metode',
        'keterangan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }
}
