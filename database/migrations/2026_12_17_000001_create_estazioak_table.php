<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ekoizpen-lerroko estazioak. Behin-behinekoak: administratzaileak kudeatzen ditu
     * aplikaziotik, lerroaren plana behin betiko onartu arte.
     */
    public function up(): void
    {
        Schema::create('estazioak', function (Blueprint $table) {
            $table->id();
            $table->string('izena', 80)->unique();
            $table->unsignedSmallInteger('ordena')->default(0);
            $table->boolean('aktibo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estazioak');
    }
};
