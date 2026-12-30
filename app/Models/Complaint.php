<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'complaint_date' => 'date',
        'payment_date' => 'date',
        'closing_date' => 'date',
        'payment_amount' => 'decimal:2',
        'resolution_cost' => 'decimal:2',
    ];

    // Relasi Many-to-Many Kategori & Problem 4M
    public function categories()
    {
        return $this->belongsToMany(ComplaintCategory::class, 'complaint_category_pivot')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function problemFactors()
    {
        return $this->belongsToMany(ProblemFactor::class, 'complaint_problem_pivot')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    // Relasi One-to-Many
    public function items()
    {
        return $this->hasMany(ComplaintItem::class);
    }

    public function attachments()
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    public function labTests()
    {
        return $this->hasMany(ComplaintLabTest::class);
    }

    public function approvals()
    {
        return $this->hasMany(ComplaintApproval::class);
    }

    public function rootCauseFacts(): HasMany
    {
        return $this->hasMany(ComplaintRootCauseFact::class)->orderBy('sort_order')->orderBy('id');
    }

    public function customerComplaints(): HasMany
    {
        return $this->hasMany(ComplaintCustomerComplaint::class)->orderBy('sort_order')->orderBy('id');
    }

    // Relasi User
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function investigator()
    {
        return $this->belongsTo(User::class, 'investigated_by');
    }

    public function financeChecker()
    {
        return $this->belongsTo(User::class, 'finance_checked_by');
    }

    public function picDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'pic_department_id');
    }

    // Helper Generate Nomor Dokumen: 001/BM/CC/XI/2026
    public static function generateNumber(): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $monthRoman = $romans[now()->month];
        $year = now()->year;

        $lastCount = self::whereYear('created_at', $year)
            ->whereMonth('created_at', now()->month)
            ->count() + 1;

        return sprintf('%03d/BM/CC/%s/%d', $lastCount, $monthRoman, $year);
    }

    // Jika kolom di tabel complaints adalah user_id:
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
