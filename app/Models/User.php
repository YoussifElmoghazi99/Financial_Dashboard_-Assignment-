<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens;
    
    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active'
    ];
    
    protected $hidden = [
        'password', 'remember_token',
    ];
    
    // العلاقات
    public function financialRecords()
    {
        return $this->hasMany(FinancialRecord::class);
    }
    
    // دوال الصلاحيات
    public function canCreate()
    {
        return in_array($this->role, ['analyst', 'admin']);
    }
    
    public function canEdit()
    {
        return in_array($this->role, ['analyst', 'admin']);
    }
    
    public function canDelete()
    {
        return $this->role === 'admin';
    }
    
    public function isAdmin()
    {
        return $this->role === 'admin';
    }
}