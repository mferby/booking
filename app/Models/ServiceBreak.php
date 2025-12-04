<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceBreak extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'name',
        'start_time',
        'end_time',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}