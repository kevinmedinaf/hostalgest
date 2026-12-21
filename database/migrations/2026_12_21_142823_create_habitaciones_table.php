<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
      Schema::create('habitaciones', function (Blueprint $table) {
    $table->id();
    $table->string('numero')->unique();
    $table->string('tipo');
    $table->text('descripcion')->nullable();
    $table->decimal('tarifa_noche', 10, 2);
    $table->decimal('tarifa_hora', 10, 2)->default(0);
    $table->enum('estado', ['disponible', 'reservada', 'ocupada', 'limpieza', 'mantenimiento'])
          ->default('disponible');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('habitaciones');
    }
};
