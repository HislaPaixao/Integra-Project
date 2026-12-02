import { Injectable, inject, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { Observable, catchError, firstValueFrom, of, tap } from 'rxjs';
import { API_BASE, MODO_DEMO, menuDoPerfil } from '../modulo.config';
import { USUARIOS_DEMO } from './demo.config';
import { LoginResposta, Perfil, Usuario } from './models';

const CHAVE_TOKEN = 'integra_token';
const CHAVE_USUARIO = 'integra_usuario';

/**
 * Sessão do usuário no módulo.
 *
 *  - MODO_DEMO = true : entra sozinho como médico e permite trocar de perfil pela barra de demonstração.
 *  - MODO_DEMO = false: a plataforma INTEGRA informa o usuário e o token:
 *        auth.definirSessao({ id, nome, crm, perfil });
 *        auth.definirProvedorToken(() => tokenDaPlataforma);
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);

  readonly usuario = signal<Usuario | null>(null);
  private tokenMemoria: string | null = null;
  private provedorToken: (() => string | null) | null = null;

  // ─── Para a plataforma INTEGRA ────────────────────────────────────────────

  /** Informa quem está logado na plataforma (nome, CRM e perfil do módulo). */
  definirSessao(usuario: Usuario): void {
    this.usuario.set(usuario);
  }

  /** Informa como obter o token que a plataforma envia à API (ex.: o token da sessão dela). */
  definirProvedorToken(provedor: () => string | null): void {
    this.provedorToken = provedor;
  }

  // ─── Uso interno ──────────────────────────────────────────────────────────

  token(): string | null {
    if (this.provedorToken) {
      return this.provedorToken();
    }
    if (this.tokenMemoria) {
      return this.tokenMemoria;
    }
    try {
      return localStorage.getItem(CHAVE_TOKEN);
    } catch {
      return null;
    }
  }

  get logado(): boolean {
    return this.usuario() !== null;
  }

  perfil(): Perfil | null {
    return this.usuario()?.perfil ?? null;
  }

  /** Chamado na inicialização do app (antes das rotas). */
  async iniciar(): Promise<void> {
    if (!MODO_DEMO) {
      return;
    }

    if (this.token()) {
      const atual = await firstValueFrom(
        this.http.get<Usuario>(`${API_BASE}/auth/me`).pipe(catchError(() => of(null))),
      );
      if (atual) {
        this.usuario.set(atual);
        return;
      }
    }

    const perfilSalvo = this.perfilSalvo() ?? 'solicitante';
    await firstValueFrom(this.entrarComoDemo(perfilSalvo).pipe(catchError(() => of(null))));
  }

  /** Demonstração: entra como o usuário de demonstração do perfil escolhido. */
  entrarComoDemo(perfil: Perfil): Observable<LoginResposta> {
    const demo = USUARIOS_DEMO.find((u) => u.perfil === perfil) ?? USUARIOS_DEMO[0];
    return this.http
      .post<LoginResposta>(`${API_BASE}/auth/login`, { email: demo?.email, password: demo?.senha })
      .pipe(
        tap((resp) => {
          this.tokenMemoria = resp.token;
          try {
            localStorage.setItem(CHAVE_TOKEN, resp.token);
            localStorage.setItem(CHAVE_USUARIO, JSON.stringify(resp.usuario));
          } catch {
            /* armazenamento indisponível: vale só até recarregar */
          }
          this.usuario.set(resp.usuario);
        }),
      );
  }

  /** Demonstração: troca de perfil e vai para a primeira tela dele. */
  trocarPerfilDemo(perfil: Perfil): void {
    this.entrarComoDemo(perfil).subscribe({
      next: (resp) => void this.router.navigate([this.homePorPerfil(resp.usuario.perfil)]),
    });
  }

  /** Sessão inválida (401): no modo demonstração, volta a entrar sozinho; na plataforma, quem decide é ela. */
  sessaoExpirada(): void {
    if (!MODO_DEMO) {
      return;
    }
    this.limparSessaoLocal();
    window.location.reload();
  }

  homePorPerfil(perfil: Perfil | null): string {
    return menuDoPerfil(perfil)[0]?.rota ?? '/sem-acesso';
  }

  private limparSessaoLocal(): void {
    this.tokenMemoria = null;
    try {
      localStorage.removeItem(CHAVE_TOKEN);
      localStorage.removeItem(CHAVE_USUARIO);
    } catch {
      /* ignora */
    }
    this.usuario.set(null);
  }

  private perfilSalvo(): Perfil | null {
    try {
      const bruto = localStorage.getItem(CHAVE_USUARIO);
      return bruto ? (JSON.parse(bruto) as Usuario).perfil : null;
    } catch {
      return null;
    }
  }
}
