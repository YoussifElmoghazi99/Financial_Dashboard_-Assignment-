<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialRecord extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'type',
        'category',
        'date',
        'description'
    ];

    protected $casts = [
        'date'   => 'date',
        'amount' => 'decimal:2'
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }
}
