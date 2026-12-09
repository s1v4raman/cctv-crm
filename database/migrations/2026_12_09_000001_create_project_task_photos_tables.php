<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_task_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('project_task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('storage_disk', 32)->default('public');
            $table->string('caption', 255)->nullable();
            $table->timestamps();

            $table->index(['project_id', 'project_task_id']);
        });

        Schema::create('project_task_photo_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_task_photo_id')->constrained('project_task_photos')->cascadeOnDelete();
            $table->longText('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_photo_files');
        Schema::dropIfExists('project_task_photos');
    }
};
