/* CloudDesk 2.0 — app.js
   Multi-page app: JS is minimal — PHP handles all routing & logic.
   This file only handles UI micro-interactions. */

// ── NOTIFICATION DROPDOWN ──────────────────────────────────
function toggleNotif() {
  const panel = document.getElementById('notif-panel');
  if (panel) panel.classList.toggle('hidden');
}

// Close notification panel when clicking outside
document.addEventListener('click', function(e) {
  const wrap  = document.getElementById('notif-wrap');
  const panel = document.getElementById('notif-panel');
  if (panel && wrap && !wrap.contains(e.target)) {
    panel.classList.add('hidden');
  }
});

// ── SIDEBAR ────────────────────────────────────────────────
const sidebar   = document.getElementById('sidebar');
const overlay   = document.getElementById('sidebar-overlay');

function openSidebar() {
  sidebar && sidebar.classList.add('open');
  overlay && overlay.classList.add('visible');
}
function closeSidebar() {
  sidebar && sidebar.classList.remove('open');
  overlay && overlay.classList.remove('visible');
}
function toggleSidebar() {
  sidebar && sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
}

if (overlay) overlay.addEventListener('click', closeSidebar);
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });

// ── AUTO-DISMISS FLASH MESSAGES ────────────────────────────
document.querySelectorAll('.flash').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .5s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 500);
  }, 4500);
});

// ── PRIORITY PICKER (new-ticket page) ─────────────────────
// Handled inline in new-ticket.php

// ── CONFIRM ACTIONS ────────────────────────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// ── HIGHLIGHT ACTIVE TABLE ROW on hover ───────────────────
// (handled by CSS :hover rules)

// ── BAR FILL ANIMATION on load ────────────────────────────
// Trigger CSS transitions after page load
window.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.bar-fill').forEach(el => {
    const target = el.style.width;
    el.style.width = '0';
    requestAnimationFrame(() => {
      requestAnimationFrame(() => { el.style.width = target; });
    });
  });
});
