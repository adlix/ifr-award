const documentUploads = document.querySelector('[data-document-uploads]');

if (documentUploads) {
    const slots = documentUploads.querySelectorAll('[data-document-slot]');

    function updateUploadSlots() {
        let shownEmptySlot = false;

        for (const slot of slots) {
            const input = slot.querySelector('input[type="file"]');
            const hasFile = input.files.length > 0;

            slot.hidden = !hasFile && shownEmptySlot;
            if (!hasFile) {
                shownEmptySlot = true;
            }
        }
    }

    documentUploads.addEventListener('change', updateUploadSlots);
    updateUploadSlots();
}
