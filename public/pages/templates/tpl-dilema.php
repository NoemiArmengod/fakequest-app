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

<template id="tpl-dilema">
  <details class="editor-item" open data-dilema>
    <summary class="editor-item__summary">
      <div class="editor-item__summary-left">
        <div class="editor-item__thumb" aria-hidden="true">
          <img id="dilemaThumb___INDEX__" src="../assets/images/img-placeholder-small.jpg" alt="Imatge principal del dilema" aria-hidden="true">
        </div>

        <div class="editor-item__title">
          <h3>Dilema __NUM__</h3>
        </div>
      </div>

      <div class="editor-item__summary-actions">
        <button class="icon-btn" type="button" title="Editar" data-action="edit" aria-label="Editar dilema">
          <i class="fa-solid fa-pen-to-square"></i>
        </button>
        <button class="icon-btn icon-btn--eliminar" type="button" data-action="remove" title="Esborrar" aria-label="Esborrar dilema">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    </summary>

    <div class="editor-item__content">
      <div class="image-field__row">
        <label class="form__label" for="dilemes___INDEX___image">Imatge</label>
        <p id="pujar-imatge-__INDEX__" class="form__description">Afegeix una imatge principal.</p>

        <img id="dilemaImg___INDEX__" class="image-field__img" src="../assets/images/img-placeholder-big.jpg" alt="Imatge principal del dilema" aria-hidden="true">

        <input
          id="dilemes___INDEX___image"
          name="dilemes[__INDEX__][image]"
          class="form__input"
          type="file"
          accept="image/*"
          data-preview="dilemaImg___INDEX__,dilemaThumb___INDEX__"
          aria-describedby="pujar-imatge-__INDEX__"
        >

        <p class="form__help">Formats recomanats: JPG o PNG.</p>
      </div>

      <div class="form__group">
        <label class="form__label" for="dilemes___INDEX___title">Títol del dilema</label>
        <p id="titol-dilema-__INDEX__" class="form__description">
          Escriu un títol curt per identificar aquest punt de decisió.
        </p>

        <input id="dilemes___INDEX___title" name="dilemes[__INDEX__][title]" class="input" type="text" value="" aria-describedby="titol-dilema-__INDEX__" data-dilema-title autocomplete="off">
      </div>

      <div class="form__group">
        <label class="form__label" for="dilemes___INDEX___content">Contingut</label>
        <p id="contingut-dilema-__INDEX__" class="form__description">Escriu el contingut del dilema.</p>
        <textarea
          id="dilemes___INDEX___content"
          name="dilemes[__INDEX__][content]"
          class="input"
          rows="7"
          aria-describedby="contingut-dilema-__INDEX__"
        ></textarea>
      </div>

      <div class="form__group">
        <label class="form__label" for="dilemes___INDEX___question">Dilema</label>
        <p id="pregunta-dilema-__INDEX__" class="form__description">Escriu la pregunta que haurà de contestar l'usuari.</p>
        <input
          id="dilemes___INDEX___question"
          name="dilemes[__INDEX__][question]"
          class="input"
          type="text"
          value=""
          aria-describedby="pregunta-dilema-__INDEX__"
        >
      </div>

      <div class="choices">
        <p class="choices_intro"><span>Decisions de l'usuari.</span> Aquestes opcions determinen el camí de la història. Escriu el text de cada decisió i indica a quin dilema o desenllaç condueix.</p>
        <div class="choice">
          <div>
           <label class="form__label" for="dilemes___INDEX___choice_0_text">Botó 1</label>
            <p id="btn-dilema-__INDEX__-0" class="form__description">Escriu el text del botó 1.</p>
            <input
              id="dilemes___INDEX___choice_0_text"
              name="dilemes[__INDEX__][choices][0][text]"
              class="input"
              type="text"
              value=""
              aria-describedby="btn-dilema-__INDEX__-0"
            >
          </div>
          <div>
            <label class="form__label" for="dilemes___INDEX___choice_0_target">Enllaç del botó 1</label>
            <p class="form__description">Selecciona l'enllaç del botó 1.</p>
            <select
              id="dilemes___INDEX___choice_0_target"
              name="dilemes[__INDEX__][choices][0][target]"
              class="select"
            >
              <option value="">— Selecciona —</option>
            </select>
          </div>
        </div>

        <div class="choice">
          <div>
           <label class="form__label" for="dilemes___INDEX___choice_1_text">Botó 2</label>
            <p id="btn-dilema-__INDEX__-1" class="form__description">Escriu el text del botó 2.</p>
            <input
              id="dilemes___INDEX___choice_1_text"
              name="dilemes[__INDEX__][choices][1][text]"
              class="input"
              type="text"
              value=""
              aria-describedby="btn-dilema-__INDEX__-1"
            >
          </div>
          <div>
            <label class="form__label" for="dilemes___INDEX___choice_1_target">Enllaç del botó 2</label>
            <p class="form__description">Selecciona l'enllaç del botó 2.</p>
            <select
              id="dilemes___INDEX___choice_1_target"
              name="dilemes[__INDEX__][choices][1][target]"
              class="select"
            >
              <option value="">— Selecciona —</option>
            </select>
          </div>
        </div>
        
      </div>
    </div>
  </details>
</template>
