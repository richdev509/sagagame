<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'coins',
        'wins',
        'losses',
        'draws',
        'total_games',
        'win_streak',
        'max_win_streak',
        'total_coins_won',
        'total_coins_lost',
        'level',
        'xp',
        'daily_bonus_claimed',
        'last_daily_bonus',
        'last_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_daily_bonus' => 'datetime',
            'last_active' => 'datetime',
            'daily_bonus_claimed' => 'boolean',
        ];
    }

    /**
     * Les power-ups possédés par l'utilisateur
     */
    public function powerUps()
    {
        return $this->belongsToMany(PowerUp::class, 'user_power_ups')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }
}
