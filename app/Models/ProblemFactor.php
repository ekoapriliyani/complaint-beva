<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProblemFactor extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function complaints(): BelongsToMany
    {
        return $this->belongsToMany(Complaint::class, 'complaint_problem_factor')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }
}
