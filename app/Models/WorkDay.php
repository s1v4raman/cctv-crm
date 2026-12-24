<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkDay extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'work_date',
        'logged_by',
        'notes',
        'total_cabling_metres',
        'total_pvc_pipe_used',
        'total_cameras_installed',
        'extra_materials',
        'work_stages',
    ];

    protected $casts = [
        'work_date' => 'date',
        'total_cabling_metres' => 'decimal:2',
        'total_pvc_pipe_used' => 'decimal:2',
        'total_cameras_installed' => 'integer',
        'extra_materials' => 'array',
        'work_stages' => 'array',
    ];

    public function setWorkDateAttribute($value): void
    {
        if ($value instanceof \DateTimeInterface) {
            $this->attributes['work_date'] = $value->format('Y-m-d');
        } elseif (is_string($value)) {
            $this->attributes['work_date'] = substr($value, 0, 10);
        } else {
            $this->attributes['work_date'] = $value;
        }
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function logger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ProjectWorkerAttendance::class);
    }

    public function getTotalLaborCostAttribute(): float
    {
        return (float) $this->attendances()->sum('total_amount');
    }

    public function getTotalWorkerDaysAttribute(): float
    {
        $full = $this->attendances()->where('attendance_type', 'full')->count();
        $half = $this->attendances()->where('attendance_type', 'half')->count();
        return $full + ($half * 0.5);
    }
}
