<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'notifications_read_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    protected $fillable = [
        'name', 'email', 'password', 'role', 'lead_id', 'google_id', 'avatar',
        'theme_accent', 'theme_mode', 'theme_style', 'locale',
    ];

    /**
     * Always store normalized lowercase/trimmed emails on write without altering existing DB rows.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : Str::lower(trim($value)),
        );
    }

    /**
     * Case-insensitive, whitespace-safe lookup for PostgreSQL compatibility.
     */
    public static function findByEmail(?string $email): ?self
    {
        $normalized = Str::lower(trim((string) $email));
        if ($normalized === '') {
            return null;
        }

        return static::whereRaw('LOWER(TRIM(email)) = ?', [$normalized])->first();
    }

    public function lead(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the associated Lead record for this user, matching direct lead_id or email, or auto-provision for customers.
     */
    public function getCustomerLead(): ?Lead
    {
        if ($this->lead_id && $this->lead) {
            return $this->lead;
        }

        $lead = Lead::where('email', $this->email)->first();
        if ($lead) {
            $this->update(['lead_id' => $lead->id]);
            return $lead;
        }

        return null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isTechnician(): bool
    {
        return $this->role === 'technician';
    }

    public function isWorker(): bool
    {
        return $this->role === 'worker';
    }

    /**
     * This account's start page: the technician station, the worker portal,
     * the office dashboard, or (for any other account) its own profile.
     */
    public function homeUrl(): string
    {
        return match (true) {
            $this->isTechnician() => route('technician.dashboard'),
            $this->isOffice() => route('dashboard'),
            default => route('profile.edit'),
        };
    }

    public function worker(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Worker::class, 'user_id');
    }

    /**
     * Workers and technicians can switch their pages to Tamil; every other page is English only.
     */
    public function canChooseLanguage(): bool
    {
        return $this->isWorker() || $this->isTechnician();
    }

    public function isInternal(): bool
    {
        return in_array($this->role, ['admin', 'staff', 'technician']);
    }

    /**
     * Office users (admin and staff) add and edit records in every module.
     * Admin-only: adding projects, deleting records, user accounts,
     * payroll & salaries (incl. worker wage payouts) and system settings.
     */
    public function isOffice(): bool
    {
        return in_array($this->role, ['admin', 'staff']);
    }

    /**
     * Approving leave or expense claims: admin for anyone, staff for everyone but themselves.
     */
    public function canDecideFor(?int $ownerId): bool
    {
        return $this->isAdmin() || ($this->isStaff() && (int) $ownerId !== (int) $this->id);
    }

    /**
     * Get avatar URL or null if none uploaded.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (empty($this->avatar)) {
            return null;
        }

        // 1. Direct Base64 Data URI (immune to ephemeral cloud container disk wiping)
        if (str_starts_with($this->avatar, 'data:image/')) {
            return $this->avatar;
        }

        // 2. External URL (e.g. Google OAuth profile avatar)
        if (filter_var($this->avatar, FILTER_VALIDATE_URL)) {
            return $this->avatar;
        }

        // 3. Local filesystem storage path (only if the physical file actually exists on disk)
        $cleanPath = ltrim(str_replace('public/', '', $this->avatar), '/');
        if (Storage::disk('public')->exists($cleanPath)) {
            return asset('storage/' . $cleanPath);
        }

        // If file was purged by ephemeral container sleep/restart, return null so a clean initial badge renders instead of a broken image
        return null;
    }

    /**
     * Get clean human-readable role title for profile displays.
     */
    public function getRoleTitleAttribute(): string
    {
        return match ($this->role) {
            'admin'      => 'Administrator',
            'staff'      => 'Staff',
            'technician' => 'Field Engineer',
            'worker'     => 'Field Worker',
            'customer'   => 'Client Account',
            default      => ucfirst($this->role ?? 'User'),
        };
    }

    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }

    public function salaryStructure(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EmployeeSalary::class);
    }

    public function payrolls(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function todayAttendance(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EmployeeAttendance::class)->whereDate('date', now()->toDateString());
    }

    public function leaveRequests(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function expenseClaims(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExpenseClaim::class);
    }

    /**
     * Compute annual leave quota and consumed days for an employee.
     */
    public function getLeaveSummary(?int $year = null): array
    {
        $year = $year ?? (int) now()->format('Y');

        $approvedLeaves = $this->leaveRequests()
            ->where('status', 'approved')
            ->whereYear('start_date', $year)
            ->get();

        $casualUsed = (float) $approvedLeaves->where('leave_type', 'casual')->sum('days_count');
        $sickUsed   = (float) $approvedLeaves->where('leave_type', 'sick')->sum('days_count');
        $earnedUsed = (float) $approvedLeaves->where('leave_type', 'earned')->sum('days_count');
        $lwpUsed    = (float) $approvedLeaves->where('leave_type', 'unpaid_lwp')->sum('days_count');
        $emergencyUsed = (float) $approvedLeaves->where('leave_type', 'emergency')->sum('days_count');

        $casualQuota = 12.0;
        $sickQuota   = 6.0;
        $earnedQuota = 15.0;

        return [
            'year'            => $year,
            'casual'          => ['quota' => $casualQuota, 'used' => $casualUsed, 'remaining' => max(0, $casualQuota - $casualUsed)],
            'sick'            => ['quota' => $sickQuota,   'used' => $sickUsed,   'remaining' => max(0, $sickQuota - $sickUsed)],
            'earned'          => ['quota' => $earnedQuota, 'used' => $earnedUsed, 'remaining' => max(0, $earnedQuota - $earnedUsed)],
            'unpaid_lwp'      => ['used' => $lwpUsed],
            'emergency'       => ['used' => $emergencyUsed],
            'total_used_paid' => $casualUsed + $sickUsed + $earnedUsed,
            'total_remaining_paid' => max(0, ($casualQuota + $sickQuota + $earnedQuota) - ($casualUsed + $sickUsed + $earnedUsed)),
        ];
    }
}
