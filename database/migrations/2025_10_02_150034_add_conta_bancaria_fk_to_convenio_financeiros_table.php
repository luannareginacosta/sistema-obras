<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // cria a coluna no tipo correto
            $t->unsignedBigInteger('conta_bancaria_id')->nullable()->after('convenio_id');

            // cria FK com ON DELETE SET NULL (e índice)
            $t->foreign('conta_bancaria_id', 'cf_conta_fk')
              ->references('id')->on('contas_bancarias')
              ->onDelete('set null');

            $t->index('conta_bancaria_id', 'cf_conta_idx');
        });
    }

    public function down(): void
    {
        Schema::table('convenio_financeiros', function (Blueprint $t) {
            // remove FK + índice + coluna
            try { $t->dropForeign('cf_conta_fk'); } catch (\Throwable $e) {}
            try { $t->dropIndex('cf_conta_idx'); } catch (\Throwable $e) {}
            if (Schema::hasColumn('convenio_financeiros','conta_bancaria_id')) {
                $t->dropColumn('conta_bancaria_id');
            }
        });
    }
};
