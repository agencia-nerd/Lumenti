<?php
defined('ABSPATH') || exit;

/*
 * Schema (datos estructurados) que se suma al de Yoast SEO. Todo sale de los campos ACF que ya existen, así que se
 * actualiza solo al agregar, editar o quitar contenido. No hay ajustes en el admin.
 * - Todo el sitio: la organización de Yoast (#organization) es además MedicalClinic, con dirección, teléfono y
 *   correo de Ajustes del sitio → Contacto (opciones_contacto). Sin horario: no hay campo.
 * - Especialista: la página es ProfilePage y su mainEntity es una Person (nombre, cargo, foto, colegiaturas, qué
 *   atiende, worksFor → la organización).
 * - Condición: la página es MedicalWebPage y trata sobre (about) un MedicalCondition (nombre y bajada del hero).
 * - Preguntas frecuentes (pages/template-faq.php): la página es FAQPage con cada pregunta y su respuesta.
 * Los tipos se suman a los de Yoast (no los reemplazan): si en la caja de Yoast se elige otro tipo de página, se
 * conservan los dos. Un campo vacío no se imprime.
 */

// Texto plano para el schema: sin HTML ni marcadores de color, en una línea (como la meta descripción, inc/seo.php).
function lumenti_schema_texto($texto): string
{
    $texto = wp_strip_all_tags(lumenti_highlight(wp_strip_all_tags((string) $texto)), true);

    return trim(preg_replace('/\s+/u', ' ', html_entity_decode($texto, ENT_QUOTES, 'UTF-8')));
}

// Suma uno o varios tipos al @type de un nodo de Yoast (string o array), sin repetir.
function lumenti_schema_sumar_tipo(array $nodo, array $tipos): array
{
    $actual = isset($nodo['@type']) ? (array) $nodo['@type'] : [];
    $nodo['@type'] = array_values(array_unique(array_merge($actual, $tipos)));

    return $nodo;
}

// Quita las propiedades vacías ('' , [] o null) de un nodo.
function lumenti_schema_limpiar(array $nodo): array
{
    return array_filter($nodo, static fn($v) => $v !== '' && $v !== null && $v !== []);
}

function lumenti_schema_id_organizacion(): string
{
    return trailingslashit(home_url()) . '#organization';
}

// Organización → también centro médico, con los datos de contacto del sitio.
add_filter('wpseo_schema_organization', function ($data) {
    if (!is_array($data) || !function_exists('get_field')) {
        return $data;
    }
    $contacto = (array) (get_field('opciones_contacto', 'option') ?: []);
    $direccion = trim((string) ($contacto['direccion'] ?? ''));

    $data = lumenti_schema_sumar_tipo($data, ['MedicalClinic']);
    $data += lumenti_schema_limpiar([
        'telephone'        => trim((string) ($contacto['telefono_citas'] ?? '')),
        'email'            => sanitize_email((string) ($contacto['correo'] ?? '')),
        'medicalSpecialty' => ['Psychiatric'],
        'address'          => $direccion === '' ? null : lumenti_schema_direccion($direccion),
    ]);

    return $data;
});

/*
 * PostalAddress a partir del campo de dirección (un solo texto). Con el formato "Calle 123, Distrito 15038" separa
 * calle, distrito (addressLocality) y código postal; con otro formato, todo va en streetAddress.
 */
function lumenti_schema_direccion(string $direccion): array
{
    $partes = ['streetAddress' => $direccion];
    if (preg_match('/^(.+),\s*([^,\d][^,]*?)\s+(\d{5})$/u', $direccion, $m)) {
        $partes = ['streetAddress' => trim($m[1]), 'addressLocality' => trim($m[2]), 'postalCode' => $m[3]];
    }

    return ['@type' => 'PostalAddress'] + $partes + ['addressRegion' => 'Lima', 'addressCountry' => 'PE'];
}

