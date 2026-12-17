<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eskariak', function (Blueprint $table) {
            $table->id();
            $table->string('izenburua', 160);
            $table->text('deskribapena');
            $table->foreignId('eskatzaile_saila_id')->constrained('sailak')->restrictOnDelete();
            $table->foreignId('arduradun_saila_id')->constrained('sailak')->restrictOnDelete();
            $table->foreignId('sortzailea_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('estazioa_id')->nullable()->constrained('estazioak')->nullOnDelete();
            $table->string('egoera', 20)->default('zain');
            $table->unsignedTinyInteger('lehentasuna')->default(2);
            $table->date('hasiera_data');
            $table->date('muga_data');
            $table->unsignedTinyInteger('aurrerapena')->default(0);
            $table->timestamp('itxiera_data')->nullable();
            $table->timestamps();

            $table->index(['arduradun_saila_id', 'egoera']);
            $table->index(['eskatzaile_saila_id', 'egoera']);
            $table->index('muga_data');
        });

        // Mendekotasunak: eskari bat beste baten zain egon daiteke (Gantt diagraman erakusten da).
        Schema::create('eskari_mendekotasunak', function (Blueprint $table) {
            $table->foreignId('eskaria_id')->constrained('eskariak')->cascadeOnDelete();
            $table->foreignId('aurrekoa_id')->constrained('eskariak')->cascadeOnDelete();
            $table->primary(['eskaria_id', 'aurrekoa_id']);
        });

        // Jarduera: sorrera, egoera-aldaketak, aurrerapena eta oharrak, denbora-lerro bakarrean.
        Schema::create('jarduerak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eskaria_id')->constrained('eskariak')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('mota', 20);
            $table->string('egoera_aurrekoa', 20)->nullable();
            $table->string('egoera_berria', 20)->nullable();
            $table->unsignedTinyInteger('aurrerapena')->nullable();
            $table->text('testua')->nullable();
            $table->timestamps();

            $table->index(['eskaria_id', 'created_at']);
        });

        // Eranskinak diskoan gordetzen dira (ez datu-basean); hemen metadatuak bakarrik.
        Schema::create('eranskinak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eskaria_id')->constrained('eskariak')->cascadeOnDelete();
            $table->foreignId('jarduera_id')->nullable()->constrained('jarduerak')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('jatorrizko_izena', 255);
            $table->string('bidea', 255)->unique();
            $table->string('mime', 127);
            $table->unsignedBigInteger('tamaina');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eranskinak');
        Schema::dropIfExists('jarduerak');
        Schema::dropIfExists('eskari_mendekotasunak');
        Schema::dropIfExists('eskariak');
    }
};
