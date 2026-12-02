import { Injectable, OnDestroy, effect, inject, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Subscription, catchError, of, switchMap, timer } from 'rxjs';
import { API_BASE, INTERVALO_ALERTAS_MS } from '../modulo.config';
import { AuthService } from './auth.service';

/** Contador de alertas (sino) do usuário logado. Atualiza sozinho e sob demanda. */
@Injectable({ providedIn: 'root' })
export class AlertaService implements OnDestroy {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(AuthService);

  readonly total = signal(0);
  private inscricao: Subscription | null = null;

  constructor() {
    // Reinicia a consulta periódica sempre que o usuário muda (troca de perfil, login...).
    effect(
      () => {
        const usuario = this.auth.usuario();
        this.inscricao?.unsubscribe();
        this.inscricao = null;
        this.total.set(0);
        if (usuario) {
          this.inscricao = timer(0, INTERVALO_ALERTAS_MS)
            .pipe(switchMap(() => this.consultar()))
            .subscribe((n) => this.total.set(n));
        }
      },
      { allowSignalWrites: true },
    );
  }

  /** Força uma atualização agora (chamar depois de uma ação que muda os alertas). */
  atualizar(): void {
    if (this.auth.usuario()) {
      this.consultar().subscribe((n) => this.total.set(n));
    }
  }

  ngOnDestroy(): void {
    this.inscricao?.unsubscribe();
  }

  private consultar() {
    return this.http.get<{ total: number }>(`${API_BASE}/alertas/resumo`).pipe(
      switchMap((r) => of(r.total)),
      catchError(() => of(0)),
    );
  }
}
