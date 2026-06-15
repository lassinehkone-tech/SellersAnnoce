/* ================================================================
   main.js — AnnoncePro v2  |  Chat + UI interactions
   ================================================================ */
document.addEventListener('DOMContentLoaded', () => {

  /* ── Dropdown navigation ─────────────────────────────────── */
  const navAvWrap = document.getElementById('navAvWrap');
  const navDrop   = document.getElementById('navDrop');
  if (navAvWrap && navDrop) {
    navAvWrap.addEventListener('click', e => { e.stopPropagation(); navDrop.classList.toggle('open'); });
    document.addEventListener('click', () => navDrop.classList.remove('open'));
  }

  /* ── Toggle mot de passe ─────────────────────────────────── */
  document.querySelectorAll('.eye-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = btn.closest('.eye-wrap').querySelector('input');
      inp.type  = inp.type === 'password' ? 'text' : 'password';
      btn.textContent = inp.type === 'password' ? '👁️' : '🙈';
    });
  });

  /* ── Jauge mot de passe ──────────────────────────────────── */
  const pwdInp = document.getElementById('mot_de_passe');
  const bars   = document.querySelectorAll('.pwd-bar');
  const hint   = document.querySelector('.pwd-hint');
  if (pwdInp) {
    pwdInp.addEventListener('input', () => {
      const r = evalPwd(pwdInp.value);
      bars.forEach((b, i) => { b.className = 'pwd-bar'; if (i < r.lvl) b.classList.add(r.cls); });
      if (hint) hint.textContent = r.msg;
    });
  }
  function evalPwd(p) {
    if (!p) return { lvl: 0, cls: '', msg: '' };
    let s = 0;
    if (p.length >= 8)  s++; if (p.length >= 12) s++;
    if (/[A-Z]/.test(p)) s++; if (/[0-9]/.test(p)) s++; if (/[^A-Za-z0-9]/.test(p)) s++;
    if (s <= 2) return { lvl: 1, cls: 'w', msg: '🔴 Faible' };
    if (s <= 3) return { lvl: 2, cls: 'm', msg: '🟡 Moyen' };
    return { lvl: 4, cls: 's', msg: '🟢 Fort' };
  }

  /* ── Validation inscription ──────────────────────────────── */
  const fInsc = document.getElementById('form-insc');
  if (fInsc) {
    fInsc.addEventListener('submit', e => {
      const pwd = fInsc.querySelector('#mot_de_passe')?.value ?? '';
      const cpw = fInsc.querySelector('#confirmer_mdp')?.value ?? '';
      const em  = fInsc.querySelector('#email')?.value ?? '';
      const an  = parseInt(fInsc.querySelector('#annee_naissance')?.value ?? 0);
      const yr  = new Date().getFullYear();
      const err = [];
      if (pwd !== cpw)              err.push('Les mots de passe ne correspondent pas.');
      if (pwd.length < 8)           err.push('Mot de passe trop court (min 8 caractères).');
      if (!/\S+@\S+\.\S+/.test(em)) err.push('Email invalide.');
      if (an < 1900 || an > yr - 13) err.push('Année de naissance invalide.');
      if (err.length) { e.preventDefault(); showErr(fInsc, err); }
    });
  }
  function showErr(form, msgs) {
    let box = form.querySelector('.js-err');
    if (!box) { box = document.createElement('div'); box.className = 'alert alert-err js-err'; form.prepend(box); }
    box.innerHTML = '⚠️ ' + msgs.join('<br>');
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  /* ── Aperçu images ───────────────────────────────────────── */
  document.querySelectorAll('.dz-input').forEach(inp => {
    inp.addEventListener('change', () => {
      const avPrev = document.querySelector('.av-preview');
      if (avPrev && inp.dataset.type === 'avatar') {
        const r = new FileReader();
        r.onload = e => { avPrev.innerHTML = `<img src="${e.target.result}" alt="">`; };
        r.readAsDataURL(inp.files[0]);
        return;
      }
      const cont = document.querySelector('.img-previews');
      if (cont) {
        cont.innerHTML = '';
        Array.from(inp.files).slice(0, 5).forEach(f => {
          const r = new FileReader();
          r.onload = e => {
            const img = document.createElement('img');
            img.src = e.target.result; img.className = 'img-prev';
            cont.appendChild(img);
          };
          r.readAsDataURL(f);
        });
      }
    });
  });

  /* ── Drag & drop dropzone ────────────────────────────────── */
  document.querySelectorAll('.dropzone').forEach(dz => {
    dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('drag'); });
    dz.addEventListener('dragleave', () => dz.classList.remove('drag'));
    dz.addEventListener('drop', e => {
      e.preventDefault(); dz.classList.remove('drag');
      const inp = dz.querySelector('input[type=file]');
      if (inp) { inp.files = e.dataTransfer.files; inp.dispatchEvent(new Event('change')); }
    });
  });

  /* ── Favori AJAX ─────────────────────────────────────────── */
  const csrf = document.querySelector('meta[name=csrf]')?.content ?? '';
  document.querySelectorAll('.fav-btn').forEach(btn => {
    btn.addEventListener('click', async e => {
      e.preventDefault(); e.stopPropagation();
      try {
        const root = btn.dataset.root ?? '';
        const res  = await fetch(root + 'annonces/toggle-fav.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `annonce_id=${btn.dataset.id}&csrf_token=${csrf}`
        });
        const d = await res.json();
        if (d.ok) { btn.classList.toggle('on', d.fav); btn.textContent = d.fav ? '❤️' : '🤍'; }
      } catch(err) { /* silently fail */ }
    });
  });

  /* ── Confirmation data-confirm ───────────────────────────── */
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
  });

  /* ── Compteur caractères ─────────────────────────────────── */
  document.querySelectorAll('[data-max]').forEach(el => {
    const max = parseInt(el.dataset.max);
    const ctr = document.createElement('div');
    ctr.style.cssText = 'font-size:.68rem;color:var(--text3);text-align:right;margin-top:2px';
    el.after(ctr);
    const upd = () => { ctr.textContent = `${el.value.length}/${max}`; ctr.style.color = max - el.value.length < 20 ? 'var(--red)' : 'var(--text3)'; };
    el.addEventListener('input', upd); upd();
  });

  /* ── Scroll to top ───────────────────────────────────────── */
  const stb = document.getElementById('stb');
  if (stb) {
    window.addEventListener('scroll', () => {
      stb.style.opacity = window.scrollY > 350 ? '1' : '0';
      stb.style.pointerEvents = window.scrollY > 350 ? 'all' : 'none';
    });
    stb.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  /* ── CHAT — interface en temps quasi-réel ────────────────── */
  const chatBody  = document.getElementById('chatBody');
  const chatInput = document.getElementById('chatInput');
  const chatSend  = document.getElementById('chatSend');
  const convId    = document.getElementById('convId')?.value;
  const destId    = document.getElementById('destId')?.value;
  const annId     = document.getElementById('annId')?.value;
  const chatRoot  = document.getElementById('chatRoot')?.value ?? '';
  let lastMsgId   = parseInt(document.getElementById('lastMsgId')?.value ?? '0');
  let polling     = null;

  if (chatBody && convId) {
    scrollToBottom();

    /* Envoi message */
    function sendMsg() {
      const txt = chatInput.value.trim();
      if (!txt) return;
      chatSend.disabled = true;
      chatInput.value   = '';
      autoResizeTA();

      fetch(chatRoot + 'messages/send.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `contenu=${encodeURIComponent(txt)}&dest=${destId}&annonce_id=${annId ?? ''}&conv_id=${convId}&csrf_token=${csrf}`
      })
      .then(r => r.json())
      .then(d => {
        if (d.ok) { appendBubble(d.msg, true); lastMsgId = d.msg.id; }
        chatSend.disabled = false;
        chatInput.focus();
      })
      .catch(() => { chatSend.disabled = false; });
    }

    chatSend?.addEventListener('click', sendMsg);
    chatInput?.addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMsg(); }
    });
    chatInput?.addEventListener('input', autoResizeTA);

    /* Polling nouveaux messages */
    function pollNewMessages() {
      fetch(`${chatRoot}messages/poll.php?conv_id=${convId}&last=${lastMsgId}`)
        .then(r => r.json())
        .then(d => {
          if (d.messages && d.messages.length) {
            d.messages.forEach(m => { appendBubble(m, false); lastMsgId = m.id; });
          }
          // Mettre à jour compteur notifs navbar
          if (d.unread !== undefined) {
            const dot = document.getElementById('msgDot');
            if (dot) { dot.textContent = d.unread > 0 ? d.unread : ''; dot.style.display = d.unread > 0 ? 'flex' : 'none'; }
          }
        })
        .catch(() => {});
    }
    polling = setInterval(pollNewMessages, 3000);
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) clearInterval(polling);
      else polling = setInterval(pollNewMessages, 3000);
    });

    function appendBubble(m, isMine) {
      const wrap = document.createElement('div');
      wrap.className = 'bubble-wrap' + (isMine ? ' me' : '');
      const av = document.createElement('div');
      av.className = 'bubble-av';
      av.innerHTML = m.avatar ? `<img src="${m.avatar}" alt="">` : m.initiales;
      const b = document.createElement('div');
      b.className = 'bubble ' + (isMine ? 'me' : 'them');
      const meta = document.createElement('div');
      meta.className = 'bubble-meta ' + (isMine ? '' : 'them');
      meta.textContent = m.heure;
      b.textContent = m.contenu;
      b.appendChild(meta);
      if (!isMine) wrap.append(av, b);
      else wrap.append(b, av);
      chatBody.appendChild(wrap);
      scrollToBottom();
    }

    function scrollToBottom() {
      setTimeout(() => { chatBody.scrollTop = chatBody.scrollHeight; }, 60);
    }

    function autoResizeTA() {
      if (!chatInput) return;
      chatInput.style.height = 'auto';
      chatInput.style.height = Math.min(chatInput.scrollHeight, 110) + 'px';
    }
  }

  /* ── Sélection conversation dans la liste ────────────────── */
  document.querySelectorAll('.conv-item[data-href]').forEach(item => {
    item.addEventListener('click', () => { window.location.href = item.dataset.href; });
  });

  /* ── Onglets profil ──────────────────────────────────────── */
  document.querySelectorAll('.prof-tab[data-tab]').forEach(tab => {
    tab.addEventListener('click', () => {
      const url = new URL(window.location);
      url.searchParams.set('tab', tab.dataset.tab);
      window.location.href = url.toString();
    });
  });

});
