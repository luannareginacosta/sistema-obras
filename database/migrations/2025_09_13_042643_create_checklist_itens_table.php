<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('checklist_itens', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();

            $table->unsignedBigInteger('checklist_id');
            $table->string('titulo');
            $table->boolean('feito')->default(false);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->foreign('checklist_id', 'fk_itens_checklist')
                  ->references('id')->on('checklists')
                  ->cascadeOnDelete();
        });
    }
    public function down(): void {
        Schema::table('checklist_itens', function (Blueprint $table) {
            try { $table->dropForeign('fk_itens_checklist'); } catch (\Throwable $e) {}
        });
        Schema::dropIfExists('checklist_itens');
    }
};
