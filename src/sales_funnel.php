<?php
declare(strict_types=1);

/** Flujo compartido por el asesor web y los canales de WhatsApp. */
function mt_funnel_reply(array $state, string $message, bool $available): array
{
    $text = function_exists('whatsapp_sales_normalize')
        ? trim(whatsapp_sales_normalize($message))
        : trim(strtr(mb_strtolower($message, 'UTF-8'), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n']));
    $step = $state['step'] ?? 'menu';
    $menu = ['1'=>'empezar','2'=>'precio','3'=>'niveles','4'=>'clase','5'=>'contratar'];
    $choices = match ($step) {
        'objetivo' => ['1'=>'trabajo','2'=>'viaje','3'=>'estudio','4'=>'conversacion'],
        default => $menu,
    };
    $key = preg_replace('/[^a-z0-9]/', '', $text) ?? '';
    if (preg_match('/^([1-5])(?:\s|[·.)-])/u', $text, $number)) $key = $number[1];
    $intent = $choices[$key] ?? $text;
    $menuOptions = ['1 · Empezar','2 · Precio','3 · Niveles','4 · Cómo es la clase','5 · Contratar'];
    $result = static fn(string $reply, string $next, array $options, ?string $action = null, string $goal = '') =>
        ['text'=>$reply, 'state'=>['step'=>$next,'goal'=>$goal], 'options'=>$options, 'action'=>$action];
    $checkout = $available
        ? 'Podés continuar a la revisión de la recarga y luego a Mercado Pago. Es un pago único de $15.000 ARS por 60 minutos, sin renovación automática.'
        : 'La contratación en línea todavía no está habilitada. Podés consultar la disponibilidad desde la página de clases.';

    if (in_array($intent, ['menu','inicio','hola','buenas','buen dia','reiniciar'], true))
        return $result('¡Hola! Soy el asesor de MyTeacher. Martín te guía para practicar inglés por voz. ¿Qué querés conocer?', 'menu', $menuOptions);
    if (in_array($intent, ['stop','salir','no me interesa'], true))
        return $result('Entendido. Si querés volver a consultar, escribí MENÚ.', 'menu', []);
    if ($step === 'recomendacion' && in_array($intent, ['empezar','crear cuenta','registrarme'], true))
        return $result('Creá tu cuenta o ingresá para continuar a tu academia.', 'inicio', ['Ver precio','Menú'], 'start');
    if (in_array($intent, ['crear cuenta','registrarme'], true))
        return $result('Creá tu cuenta o ingresá para continuar a tu academia.', 'inicio', ['Ver precio','Menú'], 'start');
    if (preg_match('/\b(contratar|comprar|pagar|recargar|suscribirme|inscribirme)\b/u', $intent))
        return $result($checkout, 'contratar', ['Ver precio','Cómo es la clase','Menú'], $available ? 'checkout' : 'info');
    if (preg_match('/\b(precio|cuanto|cuesta|valor|pago|recarga|recargas)\b/u', $intent))
        return $result($available ? 'La recarga cuesta $15.000 ARS por 60 minutos de conversación. Podés repartirlos entre varias clases. ¿Querés continuar?'
            : 'Las recargas todavía no están habilitadas. Consultá la disponibilidad de las clases.', 'precio', ['Contratar','Cómo es la clase','Menú'], $available ? 'checkout' : 'info');
    if ($step === 'objetivo' && in_array($intent, ['trabajo','viaje','estudio','conversacion'], true)) {
        $goal = $intent;
        $example = match ($goal) {
            'trabajo' => 'entrevistas y conversaciones laborales',
            'viaje' => 'situaciones de viaje y preguntas cotidianas',
            'estudio' => 'comprensión y expresiones para estudiar',
            default => 'diálogos cotidianos para ganar confianza',
        };
        return $result("Podés practicar {$example} con preguntas y correcciones de Martín. ¿Querés conocer la clase o empezar?", 'recomendacion',
            ['Cómo es la clase','Crear cuenta','Ver precio','Menú'], null, $goal);
    }
    if (preg_match('/\b(empezar|comenzar|registro|registrarme|crear cuenta|empezar ahora)\b/u', $intent))
        return $result('¿Para qué te gustaría mejorar tu inglés?', 'objetivo', ['1 · Trabajo','2 · Viaje','3 · Estudio','4 · Conversación']);
    if (preg_match('/\b(nivel|niveles|principiante|basico|intermedio|avanzado)\b/u', $intent))
        return $result('Martín adapta las preguntas al nivel y refuerza los temas que necesitás practicar. La evaluación es orientativa. ¿Para qué querés aprender?', 'objetivo',
            ['1 · Trabajo','2 · Viaje','3 · Estudio','4 · Conversación']);
    if (preg_match('/\b(clase|clases|incluye|funciona|como es|martin|voz|conversacion)\b/u', $intent))
        return $result('Cada clase combina una explicación en inglés, ejemplos y conversación por voz con Martín. Recibís correcciones y podés revisar la transcripción. ¿Querés empezar?', 'clase',
            ['Empezar','Ver precio','Contratar','Menú'], 'info');
    return $result('Puedo ayudarte con las clases, los niveles, el precio y la contratación. ¿Qué querés consultar?', 'menu', $menuOptions) + ['matched'=>false];
}

function mt_funnel_whatsapp_text(array $reply): string
{
    $text = $reply['text'];
    if (in_array($reply['action'], ['checkout','start'], true)) $text .= "\nContinuar: " . app_url('sales-start.php');
    if ($reply['action'] === 'info') $text .= "\nClases: " . app_url('clases-ia.php');
    if ($reply['options']) $text .= "\n\n" . implode("\n", $reply['options']);
    return $text;
}
