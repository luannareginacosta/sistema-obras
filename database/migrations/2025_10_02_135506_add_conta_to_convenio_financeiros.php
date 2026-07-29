<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1) Remover qualquer FK/índice/coluna antiga problemática
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // tenta remover por nome padrão do Laravel
            try { $t->dropForeign('convenio_financeiros_conta_bancaria_id_foreign'); } catch (\Throwable $e) {}
            // tenta remover por nome custom (caso já tenha sido criada)
            try { $t->dropForeign('cf_conta_fk'); } catch (\Throwable $e) {}
            // remove índices antigos se existirem
            try { $t->dropIndex('convenio_financeiros_conta_bancaria_id_index'); } catch (\Throwable $e) {}
            try { $t->dropIndex('cf_conta_idx'); } catch (\Throwable $e) {}

            // remove coluna, se existir com tipo errado
            if (Schema::hasColumn('convenio_financeiros', 'conta_bancaria_id')) {
                $t->dropColumn('conta_bancaria_id');
            }
        });

        // 2) Recriar a coluna no tipo correto
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            $t->unsignedBigInteger('conta_bancaria_id')->nullable()->after('convenio_id');
        });

        // 3) Criar a FK e índice com nomes explícitos
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            $t->foreign('conta_bancaria_id', 'cf_conta_fk')
              ->references('id')->on('contas_bancarias')
              ->onDelete('set null');

            $t->index('conta_bancaria_id', 'cf_conta_idx');
        });
    }

    public function down(): void
    {
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            try { $t->dropForeign('cf_conta_fk'); } catch (\Throwable $e) {}
            try { $t->dropIndex('cf_conta_idx'); } catch (\Throwable $e) {}
            if (Schema::hasColumn('convenio_financeiros', 'conta_bancaria_id')) {
                $t->dropColumn('conta_bancaria_id');
            }
        });
    }
};
