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
let category = 'all';
const search = document.querySelector('#search');
const cards = [...document.querySelectorAll('.product-card')];
function filterProducts() {
  const query = normalize(search?.value.trim() || '');
  let visible = 0;
  cards.forEach(card => {
    const show = (category === 'all' || card.dataset.category === category) && normalize(card.dataset.search).includes(query);
    card.hidden = !show; if (show) visible++;
  });
  document.querySelector('#empty-products').hidden = visible !== 0;
}
document.querySelectorAll('.filter').forEach(button => button.addEventListener('click', () => {
  category = button.dataset.filter;
  document.querySelectorAll('.filter').forEach(item => {
    item.classList.toggle('active', item === button); item.setAttribute('aria-pressed', String(item === button));
  }); filterProducts();
}));
search?.addEventListener('input', filterProducts);
const dialog = document.querySelector('#product-dialog');
let chosenProduct = '';
document.querySelectorAll('.product-detail').forEach(button => button.addEventListener('click', () => {
  chosenProduct = button.dataset.product;
  document.querySelector('#dialog-title').textContent = button.closest('article').querySelector('h3').textContent;
  document.querySelector('#dialog-content').replaceChildren(document.querySelector(`#detail-${chosenProduct}`).content.cloneNode(true));
  dialog.showModal();
}));
document.querySelector('.close-dialog')?.addEventListener('click', () => dialog.close());
dialog?.addEventListener('click', event => { if (event.target === dialog) { const rect = dialog.getBoundingClientRect(); if(event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close(); } });
document.querySelector('#choose-product')?.addEventListener('click', () => {
  document.querySelector('#product-select').value = chosenProduct;
  dialog.close(); location.hash = 'tu-van'; document.querySelector('[name=name]').focus({preventScroll:true});
});
let toastTimer;
document.querySelectorAll('[data-unconfigured]').forEach(link => link.addEventListener('click', event => {
  event.preventDefault(); const toast = document.querySelector('#toast'); toast.hidden = false;
  clearTimeout(toastTimer); toastTimer = setTimeout(() => { toast.hidden = true; }, 6500); location.hash = 'tu-van';
}));
