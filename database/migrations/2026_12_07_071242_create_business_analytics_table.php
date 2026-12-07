<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->enum('jenis_interaksi', ['view_profile', 'click_route', 'click_contact']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_analytics');
    }
};
