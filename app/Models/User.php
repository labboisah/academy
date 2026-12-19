<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'password', 'status', 'activated_at', 'suspended_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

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
            'activated_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function applicantProfile(): HasOne
    {
        return $this->hasOne(ApplicantProfile::class);
    }

    public function userProfile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function unreadInAppNotifications(): HasMany
    {
        return $this->hasMany(CommunicationDelivery::class)
            ->where('channel', 'in_app')
            ->where('status', 'delivered')
            ->whereNull('read_at');
    }

    public function initials(): string
    {
        $names = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = $names[0] ?? '';
        $lastName = count($names) > 1 ? $names[array_key_last($names)] : '';
        $initials = mb_substr($firstName, 0, 1).mb_substr($lastName, 0, 1);

        return mb_strtoupper($initials !== '' ? $initials : 'U');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function managedChildren(): HasMany
    {
        return $this->hasMany(ApplicantProfile::class, 'guardian_user_id')
            ->where('is_managed', true);
    }
}
