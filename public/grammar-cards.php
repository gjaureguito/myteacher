<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT . '/src/study_book.php';
$u = require_login();
header('Cache-Control: private, no-store');

$colors = level_colors();
$cards = [];
$lockedCards = 0;
$units = q_all('SELECT * FROM units WHERE is_published = 1 ORDER BY level_code, position, id');
foreach ($units as $unit) {
    $chapter = study_chapter((string) $unit['slug']);
    if (!$chapter) continue;
    if (!can_access_unit($u, $unit)) {
        $lockedCards++;
        continue;
    }
    $visual = study_visual((string) $unit['slug']);
    $cards[] = [
        'id' => (int) $unit['id'],
        'slug' => (string) $unit['slug'],
        'title' => (string) $unit['title'],
        'level' => strtoupper((string) $unit['level_code']),
        'level_code' => (string) $unit['level_code'],
        'position' => (int) $unit['position'],
        'accent' => $colors[$unit['level_code']] ?? '#1765a5',
        'summary' => trim((string) ($unit['summary'] ?? $chapter['goal'])),
        'goal' => (string) $chapter['goal'],
        'rule' => (string) $chapter['explain'],
        'contrast' => (string) $chapter['contrast'],
        'example' => (string) $chapter['example'],
        'reason' => (string) $chapter['reason'],
        'foundation' => (string) ($visual['foundation'] ?? ''),
    ];
}
$levels = array_values(array_unique(array_column($cards, 'level_code')));
render('grammar_cards', compact('u', 'cards', 'lockedCards', 'levels'), 'Fichas de gramática');
