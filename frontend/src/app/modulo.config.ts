import { Perfil } from './core/models';

/**
 * ============================================================================
 *  CONFIGURAÇÃO DO MÓDULO — é aqui que a equipe da plataforma INTEGRA ajusta
 *  o encaixe. Detalhes em docs/INTEGRACAO-INTEGRA.md
 * ============================================================================
 */

/**
 * MODO_DEMO = true  → o módulo roda sozinho (apresentação/testes): mostra uma barra para
 *                     "entrar como" médico, regulador ou NIR, sem tela de login.
 * MODO_DEMO = false → uso dentro do INTEGRA: nenhuma barra, nenhum login. O usuário e o
 *                     token vêm da plataforma (ver AuthService.definirSessao).
 */
export const MODO_DEMO = true;

/** Endereço base da API do módulo (com o proxy do `npm start`, basta '/api'). */
export const API_BASE = '/api';

export interface ItemMenu {
  /** Identificador estável (não mude: as rotas usam). */
  id: 'solicitacao' | 'acompanhamento' | 'avaliacao-parecer' | 'regulacao';
  /** Texto exibido no menu lateral. */
  rotulo: string;
  /** Rota dentro do módulo. */
  rota: string;
  /** Perfis que enxergam este item. A plataforma decide quem vê o quê editando esta lista. */
  perfis: Perfil[];
  /** Mostra o contador de alertas (sino) neste item. */
  mostraAlertas: boolean;
}

/** Itens do menu lateral e quem pode ver cada um. */
export const MENU: ItemMenu[] = [
  { id: 'solicitacao', rotulo: 'Nova Solicitação', rota: '/solicitacao', perfis: ['solicitante'], mostraAlertas: false },
  { id: 'acompanhamento', rotulo: 'Acompanhamento', rota: '/acompanhamento', perfis: ['solicitante'], mostraAlertas: true },
  { id: 'avaliacao-parecer', rotulo: 'Avaliação de Parecer', rota: '/avaliacao-parecer', perfis: ['regulador'], mostraAlertas: true },
  { id: 'regulacao', rotulo: 'Regulação NIR', rota: '/regulacao', perfis: ['nir'], mostraAlertas: false },
];

/** Perfis que podem abrir uma tela (usado pelas rotas e pela proteção de acesso). */
export function perfisDoItem(id: ItemMenu['id']): Perfil[] {
  return MENU.find((m) => m.id === id)?.perfis ?? [];
}

/** Itens de menu visíveis para um perfil. */
export function menuDoPerfil(perfil: Perfil | null): ItemMenu[] {
  return perfil === null ? [] : MENU.filter((m) => m.perfis.includes(perfil));
}

/** Intervalo (ms) em que o contador do sino é atualizado. */
export const INTERVALO_ALERTAS_MS = 20000;
