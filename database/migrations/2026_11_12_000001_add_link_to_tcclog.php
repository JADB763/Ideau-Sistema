<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versões do TCC também podem ser um link (ex.: Google Docs), em vez de ou além do PDF.
     */
    public function up(): void
    {
        Schema::table('TCCLog', function (Blueprint $table) {
            $table->string('link', 2000)->nullable()->after('arquivo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('TCCLog', function (Blueprint $table) {
            $table->dropColumn('link');
        });
    }
};
