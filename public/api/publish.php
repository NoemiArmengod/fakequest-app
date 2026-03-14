<?php
/**
 * Endpoint intern de publicació a WordPress.
 *
 * Aquest script actua com a API dins de l'aplicació FakeQuest i s'encarrega de:
 * 1) rebre un identificador de història (story_id),
 * 2) recuperar les dades de la història des de la base de dades,
 * 3) normalitzar i validar l'estructura narrativa (JSON),
 * 4) enviar el contingut a WordPress mitjançant l'endpoint REST del plugin,
 * 5) retornar el resultat en format JSON.
 */

// Activa el tipat estricte per evitar conversions implícites de tipus.
declare(strict_types=1);

// Resposta sempre en JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/db.php';        // Connexió a la base de dades de l'aplicació
require_once __DIR__ . '/../../lib/wp_client.php';    // Client HTTP per comunicar-se amb WordPress

/**
 * Obtenció de l'identificador de la història.
 * Es permet rebre la dada en diferents formats (JSON body, POST o GET)
 * per facilitar proves i integracions.
 */
$input = json_decode(file_get_contents('php://input') ?: '', true);
$storyId = $input['story_id']
    ?? ($_POST['story_id'] ?? null)
    ?? ($_GET['story_id'] ?? ($_GET['id'] ?? null));

$storyId = (int)$storyId;

try {
    /**
     * Recuperació de la història des de la base de dades.
     * Només es carreguen els camps necessaris per a la publicació.
     */
    $stmt = $pdo->prepare('
        SELECT id, title, description, cover_path, status, structure_json
        FROM fkq_stories
        WHERE id = :id
        LIMIT 1;
    ');

    $stmt->execute([':id' => $storyId]);
    $story = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si no existeix la història, es retorna 404
    if (!$story) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Història no trobada'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Normalització del títol
    $title = trim((string)($story['title'] ?? ''));
    if ($title === '') {
        $title = 'Història ' . $storyId;
    }

    // Descripció breu (excerpt) opcional
    $excerpt = (string)($story['description'] ?? '');

    // Estat intern a l'aplicació i equivalència a WordPress
    $statusApp = (string)($story['status'] ?? 'draft');
    $wpStatus = ($statusApp === 'published') ? 'publish' : 'draft';

    /**
     * Estructura narrativa en format JSON.
     * Es valida que sigui JSON vàlid i es codifica de nou per garantir consistència.
     */
    $structureJson = (string)($story['structure_json'] ?? '');

    $decoded = json_decode($structureJson, true);
    if (!is_array($decoded)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'structure_json no és un JSON vàlid'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Recodificació per un format consistent abans d'enviar-lo a WordPress
    $structureJson = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    /**
     * Construcció de la URL pública de la portada (si existeix).
     * Es normalitza la ruta eliminant el prefix "../" guardat a la BBDD.
     */
    $coverUrl = null;

    if (!empty($story['cover_path'])) {
        $coverPath = (string)$story['cover_path'];
 
        $normalizedPath = preg_replace('~^\.\./~', '', $coverPath);
        $coverUrl = rtrim(APP_BASE_PUBLIC, '/') . '/' . $normalizedPath;
    }

    /**
     * Payload enviat a WordPress.
     * Aquest endpoint funciona com una inserció o actualització segons story_id:
     * - si existeix, actualitza
     * - si no existeix, crea el contingut
     */
    $payload = [
    'story_id'  => (string)$storyId,
    'title'     => $title,
    'excerpt'   => $excerpt,
    'structure_json'  => $structureJson,
    'cover_url' => $coverUrl, 
    'status'    => $wpStatus,
    ];

    // Publicació a WordPress a través de l'endpoint del plugin
    $res = wp_request('POST', WP_PUBLISH_ENDPOINT, $payload);

    // Validació mínima de la resposta: WordPress ha de retornar un post_id
    if (isset($res['post_id']) && is_numeric($res['post_id'])) {
        $wpPostId = (int)$res['post_id'];
    } else {
        throw new RuntimeException("WordPress no ha retornat post_id. Cal revisar la resposta de l'endpoint.");
    }

    // Acció realitzada
    $action = 'upsert';

    // Resposta final per a l'aplicació
    echo json_encode([
      'ok'      => true,
      'action'  => $action,
      'post_id' => $wpPostId ?? null,
      'wp'      => $res ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    exit;

} catch (Throwable $e) {
    // Error genèric
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
 
