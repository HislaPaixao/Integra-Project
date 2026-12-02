<?php

/*
|--------------------------------------------------------------------------
| Integração com a plataforma INTEGRA
|--------------------------------------------------------------------------
|
| Tudo que a equipe da plataforma precisa ajustar ao encaixar este módulo
| fica concentrado aqui e em routes/api.php (ver docs/INTEGRACAO-INTEGRA.md).
|
*/

return [

    // Middleware que identifica o usuário em TODAS as rotas do módulo.
    // Demonstração: 'auth:sanctum' (token Bearer). Na plataforma: troque pelo guard/
    // middleware que ela já usa (ex.: 'auth:api', 'auth:web' ou um middleware próprio).
    // O importante é que, depois dele, $request->user() devolva o usuário logado.
    'auth_middleware' => env('INTEGRA_AUTH_MIDDLEWARE', 'auth:sanctum'),

    // Perfis do módulo. O valor é o que o usuário precisa ter no campo `perfil`.
    // Se a plataforma usa outros nomes de papel, mapeie em User::getPerfilAttribute().
    'perfis' => [
        'solicitante' => 'Médico solicitante',
        'regulador'   => 'Médico regulador',
        'nir'         => 'NIR',
    ],

];
