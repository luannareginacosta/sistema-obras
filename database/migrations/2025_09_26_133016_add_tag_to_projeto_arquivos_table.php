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
         Schema::table('projeto_arquivos', function (Blueprint $table) {
            // se 'descricao' não existir na tabela, descomente a linha abaixo
            // $table->string('descricao')->nullable()->after('nome');

            $table->string('tag', 30)->nullable()->after('descricao'); // Projeto, Obra, Convenio, Licitacao, Contrato
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projeto_arquivos', function (Blueprint $table) {
            //
        });
    }
};
