<?php
defined('ABSPATH') || exit;

/*
 * Seguridad: la API REST no lista los usuarios del sitio a quien no inició sesión.
 * /wp-json/wp/v2/users mostraba el nombre de usuario (slug) de cada cuenta, que los bots usan para intentar entrar
 * al admin. Con sesión iniciada la ruta sigue disponible (el admin y el editor la usan).
 */
add_filter('rest_endpoints', function (array $endpoints): array {
    if (is_user_logged_in()) {
        return $endpoints;
    }
    unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);

    return $endpoints;
});
