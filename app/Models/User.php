<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    
    protected $fillable = [
        'name',
        'role',
        'password',
        'rfid_uid',
        'employee_id',
    ];

    public function isSuperAdmin() {
        return $this->role === 'super_admin';
    }

    public function isAdmin() {
        return $this->role === 'admin';
    }

    public function isInstructor()
    {
        return $this->role === 'instructor';
    }
    
    public function instructor()
    {
        return $this->hasOne(Instructor::class);
    }

    public function courses()
    {
        return $this->instructor ? $this->instructor->courses() : null;
    }
    
    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}