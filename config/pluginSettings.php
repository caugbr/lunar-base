<?php

return [
    'SocialLogin' => [
        'defaultRole' => 'guest', // Papel atribuído automaticamente a novos usuários criados via login social
        'redirectAfterLogin' => '/', // URL padrão de redirecionamento após autenticação social bem-sucedida
        'menuAfterItem' => 'Configurações', // Label do item referência para posicionar link no menu da admin
        'menuSet' => 1, // Índice do set de links para inserir o link no menu da admin
        'showInLoginHook' => true
    ],
];
