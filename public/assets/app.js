'use strict';
const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');
menuButton?.addEventListener('click', () => {
  const open = menuButton.getAttribute('aria-expanded') !== 'true';
  menuButton.setAttribute('aria-expanded', String(open));
  navigation.classList.toggle('open', open);
});
navigation?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
  navigation.classList.remove('open'); menuButton.setAttribute('aria-expanded', 'false');
}));
const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase();
const fruitFilter = document.querySelector('#fruit-filter');
const search = document.querySelector('#search');
const cards = [...document.querySelectorAll('.product-card')];
function filterProducts() {
  const query = normalize(search?.value.trim() || '');
  let visible = 0;
  cards.forEach(card => {
    const show = (!fruitFilter?.value || card.dataset.fruit === fruitFilter.value) && normalize(card.dataset.search).includes(query);
    card.hidden = !show; if (show) visible++;
  });
  const empty = document.querySelector('#empty-products'); if (empty) empty.hidden = visible !== 0;
  const count = document.querySelector('#catalog-count'); if (count) count.textContent = `${visible} kiểu sản phẩm`;
}
search?.addEventListener('input', filterProducts);
fruitFilter?.addEventListener('change', () => document.querySelector('#catalog-filter').requestSubmit());
document.querySelector('#variant-select')?.addEventListener('change', () => document.querySelector('#variant-picker').requestSubmit());
let toastTimer;
document.querySelectorAll('[data-unconfigured]').forEach(link => link.addEventListener('click', event => {
  event.preventDefault(); const toast = document.querySelector('#toast'); toast.hidden = false;
  clearTimeout(toastTimer); toastTimer = setTimeout(() => { toast.hidden = true; }, 6500); if (!location.pathname.endsWith('/contact.php')) location.href = 'contact.php?zalo=unconfigured';
}));

if (location.pathname.endsWith('/contact.php') && new URLSearchParams(location.search).get('zalo') === 'unconfigured') { const notice = document.querySelector('#toast'); if (notice) notice.hidden = false; }
