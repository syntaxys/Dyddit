<?php

use Symfony\Component\HttpFoundation\Request;
use Syntaxys\Dyddit\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

if (!empty($_SERVER['HTTP_X_FORWARDED_PREFIX'])) {
    Request::setTrustedProxies(
        [$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'],
        Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PREFIX
    );
}

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
