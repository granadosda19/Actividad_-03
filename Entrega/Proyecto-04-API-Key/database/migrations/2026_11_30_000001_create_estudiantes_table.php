<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->string('identificacion', 30)->unique();
            $table->string('nombre', 100);
            $table->string('apellidos', 120);
            $table->string('correo')->unique();
            $table->date('fecha_nacimiento');
            $table->string('carrera', 120)->nullable();
            $table->unsignedTinyInteger('semestre')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiantes');
    }
};
