<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/whatsapp_sales.php';
$admin = require_admin();
header('Cache-Control: private, no-store');

whatsapp_sales_storage();

if (is_post()) {
    csrf_check();
    $action = post_str('action', 20);
    $threadId = max(0, (int) ($_POST['thread_id'] ?? 0));
    if ($action === 'delete' && $threadId > 0) {
        q('DELETE FROM whatsapp_messages WHERE thread_id = ?', [$threadId]);
        q('DELETE FROM whatsapp_threads WHERE id = ?', [$threadId]);
        flash('ok', 'Conversación eliminada.');
    } elseif ($action === 'block_spam' && $threadId > 0) {
        whatsapp_block_thread_as_spam($threadId, 'bloqueado manualmente');
        flash('ok', 'Conversación bloqueada: el bot dejará de responder, pero seguirá guardando los mensajes.');
    } elseif ($action === 'unblock_spam' && $threadId > 0) {
        q('UPDATE whatsapp_threads SET spam_blocked = 0, spam_reason = NULL WHERE id = ?', [$threadId]);
        flash('ok', 'Conversación reactivada: el bot podrá volver a responder.');
    }
    redirect('/admin/whatsapp.php' . ($threadId > 0 && in_array($action, ['block_spam', 'unblock_spam'], true) ? '?thread=' . $threadId : ''));
}

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100, 'UTF-8')) : '';
$filter = isset($_GET['status']) && in_array($_GET['status'], ['open', 'blocked'], true) ? $_GET['status'] : '';
$from = isset($_GET['from']) && is_string($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) && is_string($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']) ? $_GET['to'] : '';

$validDate = static function (string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
};
if ($from !== '' && !$validDate($from)) $from = '';
if ($to !== '' && !$validDate($to)) $to = '';
$localToUtc = static function (string $date, bool $end = false): string {
    $local = new DateTimeImmutable($date . ($end ? ' 23:59:59' : ' 00:00:00'), new DateTimeZone('America/Argentina/San_Juan'));
    return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
};
$threadWhere = [];
$threadParams = [];
if ($search !== '') {
    $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $digits = preg_match('/^[+()\s0-9.-]+$/u', $search) ? preg_replace('/[^0-9]/', '', $search) : '';
    $conditions = ["EXISTS (SELECT 1 FROM whatsapp_messages s WHERE s.thread_id=t.id AND s.body LIKE ? ESCAPE '!')"];
    $threadParams[] = $like;
    if ($digits !== '') {
        $conditions[] = 't.wa_id LIKE ?';
        $threadParams[] = '%' . $digits . '%';
    }
    $threadWhere[] = '(' . implode(' OR ', $conditions) . ')';
}
if ($filter !== '') {
    $threadWhere[] = 't.spam_blocked = ?';
    $threadParams[] = $filter === 'blocked' ? 1 : 0;
}
if ($from !== '' || $to !== '') {
    $range = [];
    $rangeParams = [];
    if ($from !== '') { $range[] = 'm.created_at >= ?'; $rangeParams[] = $localToUtc($from); }
    if ($to !== '') { $range[] = 'm.created_at <= ?'; $rangeParams[] = $localToUtc($to, true); }
    $threadWhere[] = 'EXISTS (SELECT 1 FROM whatsapp_messages m WHERE m.thread_id=t.id AND ' . implode(' AND ', $range) . ')';
    array_push($threadParams, ...$rangeParams);
}
$whereSql = $threadWhere ? implode(' AND ', $threadWhere) : '1=1';

$threads = q_all(
    "SELECT t.id,t.wa_id,t.created_at,t.last_message_at,t.spam_blocked,t.spam_reason,
        (SELECT m.body FROM whatsapp_messages m WHERE m.thread_id=t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
        (SELECT COUNT(*) FROM whatsapp_messages m WHERE m.thread_id=t.id AND m.direction='in') AS inbound_count
     FROM whatsapp_threads t
     WHERE $whereSql
     ORDER BY t.last_message_at DESC
     LIMIT 100",
    $threadParams
);

$totalThreads = (int) q_val("SELECT COUNT(*) FROM whatsapp_threads t WHERE $whereSql", $threadParams);
$messageRange = [];
$messageParams = [];
if ($from !== '') { $messageRange[] = 'created_at >= ?'; $messageParams[] = $localToUtc($from); }
if ($to !== '') { $messageRange[] = 'created_at <= ?'; $messageParams[] = $localToUtc($to, true); }
$messageWhereSql = $messageRange ? ' WHERE ' . implode(' AND ', $messageRange) : '';
$incomingCount = (int) q_val("SELECT COUNT(*) FROM whatsapp_messages$messageWhereSql" . ($messageWhereSql ? " AND direction='in'" : " WHERE direction='in'"), $messageParams);
$outgoingCount = (int) q_val("SELECT COUNT(*) FROM whatsapp_messages$messageWhereSql" . ($messageWhereSql ? " AND direction='out'" : " WHERE direction='out'"), $messageParams);

$selectedId = max(0, (int) ($_GET['thread'] ?? 0));
$selectedThread = null;
$conversationMessages = [];
$explicitSelection = $selectedId > 0;
if (!$explicitSelection && $threads) $selectedId = (int) $threads[0]['id'];
if ($selectedId > 0) {
    $selectedThread = q_one('SELECT id,wa_id,created_at,last_message_at,spam_blocked,spam_reason FROM whatsapp_threads WHERE id=?', [$selectedId]);
    if ($selectedThread) $conversationMessages = q_all('SELECT direction,body,created_at FROM whatsapp_messages WHERE thread_id=? ORDER BY id', [$selectedId]);
}

$spamThreads = (int) q_val('SELECT COUNT(*) FROM whatsapp_threads WHERE spam_blocked = 1');
$metrics = [
    'Conversaciones' => $totalThreads,
    'Bloqueadas como spam' => $spamThreads,
    'Mensajes recibidos' => $incomingCount,
    'Respuestas enviadas' => $outgoingCount,
];
/** Las fechas guardadas en UTC se presentan en la hora local de Argentina. */
function wa_admin_display_time(?string $value, string $format = 'd/m/Y H:i'): string
{
    if (!$value) return '—';
    try {
        return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('America/Argentina/San_Juan'))->format($format);
    } catch (Throwable $e) {
        return $value;
    }
}
render('admin_whatsapp', compact('threads','selectedThread','conversationMessages','metrics','search','from','to','filter','explicitSelection'), 'Conversaciones de WhatsApp');
