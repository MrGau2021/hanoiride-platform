'use strict';
document.querySelectorAll('.table-wrap').forEach(wrap=>{wrap.tabIndex=0;wrap.setAttribute('role','region');wrap.setAttribute('aria-label','Bảng dữ liệu — cuộn ngang để xem đầy đủ');});
const csrfToken = document.querySelector('meta[name=csrf-token]')?.content || '';
const navDetails = document.querySelector('.console-navigation'); if (navDetails && innerWidth < 800) navDetails.open = false;
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => { if (!confirm(form.dataset.confirm)) event.preventDefault(); }));
function announce(text) { let status = document.querySelector('#action-status'); if (!status) { status = document.createElement('p'); status.id = 'action-status'; status.setAttribute('role', 'status'); status.className = 'notice'; document.querySelector('main')?.prepend(status); } status.textContent = text; }
async function mediaRequest(data) {
  const response = await fetch('/admin/media-api', { method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, body: data, credentials: 'same-origin' });
  let result; try { result = await response.json(); } catch { throw new Error('Phản hồi không hợp lệ. Kiểm phiên đăng nhập hoặc giới hạn upload hosting.'); }
  if (!response.ok) throw new Error(result.error || 'Không thể lưu.'); return result;
}
document.addEventListener('click', event => {
  const up = event.target.closest('[data-row-up]'); const down = event.target.closest('[data-row-down]'); const remove = event.target.closest('[data-row-remove]');
  const row = (up || down || remove)?.closest('.sortable-row,.section-editor');
  if (row && up && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
  if (row && down && row.nextElementSibling) row.parentNode.insertBefore(row.nextElementSibling, row);
  if (row && remove) row.remove();
  const add = event.target.closest('[data-add-section]'); if (add) { const container = add.parentElement.querySelector('[data-sections]'); const item = document.createElement('div'); item.className = 'section-editor'; item.innerHTML = '<label>Tiêu đề phần<input name="section_title[]" maxlength="255"></label><label>Nội dung phần<textarea name="section_body[]" rows="5"></textarea></label><div class="image-tools"><button type="button" data-row-up>↑ Lên</button><button type="button" data-row-down>↓ Xuống</button><button type="button" data-row-remove>Bỏ phần</button></div>'; container.append(item); item.querySelector('input').focus(); }
});
const picker = document.querySelector('#media-picker'); let imageTarget = null; let pickerTimer;
function makeMediaCard(item, click) {
  const card = document.createElement('button'); card.type = 'button'; card.className = 'media-card'; card.setAttribute('aria-label', 'Chọn ảnh ' + item.display_name);
  const img = document.createElement('img'); img.src = item.thumb; img.alt = item.alt_text || item.display_name; img.loading = 'lazy'; img.width = 240; img.height = 180;
  const name = document.createElement('span'); name.textContent = item.display_name; const detail = document.createElement('small'); detail.textContent = Math.round(item.file_size / 1024) + ' KB · ' + (item.width || 0) + '×' + (item.height || 0); name.append(detail); card.append(img, name); card.addEventListener('click', () => click(item)); return card;
}
async function loadPicker() {
  const status = document.querySelector('#picker-status'); const container = document.querySelector('#picker-results'); status.textContent = 'Đang tải ảnh…';
  try { const response = await fetch('/admin/media-api?q=' + encodeURIComponent(document.querySelector('#picker-search').value), { credentials: 'same-origin' }); const result = await response.json(); if (!response.ok) throw new Error(result.error); container.replaceChildren(); result.items.forEach(item => container.append(makeMediaCard(item, selected => { imageTarget.value = selected.public_url; const preview = document.querySelector('[data-image-preview="' + CSS.escape(imageTarget.name) + '"]'); if (preview) preview.src = selected.public_url; picker.close(); imageTarget.focus(); }))); status.textContent = result.total + ' ảnh phù hợp. Dùng tìm kiếm để chọn trong toàn bộ thư viện.'; } catch (error) { status.textContent = error.message || 'Chưa tải được thư viện.'; }
}
document.querySelectorAll('[data-pick-image]').forEach(button => button.addEventListener('click', () => { imageTarget = document.querySelector('[name="' + CSS.escape(button.dataset.pickImage) + '"]'); picker.showModal(); loadPicker(); }));
document.querySelectorAll('[data-clear-image]').forEach(button => button.addEventListener('click', () => { const name = button.dataset.clearImage; document.querySelector('[name="' + CSS.escape(name) + '"]').value = ''; document.querySelector('[data-image-preview="' + CSS.escape(name) + '"]').src = '/brand/logo-symbol.svg'; }));
document.querySelector('[data-close-picker]')?.addEventListener('click', () => picker.close());
document.querySelector('#picker-search')?.addEventListener('input', () => { clearTimeout(pickerTimer); pickerTimer = setTimeout(loadPicker, 200); });
let libraryPage = 1; const library = document.querySelector('#media-library');
async function loadLibrary(append = false) {
  if (!library) return; const status = document.querySelector('#media-library-status'); const filter = document.querySelector('#media-filters'); const params = new URLSearchParams(new FormData(filter)); params.set('page', String(libraryPage)); status.textContent = 'Đang tải thư viện…';
  try { const response = await fetch('/admin/media-api?' + params, { credentials: 'same-origin' }); const result = await response.json(); if (!response.ok) throw new Error(result.error); if (!append) library.replaceChildren(); result.items.forEach(item => library.append(makeMediaCard(item, selected => { location.href = '/admin?tab=media&edit=' + selected.id; }))); status.textContent = result.total + ' ảnh trong thư viện.'; document.querySelector('#media-more').hidden = libraryPage * 40 >= result.total; } catch (error) { status.textContent = error.message || 'Không tải được thư viện.'; }
}
document.querySelector('#media-filters')?.addEventListener('submit', event => { event.preventDefault(); libraryPage = 1; loadLibrary(); });
document.querySelector('#media-more')?.addEventListener('click', () => { libraryPage++; loadLibrary(true); }); if (library) loadLibrary();
document.querySelectorAll('[data-copy-url]').forEach(button => button.addEventListener('click', async () => { try { await navigator.clipboard.writeText(location.origin + button.dataset.copyUrl); announce('Đã sao chép URL ảnh.'); } catch { announce('Trình duyệt chưa cho phép sao chép. URL ảnh: ' + button.dataset.copyUrl); } }));
document.querySelectorAll('[data-media-metadata],[data-media-folder]').forEach(form => form.addEventListener('submit', async event => { event.preventDefault(); const status = form.querySelector('[data-media-status]'); try { await mediaRequest(new FormData(form)); if (status) status.textContent = 'Đã lưu.'; if (form.hasAttribute('data-media-folder')) location.reload(); } catch (error) { if (status) status.textContent = error.message; } }));
document.querySelectorAll('[data-media-delete]').forEach(button => button.addEventListener('click', async () => { if (!confirm('Xóa vĩnh viễn file ảnh chưa sử dụng?')) return; const data = new FormData(); data.set('op', 'delete'); data.set('id', button.dataset.mediaDelete); try { await mediaRequest(data); location.href = '/admin?tab=media'; } catch (error) { announce(error.message); } }));
function xhrUpload(file, form, onProgress) {
  return new Promise((resolve, reject) => { const xhr = new XMLHttpRequest(); const data = new FormData(); data.append('image', file); data.set('op', 'upload'); data.set('folder_id', form.querySelector('[name=folder_id]')?.value || ''); if (form.dataset.replaceId) data.set('replace_id', form.dataset.replaceId); xhr.open('POST', '/admin/media-api'); xhr.setRequestHeader('X-CSRF-Token', csrfToken); xhr.upload.addEventListener('progress', event => { if (event.lengthComputable) onProgress(Math.round(event.loaded / event.total * 100)); }); xhr.addEventListener('load', () => { try { const result = JSON.parse(xhr.responseText); if (xhr.status >= 200 && xhr.status < 300 && result.ok) resolve(result); else reject(new Error(result.error || 'Upload chưa thành công.')); } catch { reject(new Error('Hosting không nhận được file hoặc phiên đăng nhập hết hạn.')); } }); xhr.addEventListener('error', () => reject(new Error('Mất kết nối khi upload.'))); xhr.send(data); });
}
document.querySelectorAll('[data-upload-form]').forEach(form => {
  const input = form.querySelector('input[type=file]'); const zone = form.querySelector('[data-drop-zone]');
  function previewFiles() { const box = form.querySelector('[data-upload-preview]'); if (!box) return; box.querySelectorAll('img').forEach(img => URL.revokeObjectURL(img.src)); box.replaceChildren(); Array.from(input.files).slice(0,20).forEach(file => { if (!file.type.startsWith('image/')) return; const img = document.createElement('img'); img.src = URL.createObjectURL(file); img.alt = file.name; box.append(img); }); }
  input.addEventListener('change', previewFiles);
  zone?.addEventListener('dragover', event => { event.preventDefault(); zone.classList.add('dragging'); }); zone?.addEventListener('dragleave', () => zone.classList.remove('dragging')); zone?.addEventListener('drop', event => { event.preventDefault(); zone.classList.remove('dragging'); input.files = event.dataTransfer.files; previewFiles(); });
  form.addEventListener('submit', async event => {
    event.preventDefault(); const files = Array.from(input.files); const status = form.querySelector('[data-upload-progress]'); if (!files.length) return; if (files.length > 20 || (form.dataset.replaceId && files.length > 1)) { status.textContent = 'Tối đa 20 ảnh/lượt, hoặc một ảnh khi thay thế.'; return; }
    const submit = form.querySelector('button[type=submit],button:not([type])'); if (submit) submit.disabled = true; status.replaceChildren();
    for (const file of files) { const row = document.createElement('div'); row.className = 'upload-row'; const name = document.createElement('span'); name.textContent = file.name; const progress = document.createElement('progress'); progress.max = 100; progress.value = 0; progress.setAttribute('aria-label', 'Tiến trình ' + file.name); const result = document.createElement('span'); result.textContent = 'Đang gửi'; row.append(name, progress, result); status.append(row);
      try { if (file.size > 5 * 1024 * 1024) throw new Error('Ảnh vượt 5 MB.'); await xhrUpload(file, form, value => { progress.value = value; }); progress.value = 100; result.textContent = 'Đã lưu'; } catch (error) { result.textContent = error.message; }
    }
    if (submit) submit.disabled = false; if (library) { libraryPage = 1; loadLibrary(); } if (form.dataset.replaceId) { const img = document.querySelector('.media-detail-image'); if (img) img.src = '/media/' + form.dataset.replaceId + '/original?v=' + Date.now(); }
  });
});
