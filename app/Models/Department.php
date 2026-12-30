<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'department_module')->withTimestamps();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'department', 'code');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'pic_department_id');
    }
}
