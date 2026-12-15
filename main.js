/**
 * Re-Mart: Main JavaScript
 * File: assets/js/main.js
 * Handles: UI interactions, validation, AJAX calls
 */

"use strict";

/* ─── Utility helpers ─────────────────────────── */
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];
const show = el => el && el.classList.remove('hidden');
const hide = el => el && el.classList.add('hidden');

/* ─── DOM Ready ───────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  initNavbar();
  initFlashDismiss();
  initFormValidation();
  initImagePreview();
  initCategoryPills();
  initSearchSuggestions();
  initChat();
  initPasswordToggle();
  initFadeIn();
  initPriceFilter();
});

/* ─── Navbar (mobile hamburger) ───────────────── */
function initNavbar() {
  const hamburger = $('.hamburger');
  const navLinks  = $('.navbar-links');
  if (!hamburger || !navLinks) return;

  hamburger.addEventListener('click', () => {
    navLinks.classList.toggle('open');
    hamburger.setAttribute('aria-expanded',
      navLinks.classList.contains('open'));
  });

  // Close on outside click
  document.addEventListener('click', e => {
    if (!e.target.closest('.navbar')) {
      navLinks.classList.remove('open');
    }
  });
}

/* ─── Auto-dismiss flash messages ─────────────── */
function initFlashDismiss() {
  $$('.flash').forEach(flash => {
    const close = document.createElement('button');
    close.innerHTML = '×';
    close.style.cssText = 'background:none;border:none;cursor:pointer;font-size:1.2rem;margin-left:auto;line-height:1;opacity:.6;';
    close.addEventListener('click', () => flash.remove());
    flash.appendChild(close);
    flash.style.display = 'flex';
    flash.style.alignItems = 'center';

    setTimeout(() => {
      flash.style.transition = 'opacity .5s';
      flash.style.opacity = '0';
      setTimeout(() => flash.remove(), 500);
    }, 5000);
  });
}

/* ─── Client-side form validation ─────────────── */
function initFormValidation() {
  // Registration form
  const regForm = $('#form-register');
  if (regForm) {
    regForm.addEventListener('submit', e => {
      let valid = true;
      clearErrors(regForm);

      const email    = regForm.email.value.trim();
      const password = regForm.password.value;
      const confirm  = regForm.confirm_password.value;
      const mobile   = regForm.mobile.value.trim();

      if (!isValidEmail(email)) {
        showError(regForm.email, 'Enter a valid email address.'); valid = false;
      }
      if (password.length < 8) {
        showError(regForm.password, 'Password must be at least 8 characters.'); valid = false;
      } else if (!/[A-Z]/.test(password)) {
        showError(regForm.password, 'Must contain at least one uppercase letter.'); valid = false;
      } else if (!/[0-9]/.test(password)) {
        showError(regForm.password, 'Must contain at least one number.'); valid = false;
      }
      if (password !== confirm) {
        showError(regForm.confirm_password, 'Passwords do not match.'); valid = false;
      }
      if (!/^\+?[\d\s\-]{7,15}$/.test(mobile)) {
        showError(regForm.mobile, 'Enter a valid mobile number.'); valid = false;
      }

      if (!valid) e.preventDefault();
    });
  }

  // Product listing form
  const listForm = $('#form-listing');
  if (listForm) {
    listForm.addEventListener('submit', e => {
      clearErrors(listForm);
      let valid = true;

      const price = parseFloat(listForm.price.value);
      if (isNaN(price) || price <= 0) {
        showError(listForm.price, 'Price must be greater than zero.'); valid = false;
      }
      const title = listForm.title.value.trim();
      if (title.length < 5) {
        showError(listForm.title, 'Title must be at least 5 characters.'); valid = false;
      }
      if (title.length > 200) {
        showError(listForm.title, 'Title cannot exceed 200 characters.'); valid = false;
      }

      if (!valid) e.preventDefault();
    });
  }

  // Payment form
  const payForm = $('#form-payment');
  if (payForm) {
    payForm.addEventListener('submit', e => {
      clearErrors(payForm);
      let valid = true;

      const card = payForm.card_number.value.replace(/\s/g, '');
      if (!/^\d{16}$/.test(card)) {
        showError(payForm.card_number, 'Enter a valid 16-digit card number.'); valid = false;
      }
      const cvv = payForm.cvv.value.trim();
      if (!/^\d{3,4}$/.test(cvv)) {
        showError(payForm.cvv, 'CVV must be 3 or 4 digits.'); valid = false;
      }

      if (!valid) e.preventDefault();
    });

    // Format card number input
    const cardInput = payForm.querySelector('[name="card_number"]');
    if (cardInput) {
      cardInput.addEventListener('input', () => {
        let val = cardInput.value.replace(/\D/g, '').substring(0, 16);
        cardInput.value = val.replace(/(.{4})/g, '$1 ').trim();
      });
    }
  }
}

