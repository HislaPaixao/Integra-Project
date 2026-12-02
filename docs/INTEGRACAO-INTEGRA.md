# Guia de integração com a plataforma INTEGRA

Este módulo foi feito para ser **encaixado** no INTEGRA. Este guia lista, em ordem, o que a equipe da plataforma
precisa ajustar. Tudo está concentrado em poucos arquivos.

| O que mudar | Onde | Esforço |
|---|---|---|
| 1. Banco de dados | `backend/.env` | Baixo (se for PostgreSQL, MySQL/MariaDB ou SQLite) |
| 2. Quem é o usuário logado (sem tela de login) | `backend/config/integra.php`, `frontend/src/app/modulo.config.ts` | Médio |
| 3. Menu lateral e quem vê cada item | `frontend/src/app/modulo.config.ts` (`MENU`) | Baixo |
| 4. Cara visual (cores, fonte) | `frontend/src/tema.css` | Baixo |
| 5. Integração com o AGHU real | `backend/.env` (`AGHU_*`) | Depende do AGHU |

---

## 1. Banco de dados

**O que o projeto usa hoje:** PostgreSQL 16 (via `docker-compose.yml`). Os dados são de demonstração (criados por
`php artisan migrate --seed`), e o AGHU é simulado. O banco em si é real; o que é "de mentira" são os dados.

**Como trocar:** o Laravel acessa o banco por Eloquent e por migrations (sem SQL específico de um fabricante),
então a troca é feita no `backend/.env`:

```env
DB_CONNECTION=pgsql        # pgsql | mysql | mariadb | sqlite | sqlsrv
DB_HOST=...
DB_PORT=...
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
```

Depois: `php artisan migrate` (cria as tabelas do módulo no banco deles).

**O que foi verificado e o que não foi (seja transparente com a empresa):**
- Verificado: PostgreSQL 16 (aplicação rodando e teste de integração) e SQLite (testes automatizados).
- **Não verificado:** MySQL/MariaDB, SQL Server, Oracle. Em outro banco, rode `php vendor/bin/phpunit` e o
  teste de integração (`node testes-integracao/fluxo-completo.mjs`) para confirmar.
- O código usa só um trecho de SQL "cru": a busca por nome (`LOWER(nome) LIKE ?` em `SolicitacaoController::index`), que é padrão.

**Tabelas criadas pelo módulo** (todas em `backend/database/migrations`):
`pacientes` (cópia local dos dados vindos do AGHU), `solicitacoes`, `prioridades`, `pareceres`, `agendamentos`,
`historicos`, mais colunas `crm` e `perfil` em `users` e a tabela `personal_access_tokens` (Sanctum).

**Se a plataforma já tem sua própria tabela de usuários:** o módulo só precisa de `id`, nome, CRM e perfil.
Ajuste o model `app/Models/User.php` (`$table`, e um acessor `perfil` que traduza os papéis deles para
`solicitante`, `regulador` e `nir`). As colunas `id_solicitante`, `id_regulador` e `id_usuario` apontam para o `id` desse usuário.

---

## 2. Sem tela de login: usuário e perfil vêm da plataforma

O módulo **não tem mais tela de login**. Há dois modos, escolhidos em `frontend/src/app/modulo.config.ts`:

- `MODO_DEMO = true` (padrão): o módulo roda sozinho. Uma barra escura no topo permite "entrar como" médico,
  regulador ou NIR (usa os usuários do seed). Serve para apresentar e testar.
- `MODO_DEMO = false`: uso dentro do INTEGRA. A barra some e a plataforma informa quem está logado.

### Frontend (Angular)

No ponto em que o INTEGRA carrega o módulo, informe o usuário e o token:

```ts
const auth = inject(AuthService);
auth.definirSessao({ id: 7, nome: 'Dra. Maria', crm: 'DF-12345', perfil: 'regulador' });
auth.definirProvedorToken(() => tokenDaSessaoDaPlataforma);   // vai no header Authorization: Bearer ...
```

As rotas do módulo estão em `frontend/src/app/consultoria.routes.ts` (`CONSULTORIA_ROUTES`) e podem ser usadas
como filhas de uma rota da plataforma: `{ path: 'consultoria', children: CONSULTORIA_ROUTES }`.

### Backend (Laravel)

