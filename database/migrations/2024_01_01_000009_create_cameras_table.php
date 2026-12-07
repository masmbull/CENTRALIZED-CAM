<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cameras', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('device_id')->constrained('devices')->onDelete('cascade');
            $table->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name');
            $table->integer('channel');
            $table->text('mainstream_url_ref')->nullable();
            $table->text('substream_url_ref')->nullable();
            $table->string('connection_status')->default('unknown');
            $table->string('streaming_status')->default('stopped'); // stopped, streaming, error
            $table->boolean('recording_capable')->default(false);
            $table->json('supported_protocols')->nullable();
            $table->timestamp('last_health_check_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('device_id');
            $table->index('location_id');
            $table->index('channel');
            $table->index('streaming_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cameras');
    }
};
