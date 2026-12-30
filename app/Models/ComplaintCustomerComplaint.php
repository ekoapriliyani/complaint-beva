<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintCustomerComplaint extends Model
{
    protected $fillable = [
        'complaint_id',
        'sort_order',
        'title',
        'image_path',
        'description',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
