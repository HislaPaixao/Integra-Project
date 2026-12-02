# Guia de testes

Pré-requisito: ambiente rodando conforme o `README.md` (banco, `php artisan serve`, `npm start`).
Antes de testar, deixe o banco limpo: na pasta `backend`, `php artisan migrate:fresh --seed`.

## A. Testes automáticos do backend (2 min)
```
cd backend
php vendor/bin/phpunit
```
Esperado: `OK (55 tests, ...)`. Usam SQLite em memória; não mexem no seu PostgreSQL.

## B. Teste de integração da API (2 min)
Com banco, backend e frontend rodando, na **raiz** do projeto:
```
node testes-integracao/fluxo-completo.mjs
```
Esperado: `Resultado: 74/74 verificações passaram`. No PowerShell, se o frontend não estiver na porta 4200:
`$env:BASE_URL="http://localhost:4200"; $env:BACKEND_URL="http://127.0.0.1:8000"`.
Obs.: o script grava os relatórios em `testes-integracao/evidencias`; para não sobrescrever as evidências originais, restaure-as com `git checkout testes-integracao/evidencias` depois.

## C. Build do frontend (1 min)
```
cd frontend
npm run build
```
Esperado: termina sem erros (aviso de tamanho de CSS ou de orçamento de bundle é um alerta, não erro; se for erro, copie a mensagem).

## D. Roteiro manual nas telas (10 min) — `MODO_DEMO = true`
Abra http://localhost:4200. Não há login: a barra preta no topo troca de perfil.

1. **Abertura:** entra como *Médico solicitante*; menu lateral mostra só *Nova Solicitação* e *Acompanhamento*. Em *Acompanhamento* a solicitação do paciente **Ana Costa (#3)** está em negrito com 🔔 (pendência de exemplo), e o menu mostra "🔔 1".
2. **Menu por perfil:** clique em *Médico regulador*: o menu muda para *Avaliação de Parecer*. Em *NIR*: só *Regulação NIR*. Tente digitar `/regulacao` na barra do navegador como médico: volta para a tela dele.
3. **Nova solicitação:** como médico, prontuário `123456` → dados do AGHU; clínica *Endocrinologia adulto*; descrição de 20+ caracteres; enviar. Vai para *Acompanhamento* (status "Aguarda triagem", sem sino).
4. **Sino para o médico:** troque para *Médico regulador* → *Avaliar* a solicitação nova → resultado **Pendente**, escreva o que falta → salvar. Volte para *Médico solicitante*: aparece 🔔 na linha (em negrito) e o contador no menu (até 20 s, ou recarregue a tela).
5. **Abrir não apaga:** abra a solicitação: há uma faixa "🔔 O regulador pediu mais informações". Feche sem responder: o sino continua.
6. **Responder apaga e avisa o regulador:** abra de novo e envie as informações. O sino do médico some. Troque para *Médico regulador*: 🔔 na linha da solicitação e contador no menu.
7. **Triar apaga:** como regulador, abra e marque **Triado** com **P2** → o sino some.
8. **NIR:** troque para *NIR* → *Regular* → Agendamento (data futura, local, justificativa) → finalizar.
   **Sino da devolução:** repita o fluxo com outra solicitação triada e escolha, no NIR, a conduta *Devolução do parecer ao solicitante*. Como médico, aparece 🔔 na linha e no menu; ao abrir a solicitação, o sino some.
9. **Final:** como médico, a solicitação aparece **Finalizado** com agendamento e histórico completo.
10. **Segurança:** como médico, a lista mostra só as solicitações dele.

## E. Verificar no banco (opcional)
```
docker exec -it integra-nir-db psql -U integra integra_nir -c "select id_solicitacao,status,alerta_perfil,alerta_tipo from solicitacoes order by 1;"
```
Solicitações finalizadas ou recém-trianguladas devem ter `alerta_perfil` vazio.
