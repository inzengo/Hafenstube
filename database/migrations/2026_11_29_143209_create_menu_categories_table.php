<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20)->index(); // eten | drinken | wijn
            $table->string('title');
            $table->string('note')->nullable();
            $table->boolean('featured')->default(false); // donker uitgelicht blok
            $table->boolean('compact')->default(false);  // korte regels zonder omschrijving
            $table->string('image')->nullable();          // sfeerfoto boven de categorie
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_categories');
    }
};
