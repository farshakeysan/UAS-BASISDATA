/* Anime.js v4 progressive enhancement. The document stays visible if the CDN is unavailable. */
const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

if (!motionPreference.matches) {
  import('https://cdn.jsdelivr.net/npm/animejs@4.0.2/+esm')
    .then(({ animate, stagger }) => {
      const heroCopy = document.querySelector('.pc-hero-copy');
      const heroArt = document.querySelector('.pc-hero-art');
      if (heroCopy) {
        animate(heroCopy, { opacity: [0, 1], y: [18, 0], duration: 750, ease: 'outExpo' });
        const actions = heroCopy.querySelectorAll('.pc-hero-actions .pc-button, .pc-hero-actions .pc-text-link');
        if (actions.length) animate(actions, { opacity: [0, 1], y: [8, 0], delay: stagger(90, { start: 180 }), duration: 520, ease: 'outQuad' });
      }
      if (heroArt) animate(heroArt, { opacity: [0, 1], y: [24, 0], duration: 900, delay: 120, ease: 'outExpo' });

      const reveal = (section) => {
        const cards = section.querySelectorAll('.pc-feature-card, .pc-feature, .pc-book-card, .pc-recent-book, .pc-review-card, .pc-stat-card');
        const targets = cards.length ? cards : [section];
        animate(targets, { opacity: [0, 1], y: [20, 0], delay: stagger(100), duration: 650, ease: 'outQuad' });
      };
      const sections = document.querySelectorAll('[data-motion-section], [data-reveal]');
      if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            reveal(entry.target);
          });
        }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
        sections.forEach((section) => observer.observe(section));
      } else {
        sections.forEach(reveal);
      }

      document.querySelectorAll('.pc-dashboard .nav-link, .pc-button').forEach((control) => {
        control.addEventListener('pointerenter', () => {
          if (!motionPreference.matches) animate(control, { y: -1, duration: 160, ease: 'outQuad' });
        }, { passive: true });
        control.addEventListener('pointerleave', () => {
          if (!motionPreference.matches) animate(control, { y: 0, duration: 180, ease: 'outQuad' });
        }, { passive: true });
      });
    })
    .catch(() => { /* Keep the full page visible and functional without motion. */ });
}
