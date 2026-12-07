<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playback_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('camera_id')->constrained('cameras')->onDelete('cascade');
            $table->foreignUuid('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignUuid('source_id')->nullable()->constrained('recording_sources')->nullOnDelete();
            $table->string('status'); // active, completed, failed
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->text('segment_url')->nullable();
            $table->string('token')->nullable();
            $table->timestamps();

            $table->index('camera_id');
            $table->index('user_id');
            $table->index('status');
            $table->unique('token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playback_sessions');
    }
};
