'use strict';
let trackingEnabled = false;
let trackingIds = {};
function trackEvent(event, details = {}) {
  if (!trackingEnabled) return;
  const safe = {};
  if (details.booking_id && /^24H-[A-F0-9]+$/.test(details.booking_id)) safe.booking_id = details.booking_id;
  window.dataLayer = window.dataLayer || []; window.dataLayer.push({ event, ...safe });
  if (!trackingIds.gtm) window.gtag?.('event', event, safe);
  if (event === 'booking_success' && safe.booking_id) {
    if (!trackingIds.gtm && trackingIds.ads && trackingIds.ads_label) window.gtag?.('event', 'conversion', { send_to: trackingIds.ads + '/' + trackingIds.ads_label, transaction_id: safe.booking_id });
    window.fbq?.('track', 'Lead', {}, { eventID: safe.booking_id });
  }
}
const analyticsConfig = document.querySelector('#analytics-config');
if (analyticsConfig) {
  trackingIds = JSON.parse(analyticsConfig.dataset.values);
  const banner = document.querySelector('#tracking-consent'); const settings = document.querySelector('#tracking-settings');
  const preference = localStorage.getItem('transfer24h-tracking-consent');
  function loadTracking() {
    if (trackingEnabled) return; trackingEnabled = true;
    const load = src => { const script = document.createElement('script'); script.src = src; script.async = true; document.head.append(script); };
    window.dataLayer = window.dataLayer || [];
    if (trackingIds.gtm) { window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' }); load('https://www.googletagmanager.com/gtm.js?id=' + trackingIds.gtm); }
    else if (trackingIds.ga4 || trackingIds.ads) {
      window.gtag = function () { window.dataLayer.push(arguments); }; window.gtag('js', new Date());
      load('https://www.googletagmanager.com/gtag/js?id=' + (trackingIds.ga4 || trackingIds.ads));
      if (trackingIds.ga4) window.gtag('config', trackingIds.ga4, { send_page_view: false, page_location: location.origin + location.pathname });
      if (trackingIds.ads) window.gtag('config', trackingIds.ads, { page_location: location.origin + location.pathname });
      window.gtag('event', 'page_view', { page_location: location.origin + location.pathname });
    }
    if (trackingIds.meta) {
      const fbq = function () { if (fbq.callMethod) fbq.callMethod.apply(fbq, arguments); else fbq.queue.push(arguments); }; fbq.queue = []; fbq.loaded = true; fbq.version = '2.0'; window.fbq = fbq; window._fbq = fbq;
      load('https://connect.facebook.net/en_US/fbevents.js'); fbq('init', trackingIds.meta); fbq('track', 'PageView');
    }
    if (location.pathname.startsWith('/tuyen-xe/')) trackEvent('view_route'); if (location.pathname === '/bang-gia') trackEvent('view_pricing');
  }
  banner.hidden = preference !== null; settings.hidden = preference === null;
  if (preference === 'yes') loadTracking();
  document.querySelectorAll('[data-consent]').forEach(button => button.addEventListener('click', () => { const value = button.dataset.consent; localStorage.setItem('transfer24h-tracking-consent', value); banner.hidden = true; settings.hidden = false; if (value === 'yes') loadTracking(); }));
  settings.addEventListener('click', () => { localStorage.removeItem('transfer24h-tracking-consent'); location.reload(); });
  document.addEventListener('click', event => { const a = event.target.closest('a'); if (a?.href.startsWith('tel:')) trackEvent('click_call'); if (a?.href.startsWith('https://zalo.me/')) trackEvent('click_zalo'); });
}
const toggle = document.querySelector('.menu-toggle');
const nav = document.querySelector('#main-navigation');
function closeMenu() { if (!toggle || !nav) return; toggle.setAttribute('aria-expanded', 'false'); nav.classList.remove('open'); }
toggle?.addEventListener('click', () => { const open = toggle.getAttribute('aria-expanded') !== 'true'; toggle.setAttribute('aria-expanded', String(open)); toggle.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu'); nav.classList.toggle('open', open); if (open) nav.querySelector('a')?.focus(); });
document.addEventListener('keydown', event => { if (event.key === 'Escape' && toggle?.getAttribute('aria-expanded') === 'true') { closeMenu(); toggle.focus(); } });
document.addEventListener('click', event => { if (!event.target.closest('.header')) closeMenu(); });
document.querySelectorAll('[data-route-filter]').forEach(button => button.addEventListener('click', () => {
  document.querySelectorAll('[data-route-filter]').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
  document.querySelectorAll('[data-airport]').forEach(row => { row.hidden = button.dataset.routeFilter === 'airport' ? row.dataset.airport !== '1' : button.dataset.routeFilter === 'hanoi' ? row.dataset.airport === '1' : false; });
}));
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => { if (!confirm(form.dataset.confirm)) event.preventDefault(); }));
const form = document.querySelector('#booking-form');
const contactForm = document.querySelector('#contact-form');
contactForm?.addEventListener('submit', async event => {
  event.preventDefault(); const button = contactForm.querySelector('button'); const status = contactForm.querySelector('[data-contact-status]'); button.disabled = true; status.textContent = 'Đang lưu tin nhắn…';
  try { const values = Object.fromEntries(new FormData(contactForm)); const response = await fetch('/api/contact', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': values.csrf }, body: JSON.stringify(values), credentials: 'same-origin' }); const result = await response.json(); if (!response.ok || !result.ok) throw new Error(result.error || 'Không thể lưu tin nhắn.'); status.textContent = result.message; contactForm.querySelectorAll('input:not([type=hidden]),textarea').forEach(input => { if (input.type === 'checkbox') input.checked = false; else input.value = ''; }); } catch (error) { status.textContent = error.message || 'Mất kết nối. Vui lòng gọi hoặc nhắn Zalo.'; } finally { button.disabled = false; }
});
if (form) {
  const message = document.querySelector('#booking-message');
  const trip = document.querySelector('#trip-step');
  const contact = document.querySelector('#contact-step');
  const vehicle = document.querySelector('#vehicle-field');
  let savedText = '';
  let busy = false;
  const formatPrice = p => p ? new Intl.NumberFormat('vi-VN').format(p.min) + 'đ' + (p.min === p.max ? '' : ' – ' + new Intl.NumberFormat('vi-VN').format(p.max) + 'đ') : 'Liên hệ báo giá';
  const showError = text => { message.textContent = text; message.className = 'form-message error'; message.setAttribute('role', 'alert'); message.scrollIntoView({ block: 'center', behavior: 'smooth' }); };
  const data = () => Object.fromEntries(new FormData(form));
  async function send(url, payload) {
    const response = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': form.elements.csrf.value }, body: JSON.stringify(payload) });
    let result; try { result = await response.json(); } catch { throw new Error('Kết nối gián đoạn. Vui lòng thử lại hoặc gọi hotline.'); }
    if (!response.ok) throw new Error(result.error || 'Không thể xử lý yêu cầu.');
    return result;
  }
  function changeService() { const shared = form.elements.service.value === 'shared'; vehicle.hidden = shared; if (shared) form.elements.vehicle.value = '5'; }
  for(const point of ['pickup','dropoff']){const address=form.elements.namedItem(point),map=form.elements.namedItem(point+'_map');if(!address||!map)continue;const update=()=>{address.required=!map.value.trim();};map.addEventListener('input',update);map.addEventListener('change',update);update();}
  changeService(); form.elements.service.addEventListener('change', changeService);
  form.addEventListener('input', () => trackEvent('booking_start'), { once: true });
  document.querySelector('#check-price').addEventListener('click', async event => {
    if (busy) return;
    for (const input of trip.querySelectorAll('input,select')) if (!input.reportValidity()) return;
    busy = true; event.target.disabled = true;
    try {
      const result = await send('/api/price', data());
      trackEvent('price_check');
      const values = data();
      const route = form.elements.route.selectedOptions[0].textContent;
      document.querySelector('#trip-summary').textContent = route + (values.reverse ? ' (chiều về)' : '') + ' · ' + values.departure.replace('T', ' ') + ' · ' + values.passengers + ' khách. Đón: ' + (result.pickup||values.pickup) + (values.pickup_map?' · Maps: '+values.pickup_map:'') + '. Trả: ' + (result.dropoff||values.dropoff) + (values.dropoff_map?' · Maps: '+values.dropoff_map:'') + '. Giá tổng nhóm: ' + formatPrice(result.price) + (values.roundTrip ? ' · Khứ hồi tư vấn riêng.' : '.');
      message.textContent = ''; message.className = ''; trip.hidden = true; contact.hidden = false;
      contact.querySelectorAll('input,textarea').forEach(input => { input.disabled = false; });
      contact.querySelector('h2').focus();
    } catch (error) { showError(error.message); } finally { busy = false; event.target.disabled = false; }
  });
  document.querySelector('#edit-trip').addEventListener('click', () => { trip.hidden = false; contact.hidden = true; contact.querySelectorAll('input,textarea').forEach(input => { input.disabled = true; }); trip.querySelector('h2').focus(); });
  form.addEventListener('submit', async event => {
    event.preventDefault(); if (busy || contact.hidden) return;
    busy = true; const submit = contact.querySelector('[type=submit]'); submit.disabled = true;
    try {
      const values = data(); trackEvent('booking_submit'); const result = await send('/api/bookings', values);
      if (!result.code || result.status !== 'pending') throw new Error('Chưa nhận được mã yêu cầu hợp lệ. Liên hệ nhà xe trước khi gửi lại.');
      const conversionKey = 'transfer24h-conversion-' + result.code;
      if (!sessionStorage.getItem(conversionKey)) { trackEvent('booking_success', { booking_id: result.code }); sessionStorage.setItem(conversionKey, '1'); }
      form.hidden = true; const success = document.querySelector('#booking-success'); success.hidden = false;
      document.querySelector('#booking-code').textContent = result.code;
      document.querySelector('#booking-result-price').textContent = 'Giá tổng nhóm: ' + formatPrice(result.price);
      savedText = 'XE GHÉP 24H — Yêu cầu ' + result.code + '. ' + document.querySelector('#trip-summary').textContent + ' Liên hệ: ' + values.name + ', ' + values.phone + '. Chờ nhà xe xác nhận.';
      success.querySelector('h2').focus();
    } catch (error) { showError(error.message); } finally { busy = false; submit.disabled = false; }
  });
  document.querySelector('#copy-trip').addEventListener('click', async () => { try { await navigator.clipboard.writeText(savedText); document.querySelector('#copy-status').textContent = 'Đã sao chép thông tin chuyến đi.'; } catch { document.querySelector('#copy-status').textContent = 'Trình duyệt chưa cho phép sao chép. Vui lòng ghi lại mã yêu cầu.'; } });
}
