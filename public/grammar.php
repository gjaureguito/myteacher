<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT . '/src/study_book.php';
$u = require_login();
header('Cache-Control: private, no-store');
if (!isset($_GET['id'])) {
    $unit = q_one('SELECT * FROM units WHERE is_published = 1 ORDER BY level_code, position, id LIMIT 1');
} else {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    $unit = $id ? q_one('SELECT * FROM units WHERE id = ? AND is_published = 1', [$id]) : null;
}
if (!$unit) { http_response_code(404); render('notfound', [], 'No encontrado'); exit; }
if (!can_access_unit($u, $unit)) {
    flash('info', 'Este cuaderno forma parte de la suscripción. La primera unidad de cada nivel está disponible en la demo.');
    redirect('/account.php');
}
$chapter = study_chapter($unit['slug']);
$visual = study_visual($unit['slug']);
$units = q_all('SELECT id,title,level_code,position FROM units WHERE is_published = 1 ORDER BY level_code,position,id');
$exercises = q_all("SELECT e.*, COALESCE(s.solved,0) AS solved, s.last_answer FROM exercises e LEFT JOIN exercise_status s ON s.exercise_id=e.id AND s.user_id=? WHERE e.unit_id=? AND e.skill='grammar' ORDER BY e.position", [$u['id'],$unit['id']]);
$groups = [];
$choiceOptions = static function (string $answer): array {
    $answer = trim($answer);
    $wrong = [];
    $add = static function (string $candidate) use (&$wrong, $answer): void {
        $candidate = trim($candidate);
        if ($candidate !== '' && mb_strtolower($candidate) !== mb_strtolower($answer) && !in_array(mb_strtolower($candidate), array_map('mb_strtolower', $wrong), true)) $wrong[] = $candidate;
    };
    if (preg_match('/\\bnot\\b/i', $answer)) {
        $add(preg_replace('/\\s+not\\b/i', '', $answer, 1));
        $add(preg_replace_callback('/\\b(am|is|are|do|does|did|was|were|has|have|had|will|would|can|could)\\b/i', static function ($m) {
            $pairs = ['am'=>'is','is'=>'are','are'=>'is','do'=>'does','does'=>'do','did'=>'does','was'=>'were','were'=>'was','has'=>'have','have'=>'has','had'=>'have','will'=>'would','would'=>'will','can'=>'could','could'=>'can'];
            return $pairs[mb_strtolower($m[0])] ?? $m[0];
        }, $answer));
    } elseif (preg_match('/\\b(am|is|are|do|does|did|was|were|has|have|had|will|would|can|could)\\b/i', $answer, $m)) {
        $pairs = ['am'=>'is','is'=>'are','are'=>'is','do'=>'does','does'=>'do','did'=>'does','was'=>'were','were'=>'was','has'=>'have','have'=>'has','had'=>'have','will'=>'would','would'=>'will','can'=>'could','could'=>'can'];
        $add(preg_replace('/\\b' . preg_quote($m[0], '/') . '\\b/i', $pairs[mb_strtolower($m[0])] ?? $m[0], $answer, 1));
        $add(preg_replace('/\\b' . preg_quote($m[0], '/') . '\\b/i', 'not ' . $m[0], $answer, 1));
    } elseif (preg_match('/^[a-z]+$/i', $answer)) {
        $add(preg_match('/s$/i', $answer) ? substr($answer, 0, -1) : $answer . 's');
        $add($answer . 'ed');
    } else {
        $add(preg_replace_callback('/([a-z]+)([.!?]?)$/i', static fn($m) => (preg_match('/s$/i', $m[1]) ? substr($m[1], 0, -1) : $m[1] . 's') . $m[2], $answer));
    }
    return array_slice($wrong, 0, 2);
};
foreach ($exercises as $exercise) {
    $accepted = json_decode($exercise['answer_json'], true)['accept'] ?? [];
    if ($exercise['type'] === 'fill') {
        $correct = (string) ($accepted[0] ?? '');
        if ($correct !== '') {
            $choices = [$correct, ...$choiceOptions($correct)];
            $offset = (int) $exercise['id'] % count($choices);
            $exercise['notebook_options'] = [...array_slice($choices, $offset), ...array_slice($choices, 0, $offset)];
        }
    } elseif ($exercise['type'] === 'cloze') {
        $exercise['notebook_gaps'] = [];
        foreach ($accepted as $gapIndex => $word) {
            $word = (string) $word;
            $choices = [$word, ...$choiceOptions($word)];
            $offset = ((int) $exercise['id'] + $gapIndex) % count($choices);
            $exercise['notebook_gaps'][] = [...array_slice($choices, $offset), ...array_slice($choices, 0, $offset)];
        }
    }
    $groups[$exercise['type']][] = $exercise;
}
$solved = array_sum(array_column($exercises,'solved'));
render('grammar',compact('u','unit','chapter','visual','units','exercises','groups','solved'),'Cuaderno de gramática');