/* ─── Validation helpers ──────────────────────── */
function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
function showError(input, msg) {
  input.classList.add('is-invalid');
  let fb = input.nextElementSibling;
  if (!fb || !fb.classList.contains('invalid-feedback')) {
    fb = document.createElement('div');
    fb.className = 'invalid-feedback';
    input.after(fb);
  }
  fb.textContent = msg;
}
function clearErrors(form) {
  $$('.is-invalid', form).forEach(el => el.classList.remove('is-invalid'));
  $$('.invalid-feedback', form).forEach(el => el.remove());
}

/* ─── Image Preview ───────────────────────────── */
function initImagePreview() {
  $$('input[type="file"][accept*="image"]').forEach(input => {
    let preview = input.nextElementSibling;
    if (!preview || preview.tagName !== 'IMG') {
      preview = document.createElement('img');
      preview.style.cssText = 'max-width:100%;max-height:200px;margin-top:.5rem;border-radius:8px;display:none;';
      input.after(preview);
    }

    input.addEventListener('change', () => {
      const file = input.files[0];
      if (!file) { preview.style.display = 'none'; return; }

      // Validate file type - only JPG allowed
      if (!['image/jpeg', 'image/jpg'].includes(file.type)) {
        showError(input, 'Only JPG files are allowed.');
        input.value = '';
        preview.style.display = 'none';
        return;
      }
      // No size limit - allow any file size

      const reader = new FileReader();
      reader.onload = ev => {
        preview.src = ev.target.result;
        preview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    });
  });
}

/* ─── Category pills ─────────────────────────── */
function initCategoryPills() {
  $$('.cat-pill').forEach(pill => {
    pill.addEventListener('click', () => {
      $$('.cat-pill').forEach(p => p.classList.remove('active'));
      pill.classList.add('active');

      const categoryId = pill.dataset.id;
      const input = $('input[name="category_id"]') || $('select[name="category_id"]');
      if (input) {
        input.value = categoryId;
        input.dispatchEvent(new Event('change'));
      }
    });
  });
}

/* ─── Search suggestions (debounced) ─────────── */
function initSearchSuggestions() {
  const searchInput = $('.navbar-search input');
  if (!searchInput) return;

  let debounceTimer;
  let suggestionBox;

  searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    const query = searchInput.value.trim();

    if (query.length < 2) {
      removeSuggestionBox();
      return;
    }

    debounceTimer = setTimeout(() => {
      fetchSuggestions(query);
    }, 300);
  });

  searchInput.addEventListener('keydown', e => {
    if (e.key === 'Escape') removeSuggestionBox();
  });

  document.addEventListener('click', e => {
    if (!e.target.closest('.navbar-search')) removeSuggestionBox();
  });

  function fetchSuggestions(query) {
    fetch(`api/search_suggestions.php?q=${encodeURIComponent(query)}`)
      .then(r => r.json())
      .then(data => renderSuggestions(data))
      .catch(() => {});
  }

  function renderSuggestions(items) {
    removeSuggestionBox();
    if (!items.length) return;

    suggestionBox = document.createElement('ul');
    suggestionBox.className = 'search-suggestions';
    suggestionBox.style.cssText = `
      position:absolute; top:100%; left:0; right:0;
      background:#fff; border:1.5px solid #e2d9cf; border-radius:8px;
      list-style:none; padding:.5rem 0; z-index:999; box-shadow:0 8px 24px rgba(0,0,0,.12);
      margin:0;
    `;
    items.slice(0, 6).forEach(item => {
      const li = document.createElement('li');
      li.innerHTML = `<a href="product.php?id=${item.product_id}" style="display:flex;align-items:center;gap:.6rem;padding:.5rem 1rem;color:#333;font-size:.9rem;">
        <span>🏷️</span>${item.title} — <strong style="color:#C85A0A;">₹ ${Number(item.price).toLocaleString()}</strong>
      </a>`;
      suggestionBox.appendChild(li);
    });

    const wrap = searchInput.closest('.navbar-search');
    wrap.style.position = 'relative';
    wrap.appendChild(suggestionBox);
  }

  function removeSuggestionBox() {
    if (suggestionBox) { suggestionBox.remove(); suggestionBox = null; }
  }
}

