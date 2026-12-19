<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTransfer extends Model
{
    protected $fillable = [
        'bank', 'sender_name', 'amount', 'reference', 'transferred_at', 'message',
        'fingerprint', 'status', 'customer_id', 'payment_id', 'reviewed_by',
        'reviewed_at', 'rejection_reason',
    ];

    protected $casts = ['amount' => 'float', 'transferred_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function payment() { return $this->belongsTo(Payment::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
