<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // 1) Se já existe FK/índice/coluna errados, remova com segurança
            // Tente dropar pela convenção do Laravel:
            try { $t->dropForeign('convenio_financeiros_conta_bancaria_id_foreign'); } catch (\Throwable $e) {}
            try { $t->dropIndex('convenio_financeiros_conta_bancaria_id_index'); } catch (\Throwable $e) {}
            // Alternativa (se acima não existir):
            try { $t->dropForeign(['conta_bancaria_id']); } catch (\Throwable $e) {}

            // Se a coluna existe, apague (vamos recriar no tipo correto)
            if (Schema::hasColumn('convenio_financeiros', 'conta_bancaria_id')) {
                $t->dropColumn('conta_bancaria_id');
            }
        });

        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // 2) Recria a coluna como BIGINT UNSIGNED NULL
            $t->unsignedBigInteger('conta_bancaria_id')->nullable()->after('convenio_id');
        });

        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // 3) Cria FK com nome explícito + índice explícito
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
