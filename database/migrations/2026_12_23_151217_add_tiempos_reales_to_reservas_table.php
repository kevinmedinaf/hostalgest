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
    Schema::table('reservas', function (Blueprint $table) {
        $table->dateTime('checkin_real')->nullable()->after('estado');
        $table->dateTime('checkout_real')->nullable()->after('checkin_real');
    });
}

public function down(): void
{
    Schema::table('reservas', function (Blueprint $table) {
        $table->dropColumn(['checkin_real', 'checkout_real']);
    });
}
};
