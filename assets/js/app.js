/* ============================================================
   NganyaHub Kenya - Main JavaScript
   AJAX | Notifications | Tracking | UI Interactions
   ============================================================ */

const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '';
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ---- Toast Notifications ----
const ToastManager = {
  container: null,
  init() {
    this.container = document.getElementById('toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.className = 'toast-container';
      this.container.id = 'toast-container';
      document.body.appendChild(this.container);
    }
  },
  show(message, type = 'info', duration = 4000) {
    const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span>${icons[type]}</span><span>${message}</span>`;
    this.container.appendChild(toast);
    requestAnimationFrame(() => { requestAnimationFrame(() => toast.classList.add('show')); });
    setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => toast.remove(), 400);
    }, duration);
  }
};

// ---- AJAX Helper ----
async function ajax(url, data = {}, method = 'POST') {
  try {
    const formData = new FormData();
    formData.append('_csrf_token', CSRF_TOKEN);
    Object.entries(data).forEach(([k, v]) => formData.append(k, v));
    const res = await fetch(url, { method, body: formData });
    return await res.json();
  } catch (e) {
    console.error('AJAX error:', e);
    return { success: false, message: 'Network error.' };
  }
}

// ---- Like System ----
function initLikes() {
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.like-btn');
    if (!btn) return;
    const targetType = btn.dataset.type;
    const targetId   = btn.dataset.id;
    const countEl    = btn.querySelector('.like-count');
    const res = await ajax(BASE_URL + '/api/like.php', { target_type: targetType, target_id: targetId });
    if (res.success) {
      btn.classList.toggle('liked', res.liked);
      if (countEl) countEl.textContent = res.count;
    } else if (res.message === 'login') {
      window.location.href = BASE_URL + '/auth/login.php';
    }
  });
}

// ---- Follow System ----
function initFollow() {
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.follow-btn');
    if (!btn) return;
    const nganyaId = btn.dataset.nganya;
    const res = await ajax(BASE_URL + '/api/follow.php', { nganya_id: nganyaId });
    if (res.success) {
      btn.classList.toggle('following', res.following);
      btn.textContent = res.following ? '✓ Following' : '+ Follow';
      const countEl = document.querySelector(`.followers-count[data-nganya="${nganyaId}"]`);
      if (countEl) countEl.textContent = res.count;
    } else if (res.message === 'login') {
      window.location.href = BASE_URL + '/auth/login.php';
    }
  });
}

// ---- Comment System ----
function initComments() {
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('.comment-form');
    if (!form) return;
    e.preventDefault();
    const postId = form.dataset.post;
    const content = form.querySelector('textarea').value.trim();
    if (!content) return;
    const res = await ajax(BASE_URL + '/api/comment.php', { post_id: postId, content });
    if (res.success) {
      const list = document.querySelector(`.comments-list[data-post="${postId}"]`);
      if (list) list.insertAdjacentHTML('afterbegin', res.html);
      form.querySelector('textarea').value = '';
      const countEl = document.querySelector(`.comment-count[data-post="${postId}"]`);
      if (countEl) countEl.textContent = parseInt(countEl.textContent || 0) + 1;
      ToastManager.show('Comment posted!', 'success');
    } else {
      ToastManager.show(res.message || 'Failed to post comment.', 'error');
    }
  });
}

// ---- Post Upload ----
function initPostUpload() {
  const form = document.getElementById('postUploadForm');
  if (!form) return;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(form);
    fd.append('_csrf_token', CSRF_TOKEN);
    const btn = form.querySelector('[type="submit"]');
    btn.disabled = true; btn.textContent = 'Posting...';
    try {
      const res = await fetch(BASE_URL + '/api/post.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        form.reset();
        document.getElementById('mediaPreview')?.remove();
        const feed = document.getElementById('communityFeed');
        if (feed) feed.insertAdjacentHTML('afterbegin', data.html);
        ToastManager.show('Post published!', 'success');
      } else {
        ToastManager.show(data.message || 'Failed to post.', 'error');
      }
    } catch (err) {
      ToastManager.show('Network error.', 'error');
    }
    btn.disabled = false; btn.textContent = 'Post';
  });

  // Media preview
  const fileInput = form.querySelector('input[type="file"]');
  if (fileInput) {
    fileInput.addEventListener('change', () => {
      const file = fileInput.files[0];
      if (!file) return;
      const old = document.getElementById('mediaPreview');
      if (old) old.remove();
      const preview = document.createElement('div');
      preview.id = 'mediaPreview';
      preview.style.cssText = 'margin-top:0.75rem;border-radius:8px;overflow:hidden;max-height:200px;';
      if (file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.style.cssText = 'width:100%;max-height:200px;object-fit:cover;';
        img.src = URL.createObjectURL(file);
        preview.appendChild(img);
      } else if (file.type.startsWith('video/')) {
        const vid = document.createElement('video');
        vid.style.cssText = 'width:100%;max-height:200px;';
        vid.src = URL.createObjectURL(file);
        vid.controls = true;
        preview.appendChild(vid);
      }
      fileInput.closest('.upload-box').appendChild(preview);
    });
  }
}

// ---- Notifications Polling ----
let notifInterval = null;
function initNotifications() {
  const badge = document.getElementById('notifBadge');
  const dropdown = document.getElementById('notifDropdown');
  const btn = document.getElementById('notifBtn');
  if (!btn) return;

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    dropdown?.classList.toggle('open');
    if (dropdown?.classList.contains('open')) loadNotifications();
  });

  document.addEventListener('click', (e) => {
    if (!btn.contains(e.target) && !dropdown?.contains(e.target)) {
      dropdown?.classList.remove('open');
    }
  });

  // Poll every 30 seconds
  async function pollCount() {
    try {
      const res = await fetch(BASE_URL + '/api/notifications.php?action=count');
      const data = await res.json();
      if (badge) {
        badge.textContent = data.count || '';
        badge.style.display = data.count > 0 ? 'flex' : 'none';
      }
    } catch (e) {}
  }

  async function loadNotifications() {
    const list = document.getElementById('notifList');
    if (!list) return;
    list.innerHTML = '<div style="padding:1rem;text-align:center;color:var(--text-muted)">Loading...</div>';
    try {
      const res = await fetch(BASE_URL + '/api/notifications.php?action=list');
      const data = await res.json();
      if (data.html) list.innerHTML = data.html;
      if (badge) { badge.textContent = ''; badge.style.display = 'none'; }
    } catch (e) {
      list.innerHTML = '<div style="padding:1rem;text-align:center;color:var(--text-muted)">Failed to load.</div>';
    }
  }

  pollCount();
  notifInterval = setInterval(pollCount, 30000);
}

// ---- Live Tracking ----
let trackingMap = null;
let trackingMarker = null;
let trackingInterval = null;

function initTrackingMap(containerId, nganyaId) {
  const container = document.getElementById(containerId);
  if (!container) return;

  trackingMap = L.map(containerId, { zoomControl: true }).setView([-1.2921, 36.8219], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors', maxZoom: 19
  }).addTo(trackingMap);

  const customIcon = L.divIcon({
    html: `<div style="background:linear-gradient(135deg,#ff2d78,#b400ff);width:32px;height:32px;border-radius:50%;border:3px solid white;display:flex;align-items:center;justify-content:center;font-size:14px;box-shadow:0 0 12px rgba(255,45,120,0.6)">🚌</div>`,
    iconSize: [32, 32], iconAnchor: [16, 16], className: ''
  });

  async function updatePosition() {
    try {
      const res = await fetch(`${BASE_URL}/api/tracking.php?action=get&nganya_id=${nganyaId}`);
      const data = await res.json();
      if (data.active && data.lat && data.lng) {
        const latlng = [parseFloat(data.lat), parseFloat(data.lng)];
        if (!trackingMarker) {
          trackingMarker = L.marker(latlng, { icon: customIcon }).addTo(trackingMap);
          trackingMarker.bindPopup(`<strong>${data.nganya_name}</strong><br>Last updated: ${data.last_update}`);
        } else {
          trackingMarker.setLatLng(latlng);
          trackingMarker.getPopup()?.setContent(`<strong>${data.nganya_name}</strong><br>Last updated: ${data.last_update}`);
        }
        trackingMap.setView(latlng, 14);
        const statusEl = document.getElementById('trackingStatus');
        if (statusEl) {
          statusEl.innerHTML = `<span class="tracking-dot active"></span> <strong>LIVE</strong> — Updated ${data.last_update}`;
        }
      } else {
        const statusEl = document.getElementById('trackingStatus');
        if (statusEl) statusEl.innerHTML = `<span class="tracking-dot"></span> Tracking not active`;
      }
    } catch (e) {}
  }

  updatePosition();
  trackingInterval = setInterval(updatePosition, 10000);
}

// Driver: Start/Stop Tracking
function initDriverTracking() {
  const startBtn = document.getElementById('startTracking');
  const stopBtn  = document.getElementById('stopTracking');
  let watchId = null;

  if (startBtn) {
    startBtn.addEventListener('click', async () => {
      if (!navigator.geolocation) {
        ToastManager.show('Geolocation not supported.', 'error'); return;
      }
      startBtn.disabled = true; startBtn.textContent = 'Starting...';
      const res = await ajax(BASE_URL + '/api/tracking.php', { action: 'start' });
      if (res.success) {
        startBtn.style.display = 'none';
        stopBtn.style.display = 'inline-flex';
        ToastManager.show('Tracking started!', 'success');
        watchId = navigator.geolocation.watchPosition(
          async (pos) => {
            await ajax(BASE_URL + '/api/tracking.php', {
              action: 'update',
              lat: pos.coords.latitude,
              lng: pos.coords.longitude,
              speed: pos.coords.speed || 0,
              heading: pos.coords.heading || 0,
              accuracy: pos.coords.accuracy
            });
          },
          (err) => ToastManager.show('GPS error: ' + err.message, 'error'),
          { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 }
        );
      } else {
        ToastManager.show(res.message || 'Failed to start tracking.', 'error');
        startBtn.disabled = false; startBtn.textContent = 'Start Tracking';
      }
    });
  }

  if (stopBtn) {
    stopBtn.addEventListener('click', async () => {
      if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
      const res = await ajax(BASE_URL + '/api/tracking.php', { action: 'stop' });
      if (res.success) {
        stopBtn.style.display = 'none';
        startBtn.style.display = 'inline-flex';
        startBtn.disabled = false; startBtn.textContent = 'Start Tracking';
        ToastManager.show('Tracking stopped.', 'info');
      }
    });
  }
}

// ---- Navigation ----
function initNav() {
  const hamburger = document.getElementById('hamburger');
  const navLinks  = document.getElementById('navLinks');
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', () => navLinks.classList.toggle('open'));
  }
  // Mark active link
  const current = window.location.pathname;
  document.querySelectorAll('.nav-links a').forEach(a => {
    if (a.getAttribute('href') && current.includes(a.getAttribute('href').split('/').pop())) {
      a.classList.add('active');
    }
  });
}

// ---- Admin Sidebar Toggle ----
function initAdminSidebar() {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('adminSidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  }
}

// ---- Modal ----
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
  if (e.target.classList.contains('modal-close')) e.target.closest('.modal-overlay')?.classList.remove('open');
});

// ---- RSVP ----
function initRSVP() {
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.rsvp-btn');
    if (!btn) return;
    const eventId = btn.dataset.event;
    const res = await ajax(BASE_URL + '/api/rsvp.php', { event_id: eventId });
    if (res.success) {
      btn.classList.toggle('active', res.rsvped);
      btn.textContent = res.rsvped ? '✓ Going' : 'RSVP';
      const countEl = document.querySelector(`.rsvp-count[data-event="${eventId}"]`);
      if (countEl) countEl.textContent = res.count;
      ToastManager.show(res.rsvped ? 'RSVP confirmed!' : 'RSVP removed.', 'success');
    } else if (res.message === 'login') {
      window.location.href = BASE_URL + '/auth/login.php';
    }
  });
}

// ---- Status Update (Driver) ----
function initStatusUpdate() {
  const form = document.getElementById('statusUpdateForm');
  if (!form) return;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const status = form.querySelector('[name="status"]').value;
    const note   = form.querySelector('[name="status_note"]')?.value || '';
    const nganyaId = form.dataset.nganya;
    const res = await ajax(BASE_URL + '/api/status.php', { nganya_id: nganyaId, status, status_note: note });
    if (res.success) {
      ToastManager.show('Status updated!', 'success');
      const badge = document.querySelector('.nganya-status-badge');
      if (badge) badge.textContent = res.status_label;
    } else {
      ToastManager.show(res.message || 'Failed to update status.', 'error');
    }
  });
}

// ---- Admin: Quick Actions ----
function initAdminActions() {
  // Approve/Ban users
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-admin-action]');
    if (!btn) return;
    const action = btn.dataset.adminAction;
    const id     = btn.dataset.id;
    const type   = btn.dataset.type || 'user';
    if (!confirm(`Confirm: ${action} this ${type}?`)) return;
    const res = await ajax(BASE_URL + '/admin/api.php', { action, id, type });
    if (res.success) {
      ToastManager.show(res.message || 'Done!', 'success');
      btn.closest('tr')?.remove();
    } else {
      ToastManager.show(res.message || 'Action failed.', 'error');
    }
  });
}

// ---- Init All ----
document.addEventListener('DOMContentLoaded', () => {
  ToastManager.init();
  initNav();
  initLikes();
  initFollow();
  initComments();
  initPostUpload();
  initNotifications();
  initDriverTracking();
  initAdminSidebar();
  initRSVP();
  initStatusUpdate();
  initAdminActions();
});
