import { Component } from '@angular/core';

@Component({
  selector: 'app-sem-acesso',
  standalone: true,
  template: `
    <div class="card">
      <div class="card-body">
        <h2>Sem acesso</h2>
        <p>Seu perfil não tem nenhuma tela habilitada neste módulo. Fale com o administrador da plataforma.</p>
      </div>
    </div>
  `,
})
export class SemAcessoComponent {}
