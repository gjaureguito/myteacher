<?php
declare(strict_types=1);

/**
 * Return a realistic contextual photo for units without an illustration already
 * embedded in their theory. Photos are grouped by the real-world context of the
 * lesson so the same visual can support related units across all six levels.
 */
function unit_illustration(array $unit): ?array
{
    $theory = (string) ($unit['theory_html'] ?? '');
    if (preg_match('/<img\\b/i', $theory)) {
        return null;
    }

    $slug = strtolower((string) ($unit['slug'] ?? ''));
    $title = strtolower((string) ($unit['title'] ?? ''));
    $topic = $slug . ' ' . $title;

    $groups = [
        [
            '/airport|hotel|travel|trip|ticket|station|transport|direction|movement|journey|checkin|check-in/',
            '/assets/images/scene-airport.jpg',
            'Escena de viaje para relacionar el vocabulario con situaciones reales de transporte y turismo.',
            'Una situación de viaje relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/cafe|restaurant|food|drink|meal|shopping|store|market|countable|quantity|request/',
            '/assets/images/scene-restaurant.jpg',
            'Contexto de comida y pedidos para practicar expresiones que se usan en una salida.',
            'Una situación cotidiana relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/shop|price|clothes|material|object|compar|superlative/',
            '/assets/images/scene-shopping.jpg',
            'Escena de compras para observar objetos, comparar opciones y practicar pedidos.',
            'Una situación de compras relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/family|home|house|weekend|hobby|free-time|like|invitation|social|people|possessive/',
            '/assets/images/scene-family.jpg',
            'Una escena familiar para poner en contexto las personas, actividades y relaciones del tema.',
            'Una situación familiar relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/work|workplace|job|interview|business|meeting|customer|contract|professional|career|complaint|proposal|negotiat|supply-chain|operations|leadership/',
            '/assets/images/scene-workday.jpg',
            'Contexto de trabajo para conectar el contenido con conversaciones y tareas profesionales.',
            'Una situación laboral relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/reading|literary|literature|academic|research|science|scientific|evidence|data|statistic|essay|summary|editorial|policy|argument|critical|methodology|source|synthesis|analysis|report|presentation|writing|email|notice|instructions|safety/',
            '/assets/images/reading-room-v1.webp',
            'Un espacio de lectura y estudio para trabajar comprensión, análisis y producción de ideas.',
            'Un contexto de estudio relacionado con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/phone|message|conversation|dialog|speaking|pronunciation|greeting|introduction|polite|indirect|reported|discourse|register|communication|refusal|debate|public-speaking/',
            '/assets/images/conversation-v2-1280.webp',
            'Una escena de conversación para observar cómo el inglés funciona en intercambios reales.',
            'Una conversación relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/weather|clothes|past|story|narrative|experience|plan|future|condition|prediction|wish|regret|habit|routine|daily-schedule|time|date|appointment/',
            '/assets/images/scene-weekend.jpg',
            'Una escena cotidiana que ayuda a situar acciones, experiencias y planes en el tiempo.',
            'Una situación cotidiana relacionada con ' . ($unit['title'] ?? 'esta unidad'),
        ],
        [
            '/health|medical|doctor|illness|permission|advice|obligation|must|should|can-ability|could/',
            '/assets/images/study-desk-v2-1280.webp',
            'Una escena de consulta y estudio para revisar expresiones útiles y aplicar la regla con ejemplos.',
            'Un contexto práctico relacionado con ' . ($unit['title'] ?? 'esta unidad'),
        ],
    ];

    foreach ($groups as [$pattern, $src, $caption, $alt]) {
        if (preg_match($pattern, $topic)) {
            return [
                'src' => $src,
                'alt' => $alt,
                'caption' => $caption,
            ];
        }
    }

    $levelPhotos = [
        'a1' => '/assets/images/learning-together-v1.webp',
        'a2' => '/assets/images/scene-weekend.jpg',
        'b1' => '/assets/images/study-desk-v2-1280.webp',
        'b2' => '/assets/images/reading-room-v1.webp',
        'c1' => '/assets/images/reading-notes-v1.webp',
        'c2' => '/assets/images/study-desk-v2-1280.webp',
    ];
    $level = strtolower((string) ($unit['level_code'] ?? 'a1'));

    return [
        'src' => $levelPhotos[$level] ?? $levelPhotos['a1'],
        'alt' => 'Escena de estudio relacionada con ' . ($unit['title'] ?? 'la unidad'),
        'caption' => 'Observá la escena y conectá el contexto con la regla y los ejemplos de esta unidad.',
    ];
}
