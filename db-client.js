/* Shared MySQL/XAMPP API client for Student Consultation Booking System */
(function () {
  const KEYS = {
    users: 'cb_users',
    slots: 'cb_slots',
    reqs: 'cb_requests',
    session: 'cb_session',
    reminders: 'cb_reminders',
    updates: 'cb_updates',
  };

  function safeWrite(k, v) {
    try {
      localStorage.setItem(k, JSON.stringify(v));
    } catch (_) {}
  }

  function currentUserId() {
    try {
      const s = JSON.parse(localStorage.getItem(KEYS.session) || 'null');
      return s ? (s.id || s.userId || '') : '';
    } catch (_) {
      return '';
    }
  }

  function applySnapshot(data, opts) {
    if (!data || !data.ok) return data;
    if (Array.isArray(data.users)) safeWrite(KEYS.users, data.users);
    if (Array.isArray(data.slots)) safeWrite(KEYS.slots, data.slots);
    if (Array.isArray(data.requests)) safeWrite(KEYS.reqs, data.requests);
    if (Array.isArray(data.reminders)) safeWrite(KEYS.reminders, data.reminders);
    if (Array.isArray(data.updates)) safeWrite(KEYS.updates, data.updates);
    if (opts && opts.syncSession && data.session) {
      let existing = {};
      try { existing = JSON.parse(localStorage.getItem(KEYS.session) || '{}') || {}; } catch (_) {}
      safeWrite(KEYS.session, { ...existing, ...data.session });
    }
    return data;
  }

  async function request(url, options) {
    const res = await fetch(url, {
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', ...(options && options.headers ? options.headers : {}) },
      ...options,
    });
    const data = await res.json().catch(() => ({ ok: false, error: 'Invalid server response.' }));
    if (data && data.snapshot) applySnapshot(data.snapshot);
    return { status: res.status, ok: res.ok && !!data.ok, data };
  }

  window.DB = {
    applySnapshot,
    currentUserId,
    async sync(userId) {
      const uid = userId || currentUserId();
      const qs = uid ? `?userId=${encodeURIComponent(uid)}` : '';
      const r = await request(`api/sync.php${qs}`, { method: 'GET' });
      if (r.ok) applySnapshot(r.data, { syncSession: !currentUserId() });
      return r;
    },
    post(url, body) {
      return request(url, { method: 'POST', body: JSON.stringify(body || {}) });
    },
    del(url) {
      return request(url, { method: 'DELETE' });
    },
    isHttp() {
      return location.protocol === 'http:' || location.protocol === 'https:';
    },
  };
})();
