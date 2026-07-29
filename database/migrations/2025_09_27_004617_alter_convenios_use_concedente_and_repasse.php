<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void {
        Schema::table('convenios', function (Blueprint $table) {
            // novo campo de vínculo
            $table->foreignId('concedente_id')->nullable()->after('projeto_id')->constrained('concedentes')->nullOnDelete();

            // novo campo de repasse
            $table->decimal('valor_repasse', 15, 2)->default(0)->after('objeto_resumido');

            // se já tinha valor_global e contrapartida, mantemos
            // remover o antigo orgao_concedente (se existir)
            if (Schema::hasColumn('convenios', 'orgao_concedente')) {
                $table->dropColumn('orgao_concedente');
            }
        });
    }

    public function down(): void {
        Schema::table('convenios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('concedente_id');
            $table->dropColumn('valor_repasse');
            // opcional: recriar orgao_concedente se quiser
            // $table->string('orgao_concedente')->nullable();
        });
    }
};
