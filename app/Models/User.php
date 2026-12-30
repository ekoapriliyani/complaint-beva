<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $department
 * @property string|null $position
 * @property string|null $signature_path
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'whatsapp_number', 'receive_notifications', 'password', 'department', 'position', 'signature_path'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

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
            'receive_notifications' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Check if the user belongs to one or more departments.
     */
    public function hasDepartment(string|array $departments): bool
    {
        if ($this->department === 'admin') {
            return true;
        }

        return in_array($this->department, (array) $departments, true);
    }

    public function departmentInfo(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department', 'code');
    }

    protected ?array $cachedModuleSlugs = null;

    /**
     * Cek apakah user memiliki hak akses ke suatu modul berdasarkan departemennya.
     */
    public function canAccess(string $moduleSlug): bool
    {
        if ($this->hasDepartment('admin')) {
            return true;
        }

        if ($this->cachedModuleSlugs === null) {
            $dept = $this->departmentInfo;
            $this->cachedModuleSlugs = ($dept && $dept->is_active)
                ? $dept->modules()->pluck('slug')->toArray()
                : [];
        }

        return in_array($moduleSlug, $this->cachedModuleSlugs, true);
    }

    public function getSignatureBase64Attribute(): ?string
    {
        if (! $this->signature_path) {
            return null;
        }

        $fullPath = storage_path('app/public/'.$this->signature_path);

        if (! file_exists($fullPath)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode(file_get_contents($fullPath));
    }
}
