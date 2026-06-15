/* ============================================================
   NexusPlay — main.js
   Interaktivitas: cart AJAX, wishlist, toast, modal, filter
   ============================================================ */

'use strict';

// ── Toast System ──────────────────────────────────────────────
const Toast = {
  container: null,

  init() {
    this.container = document.getElementById('toast-container');
  },

  show(message, type = 'info', duration = 3500) {
    if (!this.container) return;
    const icons = { success: '✅', error: '❌', info: 'ℹ️' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span>${icons[type] || 'ℹ️'}</span><span>${message}</span>`;
    this.container.appendChild(toast);
    setTimeout(() => {
      toast.style.animation = 'slideIn .3s ease reverse';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  }
};

// ── Dropdown ─────────────────────────────────────────────────
function toggleDropdown() {
  const d = document.getElementById('userDropdown');
  if (d) d.classList.toggle('show');
}

document.addEventListener('click', function(e) {
  const menu = document.querySelector('.user-menu');
  if (menu && !menu.contains(e.target)) {
    const d = document.getElementById('userDropdown');
    if (d) d.classList.remove('show');
  }
});

// ── Mobile Nav ────────────────────────────────────────────────
function toggleMobileNav() {
  const nav = document.getElementById('navLinks');
  if (nav) nav.classList.toggle('mobile-open');
}

// ── Cart AJAX ─────────────────────────────────────────────────
async function addToCart(gameId, btn) {
  if (!gameId) return;
  const orig = btn ? btn.innerHTML : '';
  if (btn) { btn.disabled = true; btn.innerHTML = '⏳ Menambahkan...'; }

  try {
    const res  = await fetch(SITE_URL + '/php/cart_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'add', game_id: parseInt(gameId) })
    });
    const data = await res.json();

    if (data.success) {
      Toast.show(data.message || 'Game ditambahkan ke keranjang!', 'success');
      updateCartBadge(data.cart_count);
      if (btn) { btn.innerHTML = '✅ Di Keranjang'; btn.disabled = true; }
    } else {
      Toast.show(data.message || 'Gagal menambahkan ke keranjang.', 'error');
      if (btn) { btn.innerHTML = orig; btn.disabled = false; }
    }
  } catch (err) {
    Toast.show('Terjadi kesalahan koneksi.', 'error');
    if (btn) { btn.innerHTML = orig; btn.disabled = false; }
  }
}

async function removeFromCart(cartId, itemEl) {
  try {
    const res  = await fetch(SITE_URL + '/php/cart_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'remove', cart_id: parseInt(cartId) })
    });
    const data = await res.json();

    if (data.success) {
      if (itemEl) itemEl.remove();
      updateCartBadge(data.cart_count);
      Toast.show('Game dihapus dari keranjang.', 'info');
      updateCartTotal(data.cart_total);
      if (data.cart_count === 0) location.reload();
    } else {
      Toast.show(data.message || 'Gagal menghapus.', 'error');
    }
  } catch (err) {
    Toast.show('Terjadi kesalahan.', 'error');
  }
}

function updateCartBadge(count) {
  const badge = document.querySelector('.cart-count');
  if (count > 0) {
    if (badge) { badge.textContent = count; badge.style.display = 'flex'; }
    else {
      const btn = document.querySelector('.cart-btn');
      if (btn) {
        const b = document.createElement('span');
        b.className = 'cart-count'; b.textContent = count;
        btn.appendChild(b);
      }
    }
  } else {
    if (badge) badge.style.display = 'none';
  }
}

function updateCartTotal(total) {
  const el = document.getElementById('cart-total');
  if (el && total !== undefined) el.textContent = formatRupiah(total);
}

// ── Wishlist AJAX ────────────────────────────────────────────
async function toggleWishlist(gameId, btn) {
  try {
    const res  = await fetch(SITE_URL + '/php/wishlist_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ game_id: parseInt(gameId) })
    });
    const data = await res.json();

    if (data.success) {
      if (btn) {
        if (data.action === 'added') {
          btn.innerHTML = '❤️ Di Wishlist';
          btn.classList.add('btn-danger');
          btn.classList.remove('btn-outline');
        } else {
          btn.innerHTML = '🤍 Wishlist';
          btn.classList.remove('btn-danger');
          btn.classList.add('btn-outline');
        }
      }
      Toast.show(data.message, 'success');
    } else {
      Toast.show(data.message || 'Gagal mengubah wishlist.', 'error');
    }
  } catch (err) {
    Toast.show('Terjadi kesalahan.', 'error');
  }
}

// ── Catalog Filter ────────────────────────────────────────────
function initFilters() {
  const chips  = document.querySelectorAll('.filter-chip[data-genre]');
  const sortEl = document.querySelector('.sort-select');
  const searchInput = document.querySelector('.catalog-search');

  chips.forEach(chip => {
    chip.addEventListener('click', () => {
      chips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      applyFilters();
    });
  });

  if (sortEl) sortEl.addEventListener('change', applyFilters);
  if (searchInput) {
    let timer;
    searchInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(applyFilters, 350);
    });
  }
}

function applyFilters() {
  const activeChip = document.querySelector('.filter-chip.active');
  const genre      = activeChip ? activeChip.dataset.genre : 'all';
  const sort       = document.querySelector('.sort-select')?.value || 'popular';
  const q          = document.querySelector('.catalog-search')?.value || '';
  const params     = new URLSearchParams({ genre, sort, q });
  window.location.search = '?' + params.toString();
}

// ── Rating Stars ──────────────────────────────────────────────
function initStarRating() {
  const stars = document.querySelectorAll('.star-rating label');
  stars.forEach(star => {
    star.addEventListener('mouseover', () => {
      stars.forEach(s => s.style.color = '');
    });
  });
}

// ── Screenshots lightbox ─────────────────────────────────────
function openScreenshot(src) {
  const overlay = document.createElement('div');
  overlay.style.cssText = `
    position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;
    display:flex;align-items:center;justify-content:center;cursor:pointer;
    animation:fadeIn .2s ease;
  `;
  const img = document.createElement('img');
  img.src = src;
  img.style.cssText = 'max-width:90vw;max-height:85vh;border-radius:8px;box-shadow:0 20px 60px rgba(0,0,0,.8);';
  overlay.appendChild(img);
  overlay.addEventListener('click', () => overlay.remove());
  document.body.appendChild(overlay);
}

// ── Payment Method UI ─────────────────────────────────────────
function selectPayment(method, el) {
  document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
  el.closest('.payment-option').classList.add('selected');
  const input = document.getElementById('payment_method_input');
  if (input) input.value = method;
}

// ── Confirm Delete ────────────────────────────────────────────
function confirmDelete(msg) {
  return confirm(msg || 'Apakah kamu yakin ingin menghapus ini?');
}

// ── Image Preview (upload) ────────────────────────────────────
function previewImage(input, previewId) {
  const file = input.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const preview = document.getElementById(previewId);
    if (preview) { preview.src = e.target.result; preview.style.display = 'block'; }
  };
  reader.readAsDataURL(file);
}

// ── Helpers ──────────────────────────────────────────────────
function formatRupiah(amount) {
  return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
}

// ── Init on DOMContentLoaded ──────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  Toast.init();
  initFilters();
  initStarRating();

  // Smooth reveal on scroll
  const observer = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity  = '1';
        e.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.game-card, .library-card').forEach(card => {
    card.style.opacity   = '0';
    card.style.transform = 'translateY(20px)';
    card.style.transition = 'opacity .4s ease, transform .4s ease';
    observer.observe(card);
  });
});

// SITE_URL diteruskan dari PHP via inline script di setiap halaman
