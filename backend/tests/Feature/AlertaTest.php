<?php

namespace Tests\Feature;

use App\Models\Solicitacao;
use App\Models\User;
use Tests\Concerns\CriaDadosDeTeste;
use Tests\Concerns\MigraBancoDeTeste;
use Tests\TestCase;

/**
 * Indicador de alerta (sino): aparece para quem precisa agir e some quando a ação é feita.
 */
class AlertaTest extends TestCase
{
    use MigraBancoDeTeste, CriaDadosDeTeste;

    private function alertaNaLista(User $usuario, int $id): ?array
    {
        $this->autenticarComo($usuario);
        $linha = collect($this->getJson('/api/solicitacoes')->assertOk()->json())->firstWhere('id', $id);
        return $linha['alerta'] ?? null;
    }

    private function total(User $usuario): int
    {
        $this->autenticarComo($usuario);
        return $this->getJson('/api/alertas/resumo')->assertOk()->json('total');
    }

    public function test_pendencia_do_regulador_acende_sino_do_solicitante_e_so_dele(): void
    {
        $medico = User::factory()->create();
        $outro  = User::factory()->create();
        $reg    = User::factory()->regulador()->create();
        $s      = $this->criarSolicitacao($medico);

        $this->autenticarComo($reg);
        $this->postJson('/api/pareceres', [
            'id_solicitacao' => $s->id_solicitacao, 'texto_parecer' => 'Informar a insulina usada.', 'status' => 'Pendente',
        ])->assertCreated();

        $this->assertSame('pendencia', $this->alertaNaLista($medico, $s->id_solicitacao)['tipo']);
        $this->assertSame(1, $this->total($medico));
        $this->assertSame(0, $this->total($outro));
        $this->assertSame(0, $this->total($reg));
        $this->assertNull($this->alertaNaLista($reg, $s->id_solicitacao));
    }

    public function test_devolucao_tambem_acende_sino_do_solicitante(): void
    {
        $medico = User::factory()->create();
        $reg    = User::factory()->regulador()->create();
        $s      = $this->criarSolicitacao($medico);

        $this->autenticarComo($reg);
        $this->postJson("/api/solicitacoes/{$s->id_solicitacao}/devolver", ['motivo' => 'Faltou informar a dose diária.'])->assertOk();

        $this->assertSame(1, $this->total($medico));
    }

    public function test_resposta_do_solicitante_apaga_o_seu_sino_e_acende_o_do_regulador_que_pediu(): void
    {
        $medico = User::factory()->create();
        $reg    = User::factory()->regulador()->create();
        $outroReg = User::factory()->regulador()->create();
        $s      = $this->criarSolicitacao($medico);

        $this->autenticarComo($reg);
        $this->postJson('/api/pareceres', [
            'id_solicitacao' => $s->id_solicitacao, 'texto_parecer' => 'Informar a insulina usada.', 'status' => 'Pendente',
        ])->assertCreated();

        $this->autenticarComo($medico);
        $this->postJson("/api/solicitacoes/{$s->id_solicitacao}/complementar", ['texto' => 'Usa NPH 20UI à noite.'])->assertOk();

        $this->assertSame(0, $this->total($medico));
        $this->assertSame('resposta', $this->alertaNaLista($reg, $s->id_solicitacao)['tipo']);
        $this->assertSame(1, $this->total($reg));
        $this->assertSame(0, $this->total($outroReg), 'só o regulador que pediu recebe o sino');
    }

    public function test_sino_do_regulador_some_quando_ele_tria(): void
    {
        $medico = User::factory()->create();
        $reg    = User::factory()->regulador()->create();
        $s      = $this->criarSolicitacao($medico);

        $this->autenticarComo($reg);
        $this->postJson('/api/pareceres', ['id_solicitacao' => $s->id_solicitacao, 'texto_parecer' => 'Informar a insulina.', 'status' => 'Pendente'])->assertCreated();
        $this->autenticarComo($medico);
        $this->postJson("/api/solicitacoes/{$s->id_solicitacao}/complementar", ['texto' => 'Usa NPH 20UI à noite.'])->assertOk();
        $this->assertSame(1, $this->total($reg));

        $this->autenticarComo($reg);
        $this->postJson('/api/pareceres', ['id_solicitacao' => $s->id_solicitacao, 'texto_parecer' => 'Triagem concluída.', 'status' => 'Triado', 'prioridade' => 'P2'])->assertCreated();

        $this->assertSame(0, $this->total($reg));
        $this->assertSame(0, $this->total($medico));
    }

    public function test_apenas_abrir_nao_apaga_o_sino_e_responder_apaga(): void
    {
        $medico = User::factory()->create();
        $reg    = User::factory()->regulador()->create();
        $s      = $this->criarSolicitacao($medico);

        $this->autenticarComo($reg);
        $this->postJson('/api/pareceres', ['id_solicitacao' => $s->id_solicitacao, 'texto_parecer' => 'Informar a insulina.', 'status' => 'Pendente'])->assertCreated();

        $this->autenticarComo($medico);
        $this->getJson("/api/solicitacoes/{$s->id_solicitacao}")->assertOk()->assertJsonPath('alerta.tipo', 'pendencia');
        $this->assertSame(1, $this->total($medico), 'abrir sozinho não resolve a pendência');

        $this->postJson("/api/solicitacoes/{$s->id_solicitacao}/complementar", ['texto' => 'Usa NPH 20UI à noite.'])->assertOk();
        $this->assertSame(0, $this->total($medico));
    }

    public function test_agendamento_do_nir_nao_deixa_alerta_pendurado(): void
    {
        $medico = User::factory()->create();
        $nir    = User::factory()->nir()->create();
        $s      = $this->criarSolicitacao($medico, null, Solicitacao::STATUS_TRIADO);
        $s->sinalizar('regulador', 'resposta');

        $this->autenticarComo($nir);
        $this->postJson("/api/solicitacoes/{$s->id_solicitacao}/regulacao", [
            'conduta' => 'agendamento', 'justificativa' => 'Vaga disponível.',
            'data_agendamento' => now()->addDays(10)->format('Y-m-d H:i:s'), 'local' => 'Ambulatório HUB',
        ])->assertOk();

        $this->assertNull($s->fresh()->alerta_perfil);
    }

    public function test_devolucao_do_parecer_pelo_nir_acende_sino_do_solicitante_e_some_ao_abrir(): void
    {
        $medico = User::factory()->create();
        $nir    = User::factory()->nir()->create();
        $s      = $this->criarSolicitacao($medico, null, Solicitacao::STATUS_TRIADO);

        $this->autenticarComo($nir);
        $this->postJson("/api/solicitacoes/{$s->id_solicitacao}/regulacao", [
            'conduta' => 'devolucao_parecer', 'justificativa' => 'Atenção básica.',
        ])->assertOk()->assertJsonPath('status', 'Finalizado');

        $this->assertSame('parecer', $this->alertaNaLista($medico, $s->id_solicitacao)['tipo']);
        $this->assertSame(1, $this->total($medico));
        $this->assertSame(0, $this->total($nir));

        // Ao abrir, a resposta ainda mostra o alerta (para a tela avisar) e depois o sino some.
        $this->autenticarComo($medico);
        $this->getJson("/api/solicitacoes/{$s->id_solicitacao}")->assertOk()->assertJsonPath('alerta.tipo', 'parecer');
        $this->assertSame(0, $this->total($medico));
        $this->assertNull($this->alertaNaLista($medico, $s->id_solicitacao));
    }

    public function test_resumo_exige_login(): void
    {
        $this->getJson('/api/alertas/resumo')->assertUnauthorized();
    }
}
