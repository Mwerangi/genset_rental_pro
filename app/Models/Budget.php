<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    protected $fillable = ['year', 'month', 'account_id', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