Todas as rotas do módulo passam por um único middleware, definido em `backend/config/integra.php`:

```env
INTEGRA_AUTH_MIDDLEWARE=auth:sanctum     # demonstração
```

Na plataforma, troque pelo guard/middleware que ela já usa. A única exigência: depois dele, `$request->user()` deve
devolver o usuário logado com o campo `perfil` (`solicitante`, `regulador` ou `nir`). O módulo continua conferindo
as permissões de cada ação no servidor (um médico solicitante nunca consegue emitir parecer, por exemplo).

> O endpoint `POST /api/auth/login` existe só para o modo demonstração. Pode ser removido na plataforma.

---

## 3. Menu lateral e visibilidade por perfil

Em `frontend/src/app/modulo.config.ts`, a lista `MENU` define cada item e **quem o enxerga**:

```ts
{ id: 'avaliacao-parecer', rotulo: 'Avaliação de Parecer', rota: '/avaliacao-parecer',
  perfis: ['regulador'], mostraAlertas: true },
```

- Para liberar um item para outro perfil, edite `perfis` (ex.: `['regulador', 'nir']`).
- A mesma lista controla a proteção das rotas: quem não está em `perfis` é redirecionado.
- Dentro do INTEGRA, cada item vira uma entrada do menu lateral da plataforma (rótulo + rota).
- O contador de alertas (sino) aparece nos itens com `mostraAlertas: true`.

**Atenção:** esconder o item do menu não protege a API. A proteção real está no backend (`FormRequest::authorize`
de cada ação). Se a plataforma mudar quem pode fazer o quê, ajuste também esses `authorize`.

---

## 4. Cara visual do INTEGRA

Todas as cores, a fonte, o arredondamento e a largura do menu estão em **um arquivo**: `frontend/src/tema.css`
(variáveis CSS). Basta trocar os valores para combinar com a identidade do INTEGRA. Nenhuma cor está escrita direto
nas telas, exceto as cores dos selos de status (`.st-*`) em `frontend/src/styles.css`.

> O layout atual (topo + menu lateral + conteúdo) é um substituto: dentro do INTEGRA, topo e menu lateral são os da plataforma.
> Faltam prints da plataforma para replicar o visual com fidelidade (solicitados à empresa).

---

## 5. Indicador de alerta (sino 🔔)

**Regra:**
- O regulador pede mais informações (resultado *Pendente*, ou a ação "devolver") → o sino acende **para o médico solicitante dono** daquela solicitação.
- O solicitante responde (*complementar*) → o sino dele some e acende **para o regulador que fez o pedido**
  (ou para qualquer regulador, se não houver registro de quem pediu).
- O NIR devolve o parecer (conduta *devolução do parecer*) → o sino acende **para o médico solicitante**; como não há nada a responder, ele some **quando o médico abre** a solicitação.
- O sino **some automaticamente quando a ação é executada**: o solicitante responde, ou o regulador emite o parecer
  (o agendamento pelo NIR também limpa qualquer alerta pendente). Só abrir a solicitação não apaga (assim não se esquece a pendência).

**Onde aparece:** ícone 🔔 e linha em negrito na lista; faixa de aviso dentro da solicitação; contador no item do menu.
O contador atualiza a cada 20 s (`INTERVALO_ALERTAS_MS`).

**Para o time da plataforma:** o estado fica em 4 colunas de `solicitacoes` (`alerta_perfil`, `alerta_id_usuario`,
`alerta_tipo`, `alerta_em`). A API devolve `alerta` em cada solicitação (somente para quem deve agir) e
`GET /api/alertas/resumo` devolve o total. Se quiserem que o alerta também apareça na criação de uma solicitação nova,
basta chamar `$solicitacao->sinalizar('regulador', 'resposta')` em `SolicitacaoController::store`.


## Visual

O tema (`frontend/src/tema.css`) usa as cores do `_variables.scss`/`themes.scss` do INTEGRA (verde `#719c06`, fundo cinza `#dddfe1`, fontes Roboto e Raleway). Menu lateral verde, faixa verde de título com cantos arredondados, botões Filtrar (verde) e Limpar (cinza). O logotipo oficial não está no repositório: o topo mostra o texto "INTEGRA"; na plataforma, o topo é o da própria plataforma. Para ajustar, edite só as variáveis do `tema.css`.
