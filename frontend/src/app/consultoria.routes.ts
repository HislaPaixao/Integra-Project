import { Routes } from '@angular/router';
import { perfilGuard, raizGuard } from './core/guards';
import { perfisDoItem } from './modulo.config';
import { AvaliacaoParecerComponent } from './pages/avaliacao-parecer.component';
import { MinhasSolicitacoesComponent } from './pages/minhas-solicitacoes.component';
import { RegulacaoComponent } from './pages/regulacao.component';
import { SolicitacaoComponent } from './pages/solicitacao.component';

/**
 * Rotas do módulo de Consultoria Ambulatorial.
 * Para encaixar no INTEGRA, use estas rotas como filhas de uma rota da plataforma
 * (ex.: { path: 'consultoria', children: CONSULTORIA_ROUTES }). Quem vê cada tela é definido em modulo.config.ts.
 */
export const CONSULTORIA_ROUTES: Routes = [
  { path: 'solicitacao', component: SolicitacaoComponent, canActivate: [perfilGuard(perfisDoItem('solicitacao'))] },
  { path: 'acompanhamento', component: MinhasSolicitacoesComponent, canActivate: [perfilGuard(perfisDoItem('acompanhamento'))] },
  { path: 'avaliacao-parecer', component: AvaliacaoParecerComponent, canActivate: [perfilGuard(perfisDoItem('avaliacao-parecer'))] },
  { path: 'regulacao', component: RegulacaoComponent, canActivate: [perfilGuard(perfisDoItem('regulacao'))] },
  { path: '', pathMatch: 'full', canActivate: [raizGuard], children: [] },
];
