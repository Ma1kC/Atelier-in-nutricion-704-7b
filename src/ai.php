<?php
// Genera un borrador semanal. Devuelve array validado o lanza Exception (nunca publica).
function generar_plan($ctx) {
    $key = env('AI_API_KEY');
    if (!$key) return plan_demo($ctx['excluidos']);
    $prompt = "Eres asistente de un nutricionista. Genera un plan semanal en JSON puro con la forma "
        . '{"dias":{"Lunes":{"desayuno":"","almuerzo":"","merienda":"","cena":"","kcal":0}, ...Domingo}}'
        . ". Cada comida debe incluir porciones aproximadas y kcal es el total estimado del día (número). Objetivo: {$ctx['objetivo']}. IMC: {$ctx['imc']}. Excluir: " . implode(', ', $ctx['excluidos'])
        . ". Lineamientos del profesional: {$ctx['lineamientos']}. Solo JSON, sin texto extra.";
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['content-type: application/json', "x-api-key: $key", 'anthropic-version: 2023-06-01'],
        CURLOPT_POSTFIELDS => json_encode(['model' => env('AI_MODEL', 'claude-sonnet-4-6'), 'max_tokens' => 2000,
            'messages' => [['role' => 'user', 'content' => $prompt]]])]);
    $r = curl_exec($ch);
    if ($r === false || curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) throw new Exception('La API de IA no respondió correctamente.');
    $txt = json_decode($r, true)['content'][0]['text'] ?? '';
    $plan = json_decode(trim(preg_replace('/```json|```/', '', $txt)), true);
    if (!validar_plan($plan)) throw new Exception('La IA devolvió un formato inválido; no se guardó nada.');
    return $plan;
}
function plan_demo($excl) {
    $pool = ['desayuno' => ['Avena con frutas (40 g de avena, 1 fruta, 1 cdta de semillas)', 'Tostadas integrales con palta (2 rebanadas, 1/2 palta)', 'Yogur natural con granola (200 g y 3 cdas)', 'Huevos revueltos (2 huevos) con tostada integral'],
             'almuerzo' => ['Pollo grillado (150 g) con ensalada mixta y 1/2 taza de arroz', 'Pescado al horno (150 g) con verduras asadas', 'Lentejas (1 taza) con arroz integral y ensalada', 'Tarta de zapallitos (2 porciones) con ensalada verde'],
             'merienda' => ['Fruta de estación y 10 frutos secos', 'Licuado de banana con leche descremada (300 ml)', 'Queso fresco (50 g) con tomate y tostada', 'Barra de cereal casera (1 unidad)'],
             'cena'     => ['Sopa de verduras (1 plato) con 1 huevo duro', 'Omelette de espinaca (2 huevos) con ensalada', 'Wok de vegetales con tofu (150 g)', 'Berenjenas al horno gratinadas con ensalada']];
    $kcal = [1750, 1800, 1720, 1780, 1760, 1850, 1700];
    $ok = fn($t) => !array_filter($excl, fn($e) => $e !== '' && stripos($t, $e) !== false);
    $plan = ['dias' => []];
    foreach (DIAS as $i => $d) {
        foreach (COMIDAS as $c) {
            $op = array_values(array_filter($pool[$c], $ok)) ?: ['A definir por el profesional'];
            $plan['dias'][$d][$c] = $op[$i % count($op)];
        }
        $plan['dias'][$d]['kcal'] = $kcal[$i];
    }
    return $plan;
}
