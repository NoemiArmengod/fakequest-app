<?php
/**
 * Client HTTP per a la comunicació entre FakeQuest (aplicació web) i WordPress.
 *
 * Responsabilitat:
 * - Construir i enviar peticions a l’API REST de WordPress (endpoint del projecte).
 * - Afegir capçaleres de validació (timestamp + signatura HMAC) per verificar
 *   que la petició prové de l'aplicació FakeQuest.
 *
 * Important:
 * - La configuració de WordPress (domini, endpoint i secret compartit) es defineix a /config/wp.php.
 */

// Activa el tipat estricte per evitar conversions implícites de tipus.
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/wp.php';

/**
 * Envia una petició HTTP a WordPress mitjançant cURL.
 *
 * @param string     $method  Mètode HTTP (GET, POST, PUT, DELETE...)
 * @param string     $urlPath  Ruta relativa de l'endpoint (p. ex. /wp-json/...)
 * @param array|null $payload  Cos de la petició en format array
 *
 * @return array Resposta decodificada (JSON -> array associatiu)
 *
 * @throws RuntimeException Llança excepcions si hi ha errors a JSON, cURL, HTTP o resposta invàlida.
 */
function wp_request(string $method, string $urlPath, ?array $payload = null): array
{
    // Construeix la URL absoluta a partir de la base del WordPress receptor
    $url = rtrim(WP_BASE, '/') . $urlPath;

    // Codifica payload a JSON (si s'ha proporcionat)
    $body = '';
    if ($payload !== null) {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            throw new RuntimeException('No s\'ha pogut codificar el JSON per a WordPress.');
        }
    }

    /**
     * Mecanisme de validació:
     * - Es genera un timestamp.
     * - Es signa el contingut (timestamp + body) amb HMAC-SHA256 i un secret compartit.
     * - WordPress pot recalcular la signatura i validar l'origen de la petició.
     */
    $ts = (string)time();
    $dataToSign = $ts . '.' . $body;
    $signature = base64_encode(hash_hmac('sha256', $dataToSign, FQ_SHARED_SECRET, true));

    // Capçaleres HTTP incloent les capçaleres personalitzades de validació
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json; charset=utf-8',
        'X-FQ-Timestamp: ' . $ts,
        'X-FQ-Signature: ' . $signature,
    ];

    // Inicialització de cURL
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('No s\'ha pogut inicialitzar cURL.');
    }

    // Paràmetres de la petició
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
    ]);

    // Si hi ha cos, s'envia com a JSON
    if ($body !== '') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    // Execució de la petició
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("Error cURL: $err");
    }

    // Codi HTTP de resposta
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Decodificació JSON de la resposta
    $data = json_decode($raw, true);

    // Si el codi HTTP no és 2xx, es considera error i s'informa del missatge
    if ($http < 200 || $http >= 300) {
        $msg = is_array($data) && isset($data['message']) ? $data['message'] : $raw;
        throw new RuntimeException("Error de l'API de WordPress ($http): $msg");
    }

    // Validació bàsica del format de resposta
    if (!is_array($data)) {
        throw new RuntimeException("Resposta no vàlida de WordPress: $raw");
    }

    return $data;
}