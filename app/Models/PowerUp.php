<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PowerUp extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'price',
        'icon',
        'is_active'
    ];

    protected $casts = [
        'price' => 'integer',
        'is_active' => 'boolean'
    ];

    /**
     * Les utilisateurs qui possèdent ce power-up
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_power_ups')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }
}
