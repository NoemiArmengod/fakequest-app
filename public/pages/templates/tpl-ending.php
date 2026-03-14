<?php
/**
 * Plantilla HTML reutilitzable de l’editor d’històries.
 *
 * Aquest fitxer defineix l’estructura base d’un bloc dinàmic de l’editor
 * i s’utilitza com a template per a la creació de nous elements mitjançant JavaScript.
 *
 * Nota: Serveix exclusivament com a estructura clònable per al frontend.
 */
?>

<template id="tpl-ending">
  <details class="editor-item" open data-ending>
    <summary class="editor-item__summary">
      <div class="editor-item__summary-left">
        <div class="editor-item__thumb" aria-hidden="true">
          <img id="endingThumb___INDEX__"  src="../assets/images/img-placeholder-small.jpg" alt="Imatge principal del desenllaç" aria-hidden="true">
        </div>

        <div class="editor-item__title">
          <h3>Desenllaç __NUM__</h3>
        </div>
      </div>

      <div class="editor-item__summary-actions">
        <button type="button" class="icon-btn" data-action="edit" aria-label="Editar desenllaç"> <i class="fa-solid fa-pen-to-square"></i></button>
        <button type="button" class="icon-btn icon-btn--eliminar" data-action="remove" aria-label="Esborrar desenllaç"><i class="fa-solid fa-trash"></i></button>
      </div>
    </summary>

    <div class="editor-item__content">

     <div class="image-field__row">
        <label class="form__label" for="endings___INDEX___image">Imatge</label>
        <p id="pujar-imatge-ending-__INDEX__" class="form__description">Afegeix una imatge.</p>

        <img id="endingImg___INDEX__" class="image-field__img" src="../assets/images/img-placeholder-big.jpg" alt="Imatge principal del desenllaç" aria-hidden="true">
        
        <input
          id="endings___INDEX___image"
          name="endings[__INDEX__][image]"
          class="form__input"
          type="file"
          accept="image/*"
          data-ending-image
          data-preview="endingImg___INDEX__,endingThumb___INDEX__"
          aria-describedby="pujar-imatge-ending-__INDEX__"
        >
        <p class="form__help">Formats recomanats: JPG o PNG.</p>
      </div>

      <!-- Títol -->
      <div class="form__group">
        <label class="form__label" for="endings___INDEX___title">Títol</label>
        <p class="form__description" id="titol-ending-__INDEX__">Escriu un títol curt per identificar aquest desenllaç.</p>

        <input
          id="endings___INDEX___title"
          name="endings[__INDEX__][title]"
          class="input"
          type="text"
          value=""
          aria-describedby="titol-ending-__INDEX__"
          data-ending-title
          autocomplete="off"
        >
      </div>

      <!-- Contingut -->
      <div class="form__group">
        <label class="form__label" for="endings___INDEX___content">Contingut</label>
        <p class="form__description" id="contingut-ending-__INDEX__">Escriu el contingut del desenllaç.</p>

        <textarea
          id="endings___INDEX___content"
          name="endings[__INDEX__][content]"
          class="input"
          rows="7"
          aria-describedby="contingut-ending-__INDEX__"
        ></textarea>
      </div>

      <!-- Tipus -->
      <div class="form__group">
        <p class="form__label">Tipus de desenllaç</p>

        <label class="radio">
          <input type="radio" name="endings[__INDEX__][type]" value="positive" checked>
          Positiu
        </label>

        <label class="radio">
          <input type="radio" name="endings[__INDEX__][type]" value="negative">
          Negatiu
        </label>
      </div>

    </div>
  </details>
</template>
