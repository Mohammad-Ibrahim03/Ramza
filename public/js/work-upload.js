const form = document.querySelector('[data-work-upload]');
if (form) {
    const { media_kind: kind, media_url: url, image, reel, thumbnail } = form.elements;
    const preview = form.querySelector('.work-sample img');
    const placeholder = form.querySelector('[data-placeholder]');
    const service = form.elements.service_id;
    let cover;
    function caption() {
        form.querySelector('[data-title]').textContent = form.elements.title.value.trim() || 'Untitled work';
        form.querySelector('[data-service]').textContent = service.selectedOptions[0]?.text || 'Other';
    }
    function showCover(file) {
        if (cover === file) return;
        cover = file;
        if (preview.src) URL.revokeObjectURL(preview.src);
        preview.removeAttribute('src');
        preview.hidden = true;
        placeholder.hidden = false;
        if (!file || file.size > 8 * 1024 * 1024 || !['image/jpeg','image/png','image/webp'].includes(file.type)) return;
        preview.src = URL.createObjectURL(file);
    }
    preview.onload = () => {
        preview.hidden = false;
        placeholder.hidden = true;
    };
    form.elements.title.addEventListener('input', caption);
    function refresh() {
        const video = kind.value === 'video';
        const still = kind.value === 'image';
        for (const [field, enabled] of [[url, !video], [image, still], [reel, video], [thumbnail, !still]]) {
            field.disabled = !enabled;
            field.closest('label').hidden = !enabled;
        }
        form.querySelector('[data-or]').hidden = !still;
        caption();
        showCover((still ? image : thumbnail).files[0]);
        url.required = !video && !(still && image.files.length);
        reel.required = thumbnail.required = video;
        for (const [field, mb] of [[image, 8], [reel, 30], [thumbnail, 8]]) {
            field.closest('label').querySelector('[data-filename]').textContent = field.files[0]?.name || 'No file chosen';
            field.setCustomValidity(field.files[0]?.size > mb * 1024 * 1024 ? 'Maximum file size is ' + mb + ' MB.' : '');
        }
    }
    form.addEventListener('change', refresh);
    window.addEventListener('pageshow', refresh);
    refresh();
}

