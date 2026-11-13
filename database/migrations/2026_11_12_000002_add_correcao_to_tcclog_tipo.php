<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Correções que o orientador envia ao aluno ao devolver uma versão.
     */
    public function up(): void
    {
        Schema::table('TCCLog', function (Blueprint $table) {
            $table->enum('tipo', ['Versão', 'Orientação', 'Correção'])->default('Versão')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // As correções viram registros de orientação antes de o tipo deixar de existir.
        DB::table('TCCLog')->where('tipo', 'Correção')->update(['tipo' => 'Orientação']);

        Schema::table('TCCLog', function (Blueprint $table) {
            $table->enum('tipo', ['Versão', 'Orientação'])->default('Versão')->change();
        });
    }
};
