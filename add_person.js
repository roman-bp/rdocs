const form = document.getElementById('person-form');
const statusEl = document.getElementById('status');

function setStatus(text, ok = true) {
  statusEl.textContent = text;
  statusEl.style.color = ok ? 'green' : 'red';
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setStatus('Зберігаю...', true);

  const fd = new FormData(form);

  // 1) создаём человека
  const personPayload = new URLSearchParams();
  personPayload.set('name', fd.get('name'));
  personPayload.set('class', fd.get('class'));
  personPayload.set('age', fd.get('age') || '');
  personPayload.set('address', fd.get('address') || '');
  personPayload.set('phone', fd.get('phone') || '');
  personPayload.set('email', fd.get('email') || '');
  personPayload.set('notes', fd.get('notes') || '');

  let res = await fetch('/api/people_add.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
    body: personPayload.toString()
  });

  const text = await res.text();
let created;
try { created = JSON.parse(text); }
catch(e){ console.error("NOT JSON:", text); throw e; }


  const personId = created.id;

  // 2) фото (если выбрано)
  const photoFile = fd.get('photo');
  if (photoFile && photoFile.size > 0) {
    const up = new FormData();
    up.append('person_id', personId);
    up.append('type', 'photo');
    up.append('file', photoFile);

    const upRes = await fetch('/api/upload.php', { method: 'POST', body: up });
    const upJson = await upRes.json();
    if (!upRes.ok || !upJson.ok) {
      setStatus('Людину створено, але фото не завантажилось', false);
      return;
    }
  }

  // 3) документы (если выбраны)
  const docsInput = form.querySelector('input[name="docs"]');
  if (docsInput && docsInput.files && docsInput.files.length > 0) {
    for (const file of docsInput.files) {
      const up = new FormData();
      up.append('person_id', personId);
      up.append('type', 'doc');
      up.append('file', file);

      const upRes = await fetch('/api/upload.php', { method: 'POST', body: up });
      const upJson = await upRes.json();
      if (!upRes.ok || !upJson.ok) {
        setStatus('Людину створено, але частина документів не завантажилась', false);
        return;
      }
    }
  }

  setStatus('Готово! Онови сторінку — людина зʼявиться ✅', true);
  form.reset();
});
