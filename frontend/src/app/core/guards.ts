import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from './auth.service';
import { Perfil } from './models';

/** Rota raiz: manda para a primeira tela do perfil. */
export const raizGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  return inject(Router).createUrlTree([auth.homePorPerfil(auth.perfil())]);
};

/** Libera a rota só para os perfis informados; os demais voltam para a própria página inicial. */
export function perfilGuard(permitidos: Perfil[]): CanActivateFn {
  return () => {
    const auth = inject(AuthService);
    const router = inject(Router);
    const perfil = auth.perfil();
    if (perfil !== null && permitidos.includes(perfil)) {
      return true;
    }
    return router.createUrlTree([auth.homePorPerfil(perfil)]);
  };
}
