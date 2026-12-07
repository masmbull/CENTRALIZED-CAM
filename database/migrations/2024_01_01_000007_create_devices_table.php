<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name');
            $table->string('manufacturer');
            $table->string('model')->nullable();
            $table->string('type'); // dvr, nvr, ipc, encoder
            $table->string('ip_address');
            $table->integer('port')->default(554);
            $table->string('protocol'); // rtsp, onvif, vendor
            $table->boolean('onvif_supported')->default(false);
            $table->boolean('recording_capable')->default(false);
            $table->timestamp('last_connected_at')->nullable();
            $table->text('last_error')->nullable();
            $table->string('status')->default('unknown'); // online, offline, error, unknown
            $table->integer('health_check_interval_sec')->default(60);
            $table->timestamps();
            $table->softDeletes();

            $table->index('location_id');
            $table->index('ip_address');
            $table->index('status');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
