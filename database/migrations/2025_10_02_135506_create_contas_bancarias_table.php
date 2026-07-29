<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contas_bancarias', function (Blueprint $t) {
            $t->id(); // BIGINT UNSIGNED PK
            $t->foreignId('convenio_id')
              ->constrained('convenios')
              ->cascadeOnDelete()
              ->index();

            $t->string('banco', 100);          // CAIXA, BB, Bradesco…
            $t->string('agencia', 20)->nullable();
            $t->string('conta', 30)->nullable();
            $t->string('operacao', 10)->nullable(); // ex.: 013 (CAIXA)
            $t->enum('tipo', ['CONVENIO','CONTRAPARTIDA','OUTRA'])->default('CONVENIO');
            $t->string('favorecido')->nullable();   // titular
            $t->string('cpf_cnpj', 18)->nullable(); // 000.000.000-00 / 00.000.000/0000-00
            $t->boolean('padrao')->default(false);  // marca conta principal

            $t->timestamps();

            // evita duplicatas por convênio + dados básicos da conta
            $t->unique(['convenio_id','banco','agencia','conta','operacao'], 'conta_unq_conv_bco_ag_cc_op');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contas_bancarias');
    }
};
