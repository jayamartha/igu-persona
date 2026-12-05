<?php

namespace App\Models;

use App\Support\Persona;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function person() { return $this->belongsTo(Person::class); }

    public function department() { return $this->belongsTo(Department::class); }

    public function employer() { return $this->belongsTo(Employer::class); }
    public function canDo(string $perm): bool { return Persona::can($this, $perm); }

    public function getRoleLabelAttribute(): string { return config('persona.roles.'.$this->role, $this->role); }
}
