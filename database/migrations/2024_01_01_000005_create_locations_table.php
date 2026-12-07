<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name');
            $table->string('type'); // company, building, floor, area
            $table->string('address')->nullable();
            $table->string('path')->nullable(); // ltree path for hierarchy
            $table->timestamps();
            $table->softDeletes();

            $table->index('company_id');
            $table->index('type');
            $table->index('path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
