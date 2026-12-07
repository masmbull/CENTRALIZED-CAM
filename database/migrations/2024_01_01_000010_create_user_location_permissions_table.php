<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_location_permissions', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('location_id');
            $table->primary(['user_id', 'location_id']);

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('location_id')->references('id')->on('locations')->onDelete('cascade');

            $table->index('user_id');
            $table->index('location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_location_permissions');
    }
};