/* ─── Live Chat ───────────────────────────────── */
function initChat() {
  const chatForm = $('#chat-form');
  const chatBox  = $('#chat-messages');
  if (!chatForm || !chatBox) return;

  chatForm.addEventListener('submit', async e => {
    e.preventDefault();
    const input   = chatForm.querySelector('input[name="content"]');
    const content = input.value.trim();
    if (!content || content.length < 1) {
      showToast('Message cannot be empty.', 'error');
      return;
    }

    // Capture FormData BEFORE clearing input
    const formData = new FormData(chatForm);

    // Optimistically add message to UI
    appendChatMessage({ content, sent: true, timestamp: new Date().toLocaleTimeString() });
    input.value = '';
    chatBox.scrollTop = chatBox.scrollHeight;

    // Send to server
    try {
      const res  = await fetch('api/send_message.php', { method: 'POST', body: formData });
      const data = await res.json();
      if (!data.ok) {
        showToast(data.msg || 'Failed to send message.', 'error');
        // Re-add optimistic message? No, keep simple
      } else {
        showToast('Message sent!', 'success');
      }
    } catch {
      showToast('Network error. Please try again.', 'error');
    }
  });

  // Poll for new messages every 5s - get conversation for product
  const productId  = chatBox.dataset.productId;
  if (productId) {
    setInterval(() => pollMessages(productId), 5000);
  }

  function pollMessages(productId) {
    const chatBox      = $('#chat-messages');
    if (!chatBox) return;
    const loggedUserId = parseInt(chatBox.dataset.loggedUserId) || 0;
    const existingIds  = new Set($$('.chat-msg[data-id]', chatBox).map(m => m.dataset.id));
    fetch(`api/get_conversation.php?product_id=${productId}`)
      .then(r => { if (!r.ok) throw new Error('Poll failed'); return r.json(); })
      .then(msgs => {
        if (!Array.isArray(msgs) || !msgs.length) return;
        let added = false;
        msgs.forEach(m => {
          if (existingIds.has(String(m.message_id))) return;
          const isSent = parseInt(m.sender_id) === loggedUserId;
          const msgDiv = document.createElement('div');
          msgDiv.dataset.id = m.message_id;
          msgDiv.className  = `chat-msg ${isSent ? 'sent' : 'recv'}`;
          msgDiv.innerHTML  = `${escapeHtml(m.content)}<div class="meta">${new Date(m.created_at).toLocaleTimeString()}</div>`;
          chatBox.appendChild(msgDiv);
          added = true;
        });
        if (added) chatBox.scrollTop = chatBox.scrollHeight;
      })
      .catch(err => console.warn('Chat poll failed:', err));
  }
}

function appendChatMessage({ content, sent, timestamp }) {
  const chatBox = $('#chat-messages');
  if (!chatBox) return;
  const div = document.createElement('div');
  div.className = `chat-msg ${sent ? 'sent' : 'recv'}`;
  div.innerHTML = `${escapeHtml(content)}<div class="meta">${timestamp}</div>`;
  chatBox.appendChild(div);
}

/* ─── Password show/hide ──────────────────────── */
function initPasswordToggle() {
  $$('input[type="password"]').forEach(input => {
    const wrap = document.createElement('div');
    wrap.style.cssText = 'position:relative;';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.textContent = '👁';
    toggle.style.cssText = 'position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:1rem;line-height:1;';
    toggle.setAttribute('aria-label', 'Toggle password visibility');
    wrap.appendChild(toggle);

    toggle.addEventListener('click', () => {
      input.type = input.type === 'password' ? 'text' : 'password';
      toggle.textContent = input.type === 'password' ? '👁' : '🙈';
    });
  });
}

/* ─── Fade-in animation ───────────────────────── */
function initFadeIn() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.classList.add('fade-up');
        observer.unobserve(e.target);
      }
    });
  }, { threshold: 0.1 });

  $$('.card, .product-detail, .form-wrap, .stat-card').forEach(el => {
    observer.observe(el);
  });
}

