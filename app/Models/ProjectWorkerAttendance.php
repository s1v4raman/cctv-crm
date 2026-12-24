<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property \Carbon\Carbon|null $paid_week_start
 * @property \Carbon\Carbon|null $unlocked_at
 */
class ProjectWorkerAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_day_id',
        'worker_id',
        'attendance_type',
        'status',
        'location',
        'photo_path',
        'photo_data',
        'check_in_at',
        'check_out_at',
        'daily_rate_snapshot',
        'rate_applied',
        'cabling_metres',
        'cameras_installed',
        'cabling_rate',
        'cabling_amount',
        'extra_type',
        'metres',
        'extra_amount',
        'extra_description',
        'extra_reason',
        'total_amount',
        'is_locked',
        'is_paid',
        'paid_week_start',
        'wage_payment_id',
        'unlocked_by',
        'unlocked_at',
        'notes',
        'work_summary',
        'approval_status',
        'logged_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'daily_rate_snapshot' => 'decimal:2',
        'rate_applied' => 'decimal:2',
        'cabling_metres' => 'decimal:2',
        'cameras_installed' => 'integer',
        'cabling_rate' => 'decimal:2',
        'cabling_amount' => 'decimal:2',
        'metres' => 'decimal:2',
        'extra_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_locked' => 'boolean',
        'is_paid' => 'boolean',
        'paid_week_start' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'unlocked_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path && !$this->photo_data) {
            return null;
        }
        if ($this->photo_path && filter_var($this->photo_path, FILTER_VALIDATE_URL)) {
            return $this->photo_path;
        }
        return route('workers.attendance.photo', $this->id);
    }

    public function workDay(): BelongsTo
    {
        return $this->belongsTo(WorkDay::class)->withTrashed();
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class)->withTrashed();
    }

    public function unlocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }

    public function wagePayment(): BelongsTo
    {
        return $this->belongsTo(WagePayment::class, 'wage_payment_id');
    }

    public function logger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved' || empty($this->approval_status);
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    public function scopePending($query)
    {
        return $query->where('approval_status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where(function ($q) {
            $q->where('approval_status', 'approved')->orWhereNull('approval_status');
        });
    }

    /**
     * Compute total daily wage payout for this record.
     */
    public static function calculateTotal(
        float $rateApplied,
        string $attendanceType,
        string $extraType = 'none',
        float $metres = 0.0,
        float $extraAmount = 0.0
    ): float {
        $multiplier = ($attendanceType === 'half') ? 0.5 : 1.0;
        $basePay = $rateApplied * $multiplier;

        $extra = 0.0;
        if ($extraType === 'per_metre') {
            $extra = $metres * $extraAmount;
        } elseif ($extraType === 'fixed') {
            $extra = $extraAmount;
        }

        return round($basePay + $extra, 2);
    }
}
