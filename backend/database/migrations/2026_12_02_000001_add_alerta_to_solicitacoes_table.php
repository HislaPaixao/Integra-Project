<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indicador de alerta (sino) na listagem: marca qual solicitação tem uma ação
 * esperando por um profissional (resposta do regulador ou do solicitante).
 *
 *  - alerta_perfil      → quem deve agir: 'solicitante' | 'regulador' (NULL = sem alerta)
 *  - alerta_id_usuario  → usuário específico (opcional). Ex.: o regulador que pediu a informação.
 *  - alerta_tipo        → 'pendencia' (pediram informações) | 'resposta' (responderam) | 'parecer' (NIR devolveu o parecer)
 *  - alerta_em          → quando o alerta foi gerado
 *
 * O alerta é apagado automaticamente quando a ação é executada.
 * Sem chave estrangeira em alerta_id_usuario de propósito: mantém a migration
 * portável se a plataforma tiver outra tabela de usuários.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitacoes', function (Blueprint $table) {
            $table->string('alerta_perfil', 20)->nullable()->after('status');
            $table->unsignedBigInteger('alerta_id_usuario')->nullable()->after('alerta_perfil');
            $table->string('alerta_tipo', 20)->nullable()->after('alerta_id_usuario');
            $table->timestamp('alerta_em')->nullable()->after('alerta_tipo');
        });
    }

    public function down(): void
    {
        Schema::table('solicitacoes', function (Blueprint $table) {
            $table->dropColumn(['alerta_perfil', 'alerta_id_usuario', 'alerta_tipo', 'alerta_em']);
        });
    }
};
