<?php
/**
 * Presentación de la teoría de una unidad como página de libro de gramática
 * (secciones A, B, C… con letra al margen, al estilo de los libros de gramática
 * de referencia por unidades).
 *
 * No modifica el contenido: solo agrupa cada <h2> con lo que sigue hasta el
 * próximo <h2> y lo envuelve en una sección con letra. El orden de los
 * ejemplos (.ex) se conserva, así que /api/book-voice.php sigue contando igual.
 */

function book_theory_sections(string $html): array
{
    $parts = preg_split('/(?=<h2[\s>])/i', $html) ?: [$html];
    $intro = '';
    $sections = [];
    foreach ($parts as $part) {
        if (preg_match('/^<h2[\s>]/i', $part)) {
            $sections[] = $part;
        } else {
            $intro .= $part;
        }
    }
    return [trim($intro), $sections];
}

/**
 * @param array{unit?:int|null,title?:string|null,compact?:bool} $opts
 *   unit/title: muestran la cabecera "Unidad N" de la página.
 *   compact: versión reducida para paneles de consulta.
 */
function book_theory(string $html, array $opts = []): string
{
    [$intro, $sections] = book_theory_sections($html);
    if (!$sections) return $html; // sin títulos: se muestra tal cual

    $classes = 'giu' . (!empty($opts['compact']) ? ' giu-compact' : '');
    $out = '<div class="' . $classes . '">';

    if (!empty($opts['unit']) || !empty($opts['title'])) {
        $out .= '<header class="giu-head">';
        if (!empty($opts['unit'])) $out .= '<span class="giu-tab">Unidad <b>' . (int) $opts['unit'] . '</b></span>';
        if (!empty($opts['title'])) $out .= '<p class="giu-title">' . e((string) $opts['title']) . '</p>';
        $out .= '</header>';
    }

    if ($intro !== '') $out .= '<div class="giu-intro">' . $intro . '</div>';

    foreach ($sections as $i => $section) {
        $letter = $i < 26 ? chr(65 + $i) : (string) ($i + 1);
        $out .= '<section class="giu-sec">'
            . '<span class="giu-letter" aria-hidden="true">' . $letter . '</span>'
            . '<div class="giu-body">' . trim($section) . '</div>'
            . '</section>';
    }

    return $out . '</div>';
}
