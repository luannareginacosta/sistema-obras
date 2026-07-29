<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('checklists', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();

            $table->unsignedBigInteger('demanda_id');
            $table->string('titulo');
            $table->unsignedInteger('ordem')->default(0); // p/ ordenação opcional
            $table->timestamps();

            $table->foreign('demanda_id', 'fk_checklists_demanda')
                  ->references('id')->on('demandas')
                  ->cascadeOnDelete();
        });
    }
    public function down(): void {
        Schema::table('checklists', function (Blueprint $table) {
            try { $table->dropForeign('fk_checklists_demanda'); } catch (\Throwable $e) {}
        });
        Schema::dropIfExists('checklists');
    }
};
