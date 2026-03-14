/**
 * Editor d'històries — gestió de blocs dinàmics (edit-story.php)
 *
 * Clonació de blocs a partir de <template> (tpl-dilema / tpl-ending).
 * Eliminació de blocs
 * Reindexació atributs (id, name, for, aria-describedby, data-preview) per mantenir coherència.
 *
 */

// Lògica encapsulada dins d'una IIFE (Immediately Invoked Function Expression)
(() => {
    const init = () => {
        // DILEMES
        const dilemesList = document.querySelector("[data-dilemes-list]");
        const btnAddDilema = document.querySelector('[data-action="add-dilema"]');
        const tplDilema = document.getElementById("tpl-dilema");

        // DESENLLAÇOS
        const endingsList = document.querySelector("[data-endings-list]");
        const btnAddEnding = document.querySelector("[data-add-ending]");
        const tplEnding = document.getElementById("tpl-ending");

        const hasDilemes = dilemesList && btnAddDilema && tplDilema;
        const hasEndings = endingsList && btnAddEnding && tplEnding;

        // Si la pàgina no conté l'editor (o falta algun element clau), no s'executa res
        if (!hasDilemes && !hasEndings) return;

        // ---------- Helpers generals ----------
        function htmlFromTemplate(tplEl, index, numLabel) {
            const html = tplEl.innerHTML
                .replaceAll("__INDEX__", String(index))
                .replaceAll("__NUM__", String(numLabel));

            const t = document.createElement("template");
            t.innerHTML = html.trim();
            return t.content.firstElementChild;
        }

        function stopSummaryToggle(e) {
            // Evita que els botons dins <summary> pleguin/despleguin el <details>
            e.preventDefault();
            e.stopPropagation();
        }

        function getDilemaLabelByIndex(i) {
            const item = dilemesList?.querySelectorAll("[data-dilema]")?.[i];
            if (!item) return `Dilema ${i + 1}`;
            const titleInput = item.querySelector("[data-dilema-title]");
            const custom = titleInput?.value?.trim();
            return custom ? custom : `Dilema ${i + 1}`;
        }

        function getEndingLabelByIndex(i) {
            const item = endingsList?.querySelectorAll("[data-ending]")?.[i];
            if (!item) return `Desenllaç ${i + 1}`;
            const titleInput = item.querySelector("[data-ending-title]");
            const custom = titleInput?.value?.trim();
            return custom ? custom : `Desenllaç ${i + 1}`;
        }

        // ---------- Reindexació ----------
        function reindexAttributes(root, i, kind) {
            const elements = [root, ...root.querySelectorAll("*")];

            elements.forEach((el) => {
                // id
                if (el.id) {
                    if (kind === "dilemes") {
                        el.id = el.id
                            .replace(/^dilemes_\d+_/, `dilemes_${i}_`)
                            .replace(/^dilemaImg_\d+$/, `dilemaImg_${i}`)
                            .replace(/^dilemaThumb_\d+$/, `dilemaThumb_${i}`)
                            .replace(/^pujar-imatge-\d+$/, `pujar-imatge-${i}`)
                            .replace(/^titol-dilema-\d+$/, `titol-dilema-${i}`)
                            .replace(/^contingut-dilema-\d+$/, `contingut-dilema-${i}`)
                            .replace(/^pregunta-dilema-\d+$/, `pregunta-dilema-${i}`);
                    } else {
                        el.id = el.id
                            .replace(/^endings_\d+_/, `endings_${i}_`)
                            .replace(/^endingImg_\d+$/, `endingImg_${i}`)
                            .replace(/^endingThumb_\d+$/, `endingThumb_${i}`)
                            .replace(/^pujar-imatge-ending-\d+$/, `pujar-imatge-ending-${i}`)
                            .replace(/^titol-ending-\d+$/, `titol-ending-${i}`);
                    }
                }

                // for (label)
                if (el.htmlFor) {
                    if (kind === "dilemes") {
                        el.htmlFor = el.htmlFor.replace(/^dilemes_\d+_/, `dilemes_${i}_`);
                    } else {
                        el.htmlFor = el.htmlFor.replace(/^endings_\d+_/, `endings_${i}_`);
                    }
                }

                // name (input)
                if (el.name) {
                    if (kind === "dilemes") {
                        el.name = el.name.replace(/^dilemes\[\d+]/, `dilemes[${i}]`);
                    } else {
                        el.name = el.name.replace(/^endings\[\d+]/, `endings[${i}]`);
                    }
                }

                // aria-describedby (pot contenir múltiples ids)
                const ariaDesc = el.getAttribute && el.getAttribute("aria-describedby");
                if (ariaDesc) {
                    let next = ariaDesc;

                    if (kind === "dilemes") {
                        next = next
                            .replace(/pujar-imatge-\d+/g, `pujar-imatge-${i}`)
                            .replace(/titol-dilema-\d+/g, `titol-dilema-${i}`)
                            .replace(/contingut-dilema-\d+/g, `contingut-dilema-${i}`)
                            .replace(/pregunta-dilema-\d+/g, `pregunta-dilema-${i}`);
                    } else {
                        next = next
                            .replace(/pujar-imatge-ending-\d+/g, `pujar-imatge-ending-${i}`)
                            .replace(/titol-ending-\d+/g, `titol-ending-${i}`);
                    }

                    el.setAttribute("aria-describedby", next);
                }

                // data-preview (img gran + miniatura)
                if (el.dataset && el.dataset.preview) {
                    if (kind === "dilemes") {
                        el.dataset.preview = el.dataset.preview
                            .replace(/dilemaImg_\d+/g, `dilemaImg_${i}`)
                            .replace(/dilemaThumb_\d+/g, `dilemaThumb_${i}`);
                    } else {
                        el.dataset.preview = el.dataset.preview
                            .replace(/endingImg_\d+/g, `endingImg_${i}`)
                            .replace(/endingThumb_\d+/g, `endingThumb_${i}`);
                    }
                }
            });
        }

        function renumberDilemes() {
            if (!dilemesList) return;
            const items = dilemesList.querySelectorAll("[data-dilema]");

            items.forEach((item, i) => {
                const h3 = item.querySelector(".editor-item__title h3");
                if (h3) h3.textContent = getDilemaLabelByIndex(i);

                reindexAttributes(item, i, "dilemes");
            });

            refreshTargets();
            updateRemoveButtonsState();
        }

        function renumberEndings() {
            if (!endingsList) return;
            const items = endingsList.querySelectorAll("[data-ending]");

            items.forEach((item, i) => {
                const h3 = item.querySelector(".editor-item__title h3");
                if (h3) h3.textContent = getEndingLabelByIndex(i);

                reindexAttributes(item, i, "endings");
            });

            refreshTargets();
            updateRemoveButtonsState();
        }

        // ---------- Targets dins dilemes ----------
        function refreshTargets() {
            if (!dilemesList) return;

            const dilemaItems = [...dilemesList.querySelectorAll("[data-dilema]")];
            const endingItems = endingsList ? [...endingsList.querySelectorAll("[data-ending]")] : [];

            const selects = dilemesList.querySelectorAll('select[id$="_target"]');

            selects.forEach((select) => {
                const parentDilema = select.closest("[data-dilema]");
                const currentIndex = parentDilema ? dilemaItems.indexOf(parentDilema) : -1;

                // Guarda el valor actual abans de reconstruir
                const prevValue = select.value;

                const firstOption = select.querySelector('option[value=""]');
                select.innerHTML = "";
                if (firstOption) {
                    select.appendChild(firstOption);
                } else {
                    const opt = document.createElement("option");
                    opt.value = "";
                    opt.textContent = "— Selecciona —";
                    select.appendChild(opt);
                }

                // Dilemes
                dilemaItems.forEach((_, j) => {
                    if (j === currentIndex) return;
                    const opt = document.createElement("option");
                    opt.value = `dilema:${j}`;
                    opt.dataset.targetDilemaIndex = String(j);
                    opt.textContent = getDilemaLabelByIndex(j);
                    select.appendChild(opt);
                });

                // Desenllaços
                endingItems.forEach((_, k) => {
                    const opt = document.createElement("option");
                    opt.value = `ending:${k}`;
                    opt.textContent = getEndingLabelByIndex(k);
                    select.appendChild(opt);
                });

                // Restaura valor anterior si segueix existint
                select.value = prevValue;
                if (prevValue && select.value !== prevValue) {
                    select.value = "";
                }
            });
        }

        // ---------- Estat dels botons d’esborrar ----------
        function setRemoveButtonState(btn, enabled) {
            if (!btn) return;
            btn.disabled = !enabled;
            btn.classList.toggle("is-disabled", !enabled);
            btn.setAttribute("aria-disabled", String(!enabled));
        }

        function updateRemoveButtonsState() {
            // Dilemes: com a mínim 1
            if (dilemesList) {
                const items = dilemesList.querySelectorAll("[data-dilema]");
                const canRemove = items.length > 1;

                items.forEach((item) => {
                    const btn = item.querySelector('[data-action="remove"]');
                    setRemoveButtonState(btn, canRemove);
                });
            }

            // Desenllaços: com a mínim 1
            if (endingsList) {
                const items = endingsList.querySelectorAll("[data-ending]");
                const canRemove = items.length > 1;

                items.forEach((item) => {
                    const btn = item.querySelector('[data-action="remove"]');
                    setRemoveButtonState(btn, canRemove);
                });
            }
        }

        // ---------- Accions a cada item ----------
        function bindDilemaItem(item) {
            const btnEdit = item.querySelector('[data-action="edit"]');
            const btnRemove = item.querySelector('[data-action="remove"]');

            if (btnEdit) {
                btnEdit.addEventListener("click", (e) => {
                    stopSummaryToggle(e);
                    item.open = true;
                    const focusable = item.querySelector("input, textarea, select");
                    if (focusable) focusable.focus();
                });
            }

            if (btnRemove) {
                btnRemove.addEventListener("click", (e) => {
                    stopSummaryToggle(e);
                    if (btnRemove.disabled) return;

                    item.remove();
                    renumberDilemes();
                });
            }

            const actions = item.querySelector(".editor-item__summary-actions");
            if (actions) {
                actions.addEventListener("click", stopSummaryToggle);
                actions.addEventListener("mousedown", (e) => e.stopPropagation());
            }

            const title = item.querySelector("[data-dilema-title]");
            if (title) {
                title.addEventListener("input", () => {
                    const index = [...dilemesList.querySelectorAll("[data-dilema]")].indexOf(item);
                    updateSummaryTitle(item, "dilema", index);
                    refreshTargets();
                });
            }
        }

        function bindEndingItem(item) {
            const btnEdit = item.querySelector('[data-action="edit"]');
            const btnRemove = item.querySelector('[data-action="remove"]');

            if (btnEdit) {
                btnEdit.addEventListener("click", (e) => {
                    stopSummaryToggle(e);
                    item.open = true;
                    const focusable = item.querySelector("input, textarea, select");
                    if (focusable) focusable.focus();
                });
            }

            if (btnRemove) {
                btnRemove.addEventListener("click", (e) => {
                    stopSummaryToggle(e);
                    if (btnRemove.disabled) return;

                    item.remove();
                    renumberEndings();
                });
            }

            const actions = item.querySelector(".editor-item__summary-actions");
            if (actions) {
                actions.addEventListener("click", stopSummaryToggle);
                actions.addEventListener("mousedown", (e) => e.stopPropagation());
            }

            const title = item.querySelector("[data-ending-title]");
            if (title) {
                title.addEventListener("input", () => {
                    const index = [...endingsList.querySelectorAll("[data-ending]")].indexOf(item);
                    updateSummaryTitle(item, "ending", index);
                    refreshTargets();
                });
            }
        }

        function updateSummaryTitle(item, kind, index) {
            const h3 = item.querySelector(".editor-item__title h3");
            if (!h3) return;

            if (kind === "dilema") {
                h3.textContent = getDilemaLabelByIndex(index);
            } else {
                h3.textContent = getEndingLabelByIndex(index);
            }
        }

        // ---------- Inicialització dels existents ----------
        if (dilemesList) {
            dilemesList.querySelectorAll("[data-dilema]").forEach(bindDilemaItem);
        }

        if (endingsList) {
            endingsList.querySelectorAll("[data-ending]").forEach(bindEndingItem);
        }

        // ---------- Afegir nous ----------
        if (hasDilemes) {
            btnAddDilema.addEventListener("click", (e) => {
                e.preventDefault();

                const index = dilemesList.querySelectorAll("[data-dilema]").length;
                const node = htmlFromTemplate(tplDilema, index, index + 1);

                dilemesList.appendChild(node);
                bindDilemaItem(node);

                renumberDilemes();

                node.open = true;
                const focusable = node.querySelector("input, textarea, select");
                if (focusable) focusable.focus();
            });
        }

        if (hasEndings) {
            btnAddEnding.addEventListener("click", (e) => {
                e.preventDefault();

                const index = endingsList.querySelectorAll("[data-ending]").length;
                const node = htmlFromTemplate(tplEnding, index, index + 1);

                endingsList.appendChild(node);
                bindEndingItem(node);

                renumberEndings();

                node.open = true;
                const focusable = node.querySelector("input, textarea, select");
                if (focusable) focusable.focus();
            });
        }

        // Estat inicial
        refreshTargets();
        updateRemoveButtonsState();
    };

    // Si el DOM no està llest, s'espera a DOMContentLoaded
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
