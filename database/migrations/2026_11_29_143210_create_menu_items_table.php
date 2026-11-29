<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 8, 2)->nullable();
            $table->string('price_label')->nullable(); // bv. "Dagprijs" i.p.v. een bedrag
            $table->string('suffix', 20)->nullable();   // bv. "p.p."
            $table->string('tag', 30)->nullable();      // bv. "Huisspecialiteit"
            $table->string('image')->nullable();
            $table->boolean('featured')->default(false); // uitgelicht op de homepage
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
