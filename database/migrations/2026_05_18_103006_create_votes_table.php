<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('assembly_id')->constrained()->cascadeOnDelete();
            
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
         
            $table->enum('vote', ['favor', 'contra', 'abstencao']);
            $table->timestamps();

            
            $table->unique(['assembly_id', 'apartment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};