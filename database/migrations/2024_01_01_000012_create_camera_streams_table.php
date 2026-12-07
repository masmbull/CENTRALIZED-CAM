<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('camera_streams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('camera_id')->constrained('cameras')->onDelete('cascade');
            $table->string('stream_type'); // main, sub
            $table->string('mediamtx_path')->nullable();
            $table->string('webrtc_endpoint')->nullable();
            $table->string('hls_endpoint')->nullable();
            $table->integer('active_viewers')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_started_at')->nullable();
            $table->timestamp('last_stopped_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('camera_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_streams');
    }
};
