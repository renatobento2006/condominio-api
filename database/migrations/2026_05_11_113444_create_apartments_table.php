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
        Schema::create('apartments', function (Blueprint $table) {
            $table->id(); // Cria o ID automático
            $table->string('door_number'); // Ex: "1º Esq", "R/C Dir", "A1"
            $table->integer('floor'); // Ex: 1, 2, 3
            
            
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            
            $table->timestamps(); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apartments');
    }
};
