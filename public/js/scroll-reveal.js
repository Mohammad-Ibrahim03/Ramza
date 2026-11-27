(() => {
    if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.dataset.scrollReveal = 'entered';
            observer.unobserve(entry.target);
        }
    });

    const viewportBottom = window.innerHeight;
    for (const section of document.querySelectorAll('[data-scroll-reveal]')) {
        if (section.getBoundingClientRect().top < viewportBottom) continue;
        section.dataset.scrollReveal = 'pending';
        observer.observe(section);
    }
})();
