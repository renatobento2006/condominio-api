<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assemblies', function (Blueprint $table) {
            $table->id();
            $table->string('title'); 
            $table->text('description'); 
            $table->dateTime('date'); 
            $table->enum('status', ['open', 'closed'])->default('open'); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assemblies');
    }
};