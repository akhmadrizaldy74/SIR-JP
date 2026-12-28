<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RekapVerifikasi extends Model
{
    use HasFactory;

    protected $fillable = [
        'widyaiswara_id',
        'bulan',
        'tahun',
        'status',
        'status_pembayaran',
        'bukti_pembayaran',
        'catatan',
        'verified_by',
        'verified_at',
        'paid_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function widyaiswara()
    {
        return $this->belongsTo(Widyaiswara::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
