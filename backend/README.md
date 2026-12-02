# Integra / NIR — Backend Laravel

**Módulo de Consultoria Ambulatorial | Residência em Software & IA (Porto Digital — TakeOff RTIV)**

API REST em **Laravel 12** com autenticação via **Laravel Sanctum**, documentação interativa **OpenAPI / Swagger (L5-Swagger)**, persistência em **PostgreSQL 16** e integração com o **AGHU**.

---

## Pré-requisitos

| Ferramenta | Versão mínima |
|---|---|
| PHP | 8.2+ (testado em 8.3) com `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `xml`, `curl` |
| Composer | 2.x |
| PostgreSQL | 15+ (ou Docker Compose na raiz do repositório) |

---

## Instalação e Configuração

### 1. Instalar dependências

```bash
composer install
```

### 2. Configurar variáveis de ambiente

**Linux / macOS:**
```bash
cp .env.example .env
php artisan key:generate
```

**Windows (PowerShell):**
```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Revise o arquivo `.env` conforme seu ambiente:
- `DB_*` → credenciais do PostgreSQL (já alinhadas ao `docker-compose.yml` da raiz: banco `integra_nir`, usuário/senha `integra`).
- `FRONTEND_URL` → origem do Angular para CORS (padrão `http://localhost:4200`).
- `AGHU_MOCK=true` → usa os 6 pacientes simulados em `database/data/aghu_pacientes.json`. Para conectar ao AGHU real, defina `AGHU_MOCK=false` e preencha `AGHU_BASE_URL` e `AGHU_TOKEN`.

> **Sobre serviços de IA:** Os endpoints de IA previstos inicialmente foram removidos do MVP atual. Nenhuma chave de API de IA é necessária para executar o backend. Consulte o [`README.md`](../README.md) da raiz para detalhes do escopo e do padrão de configuração previsto caso a camada de IA seja reativada.

### 3. Banco de dados (Migrations e Seed)

Com o PostgreSQL em execução (`docker compose up -d` na raiz):

```bash
php artisan migrate --seed
```

O `DatabaseSeeder` cria os 3 usuários de demonstração (senha `senha123`), os pacientes simulados e 5 solicitações em diferentes estágios do fluxo.

### 4. Subir o servidor

```bash
php artisan serve
```

- **API:** `http://127.0.0.1:8000`
- **Swagger UI:** `http://127.0.0.1:8000/api/documentation`

---

## Estrutura do Backend

```text
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   └── AuthController.php       # Login e logout (Sanctum)
│   │   │   ├── PacienteController.php       # Busca de pacientes no AGHU
│   │   │   ├── SolicitacaoController.php    # CRUD (sem DELETE), devolução e complemento
│   │   │   ├── ParecerController.php        # Emissão de parecer e prioridade
│   │   │   └── RegulacaoController.php      # Agendamento e conclusão pelo NIR
│   │   ├── Requests/                        # Validações (Store, Update, Devolver, Complementar, Parecer, Regulação)
│   │   └── Resources/
│   │       └── SolicitacaoResource.php      # Serialização padronizada das respostas
│   ├── Models/                              # User, Paciente, Solicitacao, Parecer, Prioridade, Agendamento, Historico
│   ├── Services/
│   │   └── AghuService.php                  # Integração HTTP e modo mock do AGHU
│   └── OpenApi.php                          # Metadados OpenAPI / Swagger
├── config/
│   ├── integra.php                          # Ajustes de integração (middleware de autenticação, perfis)
│   ├── cors.php                             # CORS para o frontend Angular
│   ├── services.php                         # Configuração do AGHU
│   └── l5-swagger.php                       # Configuração da documentação Swagger
├── database/
│   ├── data/aghu_pacientes.json             # Pacientes simulados (AGHU_MOCK=true)
│   ├── migrations/                          # Tabelas do domínio e Sanctum
│   └── seeders/DatabaseSeeder.php           # Dados de demonstração
├── routes/api.php                           # Definição das rotas da API
├── tests/                                   # Testes automatizados (PHPUnit)
├── .env.example                             # Modelo de variáveis de ambiente
└── composer.json                            # Dependências PHP
```

---

## Endpoints Disponíveis

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/api/auth/login` | Autenticar usuário e obter Bearer Token |
| `GET` | `/api/auth/me` | Dados do usuário autenticado |
| `POST` | `/api/auth/logout` | Encerrar sessão e revogar token |
| `GET` | `/api/pacientes/{prontuario}` | Buscar paciente no AGHU |
| `GET` | `/api/solicitacoes` | Listar solicitações (cada item traz `alerta` quando aguarda ação do usuário) |
| `GET` | `/api/alertas/resumo` | Quantidade de solicitações com alerta (sino) para o usuário logado |
| `POST` | `/api/solicitacoes` | Criar solicitação |
| `GET` | `/api/solicitacoes/{solicitacao}` | Consultar solicitação específica |
| `PUT` / `PATCH` | `/api/solicitacoes/{solicitacao}` | Atualizar solicitação |
| `POST` | `/api/solicitacoes/{solicitacao}/devolver` | Devolver solicitação para complementação (*Pendente*) |
| `POST` | `/api/solicitacoes/{solicitacao}/complementar` | Enviar informações complementares (*Aguarda triagem*) |
| `POST` | `/api/pareceres` | Registrar parecer de triagem e prioridade |
| `POST` | `/api/solicitacoes/{solicitacao}/regulacao` | Registrar regulação NIR (agendamento ou devolução) |

> Todos os endpoints, exceto `POST /api/auth/login`, exigem autenticação via `Authorization: Bearer {token}`. O middleware usado é configurável (`INTEGRA_AUTH_MIDDLEWARE`, ver [`../docs/INTEGRACAO-INTEGRA.md`](../docs/INTEGRACAO-INTEGRA.md)).

---

## Testes Automatizados

Os testes rodam em SQLite em memória (configurado em `phpunit.xml`), sem afetar o banco PostgreSQL:

```bash
php vendor/bin/phpunit      # 55 testes
```

---

## Exemplos de Requisição

### Login
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "medico@hospital.gov.br",
  "password": "senha123"
}
```

### Buscar paciente no AGHU
```http
GET /api/pacientes/123456
Authorization: Bearer {token}
```

### Criar solicitação
```http
POST /api/solicitacoes
Authorization: Bearer {token}
Content-Type: application/json

{
  "id_paciente": 1,
  "especialidade": "Endocrinologia adulto",
  "descricao_clinica": "Paciente com DM tipo 2, sem controle glicêmico há 6 meses."
}
```
