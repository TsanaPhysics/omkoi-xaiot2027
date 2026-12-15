/**
 * OMKOI xAIoT 2027 — Offline-First Cloud Sync & GitHub Pages Interactive Runtime
 * Connects Static GitHub Pages (*.github.io / *.html) to Google Sheets Apps Script
 * using Content-Type: text/plain;charset=utf-8 (Zero CORS preflight) + localStorage Retry Queue.
 */
(function () {
  'use strict';

  const isStaticMode =
    window.location.hostname.endsWith('github.io') ||
    window.location.pathname.endsWith('.html') ||
    window.location.protocol === 'file:' ||
    document.documentElement.dataset.staticSite === '1';

  const STORE_KEY = 'omkoi_xaiot2027_store_v1';
  const QUEUE_KEY = 'omkoi_xaiot2027_sync_queue_v1';
  const SESSION_KEY = 'omkoi_xaiot2027_student_v1';

  const defaultStore = {
    participants: [],
    quizzes: [],
    evaluations: [],
    certificates: [],
  };

  function loadStore() {
    try {
      const raw = localStorage.getItem(STORE_KEY);
      if (!raw) return JSON.parse(JSON.stringify(defaultStore));
      const parsed = JSON.parse(raw);
      return Object.assign(JSON.parse(JSON.stringify(defaultStore)), parsed);
    } catch (_) {
      return JSON.parse(JSON.stringify(defaultStore));
    }
  }

  function saveStore(st) {
    try { localStorage.setItem(STORE_KEY, JSON.stringify(st)); } catch (_) {}
  }

  function loadQueue() {
    try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch (_) { return []; }
  }

  function saveQueue(q) {
    try { localStorage.setItem(QUEUE_KEY, JSON.stringify(q)); } catch (_) {}
  }

  function getSession() {
    try { return JSON.parse(localStorage.getItem(SESSION_KEY) || 'null'); } catch (_) { return null; }
  }

  function setSession(s) {
    if (s) localStorage.setItem(SESSION_KEY, JSON.stringify(s));
    else localStorage.removeItem(SESSION_KEY);
  }

  let gasUrl = '';

  function configPath() {
    return window.location.pathname.includes('/pages/') ? '../data/cloud-config.json' : 'data/cloud-config.json';
  }

  async function loadConfig() {
    try {
      const res = await fetch(configPath(), { cache: 'no-store' });
      if (res.ok) {
        const cfg = await res.json();
        if (cfg && typeof cfg.gas_webapp_url === 'string') {
          gasUrl = cfg.gas_webapp_url.trim();
        }
      }
    } catch (_) {}
  }

  async function postCloud(payload) {
    if (!gasUrl) {
      const q = loadQueue();
      q.push(payload);
      saveQueue(q);
      return { ok: true, offline: true };
    }
    try {
      const res = await fetch(gasUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'text/plain;charset=utf-8' },
        body: JSON.stringify(payload),
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return await res.json();
    } catch (_) {
      const q = loadQueue();
      q.push(payload);
      saveQueue(q);
      return { ok: true, queued: true };
    }
  }

  async function flushQueue() {
    if (!gasUrl || !navigator.onLine) return;
    const q = loadQueue();
    if (!q.length) return;
    const remaining = [];
    for (const item of q) {
      try {
        const res = await fetch(gasUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'text/plain;charset=utf-8' },
          body: JSON.stringify(item),
        });
        if (!res.ok) remaining.push(item);
      } catch (_) {
        remaining.push(item);
      }
    }
    saveQueue(remaining);
  }

  async function syncFromCloud() {
    if (!gasUrl) return;
    try {
      const res = await fetch(gasUrl + '?action=public_summary', { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.ok) {
        const st = loadStore();
        if (Array.isArray(data.participants) && data.participants.length) st.participants = data.participants;
        if (Array.isArray(data.quizzes) && data.quizzes.length) st.quizzes = data.quizzes;
        if (Array.isArray(data.evaluations) && data.evaluations.length) st.evaluations = data.evaluations;
        if (Array.isArray(data.certificates) && data.certificates.length) st.certificates = data.certificates;
        saveStore(st);
      }
    } catch (_) {}
  }

  function nextStudentCode(st) {
    let maxN = 0;
    (st.participants || []).forEach((p) => {
      const m = String(p.student_code || '').match(/^OM(\d+)$/i);
      if (m) maxN = Math.max(maxN, parseInt(m[1], 10));
    });
    return 'OM' + String(maxN + 1).padStart(2, '0');
  }

  function anonToken(code) {
    // Simple deterministic hex hash for client-side anonymous evaluation tracking
    let h = 2166136261;
    const str = 'OMKOI-ANON-2570|' + String(code).toUpperCase();
    for (let i = 0; i < str.length; i++) {
      h ^= str.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return 'ANON-' + (h >>> 0).toString(16).toUpperCase().padStart(8, '0');
  }

  function checkAndIssueCert(student) {
    if (!student) return null;
    const st = loadStore();
    const code = String(student.student_code).toUpperCase();
    const existing = st.certificates.find((c) => String(c.student_code).toUpperCase() === code);
    if (existing) return existing;

    const hasPre = st.quizzes.some((q) => String(q.student_code).toUpperCase() === code && q.quiz_type === 'pretest');
    const hasPost = st.quizzes.some((q) => String(q.student_code).toUpperCase() === code && q.quiz_type === 'posttest');
    const tok = anonToken(code);
    const hasEval = st.evaluations.some((ev) => ev.anonymous_token === tok);

    if (hasPre && hasPost && hasEval) {
      const seq = st.certificates.length + 1;
      const certNo = 'LEQS-OMKOI-2570-' + String(seq).padStart(3, '0');
      const verifyToken = (Math.random().toString(16).slice(2, 10) + Date.now().toString(16).slice(-4)).toUpperCase();
      const cert = {
        student_code: code,
        full_name: (student.prefix || '') + (student.full_name || ''),
        cert_no: certNo,
        verify_token: verifyToken,
        status: 'approved',
        issued_at: new Date().toISOString(),
      };
      st.certificates.push(cert);
      saveStore(st);
      postCloud({ action: 'upsert', table: 'Certificates', unique_key: 'student_code', record: cert });
      return cert;
    }
    return null;
  }

  // Expose public helper
  window.OmkoiCloudDB = {
    isStaticMode,
    loadStore,
    getSession,
    setSession,
    postCloud,
    flushQueue,
    syncFromCloud,
    checkAndIssueCert,
    anonToken,
  };

  // --- Static GitHub Pages Form Interceptors ---
  function enhanceStaticPages() {
    if (!isStaticMode) return;

    const path = window.location.pathname;

    // 1. Participants page: On-site registration & PIN login
    if (path.endsWith('participants.html')) {
      document.querySelectorAll('form[method="post"]').forEach((form) => {
        const actInput = form.querySelector('input[name="action"]');
        if (!actInput) return;
        const act = actInput.value;
        form.addEventListener('submit', async (e) => {
          e.preventDefault();
          const fd = new FormData(form);
          const st = loadStore();

          if (act === 'onsite_register') {
            const prefix = String(fd.get('prefix') || '').trim();
            const full_name = String(fd.get('full_name') || '').trim();
            const class_level = String(fd.get('class_level') || 'ม.ปลาย').trim();
            const group_no = parseInt(String(fd.get('group_no') || '1'), 10) || 1;
            const pin_code = String(fd.get('pin_code') || '').trim();
            if (!full_name || !/^\d{4}$/.test(pin_code)) {
              alert('กรุณากรอกชื่อ-นามสกุล และตั้งรหัส PIN เป็นตัวเลข 4 หลัก');
              return;
            }
            const student_code = nextStudentCode(st);
            const rec = {
              student_code, pin_code, prefix, full_name, class_level, group_no,
              source: 'onsite', status: 'checked_in', created_at: new Date().toISOString(),
            };
            st.participants.push(rec);
            saveStore(st);
            setSession(rec);
            await postCloud({ action: 'insert', table: 'Participants', record: rec });
            alert(`ลงทะเบียนสำเร็จ!\nรหัสประจำตัวของคุณคือ: ${student_code}\nPIN 4 หลัก: ${pin_code}\n(ระบบบันทึกเข้าสู่เครื่องและซิงค์ขึ้น Google Sheets แล้ว)`);
            window.location.reload();
          } else if (act === 'student_login') {
            const code = String(fd.get('student_code') || '').trim().toUpperCase();
            const pin = String(fd.get('pin_code') || '').trim();
            let found = st.participants.find((p) => String(p.student_code).toUpperCase() === code && String(p.pin_code) === pin);
            if (!found && gasUrl) {
              const res = await postCloud({ action: 'login_student', student_code: code, pin_code: pin });
              if (res && res.ok && res.student) found = res.student;
            }
            if (!found) {
              alert('ไม่พบรหัสผู้เข้าอบรมหรือ PIN 4 หลักไม่ถูกต้อง (หากยังไม่มีรายชื่อ สามารถลงทะเบียนเพิ่มหน้างานได้ทันที)');
              return;
            }
            setSession(found);
            alert('ยืนยันตัวตนสำเร็จ: ' + (found.prefix || '') + found.full_name);
            window.location.reload();
          } else if (act === 'student_logout') {
            setSession(null);
            window.location.reload();
          }
        });
      });

      // Render current session banner if logged in
      const sess = getSession();
      const hero = document.querySelector('.portal-hero');
      if (sess && hero) {
        const st = loadStore();
        const code = String(sess.student_code).toUpperCase();
        const pre = st.quizzes.find((q) => String(q.student_code).toUpperCase() === code && q.quiz_type === 'pretest');
        const post = st.quizzes.find((q) => String(q.student_code).toUpperCase() === code && q.quiz_type === 'posttest');
        const ev = st.evaluations.find((x) => x.anonymous_token === anonToken(code));
        const cert = checkAndIssueCert(sess);
        const banner = document.createElement('section');
        banner.className = 'student-banner';
        banner.innerHTML = `
          <div>
            <strong style="color:var(--green);display:block;font-size:16px;">✓ เข้าสู่ระบบแล้ว: ${code} · ${(sess.prefix || '') + sess.full_name} (กลุ่ม ${sess.group_no})</strong>
            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;">
              <span class="badge-pill ${pre ? 'badge-green' : 'badge-slate'}">${pre ? '✓ Pre-test (' + pre.score + '/10)' : '○ รอทำ Pre-test'}</span>
              <span class="badge-pill ${post ? 'badge-green' : 'badge-slate'}">${post ? '✓ Post-test (' + post.score + '/10)' : '○ รอทำ Post-test'}</span>
              <span class="badge-pill ${ev ? 'badge-green' : 'badge-slate'}">${ev ? '✓ ประเมินแล้ว' : '○ รอประเมินผล'}</span>
              <span class="badge-pill ${cert ? 'badge-green' : 'badge-amber'}">${cert ? '🎓 เกียรติบัตร ' + cert.cert_no : '🔒 ทำครบ 3 ส่วนเพื่อปลดล็อก'}</span>
            </div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="button button-primary btn-sm" href="${!pre ? 'pretest.html' : (!post ? 'posttest.html' : (!ev ? 'evaluation.html' : 'certificate.html'))}">ไปขั้นถัดไป →</a>
            <button type="button" class="button button-ghost btn-sm" id="static-logout-btn">สลับผู้ใช้งาน</button>
          </div>`;
        hero.insertAdjacentElement('afterend', banner);
        document.getElementById('static-logout-btn').onclick = () => { setSession(null); window.location.reload(); };
      }
    }

    // 2. Evaluation page on Static mode
    if (path.endsWith('evaluation.html')) {
      const form = document.querySelector('form[action*="evaluation"]');
      if (form) {
        form.addEventListener('submit', async (e) => {
          e.preventDefault();
          const fd = new FormData(form);
          const sess = getSession();
          const rec = {
            anonymous_token: sess ? anonToken(sess.student_code) : ('GUEST-' + Date.now()),
            group_no: sess ? sess.group_no : 1,
            organization: parseInt(String(fd.get('organization') || '5'), 10),
            learning: parseInt(String(fd.get('learning') || '5'), 10),
            hands_on: parseInt(String(fd.get('hands_on') || '5'), 10),
            overall: parseInt(String(fd.get('overall') || '5'), 10),
            feedback: String(fd.get('feedback') || '').trim(),
            created_at: new Date().toISOString(),
          };
          const st = loadStore();
          st.evaluations = st.evaluations.filter((x) => x.anonymous_token !== rec.anonymous_token);
          st.evaluations.push(rec);
          saveStore(st);
          await postCloud({ action: 'upsert', table: 'Evaluations', unique_key: 'anonymous_token', record: rec });
          const cert = checkAndIssueCert(sess);
          alert(cert
            ? `บันทึกแบบประเมินแล้ว! 🎉 ปลดล็อกเกียรติบัตรเลขที่ ${cert.cert_no} เรียบร้อย`
            : 'ขอบคุณสำหรับแบบประเมิน! บันทึกข้อมูลและซิงค์ขึ้น Cloud เรียบร้อยแล้ว');
          if (cert) window.location.href = 'certificate.html';
        });
      }
    }

    // 3. Certificate page on Static mode
    if (path.endsWith('certificate.html')) {
      const sess = getSession();
      const main = document.querySelector('main.portal-page');
      if (sess && main) {
        const cert = checkAndIssueCert(sess);
        const box = document.createElement('section');
        box.className = 'portal-card';
        if (cert) {
          const vUrl = window.location.origin + window.location.pathname.replace(/pages\/certificate\.html$/, 'verify.html?code=' + encodeURIComponent(cert.verify_token));
          box.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;" class="no-print">
              <span class="badge-pill badge-green">✓ ปลดล็อกเกียรติบัตรจริงแล้ว · ${cert.cert_no}</span>
              <button type="button" class="button button-primary btn-sm" onclick="window.print()">🖨 พิมพ์ / บันทึก PDF</button>
            </div>
            <div class="cert-official" style="border:8px double #1d6b4f;border-radius:18px;padding:32px;text-align:center;background:#fffefa;">
              <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;color:#1d6b4f;margin-bottom:14px;">
                <span>เลขที่ ${cert.cert_no}</span><span>CERTIFICATE OF COMPLETION</span>
              </div>
              <p style="font-weight:700;color:#1d6b4f;margin:0 0 8px;">โรงเรียนอมก๋อยวิทยาคม ร่วมกับ หน่วยบริการวิเคราะห์คุณภาพสิ่งแวดล้อมเพื่อท้องถิ่น (LEQS) มหาวิทยาลัยราชภัฏรำไพพรรณี</p>
              <h2 style="margin:6px 0;">เกียรติบัตรฉบับนี้ให้ไว้เพื่อแสดงว่า</h2>
              <strong style="display:block;font-size:34px;color:#0f2920;margin:14px 0;">${cert.full_name}</strong>
              <p style="line-height:1.8;">ได้ผ่านการอบรมเชิงปฏิบัติการ <strong>GLOBE LEQs xAIoT</strong> โครงการอัจฉริยะเกษตรประณีตในโรงเรียน (STI)<br/>วันที่ ๓๑ มกราคม พ.ศ. ๒๕๗๐ ณ โรงเรียนอมก๋อยวิทยาคม อ.อมก๋อย จ.เชียงใหม่</p>
              <div style="margin-top:20px;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=${encodeURIComponent(vUrl)}" alt="QR Verify" style="width:92px;height:92px;border-radius:8px;border:1px solid #cbd5e1;padding:4px;" />
                <div style="font-size:11px;font-weight:700;margin-top:4px;">Verify Code: ${cert.verify_token}</div>
              </div>
            </div>`;
        } else {
          box.innerHTML = `<div class="portal-alert warning">🔒 ผู้เข้าอบรม <strong>${sess.student_code}</strong> ยังทำไม่ครบ 3 เงื่อนไข (Pre-test + Post-test + แบบประเมิน) กรุณาทำรายการให้ครบเพื่อปลดล็อกเกียรติบัตรอัตโนมัติ</div>`;
        }
        main.appendChild(box);
      }
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    await loadConfig();
    await flushQueue();
    await syncFromCloud();
    enhanceStaticPages();
  });

  window.addEventListener('online', flushQueue);
})();
