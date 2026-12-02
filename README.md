# Integra / NIR — Módulo de Consultoria Ambulatorial

Sistema web para solicitação, triagem, regulação e agendamento de consultorias ambulatoriais hospitalares, desenvolvido na **Residência em Software & IA (Porto Digital — TakeOff RTIV)**.

**Stack principal:** Angular 18 (frontend) · Laravel 12 + Sanctum + L5-Swagger (backend) · PostgreSQL 16 (banco de dados) · Integração AGHU.

---

## Integração com a plataforma INTEGRA

Veja o guia [`docs/INTEGRACAO-INTEGRA.md`](docs/INTEGRACAO-INTEGRA.md): troca de banco, usuário/perfil vindos da plataforma (sem login), menu lateral por perfil, tema visual e o indicador de alerta. O passo a passo de testes está em [`docs/GUIA-DE-TESTES.md`](docs/GUIA-DE-TESTES.md).

---

## Sumário

1. [Arquitetura e Estrutura do Repositório](#arquitetura-e-estrutura-do-repositório)
2. [Pré-requisitos](#pré-requisitos)
3. [Guia de Implantação (Passo a Passo)](#guia-de-implantação-passo-a-passo)
4. [Variáveis de Ambiente e Chaves de API](#variáveis-de-ambiente-e-chaves-de-api)
5. [Serviços de Inteligência Artificial (Escopo Atual e Configuração Prevista)](#serviços-de-inteligência-artificial-escopo-atual-e-configuração-prevista)
6. [Dados de Demonstração (Seed e AGHU Simulado)](#dados-de-demonstração-seed-e-aghu-simulado)
7. [Fluxo Funcional e Roteiro de Demonstração](#fluxo-funcional-e-roteiro-de-demonstração)
8. [Endpoints da API](#endpoints-da-api)
9. [Testes e Verificação do Ambiente](#testes-e-verificação-do-ambiente)
10. [Solução de Problemas Comuns](#solução-de-problemas-comuns)

---

## Arquitetura e Estrutura do Repositório

```text
Integra-Project-main/
├── docker-compose.yml       # Banco PostgreSQL 16 pronto para desenvolvimento/demonstração
├── backend/                 # API REST em Laravel 12 (porta 8000)
│   ├── app/                 # Controllers, FormRequests, Models, Resources e AghuService
│   ├── config/              # cors.php, services.php (AGHU), l5-swagger.php, database.php
│   ├── database/            # Migrations, DatabaseSeeder e dados simulados do AGHU
│   ├── routes/api.php       # Rotas protegidas por Laravel Sanctum
│   ├── tests/               # 55 testes automatizados (Unit + Feature em PHPUnit)
│   └── .env.example         # Modelo de variáveis de ambiente do backend
├── frontend/                # SPA em Angular 18 (porta 4200)
│   ├── proxy.conf.json      # Encaminha chamadas /api → http://127.0.0.1:8000
│   └── src/                 # tema.css (cores) · app/modulo.config.ts (menu e perfis) · app/pages (telas)
├── docs/                    # Guia de integração com a plataforma INTEGRA e guia de testes
└── testes-integracao/       # Script E2E de API (fluxo-completo.mjs) e evidências
```

Durante o desenvolvimento, o servidor Angular (`http://localhost:4200`) utiliza `frontend/proxy.conf.json` automaticamente via `npm start`, redirecionando todas as requisições `/api` para o backend Laravel em `http://127.0.0.1:8000`.

---

## Pré-requisitos

| Ferramenta | Versão mínima | Observações |
|---|---|---|
| **Docker** + **Docker Compose** | 24+ / v2 | Recomendado para subir o PostgreSQL 16 (opcional se já tiver PostgreSQL local) |
| **PHP** | 8.2+ (testado em 8.3) | Extensões habilitadas: `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `xml`, `curl`, `fileinfo` |
| **Composer** | 2.x | Gerenciador de dependências do Laravel |
| **Node.js** + **npm** | 18+ | Para rodar o Angular 18 e o script de integração (`fluxo-completo.mjs`) |

---

## Guia de Implantação (Passo a Passo)

Para recriar o ambiente localmente, utilize **3 terminais** (banco, backend e frontend) a partir da raiz do repositório.

### 1. Clonar o repositório

```bash
git clone <URL_DO_REPOSITORIO>
cd Integra-Project-main
```

### 2. Subir o banco de dados (PostgreSQL 16)

```bash
docker compose up -d
```

Esse comando cria o container `integra-nir-db` na porta `5432` com as credenciais padrão já alinhadas ao `backend/.env.example`:
- **Banco:** `integra_nir`
- **Usuário:** `integra`
- **Senha:** `integra`

Comandos úteis do Docker:
```bash
docker compose ps          # verifica se o container está healthy
docker compose down        # desliga mantendo os dados no volume integra_pgdata
docker compose down -v     # desliga e apaga os dados do banco
```

> **Sem Docker?** Utilize qualquer instância PostgreSQL 15+ local ou remota e atualize as variáveis `DB_*` em `backend/.env`.

### 3. Configurar e iniciar o Backend (porta 8000)

**Linux / macOS:**
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

**Windows (PowerShell):**
```powershell
cd backend
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

- **API:** `http://127.0.0.1:8000`
- **Documentação Swagger (OpenAPI):** `http://127.0.0.1:8000/api/documentation`

> O comando `php artisan migrate --seed` cria todas as tabelas e popula os 3 usuários de demonstração, os pacientes simulados e 5 solicitações em diferentes estados do fluxo.

### 4. Configurar e iniciar o Frontend (porta 4200)

Em um novo terminal, na raiz do repositório:

```bash
cd frontend
npm install
npm start
```

- **Aplicação Web:** `http://localhost:4200`

Para gerar o build de produção do frontend:
```bash
cd frontend
npm run build
# Artefatos gerados em frontend/dist/frontend/browser
```

---

## Variáveis de Ambiente e Chaves de API

Todas as configurações sensíveis e de ambiente ficam em `backend/.env` (arquivo ignorado pelo Git; copie a partir de `backend/.env.example`).

### Aplicação e CORS

| Variável | Exemplo / Padrão | Obrigatória | Descrição |
|---|---|---|---|
| `APP_NAME` | `"Integra NIR"` | Sim | Nome exibido na aplicação e documentação |
| `APP_ENV` | `local` / `production` | Sim | Ambiente de execução do Laravel |
| `APP_KEY` | *(gerada via `php artisan key:generate`)* | Sim | Chave criptográfica usada por sessões, tokens e encriptação |
| `APP_DEBUG` | `true` (`false` em produção) | Sim | Exibe stack traces detalhados em desenvolvimento |
| `APP_URL` | `http://localhost:8000` | Sim | URL base do backend |
| `APP_TIMEZONE` | `America/Sao_Paulo` | Não | Fuso horário padrão para registros de histórico e agendamentos |
| `APP_LOCALE` | `pt_BR` | Não | Idioma padrão das mensagens de validação |
| `FRONTEND_URL` | `http://localhost:4200` | Sim | Origem permitida na política de CORS (`backend/config/cors.php`) |
| `L5_SWAGGER_GENERATE_ALWAYS` | `true` (`false` em produção) | Não | Regenera a especificação OpenAPI automaticamente ao abrir `/api/documentation` |

### Banco de Dados (PostgreSQL)

| Variável | Padrão (`docker-compose.yml`) | Obrigatória | Descrição |
|---|---|---|---|
| `DB_CONNECTION` | `pgsql` | Sim | Driver de banco de dados |
| `DB_HOST` | `127.0.0.1` | Sim | Endereço do servidor PostgreSQL |
| `DB_PORT` | `5432` | Sim | Porta do PostgreSQL |
| `DB_DATABASE` | `integra_nir` | Sim | Nome do banco de dados |
| `DB_USERNAME` | `integra` | Sim | Usuário do banco |
| `DB_PASSWORD` | `integra` | Sim | Senha do banco (alterar obrigatoriamente em produção) |

### Integração Hospitalar — AGHU (`backend/config/services.php`)

| Variável | Padrão | Obrigatória | Descrição |
|---|---|---|---|
| `AGHU_MOCK` | `true` | Sim | `true` usa pacientes simulados de `backend/database/data/aghu_pacientes.json`; `false` consulta a API real do AGHU |
| `AGHU_BASE_URL` | *(vazio em mock)* | Se `AGHU_MOCK=false` | URL base da API do AGHU fornecida pela TI do hospital |
| `AGHU_TOKEN` | *(vazio em mock)* | Se `AGHU_MOCK=false` | Bearer Token / chave de API para autenticação no AGHU |
| `AGHU_TIMEOUT` | `5` | Não | Timeout (em segundos) para chamadas HTTP ao AGHU |

---

## Serviços de Inteligência Artificial (Escopo Atual e Configuração Prevista)

### Estado atual do MVP
Na versão atual entregue neste repositório, **as funcionalidades de IA previstas inicialmente** (auxílio à descrição clínica, resumo automático, sugestão de prioridade P1/P2/P3 e apoio à redação de parecer) **foram removidas do escopo ativo do código-fonte** para priorizar a estabilidade do fluxo regulatório, a rastreabilidade clínica e a segurança das decisões assistenciais.

Por esse motivo:
- **Não existem endpoints `/api/ia/*` ativos** nem dependências de SDKs de LLM no `composer.json` ou `package.json`.
- **Nenhuma chave de API de IA é obrigatória** para instalar, rodar ou testar o ambiente atual.

### Padrão de configuração previsto para reativação de serviços de IA
Caso a equipe reative a camada de IA em evoluções futuras (ex.: integração com Google Gemini ou OpenAI no backend Laravel via `config/services.php`), a configuração deverá seguir o padrão abaixo em `backend/.env`:

```env
# Exemplo de configuração futura (não exigido no MVP atual)
AI_PROVIDER=gemini                 # Ex.: gemini | openai
AI_API_KEY=sua_chave_de_api_aqui   # Chave obtida no Google AI Studio ou OpenAI Platform
AI_MODEL=gemini-2.5-flash          # Modelo utilizado para resumo/triagem assistida
AI_TIMEOUT=15                      # Timeout em segundos para chamadas ao provedor de IA
```

**Boas práticas de segurança para chaves de API:**
- Nunca versione o arquivo `backend/.env` ou chaves reais no repositório Git (o `.gitignore` já protege `.env`).
- Em ambientes de homologação e produção, injete `APP_KEY`, `DB_PASSWORD`, `AGHU_TOKEN` e eventuais `AI_API_KEY` via variáveis de ambiente do servidor ou gerenciador de segredos (*Secret Manager*).

---

## Dados de Demonstração (Seed e AGHU Simulado)

### Usuários de demonstração (senha padrão: `senha123`)

O módulo **não tem tela de login**: na plataforma INTEGRA, o usuário e o perfil vêm da própria plataforma. Em modo demonstração (`MODO_DEMO = true` em `frontend/src/app/modulo.config.ts`), uma barra no topo permite alternar entre os perfis abaixo.

| Perfil | Nome | CRM | E-mail | Telas acessíveis |
|---|---|---|---|---|
| **Médico Solicitante** | Dr. Carlos Mendes | `PR-54321` | `medico@hospital.gov.br` | Nova Solicitação, Acompanhamento |
| **Médico Regulador** | Dra. Helena Souza | `DF-11111` | `regulador@hospital.gov.br` | Avaliação de Parecer |
| **NIR** | Marina Lopes (NIR) | — | `nir@hospital.gov.br` | Regulação NIR |

### Pacientes simulados do AGHU (`AGHU_MOCK=true`)

Prontuários disponíveis em `backend/database/data/aghu_pacientes.json`:
- `123456` — Ana Beatriz Ferreira
- `654321` — João Pedro Oliveira
- `345678` — Ana Costa
- `778899` — Marcos Antônio Lima
- `889900` — Luciana Gomes Rocha
- `990011` — Roberto Carlos Nunes

---

## Fluxo Funcional e Roteiro de Demonstração

### Ciclo de vida de uma solicitação
1. **Solicitante** busca o paciente pelo prontuário (AGHU) e cria a solicitação → status **`Aguarda triagem`**.
2. **Regulador** analisa o caso e emite parecer:
   - **`Triado`** (com prioridade `P1`, `P2` ou `P3`), ou
   - **`Pendente`** (devolve solicitando informações complementares com motivo obrigatório).
3. **Solicitante** complementa uma solicitação **`Pendente`** → retorna para **`Aguarda triagem`**.
4. **NIR** regula uma solicitação **`Triado`**: registra agendamento (data/hora + local) ou devolução do parecer → status **`Finalizado`**.

**Indicador de alerta (sino 🔔):** o pedido de informações do regulador acende o sino para o médico solicitante; a resposta dele acende para o regulador. O NIR, ao devolver o parecer, acende o sino para o médico solicitante (some quando ele abre a solicitação). Nos outros casos, o sino some quando a ação é executada (resposta / parecer).

Todas as transições são auditadas na tabela de histórico (`CRIACAO`, `EDICAO`, `TRIAGEM`, `PENDENCIA`, `COMPLEMENTO`, `REGULACAO`, `DEVOLUCAO`). Solicitações não podem ser excluídas (`DELETE` intencionalmente ausente).

### Roteiro rápido de demonstração
1. Entrar como **médico** (barra de demonstração no topo; abre como médico por padrão) → *Nova Solicitação*: informar prontuário `123456`, escolher especialidade, preencher descrição (mín. 20 caracteres) e enviar.
2. Trocar para **regulador** na barra de demonstração → *Avaliar* a solicitação → devolver como **Pendente** informando o motivo.
3. Voltar ao **médico** → *Acompanhamento* → abrir solicitação pendente → enviar informações complementares.
4. **Regulador** → classificar como **Triado** com prioridade `P2`.
5. Trocar para **NIR** → *Regular* → informar data, hora e local do agendamento.
6. **Médico** visualiza status **Finalizado**, dados do agendamento e histórico completo.
7. **Sino 🔔:** ao devolver como Pendente, o sino aparece para o médico (lista, menu e dentro da solicitação); ao responder, some para ele e aparece para o regulador; some quando o regulador emite o parecer.
8. Opcional: explorar os endpoints autenticados no Swagger (`http://127.0.0.1:8000/api/documentation`).

---

## Endpoints da API

Todas as rotas abaixo (exceto `/api/auth/login`) exigem header `Authorization: Bearer <token>` obtido via Laravel Sanctum.

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/api/auth/login` | Autentica usuário e retorna token Sanctum |
| `GET` | `/api/auth/me` | Retorna dados do usuário autenticado (nome, CRM, perfil) |
| `POST` | `/api/auth/logout` | Revoga o token atual |
| `GET` | `/api/pacientes/{prontuario}` | Busca paciente no AGHU (ou mock) e sincroniza localmente |
| `GET` | `/api/solicitacoes` | Lista solicitações conforme perfil e filtros (cada item traz `alerta` quando aguarda ação do usuário) |
| `GET` | `/api/alertas/resumo` | Quantidade de solicitações com sino para o usuário logado |
| `POST` | `/api/solicitacoes` | Cria nova solicitação de consultoria |
| `GET` | `/api/solicitacoes/{solicitacao}` | Detalha solicitação, pareceres, agendamento e histórico |
| `PUT` / `PATCH` | `/api/solicitacoes/{solicitacao}` | Atualiza solicitação (apenas dono, em *Aguarda triagem* ou *Pendente*) |
| `POST` | `/api/solicitacoes/{solicitacao}/devolver` | Devolve solicitação para complementação (*Pendente*) |
| `POST` | `/api/solicitacoes/{solicitacao}/complementar` | Solicitante envia informações complementares (*Aguarda triagem*) |
| `POST` | `/api/pareceres` | Regulador registra parecer de triagem e prioridade |
| `POST` | `/api/solicitacoes/{solicitacao}/regulacao` | NIR conclui regulação (agendamento ou devolução do parecer) |

---

## Testes e Verificação do Ambiente

### 1. Testes unitários e de feature do Backend (PHPUnit)
Os testes utilizam SQLite em memória (`backend/phpunit.xml`) e não alteram o PostgreSQL (55 testes, incluindo o indicador de alerta):

```bash
cd backend
php vendor/bin/phpunit
```

> **Nota:** Utilize `php vendor/bin/phpunit` diretamente em vez de `php artisan test`, pois o pacote `nunomaduro/collision` não está incluído no `composer.json`.

### 2. Teste de integração ponta a ponta (API + Proxy Angular + PostgreSQL)
Com o PostgreSQL, o backend (`php artisan serve`) e o frontend (`npm start`) em execução, rode a partir da raiz:

```bash
node testes-integracao/fluxo-completo.mjs
```

O script confere 74 verificações, incluindo o sino. Mais detalhes e evidências dos testes estão em [`testes-integracao/README.md`](testes-integracao/README.md).

---

## Solução de Problemas Comuns

| Sintoma | Causa provável | Como resolver |
|---|---|---|
| `could not find driver` ao rodar `php artisan migrate` | Extensão `pdo_pgsql` desabilitada no PHP | Habilite `extension=pdo_pgsql` e `extension=pgsql` no `php.ini` e reinicie o terminal |
| `No application encryption key has been specified` | `APP_KEY` vazia no `backend/.env` | Execute `php artisan key:generate` dentro de `backend/` |
| Porta `5432` já em uso ao subir o Docker | Outro PostgreSQL rodando localmente | Pare o serviço local ou ajuste a porta em `docker-compose.yml` e `DB_PORT` no `backend/.env` |
| Erro de CORS no navegador | Frontend rodando em porta diferente de `4200` | Atualize `FRONTEND_URL` em `backend/.env` e reinicie o `php artisan serve` |
| Tela sem usuário / "Sem conexão com o servidor" | Backend fora do ar | Rode `php artisan serve` em `backend/` |
| `Command "test" is not defined` | Uso de `php artisan test` sem `collision` | Execute `php vendor/bin/phpunit` |