/* ─── Price filter range display ─────────────── */
function initPriceFilter() {
  const minInput = $('input[name="min_price"]');
  const maxInput = $('input[name="max_price"]');
  if (!minInput || !maxInput) return;

  [minInput, maxInput].forEach(input => {
    input.addEventListener('input', () => {
      const min = parseFloat(minInput.value) || 0;
      const max = parseFloat(maxInput.value) || Infinity;
      if (min > max && maxInput.value !== '') {
        maxInput.style.borderColor = '#e74c3c';
      } else {
        maxInput.style.borderColor = '';
        minInput.style.borderColor = '';
      }
    });
  });
}

/* ─── Toast notification ─────────────────────── */
function showToast(message, type = 'info') {
  const colors = { success: '#27ae60', error: '#e74c3c', info: '#2e86c1' };
  const toast = document.createElement('div');
  toast.textContent = message;
  toast.style.cssText = `
    position:fixed; bottom:1.5rem; right:1.5rem;
    background:${colors[type] || colors.info}; color:#fff;
    padding:.85rem 1.4rem; border-radius:10px;
    font-size:.93rem; font-weight:500;
    box-shadow:0 8px 24px rgba(0,0,0,.2);
    z-index:9999; animation:fadeUp .3s ease;
  `;
  document.body.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity .4s';
    setTimeout(() => toast.remove(), 400);
  }, 3500);
}

/* ─── Confirm dialogs ────────────────────────── */
document.addEventListener('click', e => {
  const el = e.target.closest('[data-confirm]');
  if (el) {
    const msg = el.dataset.confirm || 'Are you sure?';
    if (!confirm(msg)) e.preventDefault();
  }
});

/* ─── AJAX add to cart ───────────────────────── */
async function updateCartCount() {
  if (!isLoggedInIndicator()) return;
  try {
    const res = await fetch('api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'list' })
    });
    if (!res.ok) return;
    const items = await res.json();
    // items may be an error object if not logged in
    const count = Array.isArray(items) ? items.length : 0;
    $$('.cart-count').forEach(b => {
      b.textContent   = count;
      b.style.display = count > 0 ? 'inline-flex' : 'none';
    });
  } catch {}
}

async function updateNotifCount() {
  if (!isLoggedInIndicator()) return;
  try {
    // Bell icon — notifications count
    const res = await fetch('api/get_notifications.php');
    if (res.status === 401) return;
    const data = await res.json();
    const count = data.count || 0;
    $$('.notif-count').forEach(b => {
      b.textContent   = count;
      b.style.display = count > 0 ? 'inline-flex' : 'none';
    });

    // Messages link badge — unread message threads
    const msgRes = await fetch('api/get_user_messages.php?' + Date.now());
    if (msgRes.ok) {
      const threads   = await msgRes.json();
      const unreadMsg = Array.isArray(threads)
        ? threads.filter(t => parseInt(t.unread)).length
        : 0;
      $$('.notif-badge').forEach(b => {
        b.textContent   = unreadMsg;
        b.style.display = unreadMsg > 0 ? 'inline-flex' : 'none';
      });
    }
  } catch {}
}

function isLoggedInIndicator() {
  // Simple check: if dashboard link exists
  return !!$('a[href="dashboard.php"]');
}

// Load initial counts and keep them fresh
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    updateCartCount();
    updateNotifCount();
  }, 500);

  // Poll every 30 seconds for new notifications/messages
  setInterval(updateNotifCount, 30000);
});

// Update after add
document.addEventListener('click', async e => {
  const btn = e.target.closest('.btn-add-cart');
  if (!btn) return;

  const productId = btn.dataset.product;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span>';

  try {
    const res  = await fetch('api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'add', product_id: productId }),
    });
    const data = await res.json();
    if (data.ok) {
      showToast('Added to cart! 🛒', 'success');
      // Update ALL cart count badges
      if (data.count !== undefined) {
        $$('.cart-count').forEach(b => {
          b.textContent   = data.count;
          b.style.display = data.count > 0 ? 'inline-flex' : 'none';
        });
      }
    } else {
      showToast(data.msg || 'Could not add to cart.', 'error');
    }
  } catch {
    showToast('Network error.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = '🛒 Add to Cart';
    btn.innerHTML = '🛒 Add to Cart';
  }
});

/* ─── Escape HTML ─────────────────────────────── */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(str));
  return div.innerHTML;
}

/* ─── Export for inline use ───────────────────── */
window.ReMart = { showToast, escapeHtml };

