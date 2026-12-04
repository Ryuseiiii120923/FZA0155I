<?php

namespace App\Models\Auth;

use Illuminate\Database\Eloquent\Model;

class FifoConfirmation extends Model
{
    protected $connection = 'PRecord';
    protected $table = 'fifo_confirmation';
    protected $primaryKey = 'RECNO';
    public $timestamps = false;

    protected $fillable = [
        'PPFNo',
        'Process',
        'Confirmed_by',
        'confirmed_date',
        'Remark',
    ];
}
