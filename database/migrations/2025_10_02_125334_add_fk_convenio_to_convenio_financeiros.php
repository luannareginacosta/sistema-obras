<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Garanta que as engines são InnoDB e os tipos batem (BIGINT UNSIGNED)
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // se já existir uma FK antiga com nome estranho, remova primeiro (seguro tentar)
            // $t->dropForeign('fk_financeiros_convenio'); // descomente se você já criou com esse nome

            // cria índice (caso não exista). Se já existir, o MySQL ignora.
            $t->index('convenio_id', 'idx_fin_convenio_id');

            // cria a FK com NOME EXPLÍCITO (evita "errno 121")
            $t->foreign('convenio_id', 'fk_financeiros_convenio')
              ->references('id')->on('convenios')
              ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // dropar a FK e o índice que criamos
            $t->dropForeign('fk_financeiros_convenio');
            $t->dropIndex('idx_fin_convenio_id');
        });
    }
};
