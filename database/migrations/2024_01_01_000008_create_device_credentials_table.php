<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('device_id')->constrained('devices')->onDelete('cascade');
            $table->text('encrypted_username');
            $table->text('encrypted_password');
            $table->text('encrypted_rtsp_url')->nullable();
            $table->integer('credential_version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->unique('device_id');
            $table->index('device_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_credentials');
    }
};
