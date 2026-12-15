const form = document.querySelector('[data-work-upload]');
if (form) {
    const { media_kind: kind, media_url: url, image, reel, thumbnail } = form.elements;
    function refresh() {
        const video = kind.value === 'video';
        const still = kind.value === 'image';
        for (const [field, enabled] of [[url, !video], [image, still], [reel, video], [thumbnail, !still]]) {
            field.disabled = !enabled;
            field.closest('label').hidden = !enabled;
        }
        url.required = !video && !(still && image.files.length);
        reel.required = thumbnail.required = video;
        for (const [field, mb] of [[image, 8], [reel, 30], [thumbnail, 8]]) {
            field.setCustomValidity(field.files[0]?.size > mb * 1024 * 1024 ? 'Maximum file size is ' + mb + ' MB.' : '');
        }
    }
    form.addEventListener('change', refresh);
    window.addEventListener('pageshow', refresh);
    refresh();
}
