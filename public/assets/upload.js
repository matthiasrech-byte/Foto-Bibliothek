// Lädt Fotos einzeln hoch (zuverlässiger auf dem Handy und umgeht Server-Limits).
(function () {
  var form = document.getElementById('upload');
  if (!form || !window.fetch || !window.FormData) return;
  var input = form.querySelector('input[type=file]');
  var label = form.querySelector('.drop span');
  var button = form.querySelector('button');
  var bar = form.querySelector('progress');
  var status = document.getElementById('status');
  var errors = document.getElementById('errors');
  var maxBytes = parseInt(form.dataset.max, 10) * 1048576;
  var csrf = form.querySelector('[name=csrf]').value;

  input.addEventListener('change', function () {
    label.textContent = input.files.length ? input.files.length + ' Foto(s) ausgewählt' : 'Fotos auswählen';
  });

  function addError(msg) {
    var li = document.createElement('li');
    li.textContent = msg;
    errors.appendChild(li);
  }

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    var files = Array.prototype.slice.call(input.files);
    if (!files.length) return;
    button.disabled = true;
    input.disabled = true;
    document.getElementById('progress').hidden = false;
    errors.innerHTML = '';
    var ok = 0, dup = 0;

    for (var i = 0; i < files.length; i++) {
      var f = files[i];
      status.textContent = 'Foto ' + (i + 1) + ' von ' + files.length + ' …';
      bar.value = Math.round(i / files.length * 100);
      if (f.size > maxBytes) { addError(f.name + ': zu groß.'); continue; }
      var data = new FormData();
      data.append('csrf', csrf);
      data.append('photos[]', f, f.name);
      data.append('mtime[]', f.lastModified || '');
      var tries = 0, done = false;
      while (!done && tries < 3) {
        tries++;
        try {
          var res = await fetch('upload.php', { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
          if (!res.ok) throw new Error('HTTP ' + res.status);
          var r = (await res.json())[0];
          if (r.ok) { r.duplicate ? dup++ : ok++; } else { addError(r.error); }
          done = true;
        } catch (err) {
          if (tries >= 3) addError(f.name + ': Verbindung fehlgeschlagen.');
          else await new Promise(function (s) { setTimeout(s, 1500); });
        }
      }
    }

    bar.value = 100;
    status.innerHTML = '';
    status.textContent = ok + ' Foto(s) hochgeladen' + (dup ? ', ' + dup + ' waren schon da' : '') + '. ';
    var a = document.createElement('a');
    a.href = './'; a.textContent = 'Zu den Fotos';
    status.appendChild(a);
    button.disabled = false;
    input.disabled = false;
    input.value = '';
    label.textContent = 'Weitere Fotos auswählen';
  });
})();
