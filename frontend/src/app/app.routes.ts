import { Routes } from '@angular/router';
import { CONSULTORIA_ROUTES } from './consultoria.routes';

export const routes: Routes = [
  ...CONSULTORIA_ROUTES,
  { path: 'sem-acesso', loadComponent: () => import('./pages/sem-acesso.component').then((m) => m.SemAcessoComponent) },
  { path: '**', redirectTo: '' },
];
