<?php
/**
 * Pàgina interna: dashboard.php
 * 
 *  Aquesta pàgina forma part de l’àrea privada i hereta la protecció d’accés del layout (layout.php)
 *
 * Responsabilitat:
 * - Mostrar el llistat d’històries de l’usuari autenticat.
 * - Proporcionar accions de gestió: editar i eliminar.
 * - Mostrar feedback d’accions (verificació de compte i eliminació).
 *
 * Seguretat:
 * - Accés restringit a usuaris autenticats.
 * - Les històries es recuperen filtrant per user_id (propietat).
 */

// Context de pàgina per al layout
$pageTitle  = 'Les meves històries';
$activeMenu = 'stories';

// CSS específic d’aquesta pàgina
$extraCss = [
  '../assets/css/dashboard.css'
];

require_once __DIR__ . '/../../config/db.php'; // Connexió a la base de dades de l'aplicació
require_once __DIR__ . '/../layout.php'; // Layout base de l'àrea privada (estructura i control d’accés)

$userId = (int) $_SESSION['user_id']; // ID de l'usuari autenticat

// Ruta d’imatge de placeholder per a històries sense portada.
$placeholderCover = '../assets/images/img-placeholder-small.jpg';

// Recuperació de les històries de l’usuari.
$stmt = $pdo->prepare("
  SELECT id, title, status, cover_path
  FROM fkq_stories
  WHERE user_id = :uid
  ORDER BY id DESC
");
$stmt->execute([':uid' => $userId]);
$stories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Missatge informatiu que es veu després d'haver verificat el compte -->
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'verified'): ?>
  <div class="alert alert--success" role="status">
    El compte s'ha verificat correctament i la sessió s'ha iniciat.
  </div>
<?php endif; ?>

<div class="layout-header">
  <div>
    <h1 class="layout-title">Les meves històries</h1>
    <p class="layout-subtitle">Consulta i gestiona les teves històries.</p>
  </div>

  <a class="layout-cta" href="edit-story.php">
    <i class="fa-solid fa-plus" aria-hidden="true"></i>
    <span>Crear història</span>
  </a>
</div>

<!-- Missatge informatiu que veu l'usuari després d'eliminar una història -->
<?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert--success">
    La història s'ha eliminat correctament.
  </div>
<?php endif; ?>

<!-- CTA cap el vídeotutorial per aprendre a utilitzar l'editor d'històries -->
<div class="cta__videotutorial--horitzontal">
  <div>
    <h2 class="cta__videotutorial-title">Aprèn a crear històries interactives</h2>
    <p class="cta__videotutorial-content">Descobreix pas a pas com estructurar i publicar una història amb el nostre editor.</p>
  </div>
   <a class="cta__videotutorial-button" href="videotutorial.php">
      <i class="fa-regular fa-circle-play"></i>
        Vídeotutorial
   </a>
</div>

<section class="dashboard-list" aria-label="Llistat d'històries">
  <?php if (empty($stories)): ?>
    <div class="dashboard-empty">
      <p>No tens cap història creada encara.</p>
    </div>
  <?php else: ?>

    <?php foreach ($stories as $story): ?>
      <?php
        $storyId = (int) $story['id'];

        // Títol amb valor per defecte
        $title = trim((string)($story['title'] ?? ''));
        if ($title === '') $title = 'Sense títol';

        // Estat de la història (draft/published)
        $status = (string)($story['status'] ?? 'draft');

        // Imagen principal, si no existeix es posa la imatge placeholder
        $cover = trim((string)($story['cover_path'] ?? ''));
        $coverUrl = $cover !== '' ? $cover : $placeholderCover;

        // Mostrem l'estat de la història
        $statusLabel = $status === 'published' ? 'Publicada' : 'Esborrany';
      ?>

      <article class="dashboard-row">
        <div class="dashboard-row__left">

          <img
            class="dashboard-row__image"
            src="<?= htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8') ?>"
            alt=""
            loading="lazy"
          />

          <div class="dashboard-row__title">
            <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
            <span class="dashboard-badge">
              <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>

        </div>

        <div class="dashboard-row__actions">
           <a class="icon-btn" href="edit-story.php?id=<?= (int)$storyId ?>" aria-label="Editar història">
              <i class="fa-solid fa-pen-to-square"></i>
           </a>

          <button class="icon-btn icon-btn--eliminar js-delete-story" type="button" data-story-id="<?= $storyId ?>" title="Esborrar" aria-label="Esborrar història">
                  <i class="fa-solid fa-trash"></i>
          </button>
        </div>
      </article>

    <?php endforeach; ?>

  <?php endif; ?>
</section>

<!-- Diàleg modal de confirmació d’eliminació -->
<div class="modal" id="deleteStoryModal" aria-hidden="true">
  <div class="modal__overlay"></div>

  <div class="modal__content" role="dialog" aria-modal="true">
    <h2>Eliminar història</h2>
    <p>La història s'eliminarà definitivament i no es podrà recuperar.</p>
    <p><strong>Aquesta acció és irreversible.</strong></p>

    <div class="modal__actions">
      <button class="btn btn-secondary" type="button" id="cancelDelete">
        Cancel·lar
      </button>

      <button class="btn btn-danger" type="button" id="confirmDelete">
        Eliminar història
      </button>
    </div>
  </div>
</div>

<script>
/**
 * Confirmació d’eliminació (client-side).
 * (En ser un codi tan curt i que, només s'utilitza aquí, 
 * he preferit fer-ho així que crear un altre arxiu JS)
 */
(() => {
  let storyIdToDelete = null;

  const modal = document.getElementById('deleteStoryModal');
  const confirmBtn = document.getElementById('confirmDelete');
  const cancelBtn = document.getElementById('cancelDelete');

  // Obre el modal
  document.querySelectorAll('.js-delete-story').forEach(btn => {
    btn.addEventListener('click', () => {
      storyIdToDelete = btn.dataset.storyId;
      modal.classList.add('is-open');
      modal.setAttribute('aria-hidden', 'false');
    });
  });

  // Tanca el modal sense fer cap acció
  cancelBtn.addEventListener('click', closeModal);
  modal.querySelector('.modal__overlay').addEventListener('click', closeModal);

  function closeModal() {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    storyIdToDelete = null;
  }

  // Confirma l’eliminació
  confirmBtn.addEventListener('click', () => {
    if (!storyIdToDelete) return;

    window.location.href = `../delete-story.php?id=${storyIdToDelete}`;
  });
})();
</script>

<?php
require_once __DIR__ . '/../layout-footer.php'; // Tancament de l'estructura (layout)
