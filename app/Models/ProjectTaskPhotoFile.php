<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The database copy of a task work-done photo (base64), kept in its own
 * table so listing tasks/photos never loads the image contents.
 */
class ProjectTaskPhotoFile extends Model
{
    protected $fillable = [
        'project_task_photo_id',
        'data',
    ];

    protected $hidden = [
        'data',
    ];

    public function photo(): BelongsTo
    {
        return $this->belongsTo(ProjectTaskPhoto::class, 'project_task_photo_id');
    }
}
