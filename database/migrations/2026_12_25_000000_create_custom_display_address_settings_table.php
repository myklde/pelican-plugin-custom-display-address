<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('custom_display_address_settings')) {
            return;
        }

        Schema::create('custom_display_address_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('server_id')->unique();
            $table->string('hostname', 253);
            $table->timestamps();

            $table->foreign('server_id')
                ->references('id')
                ->on('servers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_display_address_settings');
    }
};