// Tipo de la página (WebPage de Yoast) según el contenido, y a qué se refiere.
add_filter('wpseo_schema_webpage', function ($data) {
    if (!is_array($data)) {
        return $data;
    }
    $url = (string) ($data['@id'] ?? get_permalink());

    if (is_singular('especialista')) {
        $data = lumenti_schema_sumar_tipo($data, ['ProfilePage']);
        $data['mainEntity'] = ['@id' => $url . '#especialista'];
    } elseif (is_singular('condicion')) {
        $data = lumenti_schema_sumar_tipo($data, ['MedicalWebPage']);
        $data['about'] = ['@id' => $url . '#condicion'];
    } elseif (is_page_template('pages/template-faq.php') && function_exists('get_field')) {
        $preguntas = lumenti_schema_preguntas();
        if ($preguntas) {
            $data = lumenti_schema_sumar_tipo($data, ['FAQPage']);
            $data['mainEntity'] = $preguntas;
        }
    }

    return $data;
});

// Nodos propios: la persona del especialista y la condición.
add_filter('wpseo_schema_graph', function ($graph) {
    if (!is_array($graph) || !function_exists('get_field')) {
        return $graph;
    }
    if (is_singular('especialista')) {
        $nodo = lumenti_schema_especialista(get_queried_object_id());
    } elseif (is_singular('condicion')) {
        $nodo = lumenti_schema_condicion(get_queried_object_id());
    } else {
        return $graph;
    }
    if ($nodo) {
        $graph[] = $nodo;
    }

    return $graph;
});

// Person de un especialista.
function lumenti_schema_especialista(int $id): array
{
    $url = (string) get_permalink($id);
    $perfil = (array) (get_field('especialista_perfil', $id) ?: []);

    $colegiaturas = [];
    foreach ((array) ($perfil['colegiaturas'] ?? []) as $fila) {
        $registro = trim((string) ($fila['registro'] ?? ''));
        if ($registro !== '') {
            $colegiaturas[] = ['@type' => 'EducationalOccupationalCredential', 'credentialCategory' => 'license', 'name' => $registro];
        }
    }
    $cargo = trim((string) ($perfil['cargo'] ?? ''));
    $atiende = wp_list_pluck(lumenti_especialista_terminos('que_trata', $id), 'name');

    return lumenti_schema_limpiar([
        '@type'         => 'Person',
        '@id'           => $url . '#especialista',
        'name'          => get_the_title($id),
        'url'           => $url,
        'image'         => has_post_thumbnail($id) ? (string) get_the_post_thumbnail_url($id, 'full') : '',
        'jobTitle'      => $cargo,
        'description'   => lumenti_seo_descripcion_acf(), // inicio de la biografía (inc/seo.php)
        'hasCredential' => $colegiaturas,
        'knowsAbout'    => array_values($atiende),
        'worksFor'      => ['@id' => lumenti_schema_id_organizacion()],
    ]);
}

// MedicalCondition de una condición.
function lumenti_schema_condicion(int $id): array
{
    $url = (string) get_permalink($id);
    $hero = (array) (get_field('condicion_hero', $id) ?: []);

    return lumenti_schema_limpiar([
        '@type'       => 'MedicalCondition',
        '@id'         => $url . '#condicion',
        'name'        => get_the_title($id),
        'url'         => $url,
        'description' => lumenti_schema_texto($hero['bajada'] ?? ''),
    ]);
}

// Preguntas de la página de preguntas frecuentes (todos los temas), como Question con su Answer.
function lumenti_schema_preguntas(): array
{
    $grupos = (array) ((get_field('preguntas_frecuentes_preguntas') ?: [])['grupos'] ?? []);
    $preguntas = [];
    foreach ($grupos as $grupo) {
        foreach ((array) ($grupo['preguntas'] ?? []) as $fila) {
            $pregunta = lumenti_schema_texto($fila['pregunta'] ?? '');
            $respuesta = lumenti_schema_texto($fila['respuesta'] ?? '');
            if ($pregunta !== '' && $respuesta !== '') {
                $preguntas[] = [
                    '@type'          => 'Question',
                    'name'           => $pregunta,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $respuesta],
                ];
            }
        }
    }

    return $preguntas;
}
