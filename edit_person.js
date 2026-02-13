const params = new URLSearchParams(location.search);
const id = params.get('id');

const statusEl = document.getElementById('status');

function setStatus(t) {
  statusEl.textContent = t || '';
}

async function loadPerson() {
  if (!id) {
    setStatus('Немає id');
    return;
  }
  const r = await fetch(`/api/people_one.php?id=${encodeURIComponent(id)}`);
  const j = await r.json().catch(() => null);

  if (!j || !j.ok) {
    setStatus('Не можу загрузити людину');
    return;
  }

  const p = j.person;

  document.getElementById('person_id').value = p.id || '';
  document.getElementById('name').value = p.name || '';
  document.getElementById('class').value = p.class || '';
  document.getElementById('birth_date').value = p.birth_date || '';
  document.getElementById('address').value = p.address || '';
  document.getElementById('phone').value = p.phone || '';
  document.getElementById('email').value = p.email || '';
  document.getElementById('notes').value = p.notes || '';
}

document.getElementById('backBtn').onclick = () => history.back();

document.getElementById('editForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  setStatus('Зберігаю...');

  const form = e.target;
  const fd = new FormData(form);

  const r = await fetch('/api/people_update.php', {
    method: 'POST',
    body: fd
  });

  const j = await r.json().catch(() => null);

  if (!j || !j.ok) {
    setStatus('Помилка збереження');
    return;
  }

  setStatus('Збережено ✅');
  setTimeout(() => history.back(), 350);
});

loadPerson();
