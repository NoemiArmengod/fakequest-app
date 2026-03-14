<?php 
/**
 * Utilitats per a la gestió de pujada d'imatges.
 *
 * Aquest fitxer encapsula funcions auxiliars per:
 * - Garantir l'existència de directoris de destinació.
 * - Validar i desar imatges pujades per l'usuari.
 * - Gestionar estructures complexes de $_FILES.
 */

/**
 * Assegura que un directori existeix.
 * Si no existeix, el crea de manera recursiva.
 *
 * @param string $path Ruta absoluta del directori.
 */
function ensure_dir(string $path): void {
  if (!is_dir($path)) {
    mkdir($path, 0775, true);
  }
}

/**
 * Processa la pujada d'una imatge i la desa al servidor.
 *
 * @param array  $file         Sub-array de $_FILES corresponent a la imatge.
 * @param string $destDirAbs   Ruta absoluta del directori de destinació.
 * @param string $destBaseUrl  URL base associada al directori (per retornar la URL pública).
 * @param string $prefix       Prefix per al nom del fitxer (contextual).
 *
 * @return string|null URL pública de la imatge desada o null si falla la validació.
 */
function upload_image(array $file, string $destDirAbs, string $destBaseUrl, string $prefix): ?string {

  // Comprovació d'errors de pujada
  if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
  if ($file['error'] !== UPLOAD_ERR_OK) return null;

  // Validació bàsica del fitxer temporal
  $tmp = $file['tmp_name'] ?? '';
  if (!$tmp || !is_uploaded_file($tmp)) return null;

  // Detecció del tipus MIME real del fitxer
  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  $mime  = finfo_file($finfo, $tmp);
  finfo_close($finfo);

  // Tipus d'imatge permesos
  $allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
  ];
  if (!isset($allowed[$mime])) return null;

  // Assegura l'existència del directori de destinació
  ensure_dir($destDirAbs);

  // Generació d'un nom de fitxer únic
  $ext = $allowed[$mime];
  $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

  $destPath = rtrim($destDirAbs, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;

  // Mou el fitxer des del directori temporal
  if (!move_uploaded_file($tmp, $destPath)) return null;
 
  // Retorna la URL pública per emmagatzemar-la a la base de dades
  return rtrim($destBaseUrl, '/') . '/' . $name; 
}

/**
 * Extreu un fitxer d'una estructura $_FILES amb camps aniuats.
 *
 * @param array  $filesRoot Arrel de $_FILES.
 * @param string $group     Nom del grup (p. ex. 'dilemes', 'endings').
 * @param int    $index     Índex de l'element dins del grup.
 * @param string $field     Nom del camp del fitxer (p. ex. 'image').
 *
 * @return array|null Sub-array amb l'estructura estàndard de $_FILES o null si no existeix.
 */
function get_nested_file(array $filesRoot, string $group, int $index, string $field): ?array {
  if (!isset($filesRoot[$group])) return null;

  $g = $filesRoot[$group];

  // Espera una estructura del tipus:
  // $g['name'][$index][$field], $g['tmp_name'][$index][$field], etc.
  if (!isset($g['name'][$index][$field])) return null;

  return [
    'name'     => $g['name'][$index][$field] ?? null,
    'type'     => $g['type'][$index][$field] ?? null,
    'tmp_name' => $g['tmp_name'][$index][$field] ?? null,
    'error'    => $g['error'][$index][$field] ?? null,
    'size'     => $g['size'][$index][$field] ?? null,
  ];
}