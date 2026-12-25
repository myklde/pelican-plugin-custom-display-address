<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('custom_display_address_global_settings')) {
            Schema::create('custom_display_address_global_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->string('hostname', 253);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('custom_display_address_node_settings')) {
            Schema::create('custom_display_address_node_settings', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('node_id')->unique();
                $table->string('hostname', 253);
                $table->timestamps();

                $table->foreign('node_id')
                    ->references('id')
                    ->on('nodes')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_display_address_node_settings');
        Schema::dropIfExists('custom_display_address_global_settings');
    }
};
