'use strict';
const delivery = document.querySelector('#delivery');
delivery?.addEventListener('change', () => document.querySelector('#checkout-form').requestSubmit(document.querySelector('#recalculate')));
document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => { if (!confirm(form.dataset.confirm)) event.preventDefault(); }));

document.querySelectorAll('[data-password-toggle]').forEach(button => {
  const input = document.getElementById(button.dataset.passwordToggle);
  if (!input) return;
  const setVisible = visible => {
    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    button.setAttribute('aria-pressed', String(visible));
    button.querySelector('.eye-open').hidden = visible;
    button.querySelector('.eye-closed').hidden = !visible;
  };
  button.hidden = false;
  button.addEventListener('click', () => setVisible(input.type === 'password'));
  input.form?.addEventListener('submit', () => setVisible(false));
  window.addEventListener('pagehide', () => setVisible(false));
});

// Poll only while an authenticated admin page is visible; never overlap requests.
const notificationNav = document.querySelector('[data-admin-notifications]');
if (notificationNav) {
  let timer;
  let stopped = false;
  let busy = false;
  const pollNotifications = async () => {
    clearTimeout(timer);
    if (stopped || document.hidden || busy) return;
    busy = true;
    try {
      const response = await fetch(notificationNav.dataset.adminNotifications, {cache: 'no-store', credentials: 'same-origin'});
      if (response.status === 401) { stopped = true; return; }
      if (!response.ok) throw new Error('Notifications unavailable');
      const counts = await response.json();
      let hasNew = false;
      notificationNav.querySelectorAll('[data-notification-badge]').forEach(badge => {
        const kind = badge.dataset.notificationBadge;
        const count = counts[kind];
        if (!Number.isSafeInteger(count) || count < 0) return;
        if (count > Number(badge.dataset.count)) hasNew = true;
        badge.dataset.count = String(count);
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.hidden = count === 0;
        badge.setAttribute('aria-label', `${count} thông báo chưa đọc`);
      });
      const toast = document.querySelector('.admin-notification-toast');
      if (hasNew || !toast.hidden) {
        const messages = [];
        if (counts.leads > 0) messages.push(`${counts.leads} yêu cầu tư vấn chưa đọc`);
        if (counts.orders > 0) messages.push(`${counts.orders} đơn hàng chưa đọc`);
        toast.querySelector('[data-notification-message]').textContent = `Bạn có ${messages.join(' và ')}.`;
        toast.querySelectorAll('[data-notification-link]').forEach(link => {
          link.hidden = !(counts[link.dataset.notificationLink] > 0);
        });
        toast.hidden = messages.length === 0;
      }
    } catch (_) {
      // Keep the last known badges during a temporary connection failure.
    } finally {
      busy = false;
      if (!stopped && !document.hidden) timer = setTimeout(pollNotifications, 15000);
    }
  };
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) clearTimeout(timer);
    else pollNotifications();
  });
  window.addEventListener('pagehide', () => { stopped = true; clearTimeout(timer); });
  window.addEventListener('pageshow', () => { stopped = false; pollNotifications(); });
}
