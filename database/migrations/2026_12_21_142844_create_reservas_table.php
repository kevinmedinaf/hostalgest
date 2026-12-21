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
        Schema::create('reservas', function (Blueprint $table) {
    $table->id();
    $table->string('codigo')->unique();
    $table->foreignId('huesped_id')->constrained('huespedes');
    $table->foreignId('habitacion_id')->constrained('habitaciones');
    $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->dateTime('fecha_inicio');
    $table->dateTime('fecha_fin');
    $table->enum('tipo_tarifa', ['noche', 'hora']);
    $table->decimal('total', 10, 2)->default(0);
    $table->enum('estado', ['pendiente', 'confirmada', 'en_curso', 'finalizada', 'cancelada'])
          ->default('confirmada');
    $table->enum('origen', ['web', 'mostrador']);
    $table->timestamps();

    $table->index(['habitacion_id', 'fecha_inicio', 'fecha_fin']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
