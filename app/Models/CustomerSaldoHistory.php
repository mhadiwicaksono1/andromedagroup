<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerSaldoHistory extends Model
{
    protected $fillable = [
        'customer_id',
        'tanggal',
        'tipe',
        'jumlah',
        'saldo_awal',
        'saldo_akhir',
        'sumber',
        'referensi',
        'keterangan',
        'payment_id',
        'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
        'saldo_awal' => 'decimal:2',
        'saldo_akhir' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
