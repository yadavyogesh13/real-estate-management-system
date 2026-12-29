<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role_id',
        'status',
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
        ];
    }

    // User belongs to one role
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasPermission(string $permission): bool
    {
        $role = $this->role;

        if (
            !$role ||
            !$role->is_active ||
            $this->status !== 'active'
        ) {
            return false;
        }

        if ($role->slug === 'admin') {
            return true;
        }

        return $role->permissions()
            ->where('permissions.slug', $permission)
            ->where('permissions.is_active', true)
            ->exists();
    }

    public function hasAdminPanelAccess(): bool
    {
        $role = $this->role;

        if (
            !$role ||
            !$role->is_active ||
            $this->status !== 'active'
        ) {
            return false;
        }

        return $role->slug === 'admin'
            || $role->permissions()
                ->where('permissions.is_active', true)
                ->exists();
    }

    // User can create multiple properties
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function uploadedPropertyDocuments(): HasMany
    {
        return $this->hasMany(
            PropertyDocument::class,
            'uploaded_by'
        );
    }

    // Leads assigned to this employee.
    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    // Leads created by this user.
    public function createdLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'created_by');
    }

    // Activities performed by this user.
    public function leadActivities(): HasMany
    {
        return $this->hasMany(LeadActivity::class, 'performed_by');
    }

    public function assignedSiteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class, 'assigned_to');
    }

    public function createdSiteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class, 'created_by');
    }

    // Contact messages assigned to this user
    public function assignedContactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class, 'assigned_to');
    }

    // Contact messages manually created by this user
    public function createdContactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class, 'created_by');
    }

    // Property submissions reviewed by this user
    public function reviewedPropertySubmissions(): HasMany
    {
        return $this->hasMany(
            PropertyOwnerSubmission::class,
            'reviewed_by'
        );
    }

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class, 'author_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class, 'author_id');
    }
    

    public function propertyViews()
    {
        return $this->hasMany(PropertyView::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

}
