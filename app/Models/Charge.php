<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Charge extends Model
{
    protected $fillable = [
        'id_flat',
        'id_period',
        'id_service',
        'id_resource',
        'amount',
    ];

    public function flat()
    {
        return $this->belongsTo(Flat::class, 'id_flat');
    }

    public function period()
    {
        return $this->belongsTo(Period::class, 'id_period');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'id_service');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'id_resource');
    }
}