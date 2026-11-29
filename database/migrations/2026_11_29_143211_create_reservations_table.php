<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('time', 5);
            $table->unsignedSmallInteger('party');
            $table->string('name');
            $table->string('email')->nullable(); // optioneel bij telefonische reserveringen
            $table->string('phone', 40);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('staff_note')->nullable();
            $table->string('source', 20)->default('website'); // website | telefoon
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
