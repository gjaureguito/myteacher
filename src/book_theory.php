<?php
/**
 * Renders each unit's existing theory with one shared, learner-friendly structure:
 * a plain-language key idea, numbered steps, readable examples, and clear notes.
 * The lesson text and its order stay intact.
 */
function book_theory_sections(string $html): array
{
    $parts = preg_split('/(?=<h2[\\s>])/i', $html) ?: [$html];
    $intro = '';
    $sections = [];
    foreach ($parts as $part) {
        if (preg_match('/^<h2[\\s>]/i', $part)) {
            $sections[] = $part;
        } else {
            $intro .= $part;
        }
    }
    return [trim($intro), $sections];
}

/**
 * @param array{unit?:int|null,title?:string|null,summary?:string|null,compact?:bool} $opts
 */
function book_theory(string $html, array $opts = []): string
{
    [$intro, $sections] = book_theory_sections($html);
    if (!$sections && trim($intro) !== '') {
        $sections[] = $intro;
        $intro = '';
    }

    $compact = !empty($opts['compact']);
    $classes = 'giu' . ($compact ? ' giu-compact' : '');
    $out = '<div class="' . $classes . '">';

    if (!empty($opts['unit']) || !empty($opts['title'])) {
        $out .= '<header class="giu-head">';
        if (!empty($opts['unit'])) $out .= '<span class="giu-tab">Unidad <b>' . (int) $opts['unit'] . '</b></span>';
        if (!empty($opts['title'])) $out .= '<p class="giu-title">' . e((string) $opts['title']) . '</p>';
        $out .= '</header>';
    }

    if (!$compact && !empty($opts['summary'])) {
        $out .= '<aside class="giu-simple"><span class="giu-simple-label">EN POCAS PALABRAS</span>'
            . '<p>' . e((string) $opts['summary']) . '</p>'
            . '<small>Avanzá paso a paso. Prestá atención a los ejemplos y a las notas de uso.</small></aside>';
    }

    if ($intro !== '') $out .= '<div class="giu-intro">' . $intro . '</div>';

    foreach ($sections as $i => $section) {
        $step = $i + 1;
        $out .= '<section class="giu-sec">'
            . '<span class="giu-step-num" aria-label="Paso ' . $step . '">' . $step . '</span>'
            . '<div class="giu-body"><span class="giu-step-label">PASO ' . $step . '</span>'
            . trim($section) . '</div>'
            . '</section>';
    }

    return $out . '</div>';
}
