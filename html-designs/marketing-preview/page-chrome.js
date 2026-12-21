const siteHeader = document.querySelector('.site-header');
const menuToggle = document.querySelector('.header-menu-toggle');
const whyMenu = document.querySelector('.header-why');
const compactNavigation = window.matchMedia('(max-width: 1200px)');

function closeWhyMenu() {
  if (whyMenu) whyMenu.open = false;
}

whyMenu?.addEventListener('pointerenter', event => {
  if (event.pointerType === 'mouse' && !compactNavigation.matches) whyMenu.open = true;
});
whyMenu?.addEventListener('pointerleave', event => {
  if (event.pointerType === 'mouse' && !compactNavigation.matches && !whyMenu.querySelector('a:focus')) {
    closeWhyMenu();
  }
});
whyMenu?.addEventListener('focusout', event => {
  if (!whyMenu.contains(event.relatedTarget)) closeWhyMenu();
});
whyMenu?.querySelectorAll('a').forEach(link => {
  if (link.pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '') && !link.hash) {
    link.classList.add('active');
    link.setAttribute('aria-current', 'page');
  }
});

function closeHeaderMenu() {
  closeWhyMenu();
  siteHeader.dataset.menuOpen = 'false';
  menuToggle.setAttribute('aria-expanded', 'false');
  menuToggle.setAttribute('aria-label', 'Open navigation menu');
}

menuToggle.addEventListener('click', () => {
  closeWhyMenu();
  const open = menuToggle.getAttribute('aria-expanded') !== 'true';
  siteHeader.dataset.menuOpen = String(open);
  menuToggle.setAttribute('aria-expanded', String(open));
  menuToggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
});
siteHeader.addEventListener('click', event => {
  if (event.target.closest('a')) closeHeaderMenu();
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && whyMenu?.open) {
    closeWhyMenu();
    whyMenu.querySelector('summary').focus();
    return;
  }
  if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
    closeHeaderMenu();
    menuToggle.focus();
  }
});
document.addEventListener('pointerdown', event => {
  if (!siteHeader.contains(event.target)) closeHeaderMenu();
  else if (!whyMenu?.contains(event.target)) closeWhyMenu();
});
compactNavigation.addEventListener('change', closeHeaderMenu);


document.querySelector('.footer-top').addEventListener('click', () => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  window.scrollTo({ top: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
});

const currentPageLinks = { 'marketing-pricing': '.header-pricing', 'marketing-register': '.header-trial', 'marketing-login': '.header-login', 'marketing-privacy': '.footer-privacy' };
for (const [pageClass, selector] of Object.entries(currentPageLinks)) {
  if (document.body.classList.contains(pageClass)) {
    document.querySelectorAll(selector).forEach(link => {
      link.classList.add('active');
      link.setAttribute('aria-current', 'page');
    });
  }
}
