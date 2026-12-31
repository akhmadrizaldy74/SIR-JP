<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SanggahanJp extends Model
{
    use HasFactory;

    protected $table = 'sanggahan_jps';

    protected $fillable = [
        'widyaiswara_id',
        'user_id',
        'bulan',
        'tahun',
        'jp_tercatat',
        'jp_usulan',
        'alasan',
        'file_bukti',
        'status',
        'catatan_admin',
        'verified_admin_by',
        'verified_admin_at',
        'komentar_kapus',
        'verified_kapus_by',
        'verified_kapus_at',
        'notified_wi_at',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'jp_tercatat' => 'float',
            'jp_usulan' => 'float',
            'verified_admin_at' => 'datetime',
            'verified_kapus_at' => 'datetime',
            'notified_wi_at' => 'datetime',
        ];
    }

    public function widyaiswara()
    {
        return $this->belongsTo(Widyaiswara::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function adminVerifier()
    {
        return $this->belongsTo(User::class, 'verified_admin_by');
    }

    public function kapusVerifier()
    {
        return $this->belongsTo(User::class, 'verified_kapus_by');
    }
}
