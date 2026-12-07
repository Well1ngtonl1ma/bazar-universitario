<?php

/**
 * Configurações gerais da aplicação, lidas do .env.
 *
 * Fallback seguro: sem .env, o sistema assume PRODUÇÃO (erros escondidos
 * da tela). O .env.example vem com APP_ENV=local para o desenvolvimento.
 */

use App\Core\Env;

return [
    // local = mostra erros na tela | production = erros só no log
    'env' => Env::get('APP_ENV', 'production') === 'local' ? 'local' : 'production',

    // Fuso horário do PHP e da conexão MySQL
    'timezone' => Env::get('APP_TZ', 'America/Sao_Paulo'),

    // Prefixo das URLs. Vazio = detectado sozinho (recomendado).
    // Só preencha se a detecção falhar, ex.: APP_BASE_URL=/bazar-universitario
    'base_url' => Env::get('APP_BASE_URL', ''),

    // Redireciona http:// -> https:// (ligar só depois que o SSL estiver ativo)
    'force_https' => Env::bool('FORCE_HTTPS', false),
];
