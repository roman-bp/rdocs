function goBack() {
  window.location.href = 'index.html';
}

const urlParams = new URLSearchParams(window.location.search);
const className = urlParams.get('class') || '';
document.getElementById('class-title').textContent = className;

function calcAge(dateString) {
  if (!dateString) return '';
  const birth = new Date(dateString);
  if (isNaN(birth)) return '';
  const today = new Date();
  let age = today.getFullYear() - birth.getFullYear();
  const m = today.getMonth() - birth.getMonth();
  if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
  return age;
}

function createStudentCard(p) {
  const card = document.createElement('div');
  card.className = 'student-card';

  const img = document.createElement('img');
  img.src = p.photo ? p.photo : 'images/no-photo.png';
  img.alt = p.name || 'Без імені';
  card.appendChild(img);

  const name = document.createElement('h2');
  name.textContent = p.name || 'Без імені';
  card.appendChild(name);

  card.onclick = () => showModal(p);
  return card;
}

fetch('/api/people_get.php')
  .then(r => r.json())
  .then(data => {
    const list = (Array.isArray(data) ? data : []).filter(p => (p.class || '') === className);
    const c = document.getElementById('students-container');
    c.innerHTML = '';
    list.forEach(p => c.appendChild(createStudentCard(p)));
  })
  .catch(err => console.error('people_get error', err));

function showModal(p) {
  const modal = document.getElementById('modal');
  const body = document.getElementById('modal-body');

  const age = calcAge(p.birth_date);
  const docs = Array.isArray(p.documents) ? p.documents : [];

  body.innerHTML = `
    <h2>${p.name || ''}</h2>

    <p>Дата народження: ${p.birth_date || ''} ${age !== '' ? `(${age} років)` : ''}</p>
    <p>Розділ: ${p.class || ''}</p>
    <p>Адреса: ${p.address || ''}</p>
    <p>Телефон: ${p.phone ? `<a href="tel:${p.phone}">${p.phone}</a>` : ''}</p>
    <p>Email: ${p.email || ''}</p>
    <p>Примітки: ${p.notes || ''}</p>

    <hr>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <button id="edit-person" style="background:#6a1b9a;">✏️ Редагувати</button>
      <button id="add-doc">+ Додати документ</button>
      <input type="file" id="doc-input" hidden>
      <button id="delete-person" style="background:#c62828;">Видалити людину</button>
    </div>

    <h3 style="margin-top:14px;">Документи</h3>
    <ul style="padding-left:18px;">
      ${
        docs.map(d => `
          <li style="display:flex; gap:8px; align-items:center; margin:8px 0;">
            <a href="${d.path}" target="_blank">${(d.path || '').split('/').pop()}</a>
            <button class="ren-doc" data-id="${d.id}" style="background:#6a1b9a;">✏️</button>
            <button class="del-doc" data-id="${d.id}" style="background:#c62828;">✕</button>
          </li>
        `).join('')
      }
    </ul>
  `;

  modal.style.display = 'block';

  const closeBtn = document.querySelector('.close');
  if (closeBtn) closeBtn.onclick = () => (modal.style.display = 'none');
  window.onclick = e => { if (e.target === modal) modal.style.display = 'none'; };

  // ✅ РЕДАГУВАТИ ЛЮДИНУ (ТУТ правильне місце)
  const editBtn = document.getElementById('edit-person');
  if (editBtn) {
    editBtn.onclick = () => {
      window.location.href = `edit_person.html?id=${encodeURIComponent(p.id)}`;
    };
  }

  // + Додати документ
  const addBtn = document.getElementById('add-doc');
  const input = document.getElementById('doc-input');

  addBtn.onclick = () => input.click();

  input.onchange = async () => {
    const f = input.files[0];
    if (!f) return;

    const fd = new FormData();
    fd.append('person_id', p.id);
    fd.append('type', 'doc');
    fd.append('file', f);

    const r = await fetch('/api/upload.php', { method: 'POST', body: fd });
    const j = await r.json().catch(() => null);
    if (!j || !j.ok) return alert('Помилка завантаження');

    location.reload();
  };

  // Видалити людину
  document.getElementById('delete-person').onclick = async () => {
    if (!confirm('Видалити людину і всі документи?')) return;

    const fd = new URLSearchParams();
    fd.set('id', p.id);

    const r = await fetch('/api/people_delete.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: fd.toString()
    });

    const j = await r.json().catch(() => null);
    if (!j || !j.ok) return alert('Не видалилось');

    window.location.href = 'index.html';
  };

  // Видалити документ
  document.querySelectorAll('.del-doc').forEach(btn => {
    btn.onclick = async () => {
      if (!confirm('Видалити документ?')) return;

      const fd = new URLSearchParams();
      fd.set('doc_id', btn.dataset.id);

      const r = await fetch('/api/document_delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: fd.toString()
      });

      const j = await r.json().catch(() => null);
      if (!j || !j.ok) return alert('Не видалилось');

      location.reload();
    };
  });

  // ✏️ Перейменувати документ
  document.querySelectorAll('.ren-doc').forEach(btn => {
    btn.onclick = async () => {
      const docId = btn.dataset.id;
      const newName = prompt("Нова назва (без .pdf/.jpg):");
      if (!newName) return;

      const fd = new URLSearchParams();
      fd.set('doc_id', docId);
      fd.set('new_name', newName);

      const r = await fetch('/api/document_rename.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: fd.toString()
      });

      const j = await r.json().catch(() => null);
      if (!j || !j.ok) {
        alert('Не перейменувалось');
        return;
      }

      location.reload();
    };
  });
}
