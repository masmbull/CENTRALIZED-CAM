<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_camera_permissions', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('camera_id');
            $table->primary(['user_id', 'camera_id']);

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('camera_id')->references('id')->on('cameras')->onDelete('cascade');

            $table->index('user_id');
            $table->index('camera_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_camera_permissions');
    }
};
