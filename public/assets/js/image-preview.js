// assets/js/image-preview.js
// Preview d'imatges per inputs file, compatible amb blocs afegits dinàmicament (<template>)

document.addEventListener("change", (e) => {
    const input = e.target.closest('input[type="file"][data-preview]');
    if (!input) return;

    const file = input.files && input.files[0];
    if (!file) return;
    if (!file.type || !file.type.startsWith("image/")) return;

    const objectUrl = URL.createObjectURL(file);

    const targetIds = (input.getAttribute("data-preview") || "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean);

    let revokeBound = false;

    targetIds.forEach((id) => {
        const img = document.getElementById(id);
        if (!img) return;

        img.src = objectUrl;
        img.removeAttribute("aria-hidden");

        // Alliberar memòria quan carregui el primer <img> que existeixi
        if (!revokeBound) {
            revokeBound = true;
            img.onload = () => URL.revokeObjectURL(objectUrl);
        }
    });

    // Si per qualsevol motiu no hi ha cap img target existent, no revoquem (no hi ha on fer onload)
}, true);
