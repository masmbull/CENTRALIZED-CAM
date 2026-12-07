<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recording_sources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('camera_id')->constrained('cameras')->onDelete('cascade');
            $table->foreignUuid('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('source_type'); // centralized, dvr_nvr, onvif_g, vendor
            $table->string('adapter_type'); // none, onvif_g, dahua, hikvision
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index('camera_id');
            $table->index('device_id');
            $table->index('adapter_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recording_sources');
    }
};
