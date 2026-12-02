<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pedido de consultoria feito pelo médico solicitante (3.1.3 Entidade SOLICITAÇÃO).
 *
 * Status do processo (conforme o fluxo "Parecer Interno Ambulatorial"):
 *
 *   Aguarda triagem ──(regulador)──► Triado ──(NIR)──► Finalizado
 *          ▲                  │
 *          │                  └─────► Pendente ──(solicitante complementa)──┐
 *          └───────────────────────────────────────────────────────────────┘
 */
class Solicitacao extends Model
{
    public const STATUS_AGUARDA_TRIAGEM = 'Aguarda triagem';
    public const STATUS_TRIADO          = 'Triado';
    public const STATUS_PENDENTE        = 'Pendente';
    public const STATUS_FINALIZADO      = 'Finalizado';

    public const STATUS = [
        self::STATUS_AGUARDA_TRIAGEM,
        self::STATUS_TRIADO,
        self::STATUS_PENDENTE,
        self::STATUS_FINALIZADO,
    ];

    public const PRIORIDADES = ['P1', 'P2', 'P3'];

    /** Clínicas destino disponíveis (lista definida no documento — regra de negócio 2). */
    public const ESPECIALIDADES = [
        'Ginecologia cirúrgica',
        'Cirurgia geral',
        'Endocrinologia adulto',
        'Endocrinologia pediátrica',
        'Gastroenterologia',
        'Pneumologia',
        'Proctologia',
        'Urologia',
        'Fisioterapia',
        'Nutrição',
        'Fonoaudiologia',
        'Terapia ocupacional',
    ];

    protected $table = 'solicitacoes';
    protected $primaryKey = 'id_solicitacao';

    protected $fillable = [
        'id_paciente',
        'id_solicitante',
        'especialidade',
        'descricao_clinica',
        'status',
        'data_solicitacao',
        'alerta_perfil',
        'alerta_id_usuario',
        'alerta_tipo',
        'alerta_em',
    ];

    protected function casts(): array
    {
        return [
            'data_solicitacao' => 'datetime',
            'alerta_em'        => 'datetime',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'id_paciente', 'id_paciente');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_solicitante');
    }

    public function pareceres(): HasMany
    {
        return $this->hasMany(Parecer::class, 'id_solicitacao', 'id_solicitacao');
    }

    public function prioridade(): HasOne
    {
        return $this->hasOne(Prioridade::class, 'id_solicitacao', 'id_solicitacao');
    }

    public function historico(): HasMany
    {
        return $this->hasMany(Historico::class, 'id_solicitacao', 'id_solicitacao');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class, 'id_solicitacao', 'id_solicitacao');
    }

    /**
     * Registra no histórico uma ação feita por um usuário nesta solicitação
     * (rastreabilidade exigida pelo projeto).
     */
    public function registrarHistorico(User|int $usuario, string $acao, ?string $descricao = null): Historico
    {
        return $this->historico()->create([
            'id_usuario' => $usuario instanceof User ? $usuario->id : $usuario,
            'acao'       => $acao,
            'descricao'  => $descricao,
            'data_hora'  => now(),
        ]);
    }

    // ─── Indicador de alerta (sino) ──────────────────────────────────────────

    /**
     * Liga o alerta para um perfil (e, opcionalmente, um usuário específico).
     * Só grava os campos; quem chama decide se salva junto com outra mudança.
     */
    public function sinalizar(string $perfil, string $tipo, ?int $idUsuario = null): void
    {
        $this->forceFill([
            'alerta_perfil'     => $perfil,
            'alerta_id_usuario' => $idUsuario,
            'alerta_tipo'       => $tipo,
            'alerta_em'         => now(),
        ])->save();
    }

    /** Apaga o alerta (a ação esperada foi executada). */
    public function limparAlerta(): void
    {
        if ($this->alerta_perfil === null) {
            return;
        }

        $this->forceFill([
            'alerta_perfil'     => null,
            'alerta_id_usuario' => null,
            'alerta_tipo'       => null,
            'alerta_em'         => null,
        ])->save();
    }

    /** O alerta desta solicitação é para este usuário? */
    public function alertaParaUsuario(User $usuario): bool
    {
        if ($this->alerta_perfil === null || $this->alerta_perfil !== $usuario->perfil) {
            return false;
        }

        // Solicitante: só o dono da solicitação.
        if ($usuario->perfil === User::PERFIL_SOLICITANTE) {
            return (int) $this->id_solicitante === (int) $usuario->id;
        }

        // Demais perfis: o usuário indicado, ou qualquer um do perfil se nenhum foi indicado.
        return $this->alerta_id_usuario === null || (int) $this->alerta_id_usuario === (int) $usuario->id;
    }

    /** Solicitações com alerta ativo para o usuário (usado na lista e no contador do menu). */
    public function scopeComAlertaPara($query, User $usuario)
    {
        $query->where('alerta_perfil', $usuario->perfil);

        if ($usuario->perfil === User::PERFIL_SOLICITANTE) {
            return $query->where('id_solicitante', $usuario->id);
        }

        return $query->where(function ($q) use ($usuario) {
            $q->whereNull('alerta_id_usuario')->orWhere('alerta_id_usuario', $usuario->id);
        });
    }
}
