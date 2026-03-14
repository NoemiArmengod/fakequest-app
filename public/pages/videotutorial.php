<?php
/**
 * Pàgina interna: videotutorial.php 
 * 
 * Aquesta pàgina forma part de l’àrea privada i hereta la protecció d’accés del layout (layout.php)
 *
 * Responsabilitat:
 * - Mostrar un vídeo incrustat amb una guia d’ús de l’editor d’històries.
 * - Facilitar una crida a l’acció per iniciar la creació d’una nova història.
 */

// Context de pàgina per al layout
$pageTitle  = 'Videotutorial';
$activeMenu = 'videotutorial';

require_once __DIR__ . '/../layout.php'; // Layout base de l'àrea privada (estructura i control d’accés)
?>

<div class="layout-header">
  <div>
    <h1 class="layout-title">Videotutorial</h1>
    <p class="layout-subtitle">En aquest videotutorial trobaràs una guia pas a pas per crear històries i aprofitar totes les funcions de l'editor. També hi trobaràs consells i recomanacions per elaborar històries que captin l'atenció de l'usuari.</p>
  </div>
</div>

<section class="layout-content" aria-label="Vídeo de suport per aprendre a utilitzar l'eina">
  <div class="videotutorial-iframe">
    <!-- Vídeo incrustat (mode de privacitat millorada: youtube-nocookie.com) -->
    <iframe width="100%" height="315" src="https://www.youtube-nocookie.com/embed/E077985hFlM?si=ePMqOJ0bQIlNJySg" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
</div>

<!-- CTA: enllaç directe a la creació d’una nova història -->
<div class="videotutorial-cta">
    <a class="layout-cta" href="edit-story.php">
    <i class="fa-solid fa-plus" aria-hidden="true"></i>
    <span>Crear història</span>
  </a>
</div>
</section>

<?php
require_once __DIR__ . '/../layout-footer.php'; // Tancament de l'estructura (layout)
