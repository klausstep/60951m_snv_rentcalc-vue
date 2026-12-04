<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_flat');
            $table->unsignedBigInteger('id_period');
            $table->unsignedBigInteger('id_service')->nullable();
            $table->unsignedBigInteger('id_resource')->nullable();
            $table->decimal('amount', 10, 2);
            $table->timestamps();

            $table->foreign('id_flat')->references('id')->on('flats')->onDelete('cascade');
            $table->foreign('id_period')->references('id')->on('periods')->onDelete('cascade');
            $table->foreign('id_service')->references('id')->on('services')->onDelete('set null');
            $table->foreign('id_resource')->references('id')->on('resources')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charges');
    }
};