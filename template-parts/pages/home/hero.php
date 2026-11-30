<?php
defined('ABSPATH') || exit;

/*
 * Inicio · hero (specs/home.md → hero, grupo ACF home_hero). Slider con pestañas: src/js/modules/home.js (heroSlider,
 * ganchos data-lm-hero-*). Los títulos de los slides son h2; el h1 de la portada es un texto fijo oculto (sr-only) que
 * nombra el servicio y el lugar para buscadores y lectores de pantalla. Contenido: get_field('home_hero').
 */

$lumenti_hero = get_field('home_hero') ?: [];
$lumenti_slides = array_values((array) ($lumenti_hero['slides'] ?? []));
$lumenti_sello = [
    (string) ($lumenti_hero['sello_palabra_1'] ?? ''),
    (string) ($lumenti_hero['sello_palabra_2'] ?? ''),
    (string) ($lumenti_hero['sello_palabra_3'] ?? ''),
];
// Posición de cada palabra sobre el círculo del sello (largo del trazado ≈ 371 con letra de 12): reparte las tres palabras con hueco parejo.
$lumenti_sello_offsets = ['61.78', '183', '297'];
?>
<h1 class="sr-only"><?= esc_html__('Lumenti: psiquiatría y psicología en Santiago de Surco, Lima', 'lumenti') ?></h1>
<section class="lm-home-hero" aria-roledescription="carrusel" aria-label="<?= esc_attr__('Destacados', 'lumenti') ?>" data-lm-hero data-lm-section="hero">
    <?php foreach ($lumenti_slides as $lumenti_i => $lumenti_slide) : ?>
        <span aria-hidden="true" class="lm-home-hero__number <?= $lumenti_i === 0 ? 'is-active' : 'is-hidden' ?>" data-lm-hero-num="<?= (int) $lumenti_i ?>"><?= esc_html(sprintf('%02d', $lumenti_i + 1)) ?></span>
    <?php endforeach; ?>
    <div class="lm-home-hero__content">
        <?php foreach ($lumenti_slides as $lumenti_i => $lumenti_slide) :
            // Cada línea del título es una línea del textarea; la que va entre asteriscos es la de acento.
            $lumenti_lineas = array_values(array_filter(array_map('trim', preg_split('/\R/',(string) ($lumenti_slide['titulo'] ?? '')))));
            $lumenti_ultima = count($lumenti_lineas) - 1;
            $lumenti_bajada = (string) ($lumenti_slide['bajada'] ?? '');
            $lumenti_boton_texto = (string) ($lumenti_slide['boton_texto'] ?? '');
        ?>
            <?php // Los slides ocultos llevan inert: su botón no recibe foco (home.js lo alterna al cambiar de slide). ?>
            <div class="lm-home-hero__slide <?= $lumenti_i === 0 ? 'is-active' : 'is-hidden' ?>" id="lm-hero-slide-<?= (int) $lumenti_i ?>" role="tabpanel" aria-labelledby="lm-hero-tab-<?= (int) $lumenti_i ?>" aria-hidden="<?= $lumenti_i === 0 ? 'false' : 'true' ?>"<?= $lumenti_i === 0 ? '' : ' inert' ?> data-lm-hero-text="<?= (int) $lumenti_i ?>">
                <h2 class="lm-home-hero__title">
                    <?php foreach ($lumenti_lineas as $lumenti_n => $lumenti_linea) :
                        $lumenti_acento = (bool) preg_match('/^\*(.+)\*$/u', $lumenti_linea, $lumenti_m);
                        $lumenti_mod = $lumenti_acento ? ' lm-home-hero__title-line--accent' : ($lumenti_n > 0 && $lumenti_n < $lumenti_ultima ? ' lm-home-hero__title-line--middle' : '');
                    ?>
                        <span class="lm-home-hero__title-mask"><span class="lm-home-hero__title-line<?= esc_attr($lumenti_mod) ?>"><?= lumenti_highlight($lumenti_acento ? trim($lumenti_m[1]) : $lumenti_linea) ?></span></span>
                    <?php endforeach; ?>
                </h2>
                <?php if ($lumenti_bajada !== '') : ?>
                    <div class="lm-home-hero__lead-mask"><p class="lm-home-hero__lead"><?= esc_html($lumenti_bajada) ?></p></div>
                <?php endif; ?>
                <?php if ($lumenti_boton_texto !== '') : ?>
                    <div class="lm-home-hero__actions">
                        <?php get_template_part('template-parts/components/boton', null, [
                            'texto' => $lumenti_boton_texto,
                            'whatsapp' => 'citas',
                            'mensaje' => (string) ($lumenti_slide['boton_mensaje'] ?? ''),
                            'icono' => 'flecha',
                            'clase' => 'lm-home-hero__cta',
                        ]); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="lm-home-hero__media">
        <div class="lm-home-hero__media-stack">
            <?php foreach ($lumenti_slides as $lumenti_i => $lumenti_slide) :
                // Alt de respaldo (solo si la imagen no trae el suyo): el título del slide en una línea y sin asteriscos de color.
                $lumenti_alt_slide = trim((string) preg_replace('/\s+/', ' ', str_replace('*', '', (string) ($lumenti_slide['titulo'] ?? ''))));
            ?>
                <div class="lm-home-hero__media-item <?= $lumenti_i === 0 ? 'is-active' : 'is-hidden' ?>" data-lm-hero-img="<?= (int) $lumenti_i ?>">
                    <?= lumenti_image($lumenti_slide['imagen'] ?? null, [
                        'alt_fallback' => $lumenti_alt_slide,
                        'class' => 'lm-home-hero__img',
                        'loading' => $lumenti_i === 0 ? 'eager' : 'lazy',
                        'fetchpriority' => $lumenti_i === 0 ? 'high' : '',
                        'size' => 'large',
                    ]) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="lm-home-hero__badge" aria-hidden="true">
            <div class="lm-home-hero__badge-ring"><svg class="lm-home-hero__badge-text" viewBox="0 0 160 160" width="100%" height="100%"><defs><path id="lmRing" d="M80,80 m-59,0 a59,59 0 1,1 118,0 a59,59 0 1,1 -118,0 a59,59 0 1,1 118,0 a59,59 0 1,1 -118,0"></path></defs><text fill="#826d4b" font-family="'Abenda', serif" font-size="12" letter-spacing="0.3"><?php foreach ($lumenti_sello as $lumenti_i => $lumenti_palabra) : if ($lumenti_palabra === '') { continue; } ?><textPath href="#lmRing" startOffset="<?= esc_attr($lumenti_sello_offsets[$lumenti_i]) ?>"><?= esc_html($lumenti_palabra) ?></textPath><?php endforeach; ?></text></svg></div>
            <?= lumenti_theme_image('assets/img/badge-icon.svg', ['class' => 'lm-home-hero__badge-logo', 'alt' => '', 'width' => 64, 'height' => 75, 'loading' => 'eager']) ?>
        </div>
    </div>
    <div class="lm-home-hero__tabs">
        <div class="lm-home-hero__tablist" role="tablist" aria-label="<?= esc_attr__('Áreas', 'lumenti') ?>">
            <?php foreach ($lumenti_slides as $lumenti_i => $lumenti_slide) : ?>
                <button class="lm-home-hero__tab" type="button" role="tab" id="lm-hero-tab-<?= (int) $lumenti_i ?>" aria-selected="<?= $lumenti_i === 0 ? 'true' : 'false' ?>" aria-controls="lm-hero-slide-<?= (int) $lumenti_i ?>" tabindex="<?= $lumenti_i === 0 ? '0' : '-1' ?>" data-lm-hero-tab="<?= (int) $lumenti_i ?>">
                    <span><?= esc_html(sprintf('%02d. %s', $lumenti_i + 1, (string) ($lumenti_slide['pestana'] ?? ''))) ?></span>
                    <span class="lm-home-hero__tab-track"><span class="lm-home-hero__tab-fill" data-lm-hero-fill></span></span>
                </button>
            <?php endforeach; ?>
        </div>
        <?php // Pausa del avance automático (WCAG 2.2.2). Oculto sin JS o con movimiento reducido: ahí no hay avance automático. ?>
        <?php if (count($lumenti_slides) > 1) : ?>
            <button class="lm-home-hero__pause" type="button" aria-pressed="false" aria-label="<?= esc_attr__('Pausar la presentación', 'lumenti') ?>" hidden data-lm-hero-toggle>
                <svg class="lm-home-hero__pause-icon lm-home-hero__pause-icon--pause" aria-hidden="true" width="16" height="16" viewBox="0 0 256 256" fill="currentColor"><path d="M216,48V208a16,16,0,0,1-16,16H164a16,16,0,0,1-16-16V48a16,16,0,0,1,16-16h36A16,16,0,0,1,216,48ZM92,32H56A16,16,0,0,0,40,48V208a16,16,0,0,0,16,16H92a16,16,0,0,0,16-16V48A16,16,0,0,0,92,32Z"/></svg>
                <svg class="lm-home-hero__pause-icon lm-home-hero__pause-icon--play" aria-hidden="true" width="16" height="16" viewBox="0 0 256 256" fill="currentColor"><path d="M240,128a15.74,15.74,0,0,1-7.6,13.51L88.32,229.65a16,16,0,0,1-16.2.3A15.86,15.86,0,0,1,64,216.13V39.87a15.86,15.86,0,0,1,8.12-13.82,16,16,0,0,1,16.2.3L232.4,114.49A15.74,15.74,0,0,1,240,128Z"/></svg>
            </button>
        <?php endif; ?>
    </div>
</section>
