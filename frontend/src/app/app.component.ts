import { Component, computed, inject } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AlertaService } from './core/alerta.service';
import { AuthService } from './core/auth.service';
import { USUARIOS_DEMO } from './core/demo.config';
import { MODO_DEMO, menuDoPerfil } from './modulo.config';

/**
 * Casca visual do módulo: topo + menu lateral + conteúdo.
 * Dentro do INTEGRA, o menu lateral e o topo são os da plataforma; os itens daqui
 * (MENU em modulo.config.ts) é que viram entradas no menu dela.
 */
@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <div class="layout">
      @if (modoDemo) {
        <div class="barra-demo">
          <span>Modo demonstração — entrar como:</span>
          @for (u of usuariosDemo; track u.perfil) {
            <button type="button" class="btn-demo" [class.ativo]="auth.usuario()?.perfil === u.perfil"
                    (click)="auth.trocarPerfilDemo(u.perfil)">{{ u.rotulo }}</button>
          }
        </div>
      }
      <header class="navbar">
        <div class="logo">
          <h1>Integra</h1>
          <span>NIR · Consultoria Ambulatorial</span>
        </div>
        @if (auth.usuario(); as u) {
          <div class="usuario">
            <strong>{{ u.nome }}</strong>
            <small>{{ rotuloPerfil(u.perfil) }}@if (u.crm) { · CRM {{ u.crm }} }</small>
          </div>
        }
      </header>

      <div class="corpo">
        <nav class="menu-lateral" aria-label="Menu do módulo">
          @for (item of itens(); track item.id) {
            <a [routerLink]="item.rota" routerLinkActive="ativo">
              <span>{{ item.rotulo }}</span>
              @if (item.mostraAlertas && alertas.total() > 0) {
                <span class="contador" title="Solicitações aguardando sua ação">🔔 {{ alertas.total() }}</span>
              }
            </a>
          }
        </nav>
        <main class="content">
          <router-outlet />
        </main>
      </div>
    </div>
  `,
})
export class AppComponent {
  readonly auth = inject(AuthService);
  readonly alertas = inject(AlertaService);
  readonly modoDemo = MODO_DEMO;
  readonly usuariosDemo = USUARIOS_DEMO;
  readonly itens = computed(() => menuDoPerfil(this.auth.perfil()));

  rotuloPerfil(perfil: string): string {
    return USUARIOS_DEMO.find((u) => u.perfil === perfil)?.rotulo ?? perfil;
  }
}
