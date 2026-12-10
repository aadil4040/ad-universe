/**
 * AD Universe & AD Sales & Service Frontend Controller
 * Implements 3D Gateway, 4-Tab Storefront Switcher, Color Variants, 360° Spin,
 * Shopping Bag Drawer, Doorstep GPS Service Booking & 5-Role Multi-Portal Login.
 */
(function () {
  'use strict';

  const STORAGE_WISHLIST = 'ad_universe_wishlist_v1';
  const STORAGE_CART     = 'ad_universe_preview_cart_v1';

  let currentCategory = 'all';
  let priceAsc        = null;
  let selectedId      = 'AD-P1';
  let detailQty       = 1;

  function getCatalog() {
    return Array.isArray(window.ADStoreCatalog) ? window.ADStoreCatalog : [];
  }

  function findItem(id) {
    const list = getCatalog();
    return list.find((item) => String(item.id) === String(id) || String(item.sku) === String(id)) || list[0] || null;
  }

  function getWishlist() {
    try {
      const raw = window.localStorage.getItem(STORAGE_WISHLIST);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed.map(String) : [];
    } catch (e) {
      return [];
    }
  }

  function saveWishlist(list) {
    try {
      window.localStorage.setItem(STORAGE_WISHLIST, JSON.stringify(list));
    } catch (e) {
      // Ignore storage failures in restricted contexts.
    }
  }

  function getJsCart() {
    try {
      const raw = window.localStorage.getItem(STORAGE_CART);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function saveJsCart(items) {
    try {
      window.localStorage.setItem(STORAGE_CART, JSON.stringify(items));
    } catch (e) {
      // Ignore storage failures.
    }
  }

  function formatINR(num) {
    const n = Number(num) || 0;
    return '₹' + n.toLocaleString('en-IN');
  }

  function showToast(message) {
    const box = document.getElementById('toastContainer');
    if (!box) return;
    while (box.children.length >= 1) {
      box.firstChild.remove();
    }
    const toast = document.createElement('div');
    toast.className = 'clean-toast';

    const icon = document.createElement('i');
    icon.className = 'fa-solid fa-circle-check';
    icon.setAttribute('aria-hidden', 'true');

    const span = document.createElement('span');
    span.textContent = String(message || '');

    toast.appendChild(icon);
    toast.appendChild(span);
    box.appendChild(toast);

    window.setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.25s ease';
      window.setTimeout(() => toast.remove(), 260);
    }, 3200);
  }

  function syncWishlistButtons() {
    const list = getWishlist();
    document.querySelectorAll('.ad-wishlist-toggle').forEach((btn) => {
      const id = String(btn.getAttribute('data-product-id') || '');
      const icon = btn.querySelector('i');
      const active = list.includes(id);
      btn.classList.toggle('active-heart', active);
      if (icon) {
        icon.className = active ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
      }
    });
  }

  function toggleWishlist(productId) {
    const id = String(productId || '');
    if (!id) return;
    let list = getWishlist();
    if (list.includes(id)) {
      list = list.filter((x) => x !== id);
      showToast('Removed from favorites');
    } else {
      list.push(id);
      showToast('Saved to favorites!');
    }
    saveWishlist(list);
    syncWishlistButtons();
  }

  function toggleDetailWishlist() {
    toggleWishlist(selectedId);
  }

  // ── 4-Tab View Switcher (Catalog | Featured | Product View | Doorstep Repair) ──
  function switchStoreView(viewName) {
    const sections = {
      catalog:  document.getElementById('viewCatalog'),
      showcase: document.getElementById('viewShowcase'),
      detail:   document.getElementById('viewDetail'),
      service:  document.getElementById('viewService'),
    };
    const tabs = {
      catalog:  document.getElementById('vTabCatalog'),
      showcase: document.getElementById('vTabShowcase'),
      detail:   document.getElementById('vTabDetail'),
      service:  document.getElementById('vTabService'),
    };
    const docks = {
      catalog:  document.getElementById('dockCatalog'),
      showcase: document.getElementById('dockShowcase'),
      service:  document.getElementById('dockService'),
    };

    if (!sections.catalog) return false;

    Object.values(sections).forEach((el) => el && el.classList.remove('active'));
    Object.values(tabs).forEach((el) => el && el.classList.remove('active'));
    Object.values(docks).forEach((el) => el && el.classList.remove('active'));

    if (sections[viewName]) sections[viewName].classList.add('active');
    if (tabs[viewName]) tabs[viewName].classList.add('active');
    if (docks[viewName]) docks[viewName].classList.add('active');

    window.scrollTo({ top: 0, behavior: 'smooth' });
    return true;
  }

  function switchStoreViewOrNav(viewName, fallbackUrl) {
    if (!switchStoreView(viewName) && fallbackUrl) {
      window.location.href = fallbackUrl;
    }
  }

  // ── Catalog Filtering & Price Sorting ───────────────────────────────────
  function filterCategory(catSlug, btn) {
    currentCategory = catSlug || 'all';
    document.querySelectorAll('.ad-local-cat-chip').forEach((c) => c.classList.remove('active'));
    if (btn) btn.classList.add('active');
    filterCatalog();
  }

  function filterLocalCatalog(catSlug, btn) {
    filterCategory(catSlug, btn);
  }

  function filterCatalog() {
    const qEl = document.getElementById('adLocalCatalogSearch');
    const q = qEl ? qEl.value.trim().toLowerCase() : '';
    document.querySelectorAll('#adStoreCatalogGrid .mockup-product-card, .ad-showcase-grid .mockup-product-card').forEach((card) => {
      const cat = String(card.getAttribute('data-category') || 'all');
      const title = String(card.getAttribute('data-title') || '').toLowerCase();
      const catOk = currentCategory === 'all' || cat === currentCategory;
      const qOk = !q || title.includes(q);
      card.style.display = (catOk && qOk) ? 'flex' : 'none';
    });
  }

  function togglePriceSort() {
    const grid = document.getElementById('adStoreCatalogGrid');
    if (!grid) return;
    priceAsc = !priceAsc;
    const cards = Array.from(grid.querySelectorAll('.mockup-product-card'));
    cards.sort((a, b) => {
      const pa = Number(a.getAttribute('data-price') || 0);
      const pb = Number(b.getAttribute('data-price') || 0);
      return priceAsc ? pa - pb : pb - pa;
    });
    cards.forEach((card) => grid.appendChild(card));
    showToast(priceAsc ? 'Sorted: Price Low to High' : 'Sorted: Price High to Low');
  }

  // ── Product Detail (3D Color Variants, 360° Rotate, Qty & Buy) ──────────
  function openProductDetail(id) {
    const item = findItem(id);
    if (!item) {
      switchStoreView('detail');
      return;
    }
    selectedId = String(item.id);
    detailQty = 1;

    const detTitle = document.getElementById('detTitle');
    const detDesc  = document.getElementById('detDesc');
    const detPrice = document.getElementById('detPrice');
    const detBadge = document.getElementById('detBadge');
    const detQtyEl = document.getElementById('detQty');
    const buyText  = document.getElementById('buyBtnText');
    const heartBtn = document.getElementById('detailHeartBtn');
    const permWrap = document.getElementById('detWcPermalinkWrap');
    const permLink = document.getElementById('detWcPermalink');

    if (detTitle) detTitle.textContent = item.name || '';
    if (detDesc) detDesc.textContent = item.desc || '';
    if (detPrice) detPrice.textContent = formatINR(item.price);
    if (detBadge) {
      detBadge.textContent = item.discount || '';
      detBadge.style.display = item.discount ? 'inline-block' : 'none';
    }
    if (detQtyEl) detQtyEl.textContent = '1';
    if (buyText) buyText.textContent = 'Buy for ' + formatINR(item.price);
    if (heartBtn) heartBtn.setAttribute('data-product-id', selectedId);

    const body = document.getElementById('cabinetBody');
    const trim = document.getElementById('cabinetTrim');
    const tap  = document.getElementById('cabinetTap');
    if (body) body.setAttribute('fill', item.svg_color || '#1e40af');
    if (trim) trim.setAttribute('fill', item.trim_color || '#f59e0b');
    if (tap) tap.setAttribute('fill', item.trim_color || '#f59e0b');

    if (permWrap && permLink) {
      if (item.permalink) {
        permLink.href = item.permalink;
        permWrap.style.display = 'block';
      } else {
        permWrap.style.display = 'none';
      }
    }

    syncWishlistButtons();
    switchStoreView('detail');
  }

  function changeVariantColor(colorName, dot) {
    document.querySelectorAll('.color-dot').forEach((d) => d.classList.remove('active'));
    if (dot) dot.classList.add('active');

    const body = document.getElementById('cabinetBody');
    const trim = document.getElementById('cabinetTrim');
    const tap  = document.getElementById('cabinetTap');
    if (!body || !trim || !tap) return;

    if (colorName === 'blue') {
      body.setAttribute('fill', '#1e40af');
      trim.setAttribute('fill', '#f59e0b');
      tap.setAttribute('fill', '#f59e0b');
      showToast('Selected: Royal Sapphire & Copper Edition');
    } else if (colorName === 'red') {
      body.setAttribute('fill', '#b91c1c');
      trim.setAttribute('fill', '#ffffff');
      tap.setAttribute('fill', '#ffffff');
      showToast('Selected: Ruby Gloss Edition');
    } else if (colorName === 'copper') {
      body.setAttribute('fill', '#b45309');
      trim.setAttribute('fill', '#fde047');
      tap.setAttribute('fill', '#fde047');
      showToast('Selected: Royal Amber & Gold Edition');
    }
  }

  function spinDetailProduct() {
    const svg = document.getElementById('detailSvgImg');
    if (!svg) return;
    svg.style.transition = 'transform 0.8s ease-in-out';
    svg.style.transform = 'rotateY(360deg)';
    window.setTimeout(() => {
      svg.style.transition = 'none';
      svg.style.transform = 'none';
    }, 850);
  }

  function adjustDetailQty(delta) {
    detailQty = Math.max(1, detailQty + delta);
    const detQtyEl = document.getElementById('detQty');
    if (detQtyEl) detQtyEl.textContent = String(detailQty);
    const item = findItem(selectedId);
    const buyText = document.getElementById('buyBtnText');
    if (item && buyText) {
      buyText.textContent = 'Buy for ' + formatINR((Number(item.price) || 0) * detailQty);
    }
  }

  function buyCurrentDetail() {
    const item = findItem(selectedId);
    if (!item) return;
    const cfg = window.ADUniverseConfig || {};
    if (cfg.wcActive && Number(item.wc_id) > 0 && item.permalink) {
      const base = cfg.homeUrl || '/';
      const sep = base.includes('?') ? '&' : '?';
      window.location.href = base + sep + 'add-to-cart=' + encodeURIComponent(String(item.wc_id)) + '&quantity=' + encodeURIComponent(String(detailQty));
      return;
    }
    addToJsCart(item, detailQty);
    toggleCartDrawer();
  }

  // ── Interactive Bag Drawer (WooCommerce OR Standalone JS Cart) ───────────
  function addToJsCart(item, qty) {
    const cart = getJsCart();
    const existing = cart.find((c) => String(c.id) === String(item.id));
    if (existing) {
      existing.qty += qty;
    } else {
      cart.push({
        id: String(item.id),
        name: String(item.name),
        price: Number(item.price) || 0,
        qty: qty,
      });
    }
    saveJsCart(cart);
    syncJsCartUI();
  }

  function quickAddToCart(id) {
    const item = findItem(id);
    if (!item) return;
    const cfg = window.ADUniverseConfig || {};
    if (cfg.wcActive && Number(item.wc_id) > 0 && cfg.wcAjaxUrl) {
      const btn = document.querySelector('.ajax_add_to_cart[data-product_id="' + item.wc_id + '"]');
      if (btn) {
        btn.click();
        return;
      }
    }
    addToJsCart(item, 1);
    showToast('Added ' + item.name + ' to bag!');
  }

  function changeJsCartQty(id, delta) {
    let cart = getJsCart();
    const row = cart.find((c) => String(c.id) === String(id));
    if (!row) return;
    row.qty += delta;
    if (row.qty <= 0) {
      cart = cart.filter((c) => String(c.id) !== String(id));
    }
    saveJsCart(cart);
    syncJsCartUI();
  }

  function syncJsCartUI() {
    const cfg = window.ADUniverseConfig || {};
    if (cfg.wcActive) return;

    const cart = getJsCart();
    const totalQty = cart.reduce((s, r) => s + (Number(r.qty) || 0), 0);
    const bagBadge = document.getElementById('bagBadge');
    const dockBadge = document.getElementById('dockCartBadge');
    if (bagBadge) bagBadge.textContent = String(totalQty);
    if (dockBadge) {
      dockBadge.style.display = totalQty > 0 ? 'flex' : 'none';
      dockBadge.textContent = String(totalQty);
    }

    const listEl = document.getElementById('adJsCartList');
    const grandEl = document.getElementById('adJsCartGrandTotal');
    if (!listEl || !grandEl) return;

    listEl.textContent = '';
    if (cart.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'ad-empty-cart';
      const icon = document.createElement('i');
      icon.className = 'fa-solid fa-bag-shopping';
      const p1 = document.createElement('p');
      const strong = document.createElement('strong');
      strong.textContent = 'Your bag is empty';
      p1.appendChild(strong);
      const p2 = document.createElement('p');
      p2.textContent = 'Browse catalog to add RO water purifiers & spares.';
      empty.appendChild(icon);
      empty.appendChild(p1);
      empty.appendChild(p2);
      listEl.appendChild(empty);
      grandEl.textContent = '₹0';
      return;
    }

    let totalAmt = 0;
    cart.forEach((item) => {
      totalAmt += item.price * item.qty;
      const row = document.createElement('div');
      row.className = 'cart-row-item';

      const info = document.createElement('div');
      info.className = 'cart-row-info';
      const title = document.createElement('div');
      title.className = 'cart-row-title';
      title.textContent = item.name;
      const price = document.createElement('div');
      price.className = 'cart-row-price';
      price.textContent = formatINR(item.price) + ' × ' + item.qty;
      info.appendChild(title);
      info.appendChild(price);

      const qtyPill = document.createElement('div');
      qtyPill.className = 'detail-qty-pill';
      qtyPill.style.padding = '4px 8px';
      qtyPill.style.gap = '6px';

      const minusBtn = document.createElement('button');
      minusBtn.type = 'button';
      minusBtn.className = 'qty-btn';
      minusBtn.style.fontSize = '14px';
      minusBtn.textContent = '-';
      minusBtn.addEventListener('click', () => changeJsCartQty(item.id, -1));

      const qtySpan = document.createElement('span');
      qtySpan.className = 'qty-count';
      qtySpan.style.fontSize = '13px';
      qtySpan.textContent = String(item.qty);

      const plusBtn = document.createElement('button');
      plusBtn.type = 'button';
      plusBtn.className = 'qty-btn';
      plusBtn.style.fontSize = '14px';
      plusBtn.textContent = '+';
      plusBtn.addEventListener('click', () => changeJsCartQty(item.id, 1));

      qtyPill.appendChild(minusBtn);
      qtyPill.appendChild(qtySpan);
      qtyPill.appendChild(plusBtn);

      row.appendChild(info);
      row.appendChild(qtyPill);
      listEl.appendChild(row);
    });

    grandEl.textContent = formatINR(totalAmt);
  }

  function checkoutViaWhatsApp() {
    const cart = getJsCart();
    if (cart.length === 0) {
      showToast('Please add items to your bag first!');
      return;
    }
    const cfg = window.ADUniverseConfig || {};
    const waNum = cfg.whatsappNumber || '917383576240';
    const total = cart.reduce((sum, i) => sum + (i.price * i.qty), 0);
    const lines = cart.map((i) => '• ' + i.name + ' (Qty: ' + i.qty + ') - ' + formatINR(i.price * i.qty)).join('\n');
    const msg = '*NEW ORDER FROM AD SALES & SERVICE*\n\n' + lines + '\n\n*Total:* ' + formatINR(total) + '\n*City:* Vadodara (Free Delivery)\n\nPlease confirm availability & delivery.';

    window.open('https://wa.me/' + encodeURIComponent(waNum) + '?text=' + encodeURIComponent(msg), '_blank', 'noopener,noreferrer');
    saveJsCart([]);
    syncJsCartUI();
    toggleCartDrawer();
    showToast('Order prepared for WhatsApp!');
  }

  function toggleCartDrawer() {
    syncJsCartUI();
    const overlay = document.getElementById('cartOverlay');
    const card = document.getElementById('cartModalCard');
    if (!overlay || !card) return;
    const isOpen = card.classList.toggle('open');
    overlay.classList.toggle('open', isOpen);
    card.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
  }

  function toggleMobileMenu() {
    const drawer = document.getElementById('adMobileDrawer');
    const btn = document.getElementById('adMobileMenuBtn');
    if (!drawer) return;
    const isOpen = drawer.classList.toggle('open');
    drawer.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
    if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  }

  function openSoonModal(title, icon, desc) {
    const modal = document.getElementById('adSoonModal');
    if (!modal) return;
    const t = document.getElementById('adSoonTitle');
    const ic = document.getElementById('adSoonIcon');
    const d = document.getElementById('adSoonDesc');
    if (t) t.textContent = (title || 'Division') + ' — Coming Soon';
    if (ic) ic.textContent = icon || '🚀';
    if (d) d.textContent = desc || '';
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeSoonModal() {
    const modal = document.getElementById('adSoonModal');
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  // ── 5-Role Multi-Portal Login Modal (Customer | CRM | ERP | Admin | Tech) ─
  function openLoginModal(defaultRole) {
    const overlay = document.getElementById('loginModalOverlay');
    const card = document.getElementById('loginModalCard');
    if (!overlay || !card) return;
    switchLoginRole(defaultRole || 'customer');
    overlay.classList.add('open');
    card.classList.add('open');
    card.setAttribute('aria-hidden', 'false');
  }

  function closeLoginModal() {
    const overlay = document.getElementById('loginModalOverlay');
    const card = document.getElementById('loginModalCard');
    if (!overlay || !card) return;
    overlay.classList.remove('open');
    card.classList.remove('open');
    card.setAttribute('aria-hidden', 'true');
  }

  function switchLoginRole(role) {
    const map = {
      customer:   { panel: 'panelCustomer',   btn: 'btnRoleCustomer' },
      crm:        { panel: 'panelCrm',        btn: 'btnRoleCrm' },
      software:   { panel: 'panelSoftware',   btn: 'btnRoleSoftware' },
      admin:      { panel: 'panelAdmin',      btn: 'btnRoleAdmin' },
      technician: { panel: 'panelTechnician', btn: 'btnRoleTech' },
    };
    Object.keys(map).forEach((key) => {
      const p = document.getElementById(map[key].panel);
      const b = document.getElementById(map[key].btn);
      const active = key === role;
      if (p) p.style.display = active ? 'block' : 'none';
      if (b) b.classList.toggle('active', active);
    });
    const modalOtp = document.getElementById('adModalOtpPanel');
    if (modalOtp) {
      modalOtp.setAttribute('data-otp-role', role === 'software' ? 'billing' : role);
    }
  }

  async function handleAuthSubmit(event, role, formEl) {
    event.preventDefault();
    const form = formEl || event.target;
    const cfg = window.ADUniverseConfig || {};
    let identifier = '';
    let password = '';

    if (form && form.querySelector('input[name="identifier"]')) {
      identifier = (form.querySelector('input[name="identifier"]') || {}).value || '';
      password   = (form.querySelector('input[name="password"]') || {}).value || '';
    } else if (role === 'customer') {
      identifier = (document.getElementById('custPhone') || {}).value || '';
      password   = (document.getElementById('custOtp') || {}).value || '';
    } else if (role === 'crm') {
      identifier = (document.getElementById('crmPhone') || {}).value || '';
      password   = (document.getElementById('crmOtp') || {}).value || '';
    } else if (role === 'software') {
      identifier = (document.getElementById('erpUser') || {}).value || '';
      password   = (document.getElementById('erpPass') || {}).value || '';
    } else if (role === 'admin') {
      identifier = (document.getElementById('adminUser') || {}).value || '';
      password   = (document.getElementById('adminPass') || {}).value || '';
    } else if (role === 'technician') {
      identifier = (document.getElementById('techId') || {}).value || '';
      password   = (document.getElementById('techPin') || {}).value || '';
    }

    identifier = identifier.trim();
    password   = password.trim();
    if (!identifier || !password) {
      showToast('Please enter both your username/mobile and password.');
      return false;
    }

    // 1. Live SaaS Bridge Mode (when domain/coexistence SaaS API is explicitly configured)
    if (cfg.portalMode === 'saas_bridge') {
      showToast('Authenticating with AD Universe portal...');
      try {
        const base = cfg.saasDomain ? cfg.saasDomain.replace(/\/+$/, '') : '';
        const csrfRes = await fetch(base + '/api/auth.php?action=csrf', { credentials: 'same-origin' });
        const csrfData = await csrfRes.json();
        const fd = new FormData();
        fd.append('action', 'login');
        fd.append('identifier', identifier);
        fd.append('password', password);
        fd.append('role', role);
        fd.append('csrf_token', csrfData.csrf_token || '');

        const res = await fetch(base + '/api/auth.php', { method: 'POST', body: fd, credentials: 'same-origin' });
        const data = await res.json();

        if (data && data.success && data.redirect) {
          showToast('Login successful! Opening portal...');
          window.setTimeout(() => { window.location.href = data.redirect; }, 350);
        } else {
          showToast((data && data.error) ? data.error : 'Invalid portal credentials.');
        }
      } catch (err) {
        showToast('Unable to reach SaaS portal endpoint.');
      }
      return false;
    }

    // 2. Local WordPress Testing Mode (default — zero external domain required)
    showToast('Signing in locally via WordPress...');
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const fd = new FormData();
      fd.append('action', 'ad_portal_login');
      fd.append('nonce', cfg.loginNonce || '');
      fd.append('identifier', identifier);
      fd.append('password', password);
      fd.append('role', role);
      const ownerInput = form ? form.querySelector('input[name="owner_token"]') : null;
      if (ownerInput && ownerInput.value) {
        fd.append('owner_token', ownerInput.value);
      }
      const compCodeEl = (role === 'owner' || role === 'platform')
        ? null
        : ((form && form.querySelector('input[name="company_code"]')) || document.getElementById('adLoginCompanyCode'));
      if (compCodeEl && compCodeEl.value && compCodeEl.value.trim()) {
        fd.append('company_code', compCodeEl.value.trim());
      }
      const branchCodeEl = (role === 'owner' || role === 'platform')
        ? null
        : ((form && form.querySelector('input[name="branch_code"]')) || document.getElementById('adPortalBranchCode') || document.getElementById('adLoginBranchCode'));
      if (branchCodeEl && branchCodeEl.value && branchCodeEl.value.trim()) {
        fd.append('branch_code', branchCodeEl.value.trim());
      }

      const res = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const payload = await res.json();
      const data = (payload && payload.data) ? payload.data : payload;

      if (payload && payload.success && data && data.redirect) {
        showToast(data.message || 'Login successful! Redirecting...');
        window.setTimeout(() => { window.location.href = data.redirect; }, 350);
      } else {
        showToast((data && data.message) ? data.message : 'Invalid WordPress username or password.');
      }
    } catch (err) {
      showToast('Local WordPress login failed. Please check credentials.');
    }
    return false;
  }

  // ── Doorstep Service Form Submission ─────────────────────────────────────
  function getOptionalPosition() {
    return new Promise((resolve) => {
      if (!navigator.geolocation) {
        resolve(null);
        return;
      }
      navigator.geolocation.getCurrentPosition(
        (pos) => resolve(pos),
        () => resolve(null),
        { enableHighAccuracy: true, timeout: 5000, maximumAge: 60000 }
      );
    });
  }

  async function submitServiceBooking(event) {
    event.preventDefault();
    const form = event.target;
    const cfg = window.ADUniverseConfig || {};
    const submitBtn = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('.ad-booking-feedback');

    if (feedback) {
      feedback.textContent = '';
      feedback.className = 'ad-booking-feedback';
      feedback.style.display = 'none';
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.dataset.origLabel = submitBtn.textContent;
      submitBtn.textContent = 'Saving Complaint...';
    }

    try {
      const gps = await getOptionalPosition();
      const fd = new FormData(form);
      fd.set('action', 'ad_submit_service');
      if (cfg.bookingNonce) {
        fd.set('nonce', cfg.bookingNonce);
      }
      if (gps && gps.coords) {
        fd.set('lat', String(gps.coords.latitude));
        fd.set('lng', String(gps.coords.longitude));
      }

      const endpoint = cfg.ajaxUrl || form.getAttribute('action') || '';
      const res = await fetch(endpoint, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      });
      const data = await res.json();

      if (!data || !data.success) {
        const msg = (data && data.data && data.data.message) ? data.data.message : 'Unable to save service booking.';
        throw new Error(msg);
      }

      const okMsg = (data.data && data.data.message) ? data.data.message : 'Service ticket booked successfully!';
      if (feedback) {
        feedback.textContent = okMsg;
        feedback.className = 'ad-booking-feedback success';
        feedback.style.display = 'block';
      }
      showToast(okMsg);
      form.reset();
    } catch (err) {
      const errMsg = err && err.message ? err.message : 'Network error occurred.';
      if (feedback) {
        feedback.textContent = errMsg;
        feedback.className = 'ad-booking-feedback error';
        feedback.style.display = 'block';
      }
      showToast(errMsg);
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = submitBtn.dataset.origLabel || 'Book Doorstep Service Ticket';
      }
    }
    return false;
  }

  document.addEventListener('DOMContentLoaded', () => {
    syncWishlistButtons();
    syncJsCartUI();
    if (window.ADERP && window.ADERP.initTechSilentTracker) {
      window.ADERP.initTechSilentTracker();
    }
    if (window.ADERP && window.ADERP.renderServicesCalendar) {
      window.ADERP.renderServicesCalendar();
    }
    if (document.getElementById('adCustPwaShell') || document.getElementById('adCustPwaAuthShell')) {
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/?ad_pwa=customer-sw', { scope: '/' }).catch(() => {});
      }
      window.addEventListener('beforeinstallprompt', (ev) => {
        ev.preventDefault();
        window._adCustInstallPrompt = ev;
        const ib = document.getElementById('adCustPwaInstallBtn');
        if (ib) ib.hidden = false;
      });
      const selfCid = (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) ? window.AD_CUSTOMER_ROW.id : 0;
      if (selfCid && window.ADERP && window.ADERP.renderCustomerAddressesBox) {
        window.ADERP.renderCustomerAddressesBox('adCustPortalAddressesBox', selfCid);
        window.ADERP.onCustBookAddressChange((document.getElementById('adCustBookAddrSelect') || {}).value || 0);
      }
    }
    if (document.getElementById('adTechPwaShell') || document.getElementById('adTechPwaAuthShell')) {
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/?ad_pwa=tech-sw', { scope: '/' }).catch(() => {});
      }
      window.addEventListener('beforeinstallprompt', (ev) => {
        ev.preventDefault();
        window._adTechInstallPrompt = ev;
        const ib = document.getElementById('adTechPwaInstallBtn');
        if (ib) ib.hidden = false;
      });
    }
    try {
      const savedNav = window.sessionStorage ? window.sessionStorage.getItem('ad_reopen_subpane') : '';
      if (savedNav && window.ADERP && window.ADERP.switchSubPane) {
        window.sessionStorage.removeItem('ad_reopen_subpane');
        const parts = JSON.parse(savedNav);
        if (parts && parts.tab && document.getElementById('erpTab_' + parts.tab)) {
          window.ADERP.switchSubPane(parts.tab, parts.pane || '', null, parts.subarg || '');
        }
      }
    } catch (e) {}

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const cartCard = document.getElementById('cartModalCard');
        if (cartCard && cartCard.classList.contains('open')) toggleCartDrawer();
        const loginCard = document.getElementById('loginModalCard');
        if (loginCard && loginCard.classList.contains('open')) closeLoginModal();
        const mobileDrawer = document.getElementById('adMobileDrawer');
        if (mobileDrawer && mobileDrawer.classList.contains('open')) toggleMobileMenu();
        closeSoonModal();
      }
    });

    if (window.jQuery) {
      window.jQuery(document.body).on('added_to_cart removed_from_cart wc_fragments_refreshed', () => {
        showToast('Bag updated');
      });
    }
  });

  window.ADERP = {
    switchTab(tabId, btn) {
      if (document.getElementById('adCustPwaShell')) {
        if (tabId === 'overview' || tabId === 'home') return this.openCustPwaTab('home', null, btn);
        if (tabId === 'billing' || tabId === 'bills' || tabId === 'pay-bills' || tabId === 'pay' || tabId === 'invoices') return this.openCustPwaTab('bills', null, btn);
        if (tabId === 'tickets' || tabId === 'jobs') return this.openCustPwaTab('tickets', null, btn);
        if (tabId === 'notifications' || tabId === 'alerts') return this.openCustPwaTab('notifications', null, btn);
        if (tabId === 'appliances' || tabId === 'appliance-history' || tabId === 'appliance_history') return this.openCustPwaTab('appliance_history', null, btn);
        if (tabId === 'book' || tabId === 'new-service') return this.openCustPwaTab('book', 'complaint', btn);
        if (tabId === 'profile' || tabId === 'account') return this.openCustPwaTab('profile', null, btn);
        return this.openCustPwaTab('complaints', null, btn);
      }
      if (document.getElementById('adTechPwaShell')) {
        if (tabId === 'tech_commission') return this.openTechPwaTab('commission', btn);
        if (tabId === 'inventory' || tabId === 'stock') return this.openTechPwaTab('stock', btn);
        return this.openTechPwaTab('jobs', btn);
      }
      const panel = document.getElementById('erpTab_' + tabId);
      if (!panel) return;
      const activeButtons = [...document.querySelectorAll('[data-erp-tab="' + tabId + '"]')];
      const menuButton = btn?.classList.contains('ad-erp-tab-btn')
        ? btn
        : activeButtons.find((button) => button.classList.contains('ad-erp-tab-btn') && !button.dataset.erpAnchor);
      document.querySelectorAll('[data-erp-tab]').forEach((button) => {
        const active = button === menuButton || (activeButtons.includes(button) && !button.classList.contains('ad-erp-tab-btn'));
        button.classList.toggle('active', active);
        if (active) button.setAttribute('aria-current', 'page');
        else button.removeAttribute('aria-current');
      });
      document.querySelectorAll('.ad-erp-panel.active').forEach((current) => current.classList.remove('active'));
      panel.classList.add('active');
      const crumb = document.getElementById('adPortalCrumb');
      if (crumb && (menuButton || btn)) {
        const source = menuButton || btn;
        const label = source.querySelector('.pub-nav-label') || source;
        const original = label.getAttribute('data-ad-orig') || label.getAttribute('data-i18n-orig') || label.textContent.trim();
        crumb.setAttribute('data-i18n-orig', original);
        crumb.textContent = (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') ? window.ADUniverseI18n.t(original) : original;
      }
      const group = menuButton?.closest('details');
      if (group) group.open = true;
      toggleLeftRail(false);
      if ((tabId === 'dispatch' || tabId === 'jobs') && window.AD_DISPATCH_LIVE_UPDATE && typeof window.AD_DISPATCH_LIVE_UPDATE.syncNow === 'function') {
        window.AD_DISPATCH_LIVE_UPDATE.syncNow(true);
      }
      if (btn) {
        const anchor = document.getElementById(btn.dataset.erpAnchor || '');
        if (anchor) {
          anchor.focus({ preventScroll: true });
          anchor.scrollIntoView({ block: 'start' });
        } else {
          window.scrollTo(0, 0);
        }
      }
    },
    clickDispatchKpi(stage, btn) {
      if (stage === 'services') {
        this.switchSubPane('services', 'adSvcPaneCalendar');
        return;
      }
      const board = document.getElementById('erpTab_dispatch');
      const today = (board && board.getAttribute('data-today')) || '';
      const mapStage = {
        all: 'all',
        today: 'all',
        new: 'New',
        assigned: 'Assigned',
        working: 'In Repair',
        otp: 'Work Completed',
        done: 'Completed',
        sla: 'Completed'
      };
      const chipVal = mapStage[stage] || 'all';
      const searchIn = document.getElementById('adDispatchComplaintSearch');
      const areaSel = document.getElementById('adDispatchCmpAreaFilter');
      const catSel = document.getElementById('adDispatchCmpCatFilter');
      const fromEl = document.getElementById('adDispatchCmpFromFilter');
      const toEl = document.getElementById('adDispatchCmpToFilter');
      if (searchIn) searchIn.value = '';
      if (areaSel) { areaSel.value = ''; if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(areaSel); }
      if (catSel) { catSel.value = ''; if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(catSel); }
      if (fromEl) fromEl.value = stage === 'today' ? today : '';
      if (toEl) toEl.value = stage === 'today' ? today : '';
      document.querySelectorAll('.ad-dispatch-complaints-chips .cat-chip').forEach((c) => {
        c.classList.toggle('active', c.getAttribute('data-dispatch-cmp-status') === chipVal);
      });
      document.querySelectorAll('.ad-dispatch-kpis .ad-dispatch-kpi').forEach((k) => k.classList.remove('active'));
      if (btn) btn.classList.add('active');
      this.applyDispatchBottomMultiFilter();
      const cmpSec = document.getElementById('adDispatchComplaints');
      if (cmpSec) cmpSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
    filterCustomerDirStatus(mode) {
      const m = String(mode || 'all');
      document.querySelectorAll('#adCustomer360Table tbody tr').forEach((tr) => {
        const isInactive = tr.classList.contains('is-deactivated-row');
        tr.hidden = (m === 'active' && isInactive);
      });
    },
    openComplaints(filterArg) {
      const targetTab = document.getElementById('erpTab_jobs') ? 'jobs' : 'crm';
      const isObj = typeof filterArg === 'object' && filterArg !== null;
      const statusVal = isObj ? (filterArg.status || 'all') : (filterArg || 'all');
      const queryVal = isObj ? (filterArg.query || '') : '';
      const areaVal = isObj ? String(filterArg.area || '').toLowerCase() : '';
      const catVal = isObj ? String(filterArg.category || '').toLowerCase() : '';
      const fromVal = isObj ? (filterArg.from || '') : '';
      const toVal = isObj ? (filterArg.to || '') : '';
      if (targetTab === 'jobs' && this.openJobsMode) {
        this.openJobsMode('list');
      } else {
        const navBtn = document.querySelector('.ad-portal-rail [data-erp-tab="' + targetTab + '"]');
        this.switchTab(targetTab, navBtn);
        if (targetTab === 'crm' && this.openCrmMode) this.openCrmMode('directory');
      }
      const qInp = document.getElementById('adJobsQueueSearchInput') || document.querySelector('#erpTab_' + targetTab + ' [oninput*="adFilterJobsQuery"]');
      if (qInp) qInp.value = queryVal;
      const aSel = document.getElementById('adJobsAreaFilter');
      if (aSel) { aSel.value = areaVal; if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(aSel); }
      const cSel = document.getElementById('adJobsCatFilter');
      if (cSel) { cSel.value = catVal; if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(cSel); }
      const fInp = document.getElementById('adJobsFromDate');
      const tInp = document.getElementById('adJobsToDate');
      if (fInp) fInp.value = fromVal;
      if (tInp) tInp.value = toVal;
      const normStatus = (statusVal === 'Completed') ? 'Closed' : statusVal;
      if (window.adFilterJobsTable) {
        const chip = document.querySelector('#erpTab_' + targetTab + ' [data-job-filter="' + normStatus + '"]') || document.querySelector('#erpTab_' + targetTab + ' [data-job-filter="' + statusVal + '"]');
        window.adFilterJobsTable(statusVal, chip || null);
      }
      const head = document.getElementById('adJobQueueHeading');
      if (head) head.scrollIntoView({ block: 'start' });
    },
    openCrmMode(mode, preselectOrBtn) {
      if (document.getElementById('adCustPwaShell')) {
        if (mode === 'ticket') return this.openCustPwaTab('book', 'complaint');
        if (mode === 'appliance') return this.openCustPwaTab('book', 'appliance');
        if (mode === 'cust_addresses') return this.openCustPwaTab('profile', 'addresses');
        return this.openCustPwaTab('track', 'complaints');
      }
      const panel = document.getElementById('erpTab_crm');
      if (!panel) return;
      if (!panel.classList.contains('active')) {
        this.switchTab('crm', document.querySelector('.ad-portal-rail [data-erp-tab="crm"][data-erp-pane="adCrmPaneDirectory"]') || document.querySelector('.ad-portal-rail [data-erp-tab="crm"]'));
      }
      const paneMap = {
        directory: ['adCrmPaneDirectory', 'adCrmPaneQueue'],
        customer: ['adCrmPaneCustomer'],
        edit_customer: ['adCrmPaneEditCustomer'],
        credentials: ['adCrmPaneCredentials'],
        appliance: ['adCrmPaneAppliance'],
        edit_appliance: ['adCrmPaneEditAppliance'],
        appliance_list: ['adCrmPaneApplianceList'],
        bulk_csv: ['adCrmPaneBulkCsv'],
        cust_addresses: ['adCrmPaneCustAddresses'],
        ticket: ['adCrmPaneTicket']
      };
      const showIds = paneMap[mode] || paneMap.directory;
      panel.querySelectorAll('.ad-crm-pane, .ad-subpane').forEach((p) => {
        const show = showIds.includes(p.id);
        p.hidden = !show;
        p.classList.toggle('active', show);
      });
      panel.querySelectorAll('.ad-submode-btn[data-crm-mode]').forEach((b) => {
        b.classList.toggle('active', b.getAttribute('data-crm-mode') === mode);
      });
      const firstId = showIds[0];
      const railMatch = document.querySelector('.ad-portal-rail [data-erp-tab="crm"][data-erp-pane="' + firstId + '"]');
      if (railMatch) {
        document.querySelectorAll('.ad-portal-rail .ad-erp-tab-btn').forEach((b) => {
          b.classList.toggle('active', b === railMatch);
          if (b === railMatch) b.setAttribute('aria-current', 'page');
          else b.removeAttribute('aria-current');
        });
        const det = railMatch.closest('details');
        if (det) det.open = true;
      }
      if (mode === 'customer') {
        const nm = document.getElementById('aduCustomerName');
        if (nm) window.setTimeout(() => nm.focus(), 40);
      } else if (mode === 'appliance') {
        if (typeof preselectOrBtn === 'number' || (typeof preselectOrBtn === 'string' && /^\d+$/.test(preselectOrBtn))) {
          const sel = document.querySelector('#adCrmPaneAppliance select[name="customer_id"]');
          if (sel) {
            sel.value = String(preselectOrBtn);
            if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
          }
          this.populateCustomerAddressesSelect(preselectOrBtn, 'adAddAppAddrSelect');
        } else {
          const sel = document.querySelector('#adCrmPaneAppliance select[name="customer_id"]');
          if (sel && sel.value) this.populateCustomerAddressesSelect(sel.value, 'adAddAppAddrSelect');
        }
        const custSelfAddr = document.getElementById('adCustAppAddrSelect');
        if (custSelfAddr && window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) {
          this.populateCustomerAddressesSelect(window.AD_CUSTOMER_ROW.id, 'adCustAppAddrSelect');
        }
      } else if (mode === 'edit_customer' && (typeof preselectOrBtn === 'number' || (typeof preselectOrBtn === 'string' && /^\d+$/.test(preselectOrBtn)))) {
        this.populateEditCustomer(preselectOrBtn);
      } else if (mode === 'credentials' && (typeof preselectOrBtn === 'number' || (typeof preselectOrBtn === 'string' && /^\d+$/.test(preselectOrBtn)))) {
        this.populateCustomerCredInfo(preselectOrBtn);
      } else if (mode === 'cust_addresses') {
        const selfCid = (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) ? window.AD_CUSTOMER_ROW.id : 0;
        this.renderCustomerAddressesBox('adCustPortalAddressesBox', selfCid);
        if (typeof window.adInitLocationCascades === 'function') window.adInitLocationCascades();
      } else if (mode === 'ticket') {
        const selfCid = (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) ? window.AD_CUSTOMER_ROW.id : 0;
        if (selfCid) this.populateCustomerAddressesSelect(selfCid, 'adCustBookAddrSelect');
        this.onCustBookAddressChange((document.getElementById('adCustBookAddrSelect') || {}).value || 0);
      }
      window.scrollTo(0, 0);
    },
    openJobsMode(mode, preselectOrBtn) {
      const panel = document.getElementById('erpTab_jobs');
      if (!panel) return;
      if (!panel.classList.contains('active')) {
        this.switchTab('jobs', document.querySelector('.ad-portal-rail [data-erp-tab="jobs"][data-erp-pane="adJobsPaneList"]') || document.querySelector('.ad-portal-rail [data-erp-tab="jobs"]'));
      }
      const paneMap = {
        list: ['adJobsPaneList'],
        create: ['adJobsPaneCreate'],
        inbox: ['adJobsPaneInbox']
      };
      const showIds = paneMap[mode] || paneMap.list;
      panel.querySelectorAll('.ad-jobs-pane, .ad-subpane').forEach((p) => {
        const show = showIds.includes(p.id);
        p.hidden = !show;
        p.classList.toggle('active', show);
      });
      panel.querySelectorAll('.ad-submode-btn[data-jobs-mode]').forEach((b) => {
        b.classList.toggle('active', b.getAttribute('data-jobs-mode') === mode);
      });
      const firstId = showIds[0];
      const railMatch = document.querySelector('.ad-portal-rail [data-erp-tab="jobs"][data-erp-pane="' + firstId + '"]');
      if (railMatch) {
        document.querySelectorAll('.ad-portal-rail .ad-erp-tab-btn').forEach((b) => {
          b.classList.toggle('active', b === railMatch);
          if (b === railMatch) b.setAttribute('aria-current', 'page');
          else b.removeAttribute('aria-current');
        });
        const det = railMatch.closest('details');
        if (det) det.open = true;
      }
      if (mode === 'create' && (typeof preselectOrBtn === 'number' || (typeof preselectOrBtn === 'string' && /^\d+$/.test(preselectOrBtn)))) {
        const sel = document.querySelector('#adJobsPaneCreate select[name="customer_id"]');
        if (sel) {
          sel.value = String(preselectOrBtn);
          sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }
      window.scrollTo(0, 0);
    },
    openMastersMode(mode, subFilter) {
      const panel = document.getElementById('erpTab_masters');
      if (!panel) return;
      if (!panel.classList.contains('active')) {
        this.switchTab('masters', document.querySelector('.ad-portal-rail [data-erp-tab="masters"]'));
      }
      const paneMap = {
        crm: 'adMastersPaneCrm',
        amc_plan: 'adMastersPaneCrm',
        products: 'adMastersPaneProducts',
        locations: 'adMastersPaneLocations',
        cityarea: 'adMastersPaneCityArea',
        csv: 'adMastersPaneCsv'
      };
      const showId = paneMap[mode] || 'adMastersPaneCrm';
      panel.querySelectorAll('.ad-masters-pane').forEach((p) => {
        const show = p.id === showId;
        p.hidden = !show;
        p.classList.toggle('active', show);
      });
      panel.querySelectorAll('.ad-submode-btn[data-masters-mode]').forEach((b) => {
        b.classList.toggle('active', b.getAttribute('data-masters-mode') === mode);
      });
      if (mode === 'amc_plan') {
        this.onMasterTypeChange('amc_plan');
      } else if (mode === 'crm' && typeof subFilter === 'string' && subFilter) {
        this.onMasterTypeChange(subFilter);
      }
    },
    switchSubPane(tabId, paneId, btn, subArg) {
      this.switchTab(tabId, btn);
      const panel = document.getElementById('erpTab_' + tabId);
      if (!panel) return;
      if (paneId) {
        panel.querySelectorAll('.ad-subpane, .ad-crm-pane, .ad-jobs-pane, .ad-masters-pane').forEach((p) => {
          const show = p.id === paneId;
          p.hidden = !show;
          p.classList.toggle('active', show);
        });
      }
      if (btn) {
        document.querySelectorAll('.ad-portal-rail .ad-erp-tab-btn').forEach((b) => {
          const on = b === btn;
          b.classList.toggle('active', on);
          if (on) b.setAttribute('aria-current', 'page');
          else b.removeAttribute('aria-current');
        });
        const det = btn.closest('details');
        if (det) det.open = true;
      }
      if (tabId === 'crm') {
        const rev = {
          adCrmPaneDirectory: 'directory', adCrmPaneCustomer: 'customer',
          adCrmPaneEditCustomer: 'edit_customer', adCrmPaneCredentials: 'credentials',
          adCrmPaneAppliance: 'appliance', adCrmPaneEditAppliance: 'edit_appliance',
          adCrmPaneApplianceList: 'appliance_list', adCrmPaneTicket: 'ticket',
          adCrmPaneCustAddresses: 'cust_addresses'
        };
        const m = rev[paneId];
        if (m) {
          panel.querySelectorAll('.ad-submode-btn[data-crm-mode]').forEach((b) => {
            b.classList.toggle('active', b.getAttribute('data-crm-mode') === m);
          });
        }
      } else if (tabId === 'services') {
        panel.querySelectorAll('.ad-submode-btn[data-svc-mode]').forEach((b) => {
          b.classList.toggle('active', b.getAttribute('data-svc-mode') === paneId);
        });
        if (paneId === 'adSvcPaneCalendar') {
          this.renderServicesCalendar();
        }
      } else if (tabId === 'jobs') {
        const revJ = { adJobsPaneList: 'list', adJobsPaneCreate: 'create', adJobsPaneInbox: 'inbox' };
        const jm = revJ[paneId];
        if (jm) {
          panel.querySelectorAll('.ad-submode-btn[data-jobs-mode]').forEach((b) => {
            b.classList.toggle('active', b.getAttribute('data-jobs-mode') === jm);
          });
        }
      } else if (tabId === 'manufacturing') {
        panel.querySelectorAll('.ad-submode-btn[data-mfg-mode]').forEach((b) => {
          b.classList.toggle('active', b.getAttribute('data-mfg-mode') === paneId);
        });
      } else if (tabId === 'masters') {
        const revM = { adMastersPaneCrm: 'crm', adMastersPaneProducts: 'products', adMastersPaneLocations: 'locations', adMastersPaneCityArea: 'cityarea', adMastersPaneCsv: 'csv' };
        const mm = (paneId === 'adMastersPaneCrm' && subArg === 'amc_plan') ? 'amc_plan' : revM[paneId];
        if (mm) {
          panel.querySelectorAll('.ad-submode-btn[data-masters-mode]').forEach((b) => {
            b.classList.toggle('active', b.getAttribute('data-masters-mode') === mm);
          });
        }
        if (paneId === 'adMastersPaneCrm' && subArg) {
          this.onMasterTypeChange(subArg);
        }
      }
      window.scrollTo(0, 0);
    },
    onMasterTypeChange(masterType) {
      const m = String(masterType || 'all').trim();
      const sel = document.getElementById('adMasterTypeSelect');
      if (sel && m !== 'all' && sel.value !== m) {
        if (this._setSelectSafe) this._setSelectSafe(sel, m);
        else sel.value = m;
      }
      const toggleBox = (id, show) => {
        const box = document.getElementById(id);
        if (!box) return;
        box.hidden = !show;
        box.querySelectorAll('input, select, textarea').forEach((el) => {
          el.disabled = !show;
        });
      };
      toggleBox('adMasterAmcMetaFields', m === 'amc_plan');
      toggleBox('adMasterPromoMetaFields', m === 'promo_banner');
      this.filterMasterRows(m);
    },
    async saveMasterProductRow(itemId, btn) {
      const tr = btn ? btn.closest('tr') : document.querySelector('#adMastersProductsTable tr[data-master-inv-id="' + Number(itemId) + '"]');
      if (!tr) return;
      const cat = tr.querySelector('.ad-mi-cat')?.value || 'RO Purifier';
      const brand = tr.querySelector('.ad-mi-brand')?.value || 'AD Universe';
      const desc = tr.querySelector('.ad-mi-desc')?.value || '';
      const wm = Number(tr.querySelector('.ad-mi-wm')?.value || 0);
      const wf = tr.querySelector('.ad-mi-wf')?.value || '';
      const price = Number(tr.querySelector('.ad-mi-price')?.value || 0);
      const res = await this.callNoReload('update_inventory', {
        item_id: Number(itemId),
        category: cat,
        brand: brand,
        description: desc,
        default_warranty_months: wm,
        default_warranty_frequency: wf,
        selling_price: price
      });
      if (res && res.success) {
        const invItem = (window.AD_INVENTORY_INDEX || []).find((it) => Number(it.id) === Number(itemId));
        if (invItem) {
          invItem.category = cat;
          invItem.brand = brand;
          invItem.description = desc;
          invItem.defaultWarrantyMonths = wm;
          invItem.defaultWarrantyFrequency = wf;
          invItem.sellingPrice = price;
        }
        document.querySelectorAll('#adBillItemSelect option[value="' + Number(itemId) + '"]').forEach((opt) => {
          opt.setAttribute('data-cat', cat);
          opt.setAttribute('data-brand', brand);
          opt.setAttribute('data-wmonths', String(wm));
          opt.setAttribute('data-wfreq', wf);
          opt.setAttribute('data-price', String(price));
        });
      }
    },
    onAmcPlanChange(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      if (!opt || !opt.value || opt.value === '0') return;
      this._setSelectSafe(document.getElementById('adAmcPlanNameInp'), opt.getAttribute('data-name') || '');
      this._setSelectSafe(document.getElementById('adAmcAmountInp'), opt.getAttribute('data-amount') || '3499');
      this._setSelectSafe(document.getElementById('adAmcDurationSel'), opt.getAttribute('data-duration') || '12');
      this._setSelectSafe(document.getElementById('adAmcFreqSel'), opt.getAttribute('data-freq') || 'Quarterly');
      this._setSelectSafe(document.getElementById('adAmcPlanFeaturesInp'), opt.getAttribute('data-features') || '');
      this._setSelectSafe(document.getElementById('adAmcPlanDescInp'), opt.getAttribute('data-desc') || '');
    },
    onAmcCustomerChange(customerId) {
      const cid = Number(customerId || 0);
      this.populateCustomerAddressesSelect(cid, 'adAmcAddrSelect', 0);
      const appSel = document.getElementById('adAmcApplianceSelect');
      if (!appSel) return;
      appSel.innerHTML = '<option value="0">Select Customer Appliance (Optional)...</option>';
      (window.AD_APPLIANCE_INDEX || []).filter((a) => Number(a.customerId) === cid && a.isActive).forEach((a) => {
        const opt = document.createElement('option');
        opt.value = String(a.id);
        opt.setAttribute('data-cat', a.category || 'RO Purifier');
        opt.setAttribute('data-model', a.label || a.modelName || '');
        opt.setAttribute('data-addr', String(a.addressId || 0));
        opt.textContent = (a.label || a.modelName) + (a.addressLabel ? (' [' + a.addressLabel + ']') : '');
        appSel.appendChild(opt);
      });
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(appSel);
    },
    onAmcApplianceChange(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      if (!opt || !opt.value || opt.value === '0') return;
      const cat = opt.getAttribute('data-cat') || '';
      const mod = opt.getAttribute('data-model') || '';
      const aid = opt.getAttribute('data-addr') || '0';
      if (cat) this._setSelectSafe(document.getElementById('adAmcCatSelect'), cat);
      if (mod) this._setSelectSafe(document.getElementById('adAmcProductSelect'), mod);
      if (Number(aid) > 0) this._setSelectSafe(document.getElementById('adAmcAddrSelect'), aid);
    },
    onBillCustomerChange(customerId) {
      const cid = Number(customerId || 0);
      const appSel = document.getElementById('adBillAppSelect');
      if (!appSel) return;
      appSel.innerHTML = '<option value="0">Select Customer Appliance (or auto-register below)</option>';
      (window.AD_APPLIANCE_INDEX || []).filter((a) => Number(a.customerId) === cid && a.isActive).forEach((a) => {
        const opt = document.createElement('option');
        opt.value = String(a.id);
        opt.textContent = (a.label || a.modelName) + (a.addressLabel ? (' [' + a.addressLabel + ']') : '');
        appSel.appendChild(opt);
      });
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(appSel);
    },
    onBillProductSelect(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      if (!opt || !opt.value || opt.value === '0') return;
      const name = opt.getAttribute('data-name') || '';
      const cat = opt.getAttribute('data-cat') || 'RO Purifier';
      const price = opt.getAttribute('data-price') || '0';
      const wm = Number(opt.getAttribute('data-wmonths') || 0);
      const wf = opt.getAttribute('data-wfreq') || (wm > 0 ? 'Quarterly' : '');
      this._setSelectSafe(document.getElementById('adBillItemNameInp'), name);
      this._setSelectSafe(document.getElementById('adBillCatSelect'), cat);
      this._setSelectSafe(document.getElementById('adBillPriceInp'), price);
      this._setSelectSafe(document.getElementById('adBillWarrantyMonths'), String(wm));
      this._setSelectSafe(document.getElementById('adBillWarrantyFreq'), wf);
      const chk = document.getElementById('adBillWarrantyEnableChk');
      if (chk) chk.checked = wm > 0;
    },
    filterMasterRows(masterType) {
      const m = String(masterType || 'all').trim();
      const sel = document.getElementById('adMasterTypeSelect');
      if (sel && m && m !== 'all' && Array.from(sel.options).some((o) => o.value === m) && sel.value !== m) {
        sel.value = m;
      }
      if (sel && window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      const head = document.getElementById('adMasterCrmHeading');
      if (head && sel) {
        const opt = Array.from(sel.options).find((o) => o.value === m);
        head.textContent = (m === 'all' || !opt) ? 'All CRM & Service Masters Directory' : (opt.textContent + ' — Master Setup');
      }
      document.querySelectorAll('#adMastersTable tbody tr[data-master-type]').forEach((tr) => {
        const t = tr.getAttribute('data-master-type') || '';
        tr.hidden = (m !== '' && m !== 'all' && t !== m);
      });
    },
    openEditCustomer(customerId) {
      this.openCrmMode('edit_customer');
      this.populateEditCustomer(customerId);
    },
    populateEditCustomer(customerId) {
      const cid = Number(customerId || 0);
      const form = document.getElementById('adEditCustomerForm');
      const sel = document.getElementById('adEditCustSelect');
      if (sel && cid > 0 && String(sel.value) !== String(cid)) {
        sel.value = String(cid);
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      }
      const cust = (window.AD_CUSTOMER_INDEX || []).find((c) => Number(c.id) === cid);
      if (form && cust) {
        const setVal = (nm, val) => { const el = form.elements.namedItem(nm); if (el) el.value = val != null ? String(val) : ''; };
        setVal('full_name', cust.name || '');
        setVal('mobile', cust.mobile || '');
        setVal('email', cust.email || '');
        setVal('contact_person', cust.contactPerson || '');
        setVal('gstin', cust.gstin || '');
        setVal('credit_limit', cust.creditLimit != null ? cust.creditLimit : 0);
        setVal('credit_days', cust.creditDays != null ? cust.creditDays : 0);
        setVal('address', cust.address || '');
        setVal('site_details', cust.siteDetails || '');
        setVal('transport_info', cust.transportInfo || '');
        const actCb = form.elements.namedItem('is_active');
        if (actCb) actCb.checked = !!cust.isActive;
        if (typeof form._adLocSetValues === 'function') {
          form._adLocSetValues({
            country: cust.country || 'India',
            state: cust.stateName || 'Gujarat',
            city: cust.city || 'Vadodara',
            area: cust.area || '',
            pincode: cust.pincode || ''
          });
        }
      }
      this.renderCustomerAddressesBox('adEditCustAddressesBox', cid);
      this.renderEditCustomerAppliances(cid);
    },
    renderEditCustomerAppliances(customerId) {
      const box = document.getElementById('adEditCustAppsBox');
      if (!box) return;
      const cid = Number(customerId || 0);
      if (!cid) {
        box.innerHTML = '';
        return;
      }
      const esc = (v) => String(v == null ? '' : v).replace(/[<>&"]/g, (ch) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[ch]));
      const apps = (window.AD_APPLIANCE_INDEX || [])
        .filter((a) => Number(a.customerId) === cid)
        .sort((a, b) => (Number(b.isActive ? 1 : 0) - Number(a.isActive ? 1 : 0)) || (Number(b.id) - Number(a.id)));
      const rows = apps.length
        ? apps.map((a) => {
            const act = !!a.isActive;
            return '<tr data-appliance-id="' + Number(a.id) + '" data-active="' + (act ? '1' : '0') + '" class="' + (act ? '' : 'is-deactivated-row') + '">' +
              '<td><strong>' + esc(a.label || (a.brand + ' ' + a.modelName)) + '</strong></td>' +
              '<td>' + esc(a.category || '') + '<br><small>S/N: ' + esc(a.serial || '—') + '</small></td>' +
              '<td>' + esc(a.warrantyUntil || '—') + '</td>' +
              '<td class="ad-app-status-cell"><span class="ad-status-pill">' + (act ? 'Active' : 'Deactivated') + '</span></td>' +
              '<td style="display:flex;gap:6px;flex-wrap:wrap;">' +
                '<button type="button" class="cat-chip active" onclick="ADERP.openEditAppliance(' + Number(a.id) + ')">Edit</button>' +
                '<button type="button" class="cat-chip ad-app-toggle-btn" onclick="ADERP.toggleApplianceStatus(' + Number(a.id) + ', this)">' + (act ? 'Deactivate' : 'Activate') + '</button>' +
              '</td></tr>';
          }).join('')
        : '<tr><td colspan="5">No appliances registered for this customer yet.</td></tr>';
      box.innerHTML = '<div class="ad-subbox">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">' +
          '<h3 style="margin:0;">Customer Registered Appliances (Active First, Deactivated Below)</h3>' +
          '<button type="button" class="cat-chip active" onclick="ADERP.openCrmMode(\'appliance\', ' + cid + ')">+ Add Appliance</button>' +
        '</div>' +
        '<div class="ad-table-scroll"><table class="ad-erp-table"><thead><tr><th>Appliance</th><th>Category &amp; Serial</th><th>Warranty</th><th>Status</th><th>Actions</th></tr></thead><tbody>' + rows + '</tbody></table></div></div>';
    },
    openCustomerCredentials(customerId) {
      this.openCrmMode('credentials');
      if (customerId) this.populateCustomerCredInfo(customerId);
    },
    populateCustomerCredInfo(customerId) {
      const cid = Number(customerId || 0);
      const sel = document.getElementById('adCredCustSelect');
      if (sel && cid > 0 && String(sel.value) !== String(cid)) {
        sel.value = String(cid);
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      }
      const cust = (window.AD_CUSTOMER_INDEX || []).find((c) => Number(c.id) === cid);
      const un = document.getElementById('adCredUsernameInput');
      const em = document.getElementById('adCredEmailInput');
      const box = document.getElementById('adCredResultBox');
      if (box) box.hidden = true;
      if (cust) {
        const mobLogin = String(cust.mobile || '').replace(/\D+/g, '').slice(-10);
        const curLogin = String(cust.portalLogin || '');
        if (un) un.value = (curLogin && !/^cus/i.test(curLogin)) ? curLogin : (mobLogin.length >= 10 ? mobLogin : curLogin);
        if (em) em.value = cust.email || '';
      }
    },
    generateRandomPassword(inputId) {
      const inp = document.getElementById(inputId);
      if (!inp) return;
      const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
      let out = 'ADu#';
      for (let i = 0; i < 6; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
      inp.value = out;
    },
    async submitCustomerCredentials(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'set_customer_credentials');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      const box = document.getElementById('adCredResultBox');
      if (res && res.credentials && box) {
        const cr = res.credentials;
        const idxCust = (window.AD_CUSTOMER_INDEX || []).find((c) => Number(c.id) === Number(cr.customer_id));
        if (idxCust) idxCust.portalLogin = cr.username;
        const esc = (v) => String(v == null ? '' : v).replace(/[<>&"]/g, (ch) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[ch]));
        box.hidden = false;
        box.innerHTML = '<h4 style="margin:0 0 8px;">Customer Login Ready</h4>' +
          '<p style="margin:4px 0;"><strong>Portal URL:</strong> <code>' + esc(cr.login_url) + '</code></p>' +
          '<p style="margin:4px 0;"><strong>Username / ID:</strong> <code>' + esc(cr.username) + '</code> &nbsp; <strong>Password:</strong> <code>' + esc(cr.password) + '</code></p>' +
          '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">' +
            '<button type="button" class="cat-chip active" id="adCredCopyBtn">Copy ID &amp; Password</button>' +
            (cr.whatsapp_url ? '<a class="detail-buy-button compact-pill" target="_blank" rel="noopener noreferrer" href="' + esc(cr.whatsapp_url) + '"><i class="fa-brands fa-whatsapp"></i> Send on WhatsApp</a>' : '') +
          '</div>';
        const copyBtn = document.getElementById('adCredCopyBtn');
        if (copyBtn) copyBtn.addEventListener('click', () => window.ADUniverseUI && ADUniverseUI.copyText(cr.whatsapp_text));
      }
      return false;
    },
    openEditAppliance(appId) {
      this.openCrmMode('edit_appliance');
      this.populateEditAppliance(appId);
    },
    _setSelectSafe(el, val) {
      if (!el) return;
      const v = val != null ? String(val).trim() : '';
      if (el.tagName === 'SELECT' && v !== '') {
        let opt = Array.from(el.options).find((o) => String(o.value).toLowerCase() === v.toLowerCase());
        if (!opt) {
          opt = document.createElement('option');
          opt.value = v;
          opt.textContent = v;
          el.appendChild(opt);
        }
        el.value = opt.value;
      } else {
        el.value = v;
      }
      if (el.tagName === 'SELECT' && window.ADSearchSelect) window.ADSearchSelect.syncSelect(el);
    },
    populateEditAppliance(appId) {
      const aid = Number(appId || 0);
      const form = document.getElementById('adEditApplianceForm');
      const sel = document.getElementById('adEditAppSelect');
      if (sel && aid > 0 && String(sel.value) !== String(aid)) {
        sel.value = String(aid);
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      }
      const app = (window.AD_APPLIANCE_INDEX || []).find((a) => Number(a.id) === aid);
      if (form && app) {
        this.populateCustomerAddressesSelect(app.customerId, 'adEditAppAddrSelect', app.addressId || 0);
        this._setSelectSafe(form.elements.namedItem('category'), app.category || 'RO Purifier');
        this._setSelectSafe(form.elements.namedItem('brand'), app.brand || 'AD Universe');
        this._setSelectSafe(form.elements.namedItem('model_name'), app.modelName || '');
        this._setSelectSafe(form.elements.namedItem('serial_number'), app.serial || '');
        this._setSelectSafe(form.elements.namedItem('purchase_date'), app.purchaseDate || '');
        this._setSelectSafe(form.elements.namedItem('warranty_until'), app.warrantyUntil || '');
        const actCb = form.elements.namedItem('is_active');
        if (actCb) actCb.checked = !!app.isActive;
      }
    },
    _upsertApplianceInDom(raw) {
      if (!raw || !raw.id) return;
      const esc = (v) => this._esc(v);
      const item = {
        id: Number(raw.id),
        customerId: Number(raw.customer_id || 0),
        addressId: Number(raw.address_id || 0),
        addressLabel: raw.address_label || '',
        category: raw.category || 'RO Purifier',
        brand: raw.brand || '',
        modelName: raw.model_name || '',
        label: ((raw.brand || '') + ' ' + (raw.model_name || '')).trim(),
        serial: raw.serial_number || '',
        purchaseDate: raw.purchase_date || '',
        warrantyUntil: raw.warranty_until || '',
        photoUrl: raw.photo_url || '',
        inventoryId: Number(raw.inventory_id || 0),
        isActive: Number(raw.is_active) !== 0
      };
      window.AD_APPLIANCE_INDEX = Array.isArray(window.AD_APPLIANCE_INDEX) ? window.AD_APPLIANCE_INDEX : [];
      const pos = window.AD_APPLIANCE_INDEX.findIndex((a) => Number(a.id) === item.id);
      if (pos >= 0) window.AD_APPLIANCE_INDEX[pos] = item;
      else window.AD_APPLIANCE_INDEX.unshift(item);

      const editSel = document.getElementById('adEditAppSelect');
      if (editSel) {
        let opt = Array.from(editSel.options).find((o) => Number(o.value) === item.id);
        if (!opt) {
          opt = document.createElement('option');
          opt.value = String(item.id);
          editSel.insertBefore(opt, editSel.options[1] || null);
        }
        opt.textContent = item.label + ' (S/N: ' + (item.serial || '—') + ')';
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(editSel);
      }

      const dirBody = document.querySelector('#adAppliancesDirTable tbody');
      if (dirBody) {
        const cust = (window.AD_CUSTOMER_INDEX || []).find((c) => Number(c.id) === item.customerId);
        const cname = raw.customer_name || (cust ? cust.name : ('CUS #' + item.customerId));
        const emptyRow = dirBody.querySelector('td[colspan]');
        if (emptyRow) dirBody.innerHTML = '';
        let tr = dirBody.querySelector('tr[data-appliance-id="' + item.id + '"]');
        if (!tr) {
          tr = document.createElement('tr');
          dirBody.prepend(tr);
        }
        tr.setAttribute('data-appliance-id', String(item.id));
        tr.setAttribute('data-active', item.isActive ? '1' : '0');
        tr.className = item.isActive ? '' : 'is-deactivated-row';
        tr.innerHTML =
          '<td><strong>' + esc(item.label) + '</strong>' + (item.addressLabel ? ('<br><small>' + esc(item.addressLabel) + '</small>') : '') + '</td>' +
          '<td>' + esc(cname) + '</td>' +
          '<td>' + esc(item.category) + '<br><small>S/N: ' + esc(item.serial || '—') + '</small></td>' +
          '<td>' + esc(item.warrantyUntil || '—') + '</td>' +
          '<td class="ad-app-status-cell"><span class="ad-status-pill">' + (item.isActive ? 'Active' : 'Deactivated') + '</span></td>' +
          '<td style="display:flex;gap:6px;flex-wrap:wrap;">' +
            '<button type="button" class="cat-chip active" onclick="ADERP.openEditAppliance(' + item.id + ')">Edit</button>' +
            '<button type="button" class="cat-chip ad-app-toggle-btn" onclick="ADERP.toggleApplianceStatus(' + item.id + ', this)">' + (item.isActive ? 'Deactivate' : 'Activate') + '</button>' +
          '</td>';
      }

      const custBody = document.querySelector('#adCustSelfAppsTable tbody');
      if (custBody) {
        const emptyRow = custBody.querySelector('td[colspan]');
        if (emptyRow) custBody.innerHTML = '';
        let tr = custBody.querySelector('tr[data-appliance-id="' + item.id + '"]');
        if (!tr) {
          tr = document.createElement('tr');
          custBody.prepend(tr);
        }
        tr.setAttribute('data-appliance-id', String(item.id));
        tr.innerHTML =
          '<td><strong>' + esc(item.label) + '</strong></td>' +
          '<td>' + esc(item.category) + '<br><small>S/N: ' + esc(item.serial || '—') + '</small></td>' +
          '<td><span class="ad-status-pill">' + esc(item.addressLabel || 'Primary') + '</span></td>' +
          '<td>' + esc(item.warrantyUntil || '—') + '</td>' +
          '<td><span class="ad-status-pill">' + (item.isActive ? 'Active' : 'Inactive') + '</span></td>';
      }

      const editCustSel = document.getElementById('adEditCustSelect');
      if (editCustSel && Number(editCustSel.value) === item.customerId) {
        this.renderEditCustomerAppliances(item.customerId);
      }
      const jobCust = document.getElementById('adJobCustomerSelect');
      if (jobCust && Number(jobCust.value) === item.customerId) {
        const jobAddr = document.getElementById('adJobAddressSelect');
        this.populateJobAppliances(item.customerId, jobAddr ? jobAddr.value : 0);
      }
      const custBookAddr = document.getElementById('adCustBookAddrSelect');
      if (custBookAddr) this.onCustBookAddressChange(custBookAddr.value);
      return item;
    },
    async submitRegisterAppliance(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'add_appliance');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      if (res && res.success && res.appliance) {
        this._upsertApplianceInDom(res.appliance);
        form.reset();
        const retCid = Number(this._c360ReturnId || 0);
        if (retCid > 0 && typeof this.openCustomer360 === 'function') {
          this._c360ReturnId = 0;
          this.openCustomer360(retCid);
        } else if (document.getElementById('adCustPwaShell')) {
          const ap = res.appliance;
          const slider = document.getElementById('adCustHomeAppSlider');
          if (slider && ap) {
            const emp = slider.querySelector('.ad-cust-empty-card');
            if (emp) emp.remove();
            const card = document.createElement('article');
            card.className = 'ad-cust-app-slide-card';
            card.setAttribute('data-appliance-id', String(ap.id || 0));
            card.innerHTML =
              '<div class="ad-cust-app-slide-top"><span class="ad-cust-app-ico"><i class="fa-solid fa-droplet" aria-hidden="true"></i></span><span class="ad-cust-mini-badge good">Care Ready</span></div>' +
              '<h4>' + this._esc((ap.brand || '') + ' ' + (ap.model_name || '')) + '</h4>' +
              '<p class="ad-cust-slide-meta">' + this._esc(ap.category || 'RO Purifier') + (ap.serial_number ? (' · S/N ' + this._esc(ap.serial_number)) : '') + '</p>' +
              '<div class="ad-cust-slide-foot"><span class="ad-cust-addr-tag"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' + this._esc(ap.address_label || 'Primary Home') + '</span>' +
              '<button type="button" class="ad-cust-chip-btn" onclick="ADERP.quickBookForAppliance(' + Number(ap.address_id || 0) + ',' + Number(ap.id || 0) + ')">Service</button></div>';
            slider.prepend(card);
          }
          this.openCustPwaTab('home');
        } else if (document.getElementById('adCrmPaneApplianceList')) {
          this.openCrmMode('appliance_list');
        } else {
          this.openCrmMode('directory');
        }
      }
      return false;
    },
    async submitEditAppliance(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'update_appliance');
      if (!fd.has('is_active')) fd.set('is_active', '0');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      if (res && res.success && res.appliance) {
        this._upsertApplianceInDom(res.appliance);
        const retCid = Number(this._c360ReturnId || 0);
        if (retCid > 0 && typeof this.openCustomer360 === 'function') {
          this._c360ReturnId = 0;
          this.openCustomer360(retCid);
        } else if (document.getElementById('adCrmPaneApplianceList')) {
          this.openCrmMode('appliance_list');
        }
      }
      return false;
    },
    async toggleApplianceStatus(appId, btn) {
      const res = await this.callNoReload('toggle_appliance_status', { appliance_id: appId });
      if (!res || !res.success) return;
      const isAct = !!Number(res.is_active);
      const item = (window.AD_APPLIANCE_INDEX || []).find((a) => Number(a.id) === Number(appId));
      if (item) item.isActive = isAct;
      document.querySelectorAll('tr[data-appliance-id="' + Number(appId) + '"]').forEach((tr) => {
        tr.setAttribute('data-active', isAct ? '1' : '0');
        tr.classList.toggle('is-deactivated-row', !isAct);
        const stCell = tr.querySelector('.ad-app-status-cell .ad-status-pill');
        if (stCell) stCell.textContent = isAct ? 'Active' : 'Deactivated';
        const tBtn = tr.querySelector('.ad-app-toggle-btn');
        if (tBtn) tBtn.textContent = isAct ? 'Deactivate' : 'Activate';
        const tbody = tr.parentElement;
        if (tbody) {
          const rows = Array.from(tbody.querySelectorAll('tr[data-appliance-id]'));
          rows.sort((a, b) => (Number(b.getAttribute('data-active')) - Number(a.getAttribute('data-active'))) || (Number(b.getAttribute('data-appliance-id')) - Number(a.getAttribute('data-appliance-id'))));
          rows.forEach((r) => tbody.appendChild(r));
        }
      });
      const jobCust = document.getElementById('adJobCustomerSelect');
      if (jobCust && jobCust.value) this.populateJobAppliances(jobCust.value);
    },
    async toggleInventoryStatus(itemId, btn) {
      const res = await this.callNoReload('toggle_inventory_status', { item_id: itemId });
      if (!res || !res.success) return;
      const isAct = !!Number(res.is_active);
      document.querySelectorAll('#adStockMasterTable tr[data-inv-id="' + Number(itemId) + '"]').forEach((tr) => {
        tr.setAttribute('data-active', isAct ? '1' : '0');
        tr.classList.toggle('is-deactivated-row', !isAct);
        const stCell = tr.querySelector('.ad-inv-status-cell .ad-status-pill');
        if (stCell) stCell.textContent = isAct ? 'Active' : 'Deactivated';
        const tBtn = tr.querySelector('.ad-inv-toggle-btn');
        if (tBtn) tBtn.textContent = isAct ? 'Deactivate' : 'Activate';
        const tbody = tr.parentElement;
        if (tbody) {
          const rows = Array.from(tbody.querySelectorAll('tr[data-inv-id]'));
          rows.sort((a, b) => (Number(b.getAttribute('data-active')) - Number(a.getAttribute('data-active'))) || (Number(b.getAttribute('data-inv-id')) - Number(a.getAttribute('data-inv-id'))));
          rows.forEach((r) => tbody.appendChild(r));
        }
      });
    },
    populateCustomerAddressesSelect(customerId, selectId, selectedAddrId) {
      const sel = document.getElementById(selectId);
      if (!sel) return;
      const cid = Number(customerId || 0);
      const addrs = (window.AD_CUSTOMER_ADDRESSES || []).filter((a) => Number(a.customerId) === cid);
      sel.innerHTML = '';
      if (!addrs.length) {
        const def = document.createElement('option');
        def.value = '0';
        def.textContent = 'Primary / Default Address';
        sel.appendChild(def);
      } else {
        addrs.forEach((ad) => {
          const opt = document.createElement('option');
          opt.value = String(ad.id);
          opt.dataset.area = ad.area || '';
          opt.textContent = (ad.label || 'Home') + ' — ' + [ad.addressLine, ad.area, ad.city].filter(Boolean).join(', ');
          if (selectedAddrId ? Number(selectedAddrId) === Number(ad.id) : !!ad.isDefault) {
            opt.selected = true;
          }
          sel.appendChild(opt);
        });
      }
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
    },
    renderMiniAddressPinMap(previewId, lat, lng) {
      const box = document.getElementById(previewId);
      if (!box) return;
      const la = Number(lat);
      const ln = Number(lng);
      if (!la || !ln || Number.isNaN(la) || Number.isNaN(ln)) {
        box.innerHTML = '';
        return;
      }
      const src = 'https://maps.google.com/maps?q=' + encodeURIComponent(la + ',' + ln) + '&z=15&output=embed';
      box.innerHTML = '<div class="ad-subbox" style="padding:6px;"><small><strong>Map Pin:</strong> ' + la.toFixed(5) + ', ' + ln.toFixed(5) + ' (<a href="https://maps.google.com/?q=' + encodeURIComponent(la + ',' + ln) + '" target="_blank" rel="noopener">Verify on Google Maps ↗</a>)</small><iframe src="' + this._esc(src) + '" style="width:100%;height:140px;border:0;border-radius:8px;margin-top:6px;" title="Address Map Pin Preview"></iframe></div>';
    },
    useGpsForAddressPin(latId, lngId, previewId) {
      const laEl = document.getElementById(latId);
      const lnEl = document.getElementById(lngId);
      const applyCoords = (la, ln) => {
        if (laEl) laEl.value = String(Number(la).toFixed(6));
        if (lnEl) lnEl.value = String(Number(ln).toFixed(6));
        this.renderMiniAddressPinMap(previewId, la, ln);
      };
      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          (pos) => applyCoords(pos.coords.latitude, pos.coords.longitude),
          () => applyCoords(22.3119, 73.1723),
          { enableHighAccuracy: true, timeout: 6000 }
        );
      } else {
        applyCoords(22.3119, 73.1723);
      }
    },
    renderCustomerAddressesBox(containerId, customerId) {
      const box = document.getElementById(containerId);
      if (!box) return;
      const cid = Number(customerId || 0);
      if (!cid) {
        box.innerHTML = '';
        return;
      }
      const esc = (v) => this._esc(v);
      const addrs = (window.AD_CUSTOMER_ADDRESSES || []).filter((a) => Number(a.customerId) === cid);
      const cards = addrs.length
        ? addrs.map((ad) => {
            const fullTxt = [ad.addressLine, ad.area, ad.city, ad.stateName, ad.pincode].filter(Boolean).join(', ');
            const mapLink = (ad.lat && ad.lng) ? ('https://maps.google.com/?q=' + encodeURIComponent(ad.lat + ',' + ad.lng)) : '';
            return '<div class="ad-subbox" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;padding:10px;">' +
              '<div><strong>' + esc(ad.label || 'Home') + '</strong> ' + (ad.isDefault ? '<span class="ad-status-pill">Default</span>' : '') +
              '<div style="font-size:12.5px;margin-top:3px;">' + esc(fullTxt) + '</div>' +
              (mapLink ? ('<small><a href="' + esc(mapLink) + '" target="_blank" rel="noopener">Map Pin: ' + Number(ad.lat).toFixed(4) + ', ' + Number(ad.lng).toFixed(4) + ' ↗</a></small>') : '') +
              '</div>' +
              '<div style="display:flex;gap:6px;flex-wrap:wrap;">' +
                '<button type="button" class="cat-chip" onclick="ADERP.editCustomerAddress(' + Number(ad.id) + ', \'' + esc(containerId) + '\')">Edit</button>' +
                (!ad.isDefault ? ('<button type="button" class="cat-chip active" onclick="ADERP.setDefaultCustomerAddress(' + Number(ad.id) + ', ' + cid + ', \'' + esc(containerId) + '\')">Set Default</button>') : '') +
                '<button type="button" class="cat-chip" onclick="ADERP.deleteCustomerAddress(' + Number(ad.id) + ', ' + cid + ', \'' + esc(containerId) + '\')">Delete</button>' +
              '</div></div>';
          }).join('')
        : '<div class="ad-subbox">No saved addresses yet. Add Home, Office or Branch addresses with Map Pin below.</div>';

      let adminFormHtml = '';
      if (containerId === 'adEditCustAddressesBox') {
        adminFormHtml =
          '<form class="ad-erp-form" id="adAdminAddrForm" data-ad-loc-group="admin_addr" style="margin-top:12px;" onsubmit="return ADERP.submitCustomerAddress(event, this)">' +
          '<input type="hidden" name="customer_id" value="' + cid + '"><input type="hidden" name="address_id" value="0">' +
          '<label class="universe-form-field"><span>Address Label *</span><select name="label" class="clean-input"><option value="Home">Home</option><option value="Office">Office</option><option value="Shop / Branch">Shop / Branch</option><option value="Other">Other</option></select></label>' +
          '<label class="universe-form-field"><span>Country *</span><select name="country" class="clean-input" data-ad-loc-role="country" data-ad-default="India"><option value="India">India</option></select></label>' +
          '<label class="universe-form-field"><span>State *</span><select name="state_name" class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat"><option value="Gujarat">Gujarat</option></select></label>' +
          '<label class="universe-form-field"><span>City *</span><select name="city" class="clean-input" data-ad-loc-role="city" data-ad-default="Vadodara"><option value="Vadodara">Vadodara</option></select></label>' +
          '<label class="universe-form-field"><span>Area / Zone *</span><select name="area" class="clean-input" data-ad-loc-role="area" data-ad-default="Alkapuri"><option value="Alkapuri">Alkapuri</option></select></label>' +
          '<label class="universe-form-field"><span>Pincode</span><input type="text" name="pincode" class="clean-input" data-ad-loc-role="pincode" value="390007"></label>' +
          '<label class="universe-form-field" style="grid-column:1 / -1;"><span>Complete Street / House / Shop Address *</span><input type="text" name="address_line" class="clean-input" placeholder="e.g. 201 Business Hub, Gotri Road" required></label>' +
          '<label class="universe-form-field"><span>Map Latitude</span><input type="text" name="lat" id="adAdminAddrLat" class="clean-input" placeholder="22.3119"></label>' +
          '<label class="universe-form-field"><span>Map Longitude</span><div style="display:flex;gap:6px;"><input type="text" name="lng" id="adAdminAddrLng" class="clean-input" placeholder="73.1723"><button type="button" class="cat-chip active" onclick="ADERP.useGpsForAddressPin(\'adAdminAddrLat\',\'adAdminAddrLng\',\'adAdminAddrMapPreview\')">GPS Pin</button></div></label>' +
          '<div style="grid-column:1 / -1;" id="adAdminAddrMapPreview"></div>' +
          '<label style="display:flex;align-items:center;gap:8px;font-weight:700;"><input type="checkbox" name="is_default" value="1"> Set Default Address</label>' +
          '<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill">Save Address &amp; Map Pin</button></div></form>';
      }

      box.innerHTML = '<div class="ad-subbox">' +
        '<h3 style="margin:0 0 10px;">Saved Addresses &amp; Map Location Pins (' + addrs.length + ')</h3>' +
        '<div style="display:grid;gap:8px;">' + cards + '</div>' +
        adminFormHtml +
        '</div>';
      if (window.ADSearchSelect) window.ADSearchSelect.enhanceAll(box);
      if (typeof window.adInitLocationCascades === 'function') window.adInitLocationCascades();
    },
    editCustomerAddress(addrId, containerId) {
      const ad = (window.AD_CUSTOMER_ADDRESSES || []).find((x) => Number(x.id) === Number(addrId));
      const form = containerId === 'adCustPortalAddressesBox' ? document.getElementById('adCustAddressForm') : document.getElementById('adAdminAddrForm');
      if (!ad || !form) return;
      if (form.elements.namedItem('address_id')) form.elements.namedItem('address_id').value = String(ad.id);
      this._setSelectSafe(form.elements.namedItem('label'), ad.label || 'Home');
      if (form.elements.namedItem('address_line')) form.elements.namedItem('address_line').value = ad.addressLine || '';
      if (form.elements.namedItem('lat')) form.elements.namedItem('lat').value = ad.lat != null ? String(ad.lat) : '';
      if (form.elements.namedItem('lng')) form.elements.namedItem('lng').value = ad.lng != null ? String(ad.lng) : '';
      if (form.elements.namedItem('is_default')) form.elements.namedItem('is_default').checked = !!ad.isDefault;
      if (typeof form._adLocSetValues === 'function') {
        form._adLocSetValues({ country: ad.country || 'India', state: ad.stateName || 'Gujarat', city: ad.city || 'Vadodara', area: ad.area || '', pincode: ad.pincode || '' });
      }
      this.renderMiniAddressPinMap(containerId === 'adCustPortalAddressesBox' ? 'adCustAddrMapPreview' : 'adAdminAddrMapPreview', ad.lat, ad.lng);
      form.scrollIntoView({ block: 'nearest' });
    },
    async setDefaultCustomerAddress(addrId, customerId, containerId) {
      const ad = (window.AD_CUSTOMER_ADDRESSES || []).find((x) => Number(x.id) === Number(addrId));
      if (!ad) return;
      const res = await this.callNoReload('save_customer_address', {
        address_id: ad.id,
        customer_id: customerId,
        label: ad.label,
        address_line: ad.addressLine,
        country: ad.country,
        state_name: ad.stateName,
        city: ad.city,
        area: ad.area,
        pincode: ad.pincode,
        lat: ad.lat || '',
        lng: ad.lng || '',
        is_default: 1
      });
      if (res && res.addresses) {
        this._syncAddressCache(customerId, res.addresses);
        this.renderCustomerAddressesBox(containerId, customerId);
      }
    },
    async deleteCustomerAddress(addrId, customerId, containerId) {
      const res = await this.callNoReload('delete_customer_address', { address_id: addrId });
      if (res && res.addresses) {
        this._syncAddressCache(customerId, res.addresses);
        this.renderCustomerAddressesBox(containerId, customerId);
      }
    },
    _syncAddressCache(customerId, rawList) {
      const cid = Number(customerId || 0);
      const mapped = (rawList || []).map((ad) => ({
        id: Number(ad.id),
        customerId: Number(ad.customer_id || cid),
        label: ad.label || 'Home',
        addressLine: ad.address_line || '',
        country: ad.country || 'India',
        stateName: ad.state_name || 'Gujarat',
        city: ad.city || 'Vadodara',
        area: ad.area || '',
        pincode: ad.pincode || '',
        lat: ad.lat != null && ad.lat !== '' ? Number(ad.lat) : null,
        lng: ad.lng != null && ad.lng !== '' ? Number(ad.lng) : null,
        isDefault: !!Number(ad.is_default)
      }));
      window.AD_CUSTOMER_ADDRESSES = (window.AD_CUSTOMER_ADDRESSES || []).filter((a) => Number(a.customerId) !== cid).concat(mapped);
      if (document.getElementById('adCustBookAddrSelect')) this.populateCustomerAddressesSelect(cid, 'adCustBookAddrSelect');
      if (document.getElementById('adCustAppAddrSelect')) this.populateCustomerAddressesSelect(cid, 'adCustAppAddrSelect');
      if (document.getElementById('adAddAppAddrSelect')) this.populateCustomerAddressesSelect(cid, 'adAddAppAddrSelect');
      if (document.getElementById('adJobAddressSelect')) {
        const jc = document.getElementById('adJobCustomerSelect');
        if (jc && Number(jc.value) === cid) this.populateCustomerAddressesSelect(cid, 'adJobAddressSelect');
      }
    },
    async submitCustomerAddress(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'save_customer_address');
      const cid = Number(fd.get('customer_id') || (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) || 0);
      if (cid) fd.set('customer_id', String(cid));
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      if (res && res.success && res.addresses) {
        this._syncAddressCache(cid || (res.addresses[0] && res.addresses[0].customer_id) || 0, res.addresses);
        const containerId = form.id === 'adCustAddressForm' ? 'adCustPortalAddressesBox' : 'adEditCustAddressesBox';
        this.renderCustomerAddressesBox(containerId, cid || (res.addresses[0] && res.addresses[0].customer_id) || 0);
        form.reset();
        if (form.elements.namedItem('address_id')) form.elements.namedItem('address_id').value = '0';
      }
      return false;
    },
    onJobCustomerChange(custSel) {
      const o = custSel && custSel.selectedOptions ? custSel.selectedOptions[0] : null;
      const cid = Number(custSel ? custSel.value : 0);
      this.populateCustomerAddressesSelect(cid, 'adJobAddressSelect');
      const aInp = document.getElementById('adJobAreaInput');
      const addrSel = document.getElementById('adJobAddressSelect');
      const addrOpt = addrSel && addrSel.selectedOptions ? addrSel.selectedOptions[0] : null;
      if (aInp) {
        aInp.value = (addrOpt && addrOpt.dataset && addrOpt.dataset.area) ? addrOpt.dataset.area : ((o && o.dataset && o.dataset.area) ? o.dataset.area : aInp.value);
      }
      const cid = Number(customerId || 0);
      this.populateJobAppliances(cid, addrSel ? addrSel.value : 0);
      this.populateJobParentComplaints(cid, (document.getElementById('adJobApplianceSelect') || {}).value || 0);
    },
    onJobAddressChange(addrSel) {
      const opt = addrSel && addrSel.selectedOptions ? addrSel.selectedOptions[0] : null;
      const aInp = document.getElementById('adJobAreaInput');
      if (aInp && opt && opt.dataset && opt.dataset.area) aInp.value = opt.dataset.area;
      const custSel = document.getElementById('adJobCustomerSelect');
      const cid = custSel ? custSel.value : 0;
      this.populateJobAppliances(cid, addrSel ? addrSel.value : 0);
      this.populateJobParentComplaints(cid, (document.getElementById('adJobApplianceSelect') || {}).value || 0);
    },
    onJobApplianceChange(appSel) {
      const custSel = document.getElementById('adJobCustomerSelect');
      this.populateJobParentComplaints(custSel ? custSel.value : 0, appSel ? appSel.value : 0);
      this.filterNewTicketTechs();
    },
    populateJobParentComplaints(customerId, applianceId) {
      const sel = document.getElementById('adJobParentCompSelect');
      if (!sel) return;
      const cid = Number(customerId || 0);
      const aid = Number(applianceId || 0);
      const all = (window.AD_CUSTOMER_COMPLAINTS || []).filter((c) => Number(c.customerId || 0) === cid);
      const sorted = aid > 0
        ? all.slice().sort((a, b) => Number(Number(b.applianceId || 0) === aid) - Number(Number(a.applianceId || 0) === aid))
        : all;
      sel.innerHTML = '';
      const def = document.createElement('option');
      def.value = '0';
      def.textContent = sorted.length ? ('None — New Ticket (' + sorted.length + ' past complaints found)') : 'None (No Past Complaints for Customer)';
      sel.appendChild(def);
      sorted.forEach((c) => {
        const opt = document.createElement('option');
        opt.value = String(c.id);
        opt.textContent = (c.ticket || ('#' + c.id)) + ' · ' + (c.issue || c.category || 'Service') + ' (' + (c.date || '—') + ' · ' + (c.status || 'Closed') + ')';
        sel.appendChild(opt);
      });
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
    },
    populateCustBookParentComplaints(applianceId) {
      const sel = document.getElementById('adCustBookParentCompSelect');
      if (!sel) return;
      const aid = Number(applianceId || 0);
      const all = Array.isArray(window.AD_CUSTOMER_COMPLAINTS) ? window.AD_CUSTOMER_COMPLAINTS : [];
      const sorted = aid > 0
        ? all.slice().sort((a, b) => Number(Number(b.applianceId || 0) === aid) - Number(Number(a.applianceId || 0) === aid))
        : all;
      sel.innerHTML = '';
      const def = document.createElement('option');
      def.value = '0';
      def.textContent = 'None (New Issue)';
      sel.appendChild(def);
      sorted.forEach((c) => {
        const opt = document.createElement('option');
        opt.value = String(c.id);
        opt.textContent = (c.ticket || ('#' + c.id)) + ' · ' + (c.issue || c.category || 'Service') + ' (' + (c.date || '—') + ')';
        sel.appendChild(opt);
      });
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
    },
    onCustBookAddressChange(addrId) {
      const selfCid = (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) ? Number(window.AD_CUSTOMER_ROW.id) : 0;
      const sel = document.getElementById('adCustBookAppSelect');
      if (!sel) return;
      const aid = Number(addrId || 0);
      const allActive = (window.AD_APPLIANCE_INDEX || []).filter((a) => (!selfCid || Number(a.customerId) === selfCid) && a.isActive);
      const addrExact = aid > 0 ? allActive.filter((a) => Number(a.addressId || 0) === aid) : [];
      const matches = addrExact.length ? addrExact : allActive;
      sel.innerHTML = '';
      const def = document.createElement('option');
      def.value = '0';
      def.textContent = matches.length ? ('Select Appliance (' + matches.length + ' at this address)...') : 'General Service (No Appliance Linked Here)';
      sel.appendChild(def);
      matches.forEach((a) => {
        const opt = document.createElement('option');
        opt.value = String(a.id);
        opt.textContent = a.label + (a.addressLabel ? (' [' + a.addressLabel + ']') : '') + (a.serial ? (' · S/N ' + a.serial) : '');
        sel.appendChild(opt);
      });
      if (addrExact.length === 1) sel.value = String(addrExact[0].id);
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      this.populateCustBookParentComplaints(sel.value || 0);
      const pinEl = document.getElementById('adCustBookPinText');
      if (pinEl) {
        const addrObj = (window.AD_CUSTOMER_ADDRESSES || []).find((x) => Number(x.id) === aid);
        if (addrObj && addrObj.lat && addrObj.lng) {
          pinEl.innerHTML = '<i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' + this._esc(addrObj.label || 'Home') + ' Pin: ' + Number(addrObj.lat).toFixed(4) + ', ' + Number(addrObj.lng).toFixed(4);
        } else {
          pinEl.innerHTML = '<i class="fa-solid fa-location-dot" aria-hidden="true"></i> Pin synced with selected address';
        }
      }
    },
    async submitBookComplaintWithFiles(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'book_complaint');
      const isCustSelf = form.id === 'adCustBookComplaintForm';
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, !isCustSelf);
      if (isCustSelf && res && res.success) {
        form.reset();
        const prev = document.getElementById('adCustProbPhotoPreview');
        if (prev) { prev.src = ''; prev.hidden = true; }
        const qBody = document.querySelector('#adJobsQueueTable tbody');
        if (qBody && res.complaint) {
          const cp = res.complaint;
          const tr = document.createElement('tr');
          tr.innerHTML =
            '<td><strong>' + this._esc(cp.ticket_no) + '</strong></td>' +
            '<td>' + this._esc(cp.area || '—') + '</td>' +
            '<td>' + this._esc(cp.problem_category || 'Service') + '</td>' +
            '<td><span class="ad-status-pill">' + this._esc(cp.status || 'New') + '</span></td>' +
            '<td>—</td>';
          qBody.prepend(tr);
        }
        const cardsBox = document.getElementById('adCustComplaintsCards');
        if (cardsBox && res.complaint) {
          const cp = res.complaint;
          const card = document.createElement('article');
          card.className = 'ad-cust-card ad-cust-ticket-card';
          card.setAttribute('data-cust-ticket-id', String(cp.id || 0));
          card.innerHTML =
            '<div class="ad-cust-ticket-top"><div><strong>' + this._esc(cp.ticket_no) + '</strong><small style="display:block;color:var(--ad-muted);">Just now · ' + this._esc(cp.area || 'Vadodara') + '</small></div>' +
            '<span class="ad-status-pill">' + this._esc(cp.status || 'New') + '</span></div>' +
            '<h4 style="margin:8px 0 4px;font-size:14px;">' + this._esc(cp.problem_category || 'Service') + '</h4>' +
            '<div class="ad-cust-live-steps"><span class="done">Booked</span><span>Assigned</span><span>Visit / Repair</span><span>Done</span></div>' +
            '<div class="ad-cust-ticket-foot"><span class="ad-cust-muted" style="font-size:12px;">Live updates active</span>' +
            '<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openComplaintDetail(' + Number(cp.id || 0) + ')">Details</button></div>';
          cardsBox.prepend(card);
        }
        this.openCrmMode('directory');
      }
      return false;
    },
    populateJobAppliances(customerId, addressId) {
      const sel = document.getElementById('adJobApplianceSelect');
      if (!sel) return;
      const cid = Number(customerId || 0);
      const aid = Number(addressId || 0);
      sel.innerHTML = '';
      const def = document.createElement('option');
      def.value = '0';
      const activeAll = (window.AD_APPLIANCE_INDEX || []).filter((a) => Number(a.customerId) === cid && a.isActive);
      const atAddress = aid > 0 ? activeAll.filter((a) => Number(a.addressId || 0) === aid) : [];
      const matches = atAddress.length ? atAddress : activeAll;
      def.textContent = matches.length ? ('Select Active Appliance (' + matches.length + ' available)...') : 'General Service (No Active Appliance Registered)';
      sel.appendChild(def);
      matches.forEach((a) => {
        const opt = document.createElement('option');
        opt.value = String(a.id);
        opt.dataset.category = a.category || '';
        opt.textContent = a.label + (a.addressLabel ? (' [' + a.addressLabel + ']') : '') + (a.serial ? (' · S/N ' + a.serial) : '');
        sel.appendChild(opt);
      });
      if (matches.length === 1) sel.value = String(matches[0].id);
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      this.filterNewTicketTechs();
    },
    async submitDispatchAssign(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'assign_dispatch_technician');
      fd.set('allow_reassign', '1');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      if (res && res.success) {
        const dlg = document.getElementById('adDispatchAssign');
        if (dlg && typeof dlg.close === 'function') dlg.close();
        if (window.AD_DISPATCH_LIVE_UPDATE && res.ticket) {
          window.AD_DISPATCH_LIVE_UPDATE.onAssigned(res.ticket);
        }
      }
      return false;
    },
    async submitComplaintStatus(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'update_complaint');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      if (res && res.success && res.complaint && window.AD_DISPATCH_LIVE_UPDATE) {
        window.AD_DISPATCH_LIVE_UPDATE.onStatusUpdated(res.complaint);
      }
      return false;
    },
    async reopenComplaint(complaintId, btn) {
      if (btn) btn.disabled = true;
      try {
        const res = await this.callNoReload('reopen_complaint', { complaint_id: complaintId });
        if (res && res.success && res.complaint && window.AD_DISPATCH_LIVE_UPDATE) {
          window.AD_DISPATCH_LIVE_UPDATE.onStatusUpdated(res.complaint);
        }
      } finally {
        if (btn) btn.disabled = false;
      }
      return false;
    },
    async submitServiceReminder(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'send_service_reminder');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      if (res && res.success) {
        if (res.wa_url) window.open(res.wa_url, '_blank', 'noopener,noreferrer');
        this._appendServiceMsgRow(fd.get('message_type'), fd.get('channel'), fd.get('message_text'), 'Sent');
      }
      return false;
    },
    async sendQuickReminder(payload) {
      const res = await this.callNoReload('send_service_reminder', payload);
      if (res && res.success) {
        if (res.wa_url) window.open(res.wa_url, '_blank', 'noopener,noreferrer');
        this._appendServiceMsgRow(payload.message_type, payload.channel, payload.message_text, 'Sent');
      }
    },
    _appendServiceMsgRow(mtype, chan, text, status) {
      const tbody = document.querySelector('#adServiceMsgLogTable tbody');
      if (!tbody) return;
      const emptyCell = tbody.querySelector('td[colspan]');
      if (emptyCell) tbody.innerHTML = '';
      const esc = (v) => String(v == null ? '' : v).replace(/[<>&"]/g, (ch) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[ch]));
      const tr = document.createElement('tr');
      tr.innerHTML = '<td><small>Just now</small></td><td><strong>Customer</strong></td><td><span class="ad-status-pill">' + esc(String(chan || 'whatsapp').toUpperCase()) + '</span></td><td>' + esc(String(mtype || '').toUpperCase()) + '</td><td>' + esc(text) + '</td><td>' + esc(status || 'Sent') + '</td>';
      tbody.prepend(tr);
    },
    switchMessagingTab(tabKey, btn) {
      const wrap = document.getElementById('adIntPaneMessaging');
      if (!wrap) return;
      wrap.querySelectorAll('#adMessagingTabBar .ad-submode-btn').forEach((b) => {
        const on = b === btn || b.getAttribute('data-msg-tab') === tabKey;
        b.classList.toggle('active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      wrap.querySelectorAll('.ad-msg-tab-card').forEach((card) => {
        const on = card.getAttribute('data-msg-pane') === tabKey;
        card.hidden = !on;
        card.classList.toggle('active', on);
      });
    },
    syncSmtpPortEnc(portVal) {
      const encSel = document.getElementById('adSmtpEncSel');
      if (!encSel) return;
      const p = String(portVal || '');
      if (p === '465') encSel.value = 'ssl';
      else if (p === '587' || p === '2525') encSel.value = 'tls';
      else if (p === '25') encSel.value = 'none';
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(encSel);
    },
    onSmsProviderChange(prov) {
      const ep = document.getElementById('adSmsEndpointInp');
      if (!ep) return;
      const defaults = {
        fast2sms: 'https://www.fast2sms.com/dev/bulkV2',
        msg91: 'https://control.msg91.com/api/v5/flow/',
        twilio: 'https://api.twilio.com/2010-04-01/Accounts/YOUR_SID/Messages.json'
      };
      const cur = (ep.value || '').trim();
      if (!cur || Object.values(defaults).includes(cur)) {
        ep.value = defaults[prov] || '';
      }
    },
    async saveCommChannel(event, form, channel) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'save_messaging_config');
      fd.set('channel', channel || 'email');
      const cb = form.querySelector('input[name="is_active"]');
      fd.set('is_active', cb && cb.checked ? '1' : '0');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false, { form });
      if (res && res.success) {
        const pills = document.querySelectorAll('#adIntPaneMessaging .ad-comm-status-pill');
        const idx = channel === 'sms' ? 1 : (channel === 'whatsapp' ? 2 : 0);
        const on = !!(cb && cb.checked);
        if (pills[idx]) {
          pills[idx].classList.toggle('is-on', on);
          pills[idx].textContent = (channel === 'sms' ? 'SMS: ' : (channel === 'whatsapp' ? 'WhatsApp: ' : 'SMTP: ')) + (on ? 'Active' : 'Off');
        }
      }
      return false;
    },
    async sendCommTest(channel) {
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return;
      const fd = new FormData();
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      let outEl = null;
      if (channel === 'email') {
        fd.set('op', 'send_test_email');
        const form = document.getElementById('adEmailSmtpForm');
        if (form) new FormData(form).forEach((v, k) => { if (!['action', 'nonce', 'op'].includes(k)) fd.set(k, v); });
        fd.set('test_email', ((document.getElementById('adTestEmailTo') || {}).value || '').trim());
        outEl = document.getElementById('adTestEmailResult');
      } else if (channel === 'sms') {
        fd.set('op', 'send_test_sms');
        const form = document.getElementById('adSmsGatewayForm');
        if (form) new FormData(form).forEach((v, k) => { if (!['action', 'nonce', 'op'].includes(k)) fd.set(k, v); });
        fd.set('test_mobile', ((document.getElementById('adTestSmsMobile') || {}).value || '').trim());
        fd.set('test_message', ((document.getElementById('adTestSmsText') || {}).value || '').trim());
        outEl = document.getElementById('adTestSmsResult');
      } else {
        fd.set('op', 'send_test_whatsapp');
        const form = document.getElementById('adWhatsappCloudForm');
        if (form) new FormData(form).forEach((v, k) => { if (!['action', 'nonce', 'op'].includes(k)) fd.set(k, v); });
        fd.set('test_mobile', ((document.getElementById('adTestWaMobile') || {}).value || '').trim());
        fd.set('test_message', ((document.getElementById('adTestWaText') || {}).value || '').trim());
        fd.set('wa_mode', (document.getElementById('adTestWaMode') || {}).value || 'text');
        outEl = document.getElementById('adTestWaResult');
      }
      if (outEl) {
        outEl.hidden = false;
        outEl.className = 'ad-test-result-box';
        outEl.textContent = 'Testing gateway connection...';
      }
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false, { returnErrorObj: true });
      if (outEl) {
        outEl.hidden = false;
        const ok = !!(res && res.success);
        outEl.className = 'ad-test-result-box ' + (ok ? 'is-ok' : 'is-err');
        const msg = (res && (res.message || res.smtp_detail)) ? (res.message || res.smtp_detail) : 'Gateway test failed — inspect configuration.';
        const trace = (res && Array.isArray(res.debug_trace) && res.debug_trace.length)
          ? ('\n' + res.debug_trace.slice(-4).join('\n'))
          : '';
        outEl.textContent = msg + trace;
      }
    },
    onPromoTargetModeChange(mode) {
      const wrap = document.getElementById('adPromoCustomerPickerWrap');
      if (wrap) wrap.hidden = (mode !== 'selected');
      this.filterPromoCustomers();
    },
    filterPromoCustomers() {
      const picker = document.getElementById('adPromoCustomerPicker');
      if (!picker) return;
      const areaQ = String((document.getElementById('adPromoAreaFilter') || {}).value || '').trim().toLowerCase();
      const textQ = String((document.getElementById('adPromoSearchInp') || {}).value || '').trim().toLowerCase();
      picker.querySelectorAll('.ad-promo-cust-row').forEach((row) => {
        const nm = row.getAttribute('data-cust-name') || '';
        const em = row.getAttribute('data-cust-email') || '';
        const ar = row.getAttribute('data-cust-area') || '';
        const matchArea = !areaQ || ar.includes(areaQ);
        const matchText = !textQ || nm.includes(textQ) || em.includes(textQ) || ar.includes(textQ);
        row.style.display = (matchArea && matchText) ? '' : 'none';
      });
      this.updatePromoSelectedCount();
    },
    toggleAllPromoCustomers(checked) {
      const picker = document.getElementById('adPromoCustomerPicker');
      if (!picker) return;
      picker.querySelectorAll('.ad-promo-cust-row').forEach((row) => {
        if (row.style.display === 'none') return;
        const cb = row.querySelector('input[type="checkbox"]');
        if (cb && !cb.disabled) cb.checked = !!checked;
      });
      this.updatePromoSelectedCount();
    },
    updatePromoSelectedCount() {
      const cntEl = document.getElementById('adPromoSelectedCount');
      const picker = document.getElementById('adPromoCustomerPicker');
      if (!cntEl || !picker) return;
      const count = picker.querySelectorAll('input[type="checkbox"]:checked').length;
      cntEl.textContent = String(count);
    },
    async submitBulkPromoEmail(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'send_bulk_promo_emails');
      const outEl = document.getElementById('adBulkPromoResult');
      if (outEl) {
        outEl.hidden = false;
        outEl.className = 'ad-test-result-box';
        outEl.textContent = 'Dispatching promotional emails via saved SMTP...';
      }
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false, { form, returnErrorObj: true });
      if (outEl) {
        outEl.hidden = false;
        const ok = !!(res && res.success);
        outEl.className = 'ad-test-result-box ' + (ok ? 'is-ok' : 'is-err');
        outEl.textContent = (res && res.message) ? res.message : 'Bulk email send failed.';
      }
      return false;
    },
    loadOwnerCompanyMatrix(selectEl) {
      const opt = selectEl && selectEl.selectedOptions ? selectEl.selectedOptions[0] : null;
      if (!opt) return;
      let feats = {};
      try { feats = JSON.parse(opt.getAttribute('data-features') || '{}') || {}; } catch (e) {}
      document.querySelectorAll('#adOwnerFeatureCheckboxes [data-owner-feat]').forEach((cb) => {
        const k = cb.getAttribute('data-owner-feat');
        cb.checked = !!feats[k];
      });
    },
    toggleAllOwnerFeatures(state) {
      document.querySelectorAll('#adOwnerFeatureCheckboxes [data-owner-feat]').forEach((cb) => { cb.checked = !!state; });
    },
    editCompanyFeatures(companyId) {
      const btn = document.querySelector('.ad-portal-rail [data-erp-pane="adOwnPaneFeatures"]');
      this.switchSubPane('companies', 'adOwnPaneFeatures', btn);
      const sel = document.getElementById('adOwnerFeatureCompanySel');
      if (sel) {
        sel.value = String(companyId);
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
        this.loadOwnerCompanyMatrix(sel);
      }
    },
    loadCompanyToEdit(cid) {
      const btn = document.querySelector('.ad-portal-rail [data-erp-pane="adOwnPaneSave"]');
      this.switchSubPane('companies', 'adOwnPaneSave', btn);
      const list = Array.isArray(window.AD_OWNER_COMPANIES) ? window.AD_OWNER_COMPANIES : [];
      const co = list.find((c) => Number(c.id) === Number(cid));
      const form = document.getElementById('adOwnerSaveCompanyForm');
      if (!co || !form) return;
      const picker = document.getElementById('adOwnerEditCompanyPicker');
      if (picker) {
        picker.value = String(co.id);
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(picker);
      }
      const setVal = (name, val) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (!el) return;
        if (el.type === 'checkbox') {
          el.checked = !!val;
        } else {
          el.value = val == null ? '' : String(val);
          if (el.tagName === 'SELECT' && window.ADSearchSelect) window.ADSearchSelect.syncSelect(el);
        }
      };
      setVal('company_id', co.id);
      setVal('save_mode', 'edit');
      setVal('company_code', co.company_code || '');
      setVal('name', co.name || '');
      setVal('company_slug', co.company_slug || '');
      setVal('owner_email', co.owner_email || '');
      setVal('phone', co.phone || '');
      setVal('package_tier', co.package_tier || 'silver');
      setVal('plan_id', co.plan_id || 0);
      setVal('billing_cycle', co.billing_cycle || 'monthly');
      setVal('max_users', co.max_users || 100);
      setVal('max_branches', co.max_branches || 5);
      setVal('status', co.status || 'active');
      setVal('valid_from', String(co.valid_from || '').replace(' ', 'T').slice(0, 16));
      setVal('valid_until', String(co.valid_until || '').replace(' ', 'T').slice(0, 16));
      setVal('notes', co.notes || '');
      setVal('is_trial', Number(co.is_trial || 0) === 1);
      const modeTitle = document.getElementById('adOwnerCompanyModeTitle');
      const modeSub = document.getElementById('adOwnerCompanyModeSub');
      const cancelBtn = document.getElementById('adOwnerCancelEditBtn');
      if (modeTitle) modeTitle.textContent = 'Editing Existing Company #' + co.id + ' · ' + (co.name || '');
      if (modeSub) modeSub.textContent = 'Changes will update only Company #' + co.id + ' (' + (co.company_code || '') + '). Click Cancel Edit to create a new company.';
      if (cancelBtn) cancelBtn.hidden = false;
      form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },
    resetCompanyForm() {
      const form = document.getElementById('adOwnerSaveCompanyForm');
      if (!form) return;
      form.reset();
      const cidEl = form.querySelector('[name="company_id"]');
      if (cidEl) cidEl.value = '';
      const modeEl = form.querySelector('[name="save_mode"]');
      if (modeEl) modeEl.value = 'create';
      const muEl = form.querySelector('[name="max_users"]');
      if (muEl) muEl.value = '100';
      const modeTitle = document.getElementById('adOwnerCompanyModeTitle');
      const modeSub = document.getElementById('adOwnerCompanyModeSub');
      const cancelBtn = document.getElementById('adOwnerCancelEditBtn');
      if (modeTitle) modeTitle.textContent = 'Mode: Create New Company (Fresh Auto-Increment ID)';
      if (modeSub) modeSub.textContent = 'Submitting this form creates a brand-new isolated tenant workspace without modifying any existing company.';
      if (cancelBtn) cancelBtn.hidden = true;
      const picker = document.getElementById('adOwnerEditCompanyPicker');
      if (picker) {
        picker.value = '';
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(picker);
      }
      form.querySelectorAll('select').forEach((sel) => {
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
      });
      const localMsg = form.querySelector('[data-ad-form-msg]');
      if (localMsg) { localMsg.style.display = 'none'; localMsg.textContent = ''; }
    },
    loadPlanToEdit(planObj) {
      if (!planObj) return;
      const btn = document.querySelector('.ad-portal-rail [data-erp-pane="adOwnPanePlans"]');
      this.switchSubPane('companies', 'adOwnPanePlans', btn);
      const setById = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.value = val == null ? '' : String(val);
      };
      setById('adOwnerPlanIdInput', planObj.id || '');
      setById('adOwnerPlanNameInput', planObj.plan_name || '');
      setById('adOwnerPlanCodeInput', planObj.plan_code || '');
      setById('adOwnerPlanUsersInput', planObj.max_users || 5);
      setById('adOwnerPlanBranchesInput', planObj.max_branches || 2);
      setById('adOwnerPlanDaysInput', planObj.duration_days || 365);
      setById('adOwnerPlanPriceInput', planObj.price_annual || 0);
      setById('adOwnerPlanDescInput', planObj.description || '');
      let feats = {};
      try {
        feats = typeof planObj.features_json === 'string' ? JSON.parse(planObj.features_json || '{}') : (planObj.features_json || {});
      } catch (e) {}
      document.querySelectorAll('#adOwnerPlanFeatureBoxes [data-plan-feat]').forEach((cb) => {
        const k = cb.getAttribute('data-plan-feat');
        cb.checked = !!(feats && feats[k]);
      });
    },
    loadCustomRoleToEdit(roleArg) {
      let roleObj = roleArg;
      if (typeof roleArg === 'number' || (typeof roleArg === 'string' && /^\d+$/.test(roleArg))) {
        const list = Array.isArray(window.AD_CUSTOM_ROLES) ? window.AD_CUSTOM_ROLES : [];
        roleObj = list.find((r) => Number(r.id) === Number(roleArg)) || null;
      }
      if (!roleObj) return;
      const btn = document.querySelector('.ad-portal-rail [data-erp-pane="adSysPaneRoles"]');
      this.switchSubPane('system', 'adSysPaneRoles', btn);
      const setById = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.value = val == null ? '' : String(val);
      };
      setById('adCustomRoleIdInput', roleObj.id || '');
      setById('adCustomRoleNameInput', roleObj.role_name || '');
      setById('adCustomRoleDescInput', roleObj.description || '');
      const banner = document.getElementById('adCustomRoleEditBanner');
      if (banner) {
        banner.hidden = false;
        const nmEl = banner.querySelector('strong');
        if (nmEl) nmEl.textContent = 'Editing Custom Role: ' + (roleObj.role_name || ('#' + roleObj.id));
      }
      let perms = {};
      try {
        perms = typeof roleObj.permissions_json === 'string' ? JSON.parse(roleObj.permissions_json || '{}') : (roleObj.permissions_json || {});
      } catch (e) {}
      document.querySelectorAll('#adCustomRoleForm [data-rbac-mod]').forEach((cb) => {
        const mod = cb.getAttribute('data-rbac-mod');
        const act = cb.getAttribute('data-rbac-act');
        let granted = !!(perms && perms[mod] && perms[mod][act]);
        if (!granted && mod === 'accounts' && perms && perms.accounts === undefined && perms.reports) {
          granted = !!perms.reports[act];
        }
        cb.checked = granted;
      });
      const form = document.getElementById('adCustomRoleForm');
      if (form) form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },
    resetCustomRoleForm() {
      const form = document.getElementById('adCustomRoleForm');
      if (!form) return;
      form.reset();
      const idEl = document.getElementById('adCustomRoleIdInput');
      if (idEl) idEl.value = '';
      const banner = document.getElementById('adCustomRoleEditBanner');
      if (banner) banner.hidden = true;
      document.querySelectorAll('#adCustomRoleForm [data-rbac-mod]').forEach((cb) => { cb.checked = true; });
      const localMsg = form.querySelector('[data-ad-form-msg]');
      if (localMsg) { localMsg.style.display = 'none'; localMsg.textContent = ''; }
    },
    deleteCustomRole(roleId, roleName) {
      if (typeof window.confirm === 'function' && !window.confirm('Delete custom role "' + (roleName || ('#' + roleId)) + '"? Assigned staff will revert to their default role permissions.')) {
        return;
      }
      this.call('delete_custom_role', { role_id: Number(roleId) });
    },
    async rotateOwnerRecoveryKey() {
      const res = await this.callNoReload('owner_rotate_recovery_key', {});
      const box = document.getElementById('adOwnerNewRecoveryKeyBox');
      const val = document.getElementById('adOwnerNewRecoveryKeyVal');
      if (res && res.recovery_key && box && val) {
        val.textContent = res.recovery_key;
        box.hidden = false;
      }
    },
    openConvertTrialModal(cid) {
      const list = Array.isArray(window.AD_OWNER_COMPANIES) ? window.AD_OWNER_COMPANIES : [];
      const co = list.find((c) => Number(c.id) === Number(cid));
      const dlg = document.getElementById('adConvertTrialModal');
      if (!co || !dlg) return;
      document.getElementById('adConvCompId').value = String(co.id);
      document.getElementById('adConvCoLabel').textContent = co.name + ' (Code: ' + (co.company_code || '#' + co.id) + ')';
      const pSel = document.getElementById('adConvPlanSel');
      if (pSel) {
        if (co.plan_id && pSel.querySelector('option[value="' + co.plan_id + '"]')) {
          pSel.value = String(co.plan_id);
        } else if (pSel.options.length > 0) {
          pSel.selectedIndex = 0;
        }
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(pSel);
        this.onConvertPlanChange(pSel);
      }
      if (typeof dlg.showModal === 'function') dlg.showModal();
      else dlg.setAttribute('open', 'open');
    },
    onConvertPlanChange(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      if (!opt) return;
      const pid = Number(sel.value || 0);
      const users = Number(opt.getAttribute('data-users') || 25);
      const days = Math.max(1, Number(opt.getAttribute('data-days') || 365));
      const mods = Number(opt.getAttribute('data-mods') || 28);
      const uIn = document.getElementById('adConvMaxUsers');
      const tSel = document.getElementById('adConvTierSel');
      const dIn = document.getElementById('adConvValidUntil');
      const meta = document.getElementById('adConvPlanMeta');
      if (uIn) uIn.value = String(users);
      if (tSel && pid > 0) {
        tSel.value = 'custom';
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(tSel);
      }
      if (dIn) {
        const exp = new Date(Date.now() + days * 86400000);
        dIn.value = exp.toISOString().slice(0, 10);
      }
      if (meta) {
        meta.innerHTML = '<strong>Plan Preview:</strong> Max Active Seats: <strong>' + users + '</strong> · Modules Enabled: <strong>' + mods + '</strong> · Status on Save: <strong style="color:#15803d;">Active Paid</strong>';
      }
    },
    async submitConvertTrial(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'convert_trial_company');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, true);
      if (res && res.success) {
        document.getElementById('adConvertTrialModal')?.close();
      }
      return false;
    },
    openResetCompanyModal(cid) {
      const list = Array.isArray(window.AD_OWNER_COMPANIES) ? window.AD_OWNER_COMPANIES : [];
      const co = list.find((c) => Number(c.id) === Number(cid));
      const dlg = document.getElementById('adResetCompanyModal');
      if (!co || !dlg) return;
      const code = String(co.company_code || '');
      document.getElementById('adResetCompId').value = String(co.id);
      document.getElementById('adResetExpectedCodeRaw').value = code;
      document.getElementById('adResetExpectedCode').textContent = code;
      document.getElementById('adResetCoLabel').textContent = 'Target Company: #' + co.id + ' · ' + co.name + ' (' + code + ')';
      const inp = document.getElementById('adResetConfirmCode');
      if (inp) inp.value = '';
      if (typeof dlg.showModal === 'function') dlg.showModal();
      else dlg.setAttribute('open', 'open');
    },
    async submitResetCompany(event, form) {
      event.preventDefault();
      const expected = String((document.getElementById('adResetExpectedCodeRaw') || {}).value || '').trim().toUpperCase();
      const typed = String((document.getElementById('adResetConfirmCode') || {}).value || '').trim().toUpperCase();
      if (!expected || typed !== expected) {
        showToast('Company Code mismatch! Please type ' + expected + ' exactly.');
        return false;
      }
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'reset_company_data');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, true);
      if (res && res.success) {
        document.getElementById('adResetCompanyModal')?.close();
      }
      return false;
    },
    previewImageFile(input, imgId) {
      const img = document.getElementById(imgId);
      if (!img) return;
      const file = input && input.files && input.files[0];
      if (!file) {
        img.src = '';
        img.hidden = true;
        return;
      }
      const url = URL.createObjectURL(file);
      img.src = url;
      img.hidden = false;
    },
    filterPortalMenu(q) {
      const needle = String(q || '').trim().toLowerCase();
      const rail = document.querySelector('.ad-portal-rail');
      if (!rail) return;
      rail.querySelectorAll('.ad-erp-tab-btn').forEach((button) => {
        const label = button.querySelector('.pub-nav-label') || button;
        const terms = [label.textContent, label.getAttribute('data-i18n-orig'), button.dataset.erpTab].join(' ').toLowerCase();
        button.hidden = needle !== '' && !terms.includes(needle);
      });
      rail.querySelectorAll('.ad-portal-details').forEach((group) => {
        group.hidden = needle !== '' && !group.querySelector('.ad-erp-tab-btn:not([hidden])');
        if (needle && !group.hidden) group.open = true;
      });
    },
    printInvoice(invNo, total, tax, status, format, hideHeader) {
      const w = window.open('', '_blank', 'width=720,height=840');
      if (!w) return;
      const thermal = format === 'thermal_58' || format === 'thermal_80';
      const maxW = format === 'thermal_58' ? '58mm' : (format === 'thermal_80' ? '80mm' : '700px');
      const headerHtml = hideHeader ? '' : '<div style="border-bottom:2px solid #20374e;padding-bottom:10px;margin-bottom:14px;"><h2>AD Universe · Tax Invoice</h2><p>Vadodara · Authorized Service &amp; Sales</p></div>';
      w.document.write('<!doctype html><html><head><title>' + invNo + '</title></head><body style="font-family:sans-serif;max-width:' + maxW + ';margin:16px auto;padding:12px;border:1px solid #cbd5e1;">' + headerHtml + '<p><strong>Invoice No:</strong> ' + invNo + '</p><p><strong>Tax:</strong> ₹' + tax + '</p><p><strong>Grand Total:</strong> ₹' + total + '</p><p><strong>Status:</strong> ' + status + '</p><p style="font-size:11px;color:#475569;">Format: ' + (thermal ? format : 'Standard A4') + (hideHeader ? ' · Letterhead Mode (Header Hidden)' : '') + '</p><script>window.print();<\/script></body></html>');
      w.document.close();
    },
    printBarcodes(sku, name, mrp, copies) {
      const n = Math.max(1, Math.min(40, parseInt(copies || 6, 10)));
      const w = window.open('', '_blank', 'width=720,height=700');
      if (!w) return;
      let cards = '';
      for (let i = 0; i < n; i++) {
        cards += '<div style="border:1px dashed #334155;padding:8px;width:50mm;min-height:30mm;display:inline-block;margin:4px;text-align:center;font-size:11px;"><strong>' + name + '</strong><div style="font-family:monospace;letter-spacing:3px;font-size:15px;margin:4px 0;">|||| || ||| ||||</div><div>' + sku + ' · ₹' + mrp + '</div></div>';
      }
      w.document.write('<!doctype html><html><head><title>Barcode ' + sku + '</title></head><body style="font-family:sans-serif;padding:12px;">' + cards + '<script>window.print();<\/script></body></html>');
      w.document.close();
    },
    async callNoReload(op, payload, opts) {
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return null;
      const fd = new FormData();
      fd.append('action', 'ad_erp_action');
      fd.append('nonce', shell.getAttribute('data-nonce') || '');
      fd.append('op', op);
      Object.keys(payload || {}).forEach((k) => fd.append(k, String(payload[k])));
      return this._send(shell.getAttribute('data-ajax') || '', fd, false, opts);
    },
    async call(op, payload) {
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return;
      const fd = new FormData();
      fd.append('action', 'ad_erp_action');
      fd.append('nonce', shell.getAttribute('data-nonce') || '');
      fd.append('op', op);
      Object.keys(payload || {}).forEach((k) => fd.append(k, String(payload[k])));
      return this._send(shell.getAttribute('data-ajax') || '', fd, true);
    },
    async submit(event, op) {
      event.preventDefault();
      const form = event.target;
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', op);
      await this._send(shell.getAttribute('data-ajax') || '', fd, true, { form });
      return false;
    },
    async snapshot() {
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return;
      const fd = new FormData();
      fd.append('action', 'ad_erp_action');
      fd.append('nonce', shell.getAttribute('data-nonce') || '');
      fd.append('op', 'integrity_snapshot');
      const res = await this._send(shell.getAttribute('data-ajax') || '', fd, false);
      const pre = document.getElementById('adSnapshotPre');
      if (pre && res && res.snapshot) {
        pre.textContent = JSON.stringify(res.snapshot, null, 2);
        pre.style.display = 'block';
      }
    },
    async _send(url, fd, reloadOnOk, opts) {
      const shellEl = document.querySelector('.ad-portal-shell');
      if (shellEl && fd && typeof fd.get === 'function' && typeof fd.set === 'function') {
        const slugAttr = shellEl.getAttribute('data-company-slug') || '';
        const roleAttr = shellEl.getAttribute('data-portal-role') || '';
        if (slugAttr && !fd.get('company_slug')) {
          fd.set('company_slug', slugAttr);
        }
        if (roleAttr && !fd.get('portal_role')) {
          fd.set('portal_role', roleAttr);
        }
      }
      const opName = (fd && typeof fd.get === 'function') ? String(fd.get('op') || '') : '';
      const silent = !!(opts && opts.silent) || opName === 'tech_gps_ping' || opName === 'global_search';
      const formEl = opts && opts.form ? opts.form : null;
      const formMsgEl = formEl ? formEl.querySelector('[data-ad-form-msg]') : null;
      const msgEl = document.getElementById('adErpToast');
      const isReadOnly = (opName === 'get_customer_360' || opName === 'dashboard_data' || opName === 'get_complaint_detail' || opName === 'get_appliance_history' || opName === 'global_search');
      const showMsg = (txt, isErr) => {
        const cls = 'ad-booking-feedback ' + (isErr ? 'error' : 'success');
        if (msgEl) {
          msgEl.textContent = txt;
          msgEl.className = cls;
          msgEl.style.display = 'block';
        }
        if (formMsgEl) {
          formMsgEl.textContent = txt;
          formMsgEl.className = cls;
          formMsgEl.style.display = 'block';
        } else if (isErr && msgEl && typeof msgEl.scrollIntoView === 'function') {
          msgEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        if (!msgEl && !formMsgEl) showToast(txt);
      };
      try {
        if (!url) {
          throw new Error('AJAX endpoint URL is missing. Reload the portal page and try again.');
        }
        const r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' });
        const rawText = await r.text();
        let json = null;
        try {
          json = JSON.parse(rawText);
        } catch (parseErr) {
          const braceIdx = rawText.indexOf('{');
          if (braceIdx > 0) {
            try { json = JSON.parse(rawText.slice(braceIdx)); } catch (e2) {}
          }
        }
        if (json === null || typeof json !== 'object') {
          const t = String(rawText || '').trim();
          if (t === '-1') throw new Error('Security nonce expired (-1). Please refresh the page and try again.');
          if (t === '0') throw new Error('AJAX handler not registered (0). Verify plugin AD Universe Core is active.');
          const plain = t.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 180);
          throw new Error(plain ? ('Server error (HTTP ' + r.status + '): ' + plain) : ('Unexpected server response (HTTP ' + r.status + ').'));
        }
        const d = (json && json.data !== undefined) ? json.data : json;
        if (!json || !json.success) {
          if (d && typeof d === 'object' && window.AD_DISPATCH_LIVE_UPDATE) {
            if (d.ticket && typeof window.AD_DISPATCH_LIVE_UPDATE.onStatusUpdated === 'function') {
              window.AD_DISPATCH_LIVE_UPDATE.onStatusUpdated(d.ticket);
            }
            if (d.complaint && typeof window.AD_DISPATCH_LIVE_UPDATE.onStatusUpdated === 'function') {
              window.AD_DISPATCH_LIVE_UPDATE.onStatusUpdated(d.complaint);
            }
            if (d.stale_synced && typeof window.AD_DISPATCH_LIVE_UPDATE.syncNow === 'function') {
              window.AD_DISPATCH_LIVE_UPDATE.syncNow(true);
            }
          }
          const srvMsg = (d && typeof d === 'object' && d.message) ? d.message : (typeof d === 'string' && d ? d : '');
          throw new Error(srvMsg || ('Request rejected by server (HTTP ' + r.status + ', op: ' + (opName || 'unknown') + ').'));
        }
        if (!isReadOnly && !silent) {
          showMsg(d.message || 'Saved successfully.', false);
        }
        if (reloadOnOk) {
          try {
            if (window.sessionStorage && ['save_crm_master', 'update_crm_master', 'toggle_crm_master', 'delete_crm_master', 'save_inventory', 'create_amc', 'create_invoice', 'save_manufacturing_order', 'complete_manufacturing_order', 'save_company', 'create_company', 'create_portal_user', 'assign_staff_custom_role', 'toggle_staff_status', 'save_custom_role', 'delete_custom_role'].includes(opName)) {
              const curTabEl = document.querySelector('.ad-erp-panel.active');
              let curTab = curTabEl ? curTabEl.id.replace('erpTab_', '') : '';
              const curPaneEl = curTabEl ? curTabEl.querySelector('.ad-subpane.active, .ad-masters-pane.active, .ad-crm-pane.active') : null;
              let targetPane = curPaneEl ? curPaneEl.id : '';
              if (opName === 'create_amc') targetPane = 'adSvcPaneCalendar';
              if (opName === 'save_manufacturing_order' || opName === 'complete_manufacturing_order') targetPane = 'adMfgPaneList';
              if (opName === 'save_company' || opName === 'create_company') {
                this.resetCompanyForm();
                curTab = 'companies';
                targetPane = 'adOwnPaneList';
              } else if (['create_portal_user', 'assign_staff_custom_role', 'toggle_staff_status'].includes(opName)) {
                curTab = 'system';
                targetPane = 'adSysPaneCreateUser';
              } else if (['save_custom_role', 'delete_custom_role'].includes(opName)) {
                curTab = 'system';
                targetPane = 'adSysPaneRoles';
              }
              const subArg = (opName.includes('crm_master') && document.getElementById('adMasterTypeSelect')) ? document.getElementById('adMasterTypeSelect').value : '';
              if (curTab) {
                window.sessionStorage.setItem('ad_reopen_subpane', JSON.stringify({ tab: curTab, pane: targetPane, subarg: subArg }));
              }
            }
          } catch (stErr) {}
          window.setTimeout(() => window.location.reload(), 650);
        }
        return d;
      } catch (e) {
        const err = (e && e.message) ? e.message : 'Request failed.';
        if (!silent) {
          showMsg(err, true);
        }
        return (opts && opts.returnErrorObj) ? { success: false, message: err } : null;
      }
    },
    _esc(v) {
      return String(v == null ? '' : v).replace(/[<>&"]/g, (ch) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[ch]));
    },
    _tr(text) {
      return (window.ADUniverseI18n && window.ADUniverseI18n.getLang && window.ADUniverseI18n.getLang() !== 'en') ? window.ADUniverseI18n.t(text) : text;
    },
    switchActiveBranch(branchId) {
      return this.call('switch_active_branch', { branch_id: Number(branchId || 0) });
    },
    filterTransferItemsByBranch(branchId) {
      const sel = document.getElementById('adTransferItemSelect');
      if (!sel) return;
      const bid = String(branchId || '0');
      let firstVisibleVal = '';
      Array.from(sel.options).forEach((opt) => {
        if (!opt.value) return;
        const ob = String(opt.getAttribute('data-branch-id') || '0');
        const show = !bid || bid === '0' || ob === bid;
        opt.hidden = !show;
        opt.disabled = !show;
        if (show && !firstVisibleVal) firstVisibleVal = opt.value;
      });
      if (sel.selectedOptions && sel.selectedOptions[0] && sel.selectedOptions[0].disabled) {
        sel.value = firstVisibleVal || '';
      }
      if (window.ADSearchSelect && typeof window.ADSearchSelect.syncSelect === 'function') {
        window.ADSearchSelect.syncSelect(sel);
      }
    },
    populateEditBranch(branchId) {
      const list = Array.isArray(window.AD_BRANCHES_LIST) ? window.AD_BRANCHES_LIST : [];
      const br = list.find((b) => Number(b.id) === Number(branchId));
      const form = document.getElementById('adBranchMgmtForm');
      if (!br || !form) return;
      const setV = (id, v) => { const el = document.getElementById(id); if (el) el.value = v == null ? '' : String(v); };
      setV('adBrEditId', br.id || 0);
      setV('adBrCodeInp', br.branch_code || '');
      setV('adBrNameInp', br.branch_name || '');
      setV('adBrMgrInp', br.manager_name || '');
      setV('adBrPhoneInp', br.phone || '');
      setV('adBrEmailInp', br.email || '');
      setV('adBrCityInp', br.city || '');
      setV('adBrStateInp', br.state_name || 'Gujarat');
      setV('adBrPinInp', br.pincode || '');
      setV('adBrAddrInp', br.address || '');
      const codeEl = document.getElementById('adBrCodeInp');
      if (codeEl) codeEl.readOnly = !!Number(br.is_hq || 0);
      form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },
    resetBranchForm() {
      const form = document.getElementById('adBranchMgmtForm');
      if (!form) return;
      form.reset();
      const idEl = document.getElementById('adBrEditId');
      if (idEl) idEl.value = '0';
      const codeEl = document.getElementById('adBrCodeInp');
      if (codeEl) {
        codeEl.readOnly = false;
        codeEl.focus();
      }
    },
    inspectAnalyticsMonth(ym, monthLabel, calls, rev, btn) {
      document.querySelectorAll('#adMonthlyTrendChartCard .ad-chart-month-col').forEach((c) => c.classList.remove('active'));
      if (btn) btn.classList.add('active');
      const el = document.getElementById('adTrendReadout');
      if (el) {
        el.innerHTML = '<strong>' + this._esc(monthLabel || ym) + ':</strong> ' + Number(calls || 0) + ' service calls &middot; <strong>₹' + Number(rev || 0).toFixed(0) + '</strong> billed &middot; <button type="button" class="cat-chip active" style="padding:2px 8px;font-size:11px;" onclick="ADERP.openAnalyticsModal({month:\'' + this._esc(ym) + '\'})">Open Month Breakdown</button>';
      }
      this.openAnalyticsModal({ month: ym, title: (monthLabel || ym) + ' — Service & Revenue Breakdown' });
    },
    inspectAnalyticsPoint(monthLabel, count) {
      this.openAnalyticsModal({ title: String(monthLabel || '') + ' — Service Calls (' + Number(count || 0) + ')' });
    },
    openAnalyticsModal(opts) {
      opts = opts || {};
      const dlg = document.getElementById('adAnalyticsDetailModal');
      const body = document.getElementById('adAnalyticsModalBody');
      const titleEl = document.getElementById('adAnalyticsModalTitle');
      if (!dlg || !body) return;
      if (titleEl) {
        const headingParts = [];
        if (opts.area) headingParts.push('Area: ' + opts.area);
        if (opts.category) headingParts.push('Category: ' + opts.category);
        if (opts.month) headingParts.push('Month: ' + opts.month);
        titleEl.textContent = opts.title || (headingParts.length ? ('Analytics Breakdown — ' + headingParts.join(' · ')) : 'Analytics & Service Detail Breakdown');
      }
      const data = window.AD_ANALYTICS_DATA || { complaints: [], invoices: [] };
      const areas = Array.from(new Set((data.complaints || []).map((c) => c.area).filter(Boolean))).sort();
      const cats = Array.from(new Set((data.complaints || []).map((c) => c.category).filter(Boolean))).sort();
      const months = Array.from(new Set([].concat((data.complaints || []).map((c) => c.month), (data.invoices || []).map((i) => i.month)).filter(Boolean))).sort().reverse();
      if (opts.month && !months.includes(opts.month)) months.unshift(opts.month);
      const esc = (v) => this._esc(v);
      body.innerHTML =
        '<div class="ad-subbox" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;align-items:center;">' +
          '<input type="search" id="adAnModalSearch" class="clean-input compact-sel" placeholder="Search ticket / customer / issue..." oninput="ADERP.filterAnalyticsModal()">' +
          '<select id="adAnModalArea" class="clean-input compact-sel" onchange="ADERP.filterAnalyticsModal()"><option value="">All Areas</option>' + areas.map((a) => '<option value="' + esc(a) + '"' + (opts.area === a ? ' selected' : '') + '>' + esc(a) + '</option>').join('') + '</select>' +
          '<select id="adAnModalCat" class="clean-input compact-sel" onchange="ADERP.filterAnalyticsModal()"><option value="">All Categories</option>' + cats.map((c) => '<option value="' + esc(c) + '"' + (opts.category === c ? ' selected' : '') + '>' + esc(c) + '</option>').join('') + '</select>' +
          '<select id="adAnModalMonth" class="clean-input compact-sel" onchange="ADERP.filterAnalyticsModal()"><option value="">All Months</option>' + months.map((m) => '<option value="' + esc(m) + '"' + (opts.month === m ? ' selected' : '') + '>' + esc(m) + '</option>').join('') + '</select>' +
          '<select id="adAnModalStatus" class="clean-input compact-sel" onchange="ADERP.filterAnalyticsModal()"><option value="">All Statuses</option><option value="New">New</option><option value="Assigned">Assigned</option><option value="In Repair">In Progress</option><option value="Completed">Completed / Closed</option></select>' +
        '</div>' +
        '<div id="adAnModalSummary" style="font-size:12.5px;font-weight:700;margin-bottom:8px;color:var(--ad-muted);"></div>' +
        '<div class="ad-table-scroll" style="max-height:360px;"><table class="ad-erp-table is-compact" id="adAnModalTable"><thead><tr><th>Ticket</th><th>Customer</th><th>Area</th><th>Category &amp; Issue</th><th>Tech</th><th>Date</th><th>Status</th><th>Inspect</th></tr></thead><tbody></tbody></table></div>' +
        '<div id="adAnModalRevWrap" style="margin-top:12px;"></div>';
      if (!dlg.open) dlg.showModal();
      this.filterAnalyticsModal();
    },
    filterAnalyticsModal() {
      const data = window.AD_ANALYTICS_DATA || { complaints: [], invoices: [] };
      const q = String((document.getElementById('adAnModalSearch') || {}).value || '').trim().toLowerCase();
      const area = String((document.getElementById('adAnModalArea') || {}).value || '');
      const cat = String((document.getElementById('adAnModalCat') || {}).value || '');
      const mon = String((document.getElementById('adAnModalMonth') || {}).value || '');
      const stFilter = String((document.getElementById('adAnModalStatus') || {}).value || '');
      const doneSet = ['Work Completed', 'OTP Verified', 'Completed', 'Closed'];
      const workSet = ['On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'On Hold'];
      const esc = (v) => this._esc(v);

      const rows = (data.complaints || []).filter((c) => {
        if (area && c.area !== area) return false;
        if (cat && c.category !== cat) return false;
        if (mon && c.month !== mon) return false;
        if (stFilter) {
          if (stFilter === 'Completed' && !doneSet.includes(c.status)) return false;
          else if (stFilter === 'In Repair' && !workSet.includes(c.status)) return false;
          else if (stFilter === 'Assigned' && !['Assigned', 'Accepted'].includes(c.status)) return false;
          else if (stFilter === 'New' && !['New', 'Open', 'Pending'].includes(c.status)) return false;
        }
        if (q && !(c.ticket + ' ' + c.customer + ' ' + c.area + ' ' + c.category + ' ' + c.issue + ' ' + c.tech).toLowerCase().includes(q)) return false;
        return true;
      });
      const tbody = document.querySelector('#adAnModalTable tbody');
      if (tbody) {
        tbody.innerHTML = rows.length ? rows.map((r) =>
          '<tr><td><strong>' + esc(r.ticket) + '</strong></td><td>' + (r.customerId ? '<button type="button" class="ad-ticket-link-btn" onclick="document.getElementById(\'adAnalyticsDetailModal\')?.close();ADERP.openCustomer360(' + Number(r.customerId) + ')">' + esc(r.customer) + '</button>' : esc(r.customer)) + '</td><td>' + esc(r.area) + '</td><td><strong>' + esc(r.category) + '</strong><br><small>' + esc(r.issue) + '</small></td><td>' + esc(r.tech) + '</td><td>' + esc(r.date) + '</td><td><span class="ad-status-pill">' + esc(r.status) + '</span></td><td><button type="button" class="cat-chip active" onclick="document.getElementById(\'adAnalyticsDetailModal\')?.close();ADERP.openComplaintDetail(' + Number(r.id) + ')">Ticket</button></td></tr>'
        ).join('') : '<tr><td colspan="8">No matching complaints for this filter.</td></tr>';
      }
      const invs = (data.invoices || []).filter((iv) => !mon || iv.month === mon);
      const revSum = invs.reduce((s, iv) => s + Number(iv.total || 0), 0);
      const sumEl = document.getElementById('adAnModalSummary');
      if (sumEl) {
        sumEl.textContent = rows.length + ' matching complaint(s)' + (mon ? (' · ' + invs.length + ' invoice(s) totalling ₹' + revSum.toFixed(0) + ' in ' + mon) : '');
      }
      const revWrap = document.getElementById('adAnModalRevWrap');
      if (revWrap) {
        revWrap.innerHTML = (mon && invs.length) ? ('<div class="ad-subbox"><strong>Invoices in ' + esc(mon) + ':</strong> ' + invs.map((iv) => esc(iv.invoiceNo) + ' (' + esc(iv.customer) + ' · ₹' + Number(iv.total || 0).toFixed(0) + ' · ' + esc(iv.status) + ')').join(' | ') + '</div>') : '';
      }
    },
    downloadCustomerExcelTemplate() {
      const urls = window.AD_XLSX_URLS || {};
      if (urls.template) {
        window.location.href = urls.template;
        return;
      }
      this.downloadCustomerCsvTemplate();
    },
    exportCustomersExcel() {
      const urls = window.AD_XLSX_URLS || {};
      if (urls.export) {
        window.location.href = urls.export;
        return;
      }
      this.exportCustomersCsv();
    },
    downloadCustomerCsvTemplate() {
      const csv = 'Full Name,Mobile,Email,Country,State,City,Area,Pincode,Address,Label,GSTIN,Credit Limit,Credit Days\nRamesh Patel,9876543210,customer@example.com,India,Gujarat,Vadodara,Alkapuri,390007,"42 Alkapuri Society, Vadodara",Home,,15000,15\n';
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'ad-universe-customer-template.csv';
      a.click();
      URL.revokeObjectURL(url);
    },
    exportCustomersCsv() {
      const safeCell = (v) => {
        let s = String(v == null ? '' : v).replace(/[\r\n]+/g, ' ');
        if (/^[=+\-@\t]/.test(s)) s = "'" + s;
        return '"' + s.replace(/"/g, '""') + '"';
      };
      const hdr = ['Code', 'Full Name', 'Mobile', 'Email', 'Country', 'State', 'City', 'Area', 'Pincode', 'Address', 'GSTIN', 'Credit Limit', 'Credit Days', 'Portal Login'].map(safeCell).join(',');
      const rows = (window.AD_CUSTOMER_INDEX || []).map((c) => [c.code, c.name, c.mobile, c.email, c.country, c.stateName, c.city, c.area, c.pincode, c.address, c.gstin, c.creditLimit, c.creditDays, c.portalLogin].map(safeCell).join(','));
      const blob = new Blob([[hdr, ...rows].join('\n')], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'ad-universe-customers.csv';
      a.click();
      URL.revokeObjectURL(url);
    },
    loadCustomerCsvFile(input, targetId) {
      const file = input && input.files && input.files[0];
      const ta = document.getElementById(targetId);
      if (!file || !ta) return;
      if (/\.xlsx$/i.test(file.name)) {
        ta.value = '';
        ta.placeholder = 'Excel (.xlsx) selected: ' + file.name + ' — click Upload & Import below.';
        return;
      }
      const reader = new FileReader();
      reader.onload = () => { ta.value = String(reader.result || ''); };
      reader.readAsText(file);
    },
    async submitCustomerBulkImport(event, form) {
      event.preventDefault();
      const shell = document.querySelector('.ad-portal-shell');
      if (!shell) return false;
      const fileInp = document.getElementById('adBulkCustImportFile');
      const txtInp = document.getElementById('adBulkCustomerCsvText');
      if (!(fileInp && fileInp.files && fileInp.files.length) && !(txtInp && txtInp.value.trim())) {
        showToast('Please select an Excel (.xlsx) or CSV file, or paste CSV rows.');
        return false;
      }
      const fd = new FormData(form);
      fd.set('action', 'ad_erp_action');
      fd.set('nonce', shell.getAttribute('data-nonce') || '');
      fd.set('op', 'import_customers_excel');
      await this._send(shell.getAttribute('data-ajax') || '', fd, true);
      return false;
    },
    applyInventoryProductToForm(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      const form = sel ? sel.closest('form') : null;
      if (!opt || !form || !opt.value || opt.value === '0') return;
      const cat = opt.getAttribute('data-cat') || '';
      const mod = opt.getAttribute('data-model') || '';
      const catEl = form.elements.namedItem('category');
      const modEl = form.elements.namedItem('model_name');
      if (catEl && cat) {
        catEl.value = cat;
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(catEl);
      }
      if (modEl && mod) modEl.value = mod;
    },
    populateEditTech(techId) {
      const t = (window.AD_TECHNICIANS_INDEX || []).find((x) => Number(x.id) === Number(techId));
      const form = document.getElementById('adTechUpdateForm');
      if (!t || !form) return;
      ['full_name', 'mobile', 'commission_pct', 'base_salary'].forEach((k) => {
        const el = form.elements.namedItem(k);
        const map = { full_name: t.name, mobile: t.mobile, commission_pct: t.commissionPct, base_salary: t.baseSalary };
        if (el) el.value = map[k] != null ? String(map[k]) : '';
      });
      const areaEl = form.elements.namedItem('service_areas');
      if (areaEl) areaEl.value = t.areas || '';
      const catsLower = String(t.categories || t.skills || '').toLowerCase();
      document.querySelectorAll('#adEditTechCatsWrap input[type="checkbox"]').forEach((cb) => {
        cb.checked = catsLower.includes(cb.value.toLowerCase());
      });
    },
    openEditTech(techId) {
      const btn = document.querySelector('.ad-portal-rail [data-erp-pane="adTechPaneAllocate"]');
      this.switchSubPane('technicians', 'adTechPaneAllocate', btn);
      const sel = document.getElementById('adTechEditSelect');
      if (sel) {
        sel.value = String(techId);
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel);
        this.populateEditTech(techId);
      }
    },
    filterAdminFleet(mode, btn) {
      if (btn && btn.parentElement) {
        btn.parentElement.querySelectorAll('.cat-chip').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
      }
      document.querySelectorAll('#adAdminFleetTable tbody tr[data-fleet-online]').forEach((tr) => {
        const m = tr.getAttribute('data-fleet-online');
        tr.hidden = mode !== 'all' && m !== mode;
      });
    },
    filterDispatchTechs(mode, btn) {
      if (btn && btn.parentElement) {
        btn.parentElement.querySelectorAll('.cat-chip').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
      }
      document.querySelectorAll('.ad-dispatch-team-list .ad-dispatch-tech').forEach((card) => {
        const st = card.getAttribute('data-tech-online');
        card.hidden = mode !== 'all' && st !== mode;
      });
    },
    _matchTechCategory(ticketCat, techCats) {
      const catLow = String(ticketCat || '').toLowerCase().trim();
      const techLow = String(techCats || '').toLowerCase();
      if (!catLow || !techLow) return true;
      if (techLow.includes(catLow)) return true;
      const stop = new Set(['purifier', 'service', 'servicing', 'repair', 'system', 'water', 'electric', 'split', 'gas', 'replacement', 'routine', 'filter', 'check', 'low', 'bad', 'new', 'amc', 'complaint', 'breakdown', 'other', 'issue', 'general', 'pm', 'leakage', 'flow', 'tds', 'pump', 'motor', 'failure', 'not', 'heating', 'installation', 'call']);
      const tokens = catLow.split(/[\s\/,&\-]+/).filter((t) => t.length >= 2 && !stop.has(t));
      if (!tokens.length) return true;
      return tokens.some((tok) => {
        const escTok = tok.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return new RegExp('(?:^|[^a-z0-9])' + escTok + '(?:$|[^a-z0-9])').test(techLow);
      });
    },
    filterNewTicketTechs() {
      const catSel = document.getElementById('adJobIssueCatSelect');
      const appSel = document.getElementById('adJobApplianceSelect');
      const techSel = document.getElementById('adJobTechSelect');
      if (!catSel || !techSel) return;
      const appOpt = appSel && appSel.selectedOptions ? appSel.selectedOptions[0] : null;
      const issueOpt = catSel.selectedOptions ? catSel.selectedOptions[0] : null;
      const needleParts = [
        (appOpt && appOpt.dataset && appOpt.dataset.category) ? appOpt.dataset.category : '',
        (issueOpt && issueOpt.dataset && issueOpt.dataset.category) ? issueOpt.dataset.category : '',
        catSel.value || ''
      ].filter(Boolean);
      const needle = needleParts.join(' ').trim();
      Array.from(techSel.options).forEach((opt) => {
        if (!opt.value || opt.value === '0') return;
        const tc = String(opt.getAttribute('data-categories') || '');
        const match = this._matchTechCategory(needle, tc);
        opt.hidden = !match;
        opt.disabled = !match;
      });
      const selOpt = techSel.selectedOptions ? techSel.selectedOptions[0] : null;
      if (selOpt && selOpt.disabled) techSel.value = '0';
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(techSel);
    },
    filterAssignTechOptions(ticketSel) {
      const techSel = document.getElementById('adDispatchAssignTechSel');
      if (!ticketSel || !techSel) return;
      const tOpt = ticketSel.selectedOptions ? ticketSel.selectedOptions[0] : null;
      const cat = String((tOpt && tOpt.getAttribute('data-category')) || '').trim();
      let emptyHint = techSel.querySelector('option[data-no-cat-match="1"]');
      if (emptyHint) emptyHint.remove();
      let matches = 0;
      Array.from(techSel.options).forEach((opt) => {
        if (!opt.value) return;
        const tc = String(opt.getAttribute('data-categories') || '');
        const ok = this._matchTechCategory(cat, tc);
        opt.hidden = !ok;
        opt.disabled = !ok;
        if (ok) matches++;
      });
      const curOpt = techSel.selectedOptions ? techSel.selectedOptions[0] : null;
      if (curOpt && curOpt.disabled) techSel.value = '';
      if (matches === 0 && cat) {
        const hint = document.createElement('option');
        hint.value = '';
        hint.disabled = true;
        hint.dataset.noCatMatch = '1';
        hint.textContent = 'No technician qualified for "' + cat + '"';
        techSel.appendChild(hint);
      }
      if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(techSel);
    },
    applyDispatchBottomMultiFilter() {
      const tbl = document.getElementById('adDispatchComplaintsTable');
      if (!tbl) return;
      const q = String((document.getElementById('adDispatchComplaintSearch') || {}).value || '').trim().toLowerCase();
      const area = String((document.getElementById('adDispatchCmpAreaFilter') || {}).value || '').toLowerCase();
      const cat = String((document.getElementById('adDispatchCmpCatFilter') || {}).value || '').toLowerCase();
      const from = String((document.getElementById('adDispatchCmpFromFilter') || {}).value || '');
      const to = String((document.getElementById('adDispatchCmpToFilter') || {}).value || '');
      const actChip = document.querySelector('.ad-dispatch-complaints-chips .cat-chip.active');
      const status = actChip ? (actChip.getAttribute('data-dispatch-cmp-status') || 'all') : 'all';
      const newSet = ['New', 'Open', 'Pending'];
      const assSet = ['Assigned', 'Accepted'];
      const workSet = ['On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'On Hold'];
      const otpSet = ['Work Completed', 'OTP Pending'];
      const doneSet = ['Completed', 'Closed', 'OTP Verified'];
      tbl.querySelectorAll('tbody tr[data-dispatch-cmp-status]').forEach((row) => {
        const st = row.getAttribute('data-dispatch-cmp-status') || '';
        const ra = row.getAttribute('data-area') || '';
        const rc = row.getAttribute('data-category') || '';
        const rd = row.getAttribute('data-date') || '';
        const txt = (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
        const stOk = status === 'all' ||
          (status === 'New' ? newSet.includes(st) :
          (status === 'Assigned' ? assSet.includes(st) :
          (status === 'In Repair' ? workSet.includes(st) :
          (status === 'Work Completed' ? otpSet.includes(st) :
          (status === 'Completed' ? doneSet.includes(st) : st === status)))));
        const ok = stOk && (!q || txt.includes(q)) && (!area || ra.includes(area)) && (!cat || rc.includes(cat)) && (!from || (rd && rd >= from)) && (!to || (rd && rd <= to));
        row.hidden = !ok;
      });
    },
    async openComplaintDetail(complaintId) {
      const dlg = document.getElementById('adCompDetailModal') || document.getElementById('adComplaintDetailModal');
      const body = document.getElementById('adCompDetailBody') || document.getElementById('adCompModalBody');
      if (!dlg || !body) return;
      if (!dlg.dataset.reviewCancelBound) {
        dlg.dataset.reviewCancelBound = '1';
        dlg.addEventListener('cancel', (ev) => {
          if (this._activeReviewRequired && Number(this._activeComplaintId) > 0) {
            ev.preventDefault();
            showToast('Please submit your mandatory 1–5 star technician review first.', true);
          }
        });
      }
      this._activeReviewRequired = false;
      this._activeComplaintId = Number(complaintId);
      const closeBtn = document.getElementById('adCompDetailCloseBtn');
      if (closeBtn) {
        closeBtn.classList.remove('is-locked');
        closeBtn.setAttribute('aria-disabled', 'false');
      }
      body.innerHTML = '<p class="service-sub">Loading service breakdown &amp; messages...</p>';
      if (!dlg.open) {
        if (typeof dlg.showModal === 'function') dlg.showModal();
        else dlg.setAttribute('open', 'open');
      }
      const res = await this.callNoReload('get_complaint_detail', { complaint_id: complaintId });
      if (!res || !res.complaint) {
        body.innerHTML = '<p class="ad-booking-feedback error" style="display:block;">Could not load complaint details.</p>';
        return;
      }
      const c = res.complaint;
      const cu = res.customer || {};
      const app = res.appliance || null;
      const msgs = res.messages || [];
      const parts = res.parts || [];
      let cf = {};
      try { cf = JSON.parse(c.custom_fields_json || '{}') || {}; } catch (e) {}
      const esc = (v) => this._esc(v);
      const tr = (v) => esc(this._tr(v));
      const cleanIssue = (v) => String(v == null ? '' : v)
        .replace(/\b(zero\s+reload\s+assign(?:ment)?\s+test|q\d+\s+reload\s+assign(?:ment)?\s+test|reload\s+assign(?:ment)?\s+test)\b/gi, '')
        .replace(/\s{2,}/g, ' ')
        .replace(/^[\s·\-:]+|[\s·\-:]+$/g, '');
      const tktDisp = String(c.ticket_no || '').replace(/^TKT-20(\d{2})-/, 'TKT-$1-');
      const fullAddr = cf.service_address || [cu.address, c.area || cu.area, cu.city].filter(Boolean).join(', ');
      const probPhoto = c.problem_photo_url || cf.problem_photo || '';
      const photoHtml = /^(https?:\/\/|\/(?!\/))/i.test(probPhoto)
        ? '<div style="margin-top:8px;"><strong>Uploaded Problem Photo:</strong><br><a href="' + esc(probPhoto) + '" target="_blank" rel="noopener"><img src="' + esc(probPhoto) + '" alt="Problem Photo" style="max-width:220px;max-height:130px;border-radius:8px;border:1px solid var(--ad-border);margin-top:4px;object-fit:cover;"></a></div>'
        : '';
      const isCustomerRole = Boolean(
        document.getElementById('adCustPwaShell') ||
        document.getElementById('adCompModalTitle')?.closest('.ad-suite-content')?.querySelector('.ad-customer-view')
      );
      const techName = c.technician_name || c.assigned_tech_name || 'Assigned Service Specialist';
      const workPerf = c.work_performed || c.engineer_remark || cf.engineer_remark || cf.work_performed || '';
      const completedAt = c.work_completed_at || c.closed_at || c.otp_verified_at || '';
      const revData = res.customer_review || c.customer_review || cf.customer_review || null;
      const revRequired = Boolean(isCustomerRole && res.review_required && !revData);
      this._activeReviewRequired = revRequired;
      this._activeReviewRating = 0;
      if (dlg && !dlg.dataset.adRevLockBound) {
        dlg.dataset.adRevLockBound = '1';
        dlg.addEventListener('cancel', (ev) => {
          if (this._activeReviewRequired && Number(this._activeComplaintId) > 0) {
            ev.preventDefault();
            this.tryCloseComplaintDetail();
          }
        });
        dlg.addEventListener('click', (ev) => {
          if (ev.target === dlg && this._activeReviewRequired && Number(this._activeComplaintId) > 0) {
            this.tryCloseComplaintDetail();
          }
        });
      }
      if (closeBtn) {
        closeBtn.classList.toggle('is-locked', revRequired);
        closeBtn.setAttribute('aria-disabled', revRequired ? 'true' : 'false');
        closeBtn.title = revRequired ? 'Submit 1–5 star rating to close summary' : 'Close';
      }

      const breakdownHtml =
        '<div class="ad-detail-breakdown">' +
          '<div class="ad-detail-breakdown-cell"><small>Assigned Technician</small><strong>' + esc(techName) + '</strong></div>' +
          '<div class="ad-detail-breakdown-cell"><small>Completion Timestamp</small><strong>' + esc(completedAt || 'In Progress') + '</strong></div>' +
          '<div class="ad-detail-breakdown-cell"><small>Issue Resolved</small><strong>' + tr(cleanIssue(c.problem_category) || 'Service Request') + '</strong></div>' +
          '<div class="ad-detail-breakdown-cell"><small>Bill / Ref #</small><strong>' + esc(c.bill_no || '—') + '</strong></div>' +
        '</div>' +
        (workPerf ? ('<div class="ad-subbox" style="margin-bottom:10px;"><strong>Work Performed / Technical Resolution:</strong> ' + esc(workPerf) + '</div>') : '');

      const partsHtml = parts.length
        ? ('<div class="ad-subbox" style="margin-bottom:10px;"><strong>Materials &amp; Spare Parts Used:</strong><div class="ad-cust-parts-chips">' +
          parts.map((pt) => '<span class="ad-cust-part-chip">' + esc(pt.part_name || ('Spare #' + pt.item_id)) + ' &times; ' + esc(pt.qty) + (Number(pt.unit_price || 0) > 0 ? (' · ₹' + Number(pt.unit_price).toFixed(0)) : '') + ' (' + tr(pt.status || 'Used') + ')</span>').join('') +
          '</div></div>')
        : '<div class="ad-subbox" style="margin-bottom:10px;font-size:12.5px;"><strong>Materials &amp; Spare Parts Used:</strong> None recorded for this job.</div>';

      let reviewHtml = '';
      if (isCustomerRole && revRequired) {
        reviewHtml =
          '<div class="ad-cust-review-box" id="adCustMandatoryReviewBox">' +
            '<strong style="display:block;font-size:14px;"><i class="fa-solid fa-star" aria-hidden="true"></i> Mandatory Technician Rating (Required Before Closing)</strong>' +
            '<p style="margin:4px 0 8px;font-size:12.5px;">Please rate ' + esc(techName) + ' from 1 to 5 stars to complete and dismiss this summary.</p>' +
            '<div class="ad-cust-star-row" id="adCustReviewStars" role="radiogroup" aria-label="Technician Star Rating">' +
              [1, 2, 3, 4, 5].map((st) => '<button type="button" class="ad-cust-star-btn" data-star="' + st + '" onclick="ADERP.setComplaintStar(' + st + ')" aria-label="' + st + ' Star"><i class="fa-solid fa-star" aria-hidden="true"></i></button>').join('') +
            '</div>' +
            '<textarea id="adCustReviewComment" class="clean-input" rows="2" placeholder="Share feedback about service quality or parts (optional)..." style="margin-bottom:8px;"></textarea>' +
            '<button type="button" class="ad-cust-primary-btn" id="adCustSubmitReviewBtn" onclick="ADERP.submitComplaintReview(' + Number(c.id) + ')">Submit Mandatory Review</button>' +
          '</div>';
      } else if (revData && Number(revData.rating || 0) > 0) {
        const rNum = Number(revData.rating);
        const starsStr = '★'.repeat(rNum) + '☆'.repeat(Math.max(0, 5 - rNum));
        const gUrl = res.google_review_url || '';
        reviewHtml =
          '<div class="ad-cust-review-box" style="border-color:rgba(22,163,74,0.45);">' +
            '<strong>Customer Technician Rating: <span style="color:#f59e0b;">' + starsStr + '</span> (' + rNum + '/5)</strong>' +
            (revData.comment ? ('<p style="margin:4px 0 0;font-size:12.5px;">' + esc(revData.comment) + '</p>') : '') +
            (isCustomerRole && rNum >= 4 && gUrl
              ? ('<div><a class="ad-cust-google-btn" href="' + esc(gUrl) + '" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Share Your 5-Star Experience on Google Reviews</a></div>')
              : (rNum <= 3 ? '<small style="display:block;margin-top:4px;opacity:0.8;">Private internal service feedback recorded.</small>' : '')) +
          '</div>';
      }

      const isTechRole = Boolean(document.getElementById('adTechPwaShell'));
      const parentComp = res.parent_complaint || null;
      const parentHtml = parentComp
        ? ('<div class="ad-subbox ad-parent-complaint-box" style="margin-bottom:10px;border-left:3px solid var(--ad-accent,#b55132);">' +
            '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">' +
              '<strong><i class="fa-solid fa-link" aria-hidden="true"></i> Linked Previous / Original Complaint: ' + esc(parentComp.short_ticket || parentComp.ticket_no || ('#' + parentComp.id)) + '</strong>' +
              '<span class="ad-status-pill">' + tr(parentComp.status || 'Closed') + '</span>' +
            '</div>' +
            '<div style="font-size:12.5px;margin-top:4px;">' +
              '<strong>Date:</strong> ' + esc(parentComp.service_date || '—') +
              (parentComp.technician_name ? (' &middot; <strong>Tech:</strong> ' + esc(parentComp.technician_name)) : '') +
              '<br><strong>Original Issue:</strong> ' + esc(cleanIssue(parentComp.problem_category || parentComp.problem_description || 'Service')) +
              (parentComp.work_performed ? ('<br><strong>Past Work Performed:</strong> ' + esc(parentComp.work_performed)) : '') +
            '</div>' +
            (Array.isArray(parentComp.parts_used) && parentComp.parts_used.length
              ? ('<div class="ad-cust-parts-chips" style="margin-top:6px;">' + parentComp.parts_used.map((pt) => '<span class="ad-cust-part-chip">' + esc(pt.part_name || ('Spare #' + pt.item_id)) + ' &times; ' + esc(pt.qty) + '</span>').join('') + '</div>')
              : '<small style="display:block;margin-top:4px;opacity:0.75;">No spare parts recorded in linked original complaint.</small>') +
          '</div>')
        : '';

      const custMsgs = Array.isArray(res.customer_messages) ? res.customer_messages : msgs.filter((m) => String(m.visibility || '') === 'customer');
      const techMsgs = Array.isArray(res.technician_messages) ? res.technician_messages : msgs.filter((m) => String(m.visibility || '') !== 'customer');
      const renderThread = (list, emptyTxt) => (list && list.length)
        ? list.map((m) => '<div class="ad-subbox" style="padding:8px;font-size:12.5px;"><strong>' + esc(m.sender_name || m.sender_role || 'Team') + ':</strong> ' + esc(m.message_text) + ' <small style="opacity:0.7;">(' + esc(m.created_at || '') + ')</small></div>').join('')
        : '<div class="ad-subbox" style="font-size:12px;">' + esc(emptyTxt) + '</div>';

      let chatHtml = '';
      if (isCustomerRole) {
        chatHtml =
          '<div class="ad-thread-card" style="margin-top:12px;">' +
            '<strong style="font-size:12.5px;"><i class="fa-solid fa-comments" aria-hidden="true"></i> Customer ↔ Office Support Thread</strong>' +
            '<div style="max-height:175px;overflow:auto;display:grid;gap:6px;margin:6px 0 10px;">' + renderThread(custMsgs, 'No support messages yet.') + '</div>' +
            '<form class="ad-subbox" id="adCompCustMsgForm" onsubmit="return ADERP.submitComplaintMessage(event, this)">' +
              '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '"><input type="hidden" name="visibility" value="customer">' +
              '<input type="text" name="message_text" class="clean-input" style="margin-bottom:8px;" placeholder="Share update or instruction with Office..." required>' +
              '<button type="submit" class="detail-buy-button compact-pill">Send Message to Office</button>' +
            '</form>' +
          '</div>';
      } else if (isTechRole) {
        chatHtml =
          '<div class="ad-thread-card" style="margin-top:12px;">' +
            '<strong style="font-size:12.5px;"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Technician ↔ Office Thread (Hidden from Customer)</strong>' +
            '<div style="max-height:175px;overflow:auto;display:grid;gap:6px;margin:6px 0 10px;">' + renderThread(techMsgs, 'No internal office/technician remarks yet.') + '</div>' +
            '<form class="ad-subbox" id="adCompTechRemarkForm" onsubmit="return ADERP.submitComplaintMessage(event, this)">' +
              '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '"><input type="hidden" name="visibility" value="technician">' +
              '<input type="text" name="message_text" class="clean-input" style="margin-bottom:8px;" placeholder="Internal technical update for Office..." required>' +
              '<button type="submit" class="cat-chip active">Send Technical Remark</button>' +
            '</form>' +
          '</div>';
      } else {
        chatHtml =
          '<div class="ad-three-way-chat-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin-top:12px;">' +
            '<div class="ad-subbox ad-thread-card" style="border-top:3px solid #2563eb;">' +
              '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;"><strong style="font-size:12.5px;">Customer ↔ Office Thread</strong><span class="ad-status-pill">Customer Visible</span></div>' +
              '<div style="max-height:165px;overflow:auto;display:grid;gap:6px;margin-bottom:8px;">' + renderThread(custMsgs, 'No customer messages yet.') + '</div>' +
              '<form id="adCompCustMsgForm" onsubmit="return ADERP.submitComplaintMessage(event, this)">' +
                '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '"><input type="hidden" name="visibility" value="customer">' +
                '<input type="text" name="message_text" class="clean-input" style="margin-bottom:8px;" placeholder="Reply visible to Customer..." required>' +
                '<button type="submit" class="detail-buy-button compact-pill">Send to Customer</button>' +
              '</form>' +
            '</div>' +
            '<div class="ad-subbox ad-thread-card" style="border-top:3px solid #d97706;">' +
              '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;"><strong style="font-size:12.5px;">Technician ↔ Office Thread</strong><span class="ad-dispatch-pill warn">Hidden from Customer</span></div>' +
              '<div style="max-height:165px;overflow:auto;display:grid;gap:6px;margin-bottom:8px;">' + renderThread(techMsgs, 'No internal technician remarks yet.') + '</div>' +
              '<form id="adCompTechRemarkForm" onsubmit="return ADERP.submitComplaintMessage(event, this)">' +
                '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '"><input type="hidden" name="visibility" value="technician">' +
                '<input type="text" name="message_text" class="clean-input" style="margin-bottom:8px;" placeholder="Internal instruction for Technician..." required>' +
                '<button type="submit" class="cat-chip active">Send Tech Remark</button>' +
              '</form>' +
            '</div>' +
          '</div>';
      }

      body.innerHTML =
        '<div class="ad-subbox" style="margin-bottom:12px;">' +
        '<div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;"><strong>' + esc(tktDisp) + ' · <span>' + tr(cleanIssue(c.problem_category) || 'Service') + '</span> <span class="ad-dispatch-pill">' + tr(c.source || 'CRM') + '</span></strong><span class="ad-status-pill">' + tr(c.status) + '</span></div>' +
        '<div><strong>Customer:</strong> ' + esc(cu.full_name || '—') + ' (' + esc(cu.mobile || '') + ') &middot; <strong>Address:</strong> ' + esc(fullAddr || '—') + '</div>' +
        (app ? ('<div><strong>Appliance:</strong> ' + tr(app.category || 'RO Purifier') + ' &middot; ' + esc((app.brand || '') + ' ' + (app.model_name || '')) + ' (S/N: ' + esc(app.serial_number || '—') + ')</div>') : '') +
        '<div><strong>Description:</strong> ' + esc(cleanIssue(c.problem_description) || cleanIssue(c.problem_category) || '—') + '</div>' +
        photoHtml +
        (c.completion_otp ? ('<div><strong>6-Digit Customer OTP:</strong> <code>' + esc(c.completion_otp) + '</code></div>') : '') +
        (!isCustomerRole && cf.engineer_remark ? ('<div style="margin-top:4px;"><strong>Technician Internal Remark:</strong> ' + esc(cf.engineer_remark) + '</div>') : '') +
        '</div>' +
        parentHtml +
        breakdownHtml +
        partsHtml +
        reviewHtml +
        chatHtml;
      if (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') {
        window.ADUniverseI18n.applyDom(dlg);
      }
    },
    tryCloseComplaintDetail() {
      const dlg = document.getElementById('adCompDetailModal') || document.getElementById('adComplaintDetailModal');
      if (!dlg) return;
      if (this._activeReviewRequired && Number(this._activeComplaintId) > 0) {
        showToast('Please submit your mandatory 1–5 star technician review first.', true);
        const box = document.getElementById('adCustMandatoryReviewBox');
        if (box) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
      if (typeof dlg.close === 'function') dlg.close();
      else dlg.removeAttribute('open');
    },
    setComplaintStar(star) {
      const val = Math.max(1, Math.min(5, Number(star) || 0));
      this._activeReviewRating = val;
      document.querySelectorAll('#adCustReviewStars .ad-cust-star-btn').forEach((btn) => {
        btn.classList.toggle('is-selected', Number(btn.getAttribute('data-star')) <= val);
      });
    },
    async submitComplaintReview(complaintId) {
      const rating = Number(this._activeReviewRating || 0);
      if (rating < 1 || rating > 5) {
        showToast('Please tap a rating from 1 to 5 stars.', true);
        return;
      }
      const comment = (document.getElementById('adCustReviewComment') || {}).value || '';
      const btn = document.getElementById('adCustSubmitReviewBtn');
      if (btn) btn.disabled = true;
      const res = await this.callNoReload('submit_complaint_review', {
        complaint_id: Number(complaintId),
        rating: rating,
        comment: comment
      });
      if (btn) btn.disabled = false;
      if (!res || !res.success) return;
      this._activeReviewRequired = false;
      window.AD_CUST_PENDING_REVIEW_ID = 0;
      const closeBtn = document.getElementById('adCompDetailCloseBtn');
      if (closeBtn) {
        closeBtn.classList.remove('is-locked');
        closeBtn.setAttribute('aria-disabled', 'false');
        closeBtn.title = 'Close';
      }
      const cidNum = Number(complaintId);
      document.querySelectorAll('[data-cust-comp-id="' + cidNum + '"] .ad-cust-rate-pill, [data-cust-ticket-id="' + cidNum + '"] .ad-cust-rate-pill').forEach((badge) => {
        badge.classList.add('is-done');
        badge.innerHTML = '<i class="fa-solid fa-star" aria-hidden="true"></i> ' + rating + '/5';
      });
      const nudge = document.getElementById('adCustPendingReviewNudge');
      if (nudge) nudge.remove();
      const box = document.getElementById('adCustMandatoryReviewBox');
      if (box) {
        const esc = (v) => this._esc(v);
        const gUrl = res.show_google_review ? (res.google_review_url || (window.AD_PORTAL_COMPANY && window.AD_PORTAL_COMPANY.googleReviewUrl) || '') : '';
        box.style.borderColor = 'rgba(22,163,74,0.45)';
        box.innerHTML =
          '<strong><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Review Submitted (' + rating + '/5 Stars)</strong>' +
          '<p style="margin:6px 0;font-size:12.5px;">' + esc(res.message || 'Thank you for sharing your rating!') + '</p>' +
          (res.show_google_review && gUrl
            ? ('<a class="ad-cust-google-btn" href="' + esc(gUrl) + '" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Post on Google Reviews</a>')
            : '') +
          '<div style="margin-top:10px;"><button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.tryCloseComplaintDetail()">Close Summary</button></div>';
        if (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') {
          window.ADUniverseI18n.applyDom(box);
        }
      }
    },
    async submitComplaintMessage(event, form) {
      event.preventDefault();
      const fd = new FormData(form);
      const cid = Number(fd.get('complaint_id') || 0);
      const res = await this.callNoReload('add_complaint_message', {
        complaint_id: cid,
        visibility: fd.get('visibility') || 'internal',
        message_text: fd.get('message_text') || ''
      });
      if (res && res.success) {
        this.openComplaintDetail(cid);
      }
      return false;
    },
    _gmapScriptPromise: null,
    _sessionGeo: null,
    _fullLeafletMap: null,
    _fullMarkerLayer: null,
    _fullMarkerByCompId: {},
    _miniLeafletMap: null,
    _miniMarkerLayer: null,
    _leafletLoadPromise: null,
    loadLeafletSdk() {
      if (window.L && typeof window.L.map === 'function') return Promise.resolve(true);
      if (this._leafletLoadPromise) return this._leafletLoadPromise;
      this._leafletLoadPromise = new Promise((resolve) => {
        if (!document.querySelector('link[href*="leaflet"]')) {
          const lk = document.createElement('link');
          lk.rel = 'stylesheet';
          lk.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
          document.head.appendChild(lk);
        }
        const sc = document.createElement('script');
        sc.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        sc.async = true;
        const t = setTimeout(() => resolve(!!(window.L && typeof window.L.map === 'function')), 3500);
        sc.onload = () => { clearTimeout(t); resolve(!!(window.L && typeof window.L.map === 'function')); };
        sc.onerror = () => { clearTimeout(t); resolve(false); };
        document.head.appendChild(sc);
      });
      return this._leafletLoadPromise;
    },
    _getQuickGeo(timeoutMs) {
      if (!navigator.geolocation) return Promise.resolve(null);
      return new Promise((resolve) => {
        let settled = false;
        const done = (val) => {
          if (settled) return;
          settled = true;
          resolve(val);
        };
        const timer = setTimeout(() => done(this._sessionGeo || null), Number(timeoutMs || 3500));
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            clearTimeout(timer);
            if (pos && pos.coords && Number.isFinite(pos.coords.latitude) && Number.isFinite(pos.coords.longitude)) {
              this._sessionGeo = { lat: Number(pos.coords.latitude), lng: Number(pos.coords.longitude) };
              done(this._sessionGeo);
            } else {
              done(null);
            }
          },
          () => { clearTimeout(timer); done(this._sessionGeo || null); },
          { enableHighAccuracy: true, timeout: Number(timeoutMs || 3500), maximumAge: 60000 }
        );
      });
    },
    _requestSessionGeolocation(applyBoundsCb) {
      this._getQuickGeo(4500).then((geo) => {
        if (geo && typeof applyBoundsCb === 'function') applyBoundsCb(geo);
      });
    },
    async initMiniDispatchMap() {
      const host = document.getElementById('adDispatchMiniGoogleMap');
      if (!host) return;
      const ok = await this.loadLeafletSdk();
      if (!ok || !window.L) return;
      const fallback = document.getElementById('adDispatchMiniPinFallback');
      if (fallback) fallback.hidden = true;
      if (!this._miniLeafletMap) {
        this._miniLeafletMap = window.L.map(host, {
          center: [22.3072, 73.1812],
          zoom: 12,
          zoomControl: true,
          attributionControl: false,
          scrollWheelZoom: false
        });
        window.L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
          maxZoom: 19
        }).addTo(this._miniLeafletMap);
        this._miniMarkerLayer = window.L.layerGroup().addTo(this._miniLeafletMap);
      }
      this.refreshMiniDispatchMarkers();
    },
    refreshMiniDispatchMarkers() {
      if (!this._miniLeafletMap || !this._miniMarkerLayer || !window.L) return;
      const L = window.L;
      const mapData = window.AD_DISPATCH_MAP_DATA || { complaints: [], technicians: [] };
      const layer = this._miniMarkerLayer;
      layer.clearLayers();
      const pts = [[22.3072, 73.1812]];
      (mapData.complaints || []).slice(0, 30).forEach((c) => {
        if (typeof c.lat !== 'number' || typeof c.lng !== 'number') return;
        pts.push([c.lat, c.lng]);
        const icon = L.divIcon({
          className: 'ad-leaflet-pin-wrap',
          html: '<span class="ad-map-div-pin is-complaint' + (!c.techId ? ' is-unassigned' : '') + '"><i class="fa-solid fa-house" aria-hidden="true"></i></span>',
          iconSize: [28, 28],
          iconAnchor: [14, 14]
        });
        const mk = L.marker([c.lat, c.lng], { icon }).addTo(layer);
        mk.on('click', (ev) => {
          if (ev && ev.originalEvent) ev.originalEvent.stopPropagation();
          this.openDispatchMapModal(c.id);
        });
      });
      (mapData.technicians || []).forEach((t) => {
        if (t.lat == null || t.lng == null) return;
        pts.push([t.lat, t.lng]);
        const icon = L.divIcon({
          className: 'ad-leaflet-pin-wrap',
          html: '<span class="ad-map-div-pin is-tech' + (t.isOnline ? ' is-online' : ' is-offline') + '"><i class="fa-solid fa-motorcycle" aria-hidden="true"></i></span>',
          iconSize: [28, 28],
          iconAnchor: [14, 14]
        });
        const mk = L.marker([t.lat, t.lng], { icon }).addTo(layer);
        mk.on('click', (ev) => {
          if (ev && ev.originalEvent) ev.originalEvent.stopPropagation();
          this.openDispatchMapModal(0, t.id);
        });
      });
      if (pts.length > 1) {
        try {
          this._miniLeafletMap.fitBounds(L.latLngBounds(pts), { padding: [24, 24], maxZoom: 13 });
        } catch (e) {}
      }
      setTimeout(() => { try { this._miniLeafletMap && this._miniLeafletMap.invalidateSize(); } catch (e) {} }, 120);
    },
    openDispatchMapModal(focusCompId, focusTechId) {
      const dlg = document.getElementById('adMapFullscreenDialog');
      const body = document.getElementById('adMapModalBody');
      const mapData = window.AD_DISPATCH_MAP_DATA || { complaints: [], technicians: [] };
      if (!dlg || !body) return;
      this._fullLeafletMap = null;
      this._fullMarkerLayer = null;
      this._fullMarkerByCompId = {};
      this._fullMapFitted = false;
      this._activeMapCompId = Number(focusCompId || 0);
      const esc = (v) => this._esc(v);
      const areas = Array.from(new Set((mapData.complaints || []).map((c) => c.area).filter(Boolean))).sort();
      const cats = Array.from(new Set((mapData.complaints || []).map((c) => c.category).filter(Boolean))).sort();
      const board = document.getElementById('erpTab_dispatch');
      const todayStr = (board && board.dataset && board.dataset.today) ? board.dataset.today : new Date().toISOString().slice(0, 10);
      const td = new Date(todayStr + 'T00:00:00Z');
      td.setUTCDate(td.getUTCDate() + 1);
      const tomorrowStr = (board && board.dataset && board.dataset.tomorrow) ? board.dataset.tomorrow : td.toISOString().slice(0, 10);

      body.innerHTML =
        '<div class="ad-map-filter-bar" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px;">' +
        '<select id="adMapDateFilter" class="clean-input compact-sel" onchange="ADERP.refreshDispatchMapMarkers()"><option value="all">All Dates</option><option value="today">Today (' + todayStr + ')</option><option value="tomorrow">Tomorrow (' + tomorrowStr + ')</option></select>' +
        '<select id="adMapAreaFilter" class="clean-input compact-sel" onchange="ADERP.refreshDispatchMapMarkers()"><option value="">All Areas</option>' + areas.map((a) => '<option value="' + esc(a.toLowerCase()) + '">' + esc(a) + '</option>').join('') + '</select>' +
        '<select id="adMapCatFilter" class="clean-input compact-sel" onchange="ADERP.refreshDispatchMapMarkers()"><option value="">All Categories</option>' + cats.map((c) => '<option value="' + esc(c.toLowerCase()) + '">' + esc(c) + '</option>').join('') + '</select>' +
        '<label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;padding:6px 10px;border:1px solid var(--ad-border);border-radius:999px;cursor:pointer;"><input type="checkbox" id="adMapShowTechToggle" checked onchange="ADERP.refreshDispatchMapMarkers()"> Show Live Tech Bikes</label>' +
        '<button type="button" class="cat-chip" onclick="ADERP.fitAllVadodaraPins()"><i class="fa-solid fa-expand" aria-hidden="true"></i> All Vadodara</button>' +
        '<button type="button" class="cat-chip" onclick="ADERP.centerMapOnSession()"><i class="fa-solid fa-crosshairs" aria-hidden="true"></i> My Location</button>' +
        '</div>' +
        '<div class="ad-full-map-split">' +
        '<div id="adFullMapCanvas" class="ad-full-map-canvas"></div>' +
        '<div id="adFullMapInspector" class="ad-subbox" style="overflow:auto;"><p class="service-sub">Click any Complaint home pin (orange) or Live Technician bike pin (green) on the map to inspect &amp; assign by category match.</p></div>' +
        '</div>';
      if (!dlg.open) dlg.showModal();
      this.renderDispatchMapCanvas(focusCompId || 0, focusTechId || 0);
    },
    _haversineKm(lat1, lng1, lat2, lng2) {
      const rad = Math.PI / 180;
      const dLat = (lat2 - lat1) * rad;
      const dLng = (lng2 - lng1) * rad;
      const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLng / 2) ** 2;
      return Math.round(6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)) * 10) / 10;
    },
    _getFilteredMapItems() {
      const mapData = window.AD_DISPATCH_MAP_DATA || { complaints: [], technicians: [] };
      const board = document.getElementById('erpTab_dispatch');
      const todayStr = (board && board.dataset && board.dataset.today) ? board.dataset.today : new Date().toISOString().slice(0, 10);
      const td = new Date(todayStr + 'T00:00:00Z');
      td.setUTCDate(td.getUTCDate() + 1);
      const tomorrowStr = (board && board.dataset && board.dataset.tomorrow) ? board.dataset.tomorrow : td.toISOString().slice(0, 10);
      const df = (document.getElementById('adMapDateFilter') || {}).value || 'all';
      const af = (document.getElementById('adMapAreaFilter') || {}).value || '';
      const cf = (document.getElementById('adMapCatFilter') || {}).value || '';
      const showTechs = (document.getElementById('adMapShowTechToggle') || { checked: true }).checked;
      const comps = (mapData.complaints || []).filter((c) => {
        const matchDate = df === 'all' ||
          (df === 'today' ? (c.date === todayStr || c.schedDate === todayStr) :
          (df === 'tomorrow' ? (c.date === tomorrowStr || c.schedDate === tomorrowStr) : (c.date === df || c.schedDate === df)));
        return matchDate && (!af || String(c.area || '').toLowerCase().includes(af)) && (!cf || String(c.category || '').toLowerCase().includes(cf));
      });
      const techs = showTechs ? (mapData.technicians || []).filter((t) => t.lat != null && t.lng != null) : [];
      return { comps, techs, showTechs };
    },
    _getRankedTechsForComplaint(c) {
      const mapData = window.AD_DISPATCH_MAP_DATA || { technicians: [] };
      const catNeedle = String((c.category || '') + ' ' + (c.appliance || '') + ' ' + (c.issue || '')).trim();
      return (mapData.technicians || []).map((t) => {
        const catMatch = this._matchTechCategory(catNeedle, t.categories || '');
        const km = (t.lat != null && t.lng != null) ? this._haversineKm(Number(c.lat), Number(c.lng), Number(t.lat), Number(t.lng)) : null;
        return { t, catMatch, km };
      }).sort((a, b) => (Number(b.catMatch) - Number(a.catMatch)) || ((a.km == null ? 9999 : a.km) - (b.km == null ? 9999 : b.km)) || (Number(b.t.isOnline) - Number(a.t.isOnline)));
    },
    fitAllVadodaraPins() {
      const { comps, techs } = this._getFilteredMapItems();
      const pts = [
        [22.3072, 73.1812],
        ...comps.filter((c) => typeof c.lat === 'number' && typeof c.lng === 'number').map((c) => [c.lat, c.lng]),
        ...techs.map((t) => [t.lat, t.lng])
      ];
      if (this._sessionGeo && this._sessionGeo.lat >= 21.7 && this._sessionGeo.lat <= 22.9 && this._sessionGeo.lng >= 72.6 && this._sessionGeo.lng <= 73.8) {
        pts.push([this._sessionGeo.lat, this._sessionGeo.lng]);
      }
      if (this._fullLeafletMap && window.L) {
        try {
          this._fullLeafletMap.fitBounds(window.L.latLngBounds(pts), { padding: [36, 36], maxZoom: 13 });
        } catch (e) {}
      }
    },
    centerMapOnSession() {
      this._requestSessionGeolocation((geo) => {
        if (!geo) {
          showToast('Enable browser location permission to center map on your current position.', true);
          return;
        }
        this.refreshDispatchMapMarkers();
        if (this._fullLeafletMap && window.L) {
          const { comps, techs } = this._getFilteredMapItems();
          const inVadodara = geo.lat >= 21.7 && geo.lat <= 22.9 && geo.lng >= 72.6 && geo.lng <= 73.8;
          if (inVadodara && (comps.length || techs.length)) {
            const pts = [
              [geo.lat, geo.lng],
              ...comps.filter((c) => typeof c.lat === 'number').map((c) => [c.lat, c.lng]),
              ...techs.map((t) => [t.lat, t.lng])
            ];
            this._fullLeafletMap.fitBounds(window.L.latLngBounds(pts), { padding: [36, 36], maxZoom: 13 });
          } else {
            this._fullLeafletMap.setView([geo.lat, geo.lng], 13, { animate: true });
          }
        }
      });
    },
    async renderDispatchMapCanvas(autoSelectId, focusTechId) {
      const canvas = document.getElementById('adFullMapCanvas');
      if (!canvas) return;
      const hasLeaflet = await this.loadLeafletSdk();
      if (hasLeaflet && window.L) {
        if (!this._fullLeafletMap) {
          canvas.innerHTML = '<div id="adFullLeafletHost" style="width:100%;height:100%;min-height:430px;"></div>';
          const host = document.getElementById('adFullLeafletHost');
          this._fullLeafletMap = window.L.map(host, {
            center: [22.3072, 73.1812],
            zoom: 12,
            zoomControl: true,
            scrollWheelZoom: true
          });
          window.L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap &copy; CARTO'
          }).addTo(this._fullLeafletMap);
          this._fullMarkerLayer = window.L.layerGroup().addTo(this._fullLeafletMap);
        }
        this.refreshDispatchMapMarkers(true);
        setTimeout(() => { try { this._fullLeafletMap && this._fullLeafletMap.invalidateSize(); } catch (e) {} }, 90);
        this._requestSessionGeolocation((geo) => {
          this.refreshDispatchMapMarkers(false);
          if (!this._fullMapFitted && !autoSelectId && !focusTechId && geo.lat >= 21.7 && geo.lat <= 22.9 && geo.lng >= 72.6 && geo.lng <= 73.8) {
            this.fitAllVadodaraPins();
            this._fullMapFitted = true;
          }
        });
      } else {
        this._renderFallbackPanZoomMap(canvas);
      }

      const { comps, techs } = this._getFilteredMapItems();
      if (focusTechId) {
        const tf = techs.find((t) => Number(t.id) === Number(focusTechId));
        if (tf) this.inspectMapTechnician(tf.id);
      } else {
        const targetId = autoSelectId || (comps[0] ? comps[0].id : 0);
        if (targetId) {
          this.inspectMapComplaint(targetId);
        } else {
          const box = document.getElementById('adFullMapInspector');
          if (box) box.innerHTML = '<p class="service-sub">No complaint pins match this Date / Area / Category filter.</p>';
        }
      }
    },
    _renderFallbackPanZoomMap(canvas) {
      const { comps, techs, showTechs } = this._getFilteredMapItems();
      const esc = (v) => this._esc(v);
      const lats = [...comps.map((c) => c.lat), ...techs.map((t) => t.lat)].filter((n) => typeof n === 'number' && !Number.isNaN(n));
      const lngs = [...comps.map((c) => c.lng), ...techs.map((t) => t.lng)].filter((n) => typeof n === 'number' && !Number.isNaN(n));
      const minLat = lats.length ? Math.min(...lats, 22.24) : 22.24;
      const maxLat = lats.length ? Math.max(...lats, 22.37) : 22.37;
      const minLng = lngs.length ? Math.min(...lngs, 73.11) : 73.11;
      const maxLng = lngs.length ? Math.max(...lngs, 73.25) : 73.25;
      const posX = (lng) => maxLng === minLng ? 50 : (10 + 80 * (lng - minLng) / (maxLng - minLng));
      const posY = (lat) => maxLat === minLat ? 50 : (90 - 80 * (lat - minLat) / (maxLat - minLat));
      canvas.innerHTML =
        '<div class="ad-panzoom-toolbar">' +
          '<button type="button" class="cat-chip" data-pz="in" title="Zoom In">+</button>' +
          '<button type="button" class="cat-chip" data-pz="out" title="Zoom Out">&minus;</button>' +
          '<button type="button" class="cat-chip" data-pz="reset" title="Reset View">Reset</button>' +
          '<span style="font-size:11px;font-weight:700;">' +
            '<span style="color:#c15a38;">&#9679; Complaints (' + comps.length + ')</span> &middot; ' +
            (showTechs ? ('<span style="color:#15803d;">&#9679; Live Bikes (' + techs.length + ')</span>') : '<span>Bikes Hidden</span>') +
          '</span>' +
        '</div>' +
        '<div class="ad-panzoom-stage" id="adFallbackMapStage">' +
          comps.map((c) => '<button type="button" class="ad-dispatch-pin is-complaint" style="left:' + posX(c.lng) + '%;top:' + posY(c.lat) + '%;" title="' + esc(c.ticket + ' · ' + c.customer + ' (' + c.appliance + ')') + '" onclick="event.stopPropagation();ADERP.inspectMapComplaint(' + Number(c.id) + ')"><i class="fa-solid fa-house" aria-hidden="true"></i></button>').join('') +
          techs.map((t) => '<button type="button" class="ad-dispatch-pin is-tech" style="left:' + posX(t.lng) + '%;top:' + posY(t.lat) + '%;" title="Live Tech Bike: ' + esc(t.name) + '" onclick="event.stopPropagation();ADERP.inspectMapTechnician(' + Number(t.id) + ')"><i class="fa-solid fa-motorcycle" aria-hidden="true"></i></button>').join('') +
        '</div>';
      const stage = document.getElementById('adFallbackMapStage');
      if (!stage) return;
      let scale = 1; let tx = 0; let ty = 0; let dragging = false; let sx = 0; let sy = 0;
      const applyTx = () => { stage.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')'; };
      canvas.querySelectorAll('[data-pz]').forEach((b) => {
        b.addEventListener('click', () => {
          const m = b.getAttribute('data-pz');
          if (m === 'in') scale = Math.min(3, scale + 0.25);
          else if (m === 'out') scale = Math.max(0.75, scale - 0.25);
          else { scale = 1; tx = 0; ty = 0; }
          applyTx();
        });
      });
      stage.addEventListener('pointerdown', (ev) => {
        if (ev.target.closest('button')) return;
        dragging = true; sx = ev.clientX - tx; sy = ev.clientY - ty;
      });
      window.addEventListener('pointermove', (ev) => {
        if (!dragging) return;
        tx = ev.clientX - sx; ty = ev.clientY - sy; applyTx();
      });
      window.addEventListener('pointerup', () => { dragging = false; });
      canvas.addEventListener('wheel', (ev) => {
        ev.preventDefault();
        scale = Math.max(0.75, Math.min(3, scale + (ev.deltaY < 0 ? 0.15 : -0.15)));
        applyTx();
      }, { passive: false });
    },
    refreshDispatchMapMarkers(fitBoundsNow) {
      if (!this._fullLeafletMap || !this._fullMarkerLayer || !window.L) {
        const canvas = document.getElementById('adFullMapCanvas');
        if (canvas && !document.getElementById('adFullLeafletHost')) {
          this._renderFallbackPanZoomMap(canvas);
        }
        this.refreshMiniDispatchMarkers();
        return;
      }
      const L = window.L;
      const layer = this._fullMarkerLayer;
      layer.clearLayers();
      this._fullMarkerByCompId = {};
      const esc = (v) => this._esc(v);
      const { comps, techs } = this._getFilteredMapItems();
      const pts = [[22.3072, 73.1812]];

      if (this._sessionGeo) {
        if (this._sessionGeo.lat >= 21.7 && this._sessionGeo.lat <= 22.9 && this._sessionGeo.lng >= 72.6 && this._sessionGeo.lng <= 73.8) {
          pts.push([this._sessionGeo.lat, this._sessionGeo.lng]);
        }
        const sessIcon = L.divIcon({
          className: 'ad-leaflet-pin-wrap',
          html: '<span class="ad-map-div-pin is-session" title="Your Dispatch Session"><i class="fa-solid fa-crosshairs" aria-hidden="true"></i></span>',
          iconSize: [24, 24],
          iconAnchor: [12, 12]
        });
        L.marker([this._sessionGeo.lat, this._sessionGeo.lng], { icon: sessIcon })
          .bindPopup('<strong>Your Current Location</strong><br><small>Dispatch Session GPS</small>')
          .addTo(layer);
      }

      comps.forEach((c) => {
        if (typeof c.lat !== 'number' || typeof c.lng !== 'number') return;
        pts.push([c.lat, c.lng]);
        const icon = L.divIcon({
          className: 'ad-leaflet-pin-wrap',
          html: '<span class="ad-map-div-pin is-complaint' + (!c.techId ? ' is-unassigned' : '') + '"><i class="fa-solid fa-house" aria-hidden="true"></i></span>',
          iconSize: [34, 34],
          iconAnchor: [17, 17]
        });
        const ranked = this._getRankedTechsForComplaint(c);
        const topMatch = ranked.find((r) => r.catMatch);
        const popHtml =
          '<div class="ad-map-popup-card">' +
            '<strong>' + esc(c.ticket) + ' &middot; ' + esc(c.customer) + '</strong>' +
            '<div style="font-size:12px;margin:4px 0;">' + esc(c.appliance || c.category) + ' &middot; ' + esc(c.area || 'Vadodara') + '<br><span class="ad-status-pill">' + esc(c.status) + '</span></div>' +
            (topMatch
              ? ('<button type="button" class="cat-chip active" style="width:100%;" onclick="ADERP.assignFromMap(' + Number(c.id) + ',' + Number(topMatch.t.id) + ')">1-Click Assign: ' + esc(topMatch.t.name) + (topMatch.km != null ? (' (' + topMatch.km + ' km)') : '') + '</button>')
              : '<small style="color:#dc2626;font-weight:700;">No qualified ' + esc(c.category) + ' tech found</small>') +
          '</div>';
        const mk = L.marker([c.lat, c.lng], { icon }).bindPopup(popHtml, { maxWidth: 260 }).addTo(layer);
        mk.on('click', () => this.inspectMapComplaint(c.id, true));
        this._fullMarkerByCompId[Number(c.id)] = mk;
      });

      techs.forEach((t) => {
        pts.push([t.lat, t.lng]);
        const icon = L.divIcon({
          className: 'ad-leaflet-pin-wrap',
          html: '<span class="ad-map-div-pin is-tech' + (t.isOnline ? ' is-online' : ' is-offline') + '"><i class="fa-solid fa-motorcycle" aria-hidden="true"></i></span>',
          iconSize: [34, 34],
          iconAnchor: [17, 17]
        });
        const popHtml =
          '<div class="ad-map-popup-card">' +
            '<strong><i class="fa-solid fa-motorcycle" aria-hidden="true"></i> ' + esc(t.name) + '</strong> ' +
            '<span class="ad-dispatch-pill ' + (t.isOnline ? 'good' : '') + '">' + (t.isOnline ? 'On Duty (GPS)' : 'Offline') + '</span>' +
            '<div style="font-size:12px;margin-top:4px;">Skills: <b>' + esc(t.categories || 'RO') + '</b>' +
            (t.areas ? ('<br>Zones: ' + esc(t.areas)) : '') +
            (t.lastPingAt ? ('<br><small>Last Ping: ' + esc(t.lastPingAt) + '</small>') : '') +
            '</div>' +
          '</div>';
        const mk = L.marker([t.lat, t.lng], { icon }).bindPopup(popHtml, { maxWidth: 250 }).addTo(layer);
        mk.on('click', () => this.inspectMapTechnician(t.id, true));
      });

      if (fitBoundsNow && pts.length > 1) {
        try {
          this._fullLeafletMap.fitBounds(L.latLngBounds(pts), { padding: [36, 36], maxZoom: 13 });
        } catch (e) {}
      }
      this.refreshMiniDispatchMarkers();
    },
    inspectMapTechnician(techId, skipPan) {
      const box = document.getElementById('adFullMapInspector');
      const mapData = window.AD_DISPATCH_MAP_DATA || { complaints: [], technicians: [] };
      const t = (mapData.technicians || []).find((x) => Number(x.id) === Number(techId));
      if (!box || !t) return;
      if (!skipPan && this._fullLeafletMap && t.lat != null && t.lng != null) {
        this._fullLeafletMap.panTo([Number(t.lat), Number(t.lng)], { animate: true });
      }
      const esc = (v) => this._esc(v);
      const activeJobs = (mapData.complaints || []).filter((c) => Number(c.techId) === Number(t.id));
      box.innerHTML =
        '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:8px;"><strong><i class="fa-solid fa-motorcycle" aria-hidden="true"></i> ' + esc(t.name) + '</strong><span class="ad-dispatch-pill ' + (t.isOnline ? 'good' : '') + '">' + (t.isOnline ? 'Punched In · GPS' : 'Offline') + '</span></div>' +
        '<div class="ad-subbox" style="font-size:12px;margin-bottom:10px;padding:8px;">' +
          '<div><strong>Categories:</strong> ' + esc(t.categories || 'RO Purifier') + '</div>' +
          '<div><strong>Zones:</strong> ' + esc(t.areas || 'Vadodara') + '</div>' +
          (t.lastPingAt ? ('<div><strong>Last Duty/GPS Ping:</strong> ' + esc(t.lastPingAt) + '</div>') : '') +
          (t.mobile ? ('<div><strong>Mobile:</strong> <a href="tel:' + esc(t.mobile) + '">' + esc(t.mobile) + '</a></div>') : '') +
        '</div>' +
        '<strong style="font-size:12px;">Assigned Tickets (' + activeJobs.length + '):</strong>' +
        '<div style="display:grid;gap:6px;margin-top:6px;">' +
          (activeJobs.length
            ? activeJobs.map((aj) => '<div class="ad-subbox" style="padding:8px;font-size:12px;display:flex;justify-content:space-between;align-items:center;"><span><strong>' + esc(aj.ticket) + '</strong> &middot; ' + esc(aj.customer) + '<br><small>' + esc(aj.area || '') + ' &middot; ' + esc(aj.status) + '</small></span><button type="button" class="cat-chip" onclick="ADERP.inspectMapComplaint(' + Number(aj.id) + ')">Pin</button></div>').join('')
            : '<p class="service-sub">No active tickets currently assigned to this technician.</p>') +
        '</div>';
    },
    inspectMapComplaint(compId, fromMarkerClick) {
      const box = document.getElementById('adFullMapInspector');
      const mapData = window.AD_DISPATCH_MAP_DATA || { complaints: [], technicians: [] };
      const c = (mapData.complaints || []).find((x) => Number(x.id) === Number(compId));
      if (!box || !c) return;
      this._activeMapCompId = Number(c.id);
      if (!fromMarkerClick && this._fullLeafletMap && c.lat && c.lng) {
        this._fullLeafletMap.panTo([Number(c.lat), Number(c.lng)], { animate: true });
        const mk = this._fullMarkerByCompId && this._fullMarkerByCompId[Number(c.id)];
        if (mk && typeof mk.openPopup === 'function') {
          try { mk.openPopup(); } catch (e) {}
        }
      }
      const ranked = this._getRankedTechsForComplaint(c);
      const esc = (v) => this._esc(v);
      const mapExt = 'https://maps.google.com/?q=' + encodeURIComponent(c.lat + ',' + c.lng);
      box.innerHTML =
        '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px;"><strong><i class="fa-solid fa-house" aria-hidden="true"></i> ' + esc(c.ticket) + ' · ' + esc(c.customer) + '</strong><span class="ad-status-pill">' + esc(c.status) + '</span></div>' +
        '<div class="ad-subbox" style="font-size:12px;margin-bottom:8px;padding:8px;">' +
        '<div><strong>Appliance / Category:</strong> ' + esc(c.appliance || c.category || 'RO Purifier') + '</div>' +
        (c.mobile ? ('<div><strong>Mobile:</strong> <a href="tel:' + esc(c.mobile) + '">' + esc(c.mobile) + '</a></div>') : '') +
        '<div><strong>Address / Area:</strong> ' + esc(c.address || c.area || '—') + '</div>' +
        '<div style="margin-top:4px;"><a class="cat-chip" href="' + esc(mapExt) + '" target="_blank" rel="noopener">Open in Google Maps ↗</a></div>' +
        '</div>' +
        '<strong style="font-size:12px;">Category-Matched Nearest Technicians (' + esc(c.category) + '):</strong>' +
        '<div style="display:grid;gap:6px;margin-top:6px;max-height:245px;overflow:auto;">' +
        (ranked.length ? ranked.map((r) => '<div class="ad-subbox" style="padding:8px;display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:12px;border-left:3px solid ' + (r.catMatch ? '#15803d' : '#d4d4d8') + ';' + (!r.catMatch ? 'opacity:0.62;' : '') + '">' +
          '<div><strong>' + esc(r.t.name) + '</strong> ' + (r.t.isOnline ? '<span style="color:#15803d;font-weight:700;">(On Duty)</span>' : '<span>(Offline)</span>') +
          ' ' + (r.catMatch ? '<span class="ad-dispatch-pill good">Matched</span>' : '<span class="ad-dispatch-pill">Mismatch</span>') +
          '<br><small>' + esc(r.t.categories || 'RO') + (r.km != null ? (' · <b>' + r.km + ' km</b> away') : ' · No GPS ping yet') + '</small></div>' +
          (r.catMatch
            ? '<button type="button" class="cat-chip active" onclick="ADERP.assignFromMap(' + Number(c.id) + ',' + Number(r.t.id) + ')">Assign</button>'
            : '<button type="button" class="cat-chip" disabled title="Technician does not match ticket category">Locked</button>') +
        '</div>').join('') : '<p class="service-sub">No technicians available.</p>') +
        '</div>';
    },
    async assignFromMap(complaintId, technicianId) {
      const res = await this.callNoReload('assign_dispatch_technician', { complaint_id: complaintId, technician_id: technicianId });
      if (res && res.success) {
        if (window.AD_DISPATCH_LIVE_UPDATE && res.ticket) window.AD_DISPATCH_LIVE_UPDATE.onAssigned(res.ticket);
        if (window.AD_DISPATCH_MAP_DATA && Array.isArray(window.AD_DISPATCH_MAP_DATA.complaints)) {
          const pin = window.AD_DISPATCH_MAP_DATA.complaints.find((x) => Number(x.id) === Number(complaintId));
          if (pin) {
            pin.status = 'Assigned';
            pin.techId = Number(technicianId);
          }
        }
        this.refreshDispatchMapMarkers(false);
        this.inspectMapComplaint(complaintId, true);
      }
    },
    renderServicesCalendar(ymOverride) {
      const grid = document.getElementById('adSvcCalGrid');
      const label = document.getElementById('adSvcCalMonthLabel');
      if (!grid || !label) return;
      let ym = String(ymOverride || label.getAttribute('data-ym') || '');
      if (!/^\d{4}-\d{2}$/.test(ym)) {
        const now = new Date();
        ym = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
      }
      label.setAttribute('data-ym', ym);
      const [yStr, mStr] = ym.split('-');
      const year = Number(yStr);
      const monthIdx = Number(mStr) - 1;
      const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
      const enMonthLabel = (monthNames[monthIdx] || ym) + ' ' + year;
      label.setAttribute('data-i18n-orig', enMonthLabel);
      label.textContent = (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') ? window.ADUniverseI18n.t(enMonthLabel) : enMonthLabel;

      const type = String((document.getElementById('adSvcTypeFilter') || {}).value || '');
      const cat = String((document.getElementById('adSvcCatFilter') || {}).value || '').toLowerCase();
      const area = String((document.getElementById('adSvcAreaFilter') || {}).value || '').toLowerCase();
      const selectedDate = String((document.getElementById('adSvcDateFilter') || {}).value || '');

      const dayCounts = {};
      document.querySelectorAll('#adScheduledServicesTable tbody tr[data-ss-id]').forEach((tr) => {
        const d = tr.getAttribute('data-ss-date') || '';
        if (!d.startsWith(ym + '-')) return;
        const t = tr.getAttribute('data-ss-type') || 'amc';
        const c = (tr.getAttribute('data-ss-cat') || '').toLowerCase();
        const a = (tr.getAttribute('data-ss-area') || '').toLowerCase();
        if ((type && t !== type) || (cat && !c.includes(cat)) || (area && !a.includes(area))) return;
        if (!dayCounts[d]) dayCounts[d] = { total: 0, amc: 0, warranty: 0 };
        dayCounts[d].total += 1;
        if (t === 'warranty') dayCounts[d].warranty += 1;
        else dayCounts[d].amc += 1;
      });

      const firstDow = new Date(year, monthIdx, 1).getDay();
      const daysInMonth = new Date(year, monthIdx + 1, 0).getDate();
      let html = '';
      for (let pad = 0; pad < firstDow; pad += 1) {
        html += '<div class="ad-cal-cell is-empty" aria-hidden="true"></div>';
      }
      for (let d = 1; d <= daysInMonth; d += 1) {
        const ymd = ym + '-' + String(d).padStart(2, '0');
        const info = dayCounts[ymd];
        const isSel = selectedDate === ymd;
        let badges = '';
        if (info && info.total > 0) {
          badges += '<span class="ad-cal-badge pm">' + info.total + ' Due</span>';
          if (info.amc > 0 && info.warranty > 0) {
            badges += '<span class="ad-cal-badge svc">' + info.amc + 'A · ' + info.warranty + 'W</span>';
          }
        }
        html += '<button type="button" class="ad-cal-cell' + (info && info.total > 0 ? ' has-items' : '') + (isSel ? ' active' : '') + '" data-cal-date="' + ymd + '" onclick="ADERP.filterScheduledServices(\'' + ymd + '\', this)"><strong>' + d + '</strong>' + badges + '</button>';
      }
      grid.innerHTML = html;
    },
    shiftServicesCalendarMonth(delta) {
      const label = document.getElementById('adSvcCalMonthLabel');
      const cur = (label && label.getAttribute('data-ym')) || '';
      const now = new Date();
      let y = now.getFullYear();
      let m = now.getMonth();
      if (/^\d{4}-\d{2}$/.test(cur)) {
        const parts = cur.split('-');
        y = Number(parts[0]);
        m = Number(parts[1]) - 1;
      }
      const d = new Date(y, m + Number(delta || 0), 1);
      const nextYm = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
      this.renderServicesCalendar(nextYm);
    },
    filterScheduledServices(ymd, btn) {
      document.querySelectorAll('#adSvcCalGrid .ad-cal-cell').forEach((c) => c.classList.remove('active'));
      if (btn && ymd !== 'all') btn.classList.add('active');
      const df = document.getElementById('adSvcDateFilter');
      if (df) df.value = (ymd === 'all' ? '' : ymd);
      if (ymd !== 'all' && /^\d{4}-\d{2}-\d{2}$/.test(ymd)) {
        const lbl = document.getElementById('adSvcCalMonthLabel');
        if (lbl && lbl.getAttribute('data-ym') !== ymd.slice(0, 7)) {
          this.renderServicesCalendar(ymd.slice(0, 7));
        }
      }
      this.applyServicesFilters(false);
    },
    applyServicesFilters(refreshCal) {
      const type = String((document.getElementById('adSvcTypeFilter') || {}).value || '');
      const cat = String((document.getElementById('adSvcCatFilter') || {}).value || '').toLowerCase();
      const area = String((document.getElementById('adSvcAreaFilter') || {}).value || '').toLowerCase();
      const dt = String((document.getElementById('adSvcDateFilter') || {}).value || '');
      let visCount = 0;
      document.querySelectorAll('#adScheduledServicesTable tbody tr[data-ss-id]').forEach((tr) => {
        const ok = (!type || tr.getAttribute('data-ss-type') === type) &&
          (!cat || (tr.getAttribute('data-ss-cat') || '').includes(cat)) &&
          (!area || (tr.getAttribute('data-ss-area') || '').includes(area)) &&
          (!dt || tr.getAttribute('data-ss-date') === dt);
        tr.hidden = !ok;
        if (ok) visCount += 1;
        else {
          const cb = tr.querySelector('.ad-ss-chk');
          if (cb) cb.checked = false;
        }
      });
      const selAll = document.getElementById('adSvcSelectAllChk');
      if (selAll) selAll.checked = false;
      const banner = document.getElementById('adSvcSelectedDateBanner');
      const bannerTxt = document.getElementById('adSvcSelectedDateText');
      if (banner && bannerTxt) {
        if (dt) {
          banner.hidden = false;
          bannerTxt.textContent = 'Showing ' + visCount + ' due customer service(s) on ' + dt;
        } else {
          banner.hidden = true;
        }
      }
      if (refreshCal !== false) {
        this.renderServicesCalendar();
      }
    },
    toggleAllScheduledServices(state) {
      document.querySelectorAll('#adScheduledServicesTable tbody tr[data-ss-id]:not([hidden]) .ad-ss-chk').forEach((cb) => { cb.checked = !!state; });
    },
    async bulkAllocateScheduledServices() {
      const ids = Array.from(document.querySelectorAll('#adScheduledServicesTable tbody tr[data-ss-id]:not([hidden]) .ad-ss-chk:checked')).map((c) => Number(c.value));
      const techSel = document.getElementById('adSvcBulkTechSel');
      const techId = Number((techSel || {}).value || 0);
      if (!ids.length) { showToast('Select at least one customer service row.'); return; }
      const res = await this.callNoReload('allocate_bulk_services', { service_ids: ids.join(','), technician_id: techId });
      if (res && res.success) {
        const tName = res.technician_name || (techSel && techSel.selectedOptions[0] && techId > 0 ? techSel.selectedOptions[0].textContent.split('(')[0].trim() : '');
        (res.allocated_ids || ids).forEach((sid) => {
          const tr = document.querySelector('#adScheduledServicesTable tbody tr[data-ss-id="' + Number(sid) + '"]');
          if (!tr) return;
          const stCell = tr.querySelector('.ad-ss-status-cell');
          if (stCell) {
            const notifEl = stCell.querySelector('.ad-ss-notif-lbl');
            const keepNotif = notifEl ? '<br><small class="ad-ss-notif-lbl">' + notifEl.textContent + '</small>' : '';
            stCell.innerHTML = '<span class="ad-status-pill">Allocated</span>' + (tName ? ('<br><small class="ad-ss-tech-lbl">Tech: ' + tName.replace(/[<>&]/g, '') + '</small>') : '') + keepNotif;
          }
          const cb = tr.querySelector('.ad-ss-chk');
          if (cb) cb.checked = false;
        });
        const selAll = document.getElementById('adSvcSelectAllChk');
        if (selAll) selAll.checked = false;
      }
      return res;
    },
    async notifySelectedScheduledServices() {
      const ids = Array.from(document.querySelectorAll('#adScheduledServicesTable tbody tr[data-ss-id]:not([hidden]) .ad-ss-chk:checked')).map((c) => Number(c.value));
      const chan = String((document.getElementById('adSvcNotifyChannel') || {}).value || 'app_email');
      if (!ids.length) { showToast('Select at least one customer service row to notify.'); return; }
      const res = await this.callNoReload('notify_selected_services', { service_ids: ids.join(','), channel: chan });
      if (res && res.success) {
        (res.notified_ids || ids).forEach((sid) => {
          const tr = document.querySelector('#adScheduledServicesTable tbody tr[data-ss-id="' + Number(sid) + '"]');
          if (!tr) return;
          const stCell = tr.querySelector('.ad-ss-status-cell');
          if (stCell) {
            const pill = stCell.querySelector('.ad-status-pill');
            if (pill && pill.textContent !== 'Allocated' && pill.textContent !== 'Completed') {
              pill.textContent = 'Notified';
            }
            if (!stCell.querySelector('.ad-ss-notif-lbl')) {
              stCell.insertAdjacentHTML('beforeend', '<br><small class="ad-ss-notif-lbl">App/Email Notified</small>');
            }
          }
          const cb = tr.querySelector('.ad-ss-chk');
          if (cb) cb.checked = false;
        });
        const selAll = document.getElementById('adSvcSelectAllChk');
        if (selAll) selAll.checked = false;
        if ((chan === 'whatsapp' || chan === 'all') && res.wa_links && res.wa_links.length) {
          window.open(res.wa_links[0], '_blank', 'noopener,noreferrer');
        }
      }
      return res;
    },
    onMfgFinishedSelect(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      const nameInp = document.getElementById('adMfgProductNameInp');
      const catSel = document.getElementById('adMfgCatSelect');
      const sellInp = document.getElementById('adMfgSellPrice');
      if (!opt || !opt.value || opt.value === '0') {
        return;
      }
      if (nameInp && opt.getAttribute('data-name')) nameInp.value = opt.getAttribute('data-name');
      if (catSel && opt.getAttribute('data-cat')) {
        catSel.value = opt.getAttribute('data-cat');
        if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(catSel);
      }
      if (sellInp && opt.getAttribute('data-sell') && Number(opt.getAttribute('data-sell')) > 0) {
        sellInp.value = opt.getAttribute('data-sell');
      }
    },
    addMfgRawRow() {
      const wrap = document.getElementById('adMfgRawRows');
      const first = wrap ? wrap.querySelector('.ad-mfg-raw-row') : null;
      if (!wrap || !first) return;
      const clone = first.cloneNode(true);
      clone.querySelectorAll('.ad-combo').forEach((comboWrap) => {
        const sel = comboWrap.querySelector('select');
        if (sel) {
          sel.removeAttribute('data-ad-enhanced');
          sel.classList.remove('ad-combo-native-hidden');
          sel.selectedIndex = 0;
          comboWrap.parentNode.insertBefore(sel, comboWrap);
        }
        comboWrap.remove();
      });
      clone.querySelectorAll('select').forEach((s) => { s.selectedIndex = 0; });
      clone.querySelectorAll('.ad-mfg-raw-qty').forEach((q) => { q.value = '1'; });
      clone.querySelectorAll('.ad-mfg-raw-cost').forEach((c) => { c.value = '0'; });
      clone.querySelectorAll('.ad-mfg-raw-line-total').forEach((sp) => { sp.textContent = '₹0.00'; });
      wrap.appendChild(clone);
      if (window.ADSearchSelect) window.ADSearchSelect.enhanceAll(clone);
      this.recalcMfgTotals();
    },
    removeMfgRawRow(btn) {
      const wrap = document.getElementById('adMfgRawRows');
      if (!wrap) return;
      const rows = wrap.querySelectorAll('.ad-mfg-raw-row');
      const row = btn ? btn.closest('.ad-mfg-raw-row') : null;
      if (!row) return;
      if (rows.length <= 1) {
        const sel = row.querySelector('.ad-mfg-raw-item');
        if (sel) { sel.value = ''; if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(sel); }
        row.querySelectorAll('.ad-mfg-raw-qty').forEach((q) => { q.value = '1'; });
        row.querySelectorAll('.ad-mfg-raw-cost').forEach((c) => { c.value = '0'; });
      } else {
        row.remove();
      }
      this.recalcMfgTotals();
    },
    onMfgRawItemChange(sel) {
      const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
      const row = sel ? sel.closest('.ad-mfg-raw-row') : null;
      if (!opt || !row) return;
      const c = Number(opt.getAttribute('data-cost') || 0);
      const costIn = row.querySelector('.ad-mfg-raw-cost');
      if (costIn) costIn.value = String(c);
      this.recalcMfgTotals();
    },
    recalcMfgTotals() {
      const qty = Math.max(1, Number((document.getElementById('adMfgQty') || {}).value || 1));
      const labor = Math.max(0, Number((document.getElementById('adMfgLabor') || {}).value || 0));
      const extra = Math.max(0, Number((document.getElementById('adMfgExtra') || {}).value || 0));
      let rawSum = 0;
      document.querySelectorAll('#adMfgRawRows .ad-mfg-raw-row').forEach((r) => {
        const item = r.querySelector('.ad-mfg-raw-item');
        const rq = Math.max(0, Number((r.querySelector('.ad-mfg-raw-qty') || {}).value || 0));
        const rc = Math.max(0, Number((r.querySelector('.ad-mfg-raw-cost') || {}).value || 0));
        const lineSum = (item && item.value) ? (rq * qty * rc) : 0;
        const lineEl = r.querySelector('.ad-mfg-raw-line-total');
        if (lineEl) lineEl.textContent = '₹' + lineSum.toFixed(2);
        rawSum += lineSum;
      });
      const labExt = labor + extra;
      const total = rawSum + labExt;
      const unit = total / qty;
      const rawEl = document.getElementById('adMfgRawSumEl');
      const labEl = document.getElementById('adMfgExtraSumEl');
      const totEl = document.getElementById('adMfgTotalCostEl');
      const unitEl = document.getElementById('adMfgUnitCostEl');
      if (rawEl) rawEl.textContent = '₹' + rawSum.toFixed(2);
      if (labEl) labEl.textContent = '₹' + labExt.toFixed(2);
      if (totEl) totEl.textContent = '₹' + total.toFixed(2);
      if (unitEl) unitEl.textContent = '₹' + unit.toFixed(2);
    },
    async submitManufacturingOrder(event, form) {
      event.preventDefault();
      const raw = [];
      document.querySelectorAll('#adMfgRawRows .ad-mfg-raw-row').forEach((r) => {
        const sel = r.querySelector('.ad-mfg-raw-item');
        if (!sel || !sel.value) return;
        raw.push({
          item_id: Number(sel.value),
          name: sel.selectedOptions[0]?.textContent || 'Part',
          qty: Math.max(0.01, Number((r.querySelector('.ad-mfg-raw-qty') || {}).value || 1)),
          unit_cost: Math.max(0, Number((r.querySelector('.ad-mfg-raw-cost') || {}).value || 0))
        });
      });
      if (!raw.length) { showToast('Select at least one spare part row.'); return false; }
      const fd = new FormData(form);
      await this.call('save_manufacturing_order', {
        finished_item_id: fd.get('finished_item_id') || 0,
        product_name: fd.get('product_name') || '',
        category: fd.get('category') || 'RO Purifier',
        customer_id: fd.get('customer_id') || 0,
        qty: fd.get('qty') || 1,
        labor_cost: fd.get('labor_cost') || 0,
        extra_charges: fd.get('extra_charges') || 0,
        selling_price: fd.get('selling_price') || 0,
        assigned_tech_id: fd.get('assigned_tech_id') || 0,
        raw_materials: JSON.stringify(raw)
      });
      return false;
    },
    openMfgVisualModal(orderId) {
      const dlg = document.getElementById('adMfgVisualModal');
      const body = document.getElementById('adMfgVisualModalBody');
      const ord = (window.AD_MFG_ORDERS || []).find((o) => Number(o.id) === Number(orderId));
      if (!dlg || !body || !ord) return;
      const esc = (v) => this._esc(v);
      let parts = [];
      let checks = [];
      try { parts = JSON.parse(ord.raw_materials_json || '[]') || []; } catch (e) {}
      try { checks = JSON.parse(ord.checklist_json || '[]') || []; } catch (e) {}
      const qty = Math.max(1, Number(ord.qty || 1));
      const invIdx = window.AD_INVENTORY_INDEX || [];
      const partCards = parts.map((p, idx) => {
        const inv = invIdx.find((i) => Number(i.id) === Number(p.item_id));
        const need = Number(p.qty || 1) * qty;
        const avail = inv ? Number(inv.stockQty || 0) : null;
        const stockOk = avail === null ? true : avail >= need;
        return '<div class="ad-subbox" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">' +
          '<div style="display:flex;align-items:center;gap:10px;"><span class="ad-dispatch-title-icon" style="width:36px;height:36px;font-size:1rem;"><i class="fa-solid fa-puzzle-piece"></i></span>' +
          '<div><strong>Step ' + (idx + 1) + ': ' + esc(p.name) + '</strong><small class="ad-compact-sub">' + esc(p.part_code || (inv && inv.code) || 'Part') + ' · Qty/Unit: ' + Number(p.qty || 1) + ' × ' + qty + ' units</small></div></div>' +
          '<div style="text-align:right;"><strong style="font-size:1.05rem;">Need: ' + need + '</strong>' + (avail !== null ? '<br><span class="ad-dispatch-pill ' + (stockOk ? 'good' : 'danger') + '">Stock: ' + avail + '</span>' : '') + '</div></div>';
      }).join('');
      const stepsHtml = checks.map((c, ci) =>
        '<label class="ad-subbox" style="display:flex;align-items:center;gap:8px;font-size:12.5px;"><input type="checkbox" ' + (c.done ? 'checked' : '') + ' disabled><span>' + esc(c.label || 'Assembly Step ' + (ci + 1)) + '</span></label>'
      ).join('');
      body.innerHTML =
        '<div class="ad-subbox" style="margin-bottom:12px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">' +
          '<div><strong>' + esc(ord.order_no) + ' · ' + esc(ord.product_name) + '</strong><br><small>Production Qty: ' + qty + ' &middot; Assigned: ' + esc(ord.assigned_tech_name || 'Workshop') + ' &middot; Status: ' + esc(ord.status) + '</small></div>' +
          '<div style="text-align:right;"><small>Raw: ₹' + Number(ord.raw_cost_total || 0).toFixed(2) + ' + Lab/Extra: ₹' + (Number(ord.labor_cost || 0) + Number(ord.extra_charges || 0)).toFixed(2) + '</small><br><strong>Total Cost: ₹' + Number(ord.total_cost || 0).toFixed(2) + '</strong></div>' +
        '</div>' +
        '<h4 style="margin:0 0 8px;">Visual Raw Parts Pick-List (Simple Step-by-Step BOM)</h4>' +
        '<div style="display:grid;gap:8px;margin-bottom:12px;">' + (partCards || '<p class="service-sub">No components listed.</p>') + '</div>' +
        '<h4 style="margin:0 0 8px;">Assembly Checkpoints</h4>' +
        '<div style="display:grid;gap:6px;">' + (stepsHtml || '') + '</div>';
      if (!dlg.open) dlg.showModal();
    },
    async toggleTechMfgCheck(orderId, idx, checked) {
      const m = (window.AD_TECH_MFG || []).find((x) => Number(x.id) === Number(orderId));
      if (!m) return;
      let list = [];
      try { list = JSON.parse(m.checklist_json || '[]') || []; } catch (e) {}
      if (list[idx]) list[idx].done = !!checked;
      m.checklist_json = JSON.stringify(list);
      await this.callNoReload('update_manufacturing_checklist', { order_id: orderId, checklist: JSON.stringify(list) });
    },
    _techWatchId: null,
    _techGpsTimer: null,
    _startSilentGpsLoop() {
      if (!navigator.geolocation) return;
      const ping = (pos) => {
        if (!pos || !pos.coords) return;
        this.callNoReload('tech_gps_ping', { lat: pos.coords.latitude, lng: pos.coords.longitude }, { silent: true });
      };
      navigator.geolocation.getCurrentPosition(ping, () => {}, { enableHighAccuracy: true, timeout: 8000 });
      if (this._techWatchId == null) {
        this._techWatchId = navigator.geolocation.watchPosition(ping, () => {}, { enableHighAccuracy: true, maximumAge: 15000 });
      }
      if (this._techGpsTimer == null) {
        this._techGpsTimer = setInterval(() => {
          navigator.geolocation.getCurrentPosition(ping, () => {}, { enableHighAccuracy: true, timeout: 8000 });
        }, 15000);
      }
    },
    initTechSilentTracker() {
      const activeBtn = document.querySelector('.ad-tech-punch-btn[data-duty-active="1"]');
      if (activeBtn) {
        this._startSilentGpsLoop();
      }
    },
    async techStartDuty(btn) {
      const geo = await this._getQuickGeo(3500);
      const payload = { mode: 'check_in' };
      if (geo) { payload.lat = geo.lat; payload.lng = geo.lng; }
      const res = await this.callNoReload('tech_attendance', payload);
      if (res && res.success) {
        document.querySelectorAll('.ad-tech-punch-btn').forEach((b) => {
          b.setAttribute('data-duty-active', '1');
          b.classList.add('is-active');
          const sp = b.querySelector('span');
          if (sp) sp.textContent = 'Punched In · Active';
          const ico = b.querySelector('i');
          if (ico) ico.className = 'fa-solid fa-circle-check';
        });
        document.querySelectorAll('.ad-tech-punchout-btn').forEach((ob) => { ob.hidden = false; });
        const dot = document.getElementById('adTechDutyDot');
        if (dot) { dot.classList.add('is-online'); dot.classList.remove('is-offline'); }
        const sub = document.getElementById('adTechDutySub');
        if (sub) sub.textContent = 'Punched In · Duty Active';
        this._startSilentGpsLoop();
      }
    },
    async techEndDuty() {
      const geo = await this._getQuickGeo(2500);
      if (navigator.geolocation && this._techWatchId != null) {
        navigator.geolocation.clearWatch(this._techWatchId);
        this._techWatchId = null;
      }
      if (this._techGpsTimer != null) {
        clearInterval(this._techGpsTimer);
        this._techGpsTimer = null;
      }
      const payload = { mode: 'check_out' };
      if (geo) { payload.lat = geo.lat; payload.lng = geo.lng; }
      await this.callNoReload('tech_attendance', payload);
      document.querySelectorAll('.ad-tech-punch-btn').forEach((b) => {
        b.setAttribute('data-duty-active', '0');
        b.classList.remove('is-active');
        const sp = b.querySelector('span');
        if (sp) sp.textContent = 'Start Duty / Punch In';
        const ico = b.querySelector('i');
        if (ico) ico.className = 'fa-solid fa-play';
      });
      document.querySelectorAll('.ad-tech-punchout-btn').forEach((ob) => { ob.hidden = true; });
      const dot = document.getElementById('adTechDutyDot');
      if (dot) { dot.classList.remove('is-online'); dot.classList.add('is-offline'); }
      const sub = document.getElementById('adTechDutySub');
      if (sub) sub.textContent = 'Tap Start Duty / Punch In to begin your shift.';
    },
    toggleAllTechAccept(state) {
      document.querySelectorAll('#adTechMobileFeed .ad-tech-accept-chk').forEach((c) => { c.checked = !!state; });
    },
    async bulkAcceptTechJobs() {
      const ids = Array.from(document.querySelectorAll('#adTechMobileFeed .ad-tech-accept-chk:checked')).map((c) => Number(c.value));
      if (!ids.length) { showToast('Select at least one pending job to accept.'); return; }
      await this.call('bulk_accept_complaints', { complaint_ids: ids.join(',') });
    },
    async acceptAndOpenTechJob(complaintId) {
      const res = await this.callNoReload('bulk_accept_complaints', { complaint_ids: String(complaintId) });
      if (res && res.success) {
        await this.openTechJobDossier(complaintId);
        // Mark outer card unlocked immediately without losing modal state
        const card = document.querySelector('#adTechMobileFeed .ad-tech-job-card[data-tech-job-id="' + Number(complaintId) + '"]');
        if (card) {
          card.classList.remove('is-awaiting-accept');
          card.classList.add('is-unlocked');
          card.setAttribute('data-job-locked', '0');
          const pill = card.querySelector('.ad-status-pill');
          if (pill) pill.textContent = 'Accepted';
          const chk = card.querySelector('.ad-tech-accept-chk');
          if (chk) chk.remove();
          const btnWrap = card.querySelector('.ad-tech-job-actions');
          if (btnWrap) {
            btnWrap.innerHTML = '<button type="button" class="detail-buy-button compact-pill" style="width:100%;" onclick="ADERP.openTechJobDossier(' + Number(complaintId) + ')"><i class="fa-solid fa-list-check" aria-hidden="true"></i> Open Customer View &amp; Steps</button>';
          }
        }
      }
    },
    _qrBuildMatrix(text) {
      const bytes = Array.from(new TextEncoder().encode(String(text || 'upi://pay')));
      const VERS = [
        [1, 21, 19, 7, 1, []],
        [2, 25, 34, 10, 1, [6, 18]],
        [3, 29, 55, 15, 1, [6, 22]],
        [4, 33, 80, 20, 1, [6, 26]],
        [5, 37, 108, 26, 1, [6, 30]],
        [6, 41, 136, 18, 2, [6, 34]],
        [7, 45, 156, 20, 2, [6, 22, 38]]
      ];
      const spec = VERS.find((v) => bytes.length + 2 <= v[2]) || VERS[VERS.length - 1];
      const ver = spec[0]; const n = spec[1]; const dataCap = spec[2]; const ecPer = spec[3]; const numBlk = spec[4]; const align = spec[5];
      const payloadBytes = bytes.slice(0, Math.max(1, dataCap - 2));
      const bits = [];
      const pushBits = (val, cnt) => { for (let i = cnt - 1; i >= 0; i--) bits.push((val >> i) & 1); };
      pushBits(4, 4);
      pushBits(payloadBytes.length, 8);
      payloadBytes.forEach((b) => pushBits(b, 8));
      pushBits(0, Math.min(4, dataCap * 8 - bits.length));
      while (bits.length % 8 !== 0) bits.push(0);
      let padIdx = 0;
      while (bits.length < dataCap * 8) { pushBits(padIdx++ % 2 === 0 ? 0xec : 0x11, 8); }
      const cw = [];
      for (let i = 0; i < dataCap; i++) {
        let v = 0;
        for (let b = 0; b < 8; b++) v = (v << 1) | bits[i * 8 + b];
        cw.push(v);
      }
      const EXP = new Uint8Array(512); const LOG = new Uint8Array(256);
      let x = 1;
      for (let i = 0; i < 255; i++) { EXP[i] = x; LOG[x] = i; x <<= 1; if (x & 0x100) x ^= 0x11d; }
      for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];
      const gfMul = (a, b) => (a === 0 || b === 0) ? 0 : EXP[LOG[a] + LOG[b]];
      let gen = [1];
      for (let i = 0; i < ecPer; i++) {
        const nxt = new Array(gen.length + 1).fill(0);
        for (let j = 0; j < gen.length; j++) { nxt[j] ^= gen[j]; nxt[j + 1] ^= gfMul(gen[j], EXP[i]); }
        gen = nxt;
      }
      const blkSize = dataCap / numBlk;
      const dBlocks = []; const eBlocks = [];
      for (let b = 0; b < numBlk; b++) {
        const d = cw.slice(b * blkSize, (b + 1) * blkSize);
        const rem = new Array(ecPer).fill(0);
        d.forEach((db) => {
          const factor = db ^ rem[0];
          rem.shift(); rem.push(0);
          if (factor !== 0) for (let j = 0; j < ecPer; j++) rem[j] ^= gfMul(gen[j + 1], factor);
        });
        dBlocks.push(d); eBlocks.push(rem);
      }
      const inter = [];
      for (let i = 0; i < blkSize; i++) for (let b = 0; b < numBlk; b++) inter.push(dBlocks[b][i]);
      for (let i = 0; i < ecPer; i++) for (let b = 0; b < numBlk; b++) inter.push(eBlocks[b][i]);
      const mat = Array.from({ length: n }, () => new Int8Array(n).fill(-1));
      const func = Array.from({ length: n }, () => new Uint8Array(n));
      const setF = (r, c, v) => { if (r >= 0 && r < n && c >= 0 && c < n) { mat[r][c] = v ? 1 : 0; func[r][c] = 1; } };
      const drawFinder = (r0, c0) => {
        for (let r = -1; r <= 7; r++) for (let c = -1; c <= 7; c++) {
          if (r0 + r < 0 || r0 + r >= n || c0 + c < 0 || c0 + c >= n) continue;
          const on = r >= 0 && r <= 6 && c >= 0 && c <= 6 && (r === 0 || r === 6 || c === 0 || c === 6 || (r >= 2 && r <= 4 && c >= 2 && c <= 4));
          setF(r0 + r, c0 + c, on);
        }
      };
      drawFinder(0, 0); drawFinder(0, n - 7); drawFinder(n - 7, 0);
      for (let i = 8; i < n - 8; i++) { setF(6, i, i % 2 === 0); setF(i, 6, i % 2 === 0); }
      align.forEach((r) => align.forEach((c) => {
        if ((r <= 8 && c <= 8) || (r <= 8 && c >= n - 9) || (r >= n - 9 && c <= 8)) return;
        for (let dr = -2; dr <= 2; dr++) for (let dc = -2; dc <= 2; dc++) setF(r + dr, c + dc, Math.max(Math.abs(dr), Math.abs(dc)) !== 1);
      }));
      for (let i = 0; i < 9; i++) { if (i !== 6) { setF(8, i, 0); setF(i, 8, 0); } }
      for (let i = n - 8; i < n; i++) { setF(8, i, 0); if (i < n - 1) setF(i, 8, 0); }
      setF(n - 8, 8, 1);
      if (ver >= 7) {
        const vBits = 0x07c94;
        for (let i = 0; i < 18; i++) { const bit = (vBits >> i) & 1; setF(Math.floor(i / 3), n - 11 + (i % 3), bit); setF(n - 11 + (i % 3), Math.floor(i / 3), bit); }
      }
      let bi = 0; const totalBits = inter.length * 8;
      let up = true;
      for (let c = n - 1; c > 0; c -= 2) {
        if (c === 6) c--;
        for (let k = 0; k < n; k++) {
          const r = up ? (n - 1 - k) : k;
          for (let dc = 0; dc < 2; dc++) {
            const cc = c - dc;
            if (func[r][cc]) continue;
            const rawBit = bi < totalBits ? ((inter[bi >> 3] >> (7 - (bi & 7))) & 1) : 0;
            bi++;
            const masked = ((r + cc) % 2 === 0) ? (rawBit ^ 1) : rawBit;
            mat[r][cc] = masked;
          }
        }
        up = !up;
      }
      // Format info for ECC L (01) + Mask 0 (000) -> 0x77c4 (111011111000100)
      const fmt = 0x77c4;
      for (let i = 0; i < 15; i++) {
        const bit = (fmt >> i) & 1;
        if (i < 6) mat[i][8] = bit; else if (i < 8) mat[i + 1][8] = bit; else mat[n - 15 + i][8] = bit;
        if (i < 8) mat[8][n - 1 - i] = bit; else if (i === 8) mat[8][7] = bit; else mat[8][14 - i] = bit;
      }
      return mat;
    },
    generateUpiQrSvg(uri) {
      const mat = this._qrBuildMatrix(uri);
      const n = mat.length;
      const cell = 4;
      const quiet = 2;
      const dim = (n + quiet * 2) * cell;
      let pathD = '';
      for (let r = 0; r < n; r++) {
        for (let c = 0; c < n; c++) {
          if (mat[r][c] === 1) {
            pathD += 'M' + ((c + quiet) * cell) + ' ' + ((r + quiet) * cell) + 'h' + cell + 'v' + cell + 'h-' + cell + 'z';
          }
        }
      }
      return '<svg viewBox="0 0 ' + dim + ' ' + dim + '" width="152" height="152" shape-rendering="crispEdges" style="background:#ffffff;border:1px solid #d4d4d8;border-radius:10px;padding:4px;" role="img" aria-label="Dynamic Scannable UPI QR Code"><rect width="' + dim + '" height="' + dim + '" fill="#ffffff"/><path d="' + pathD + '" fill="#101924"/></svg>';
    },
    buildTechUpiUri(totalAmount, billRemark) {
      const comp = window.AD_PORTAL_COMPANY || {};
      const compUpi = comp.upiId || 'aduniverse@icici';
      const amt = Math.max(0, Number(totalAmount || 0)).toFixed(2);
      const remarkTxt = 'Bill ' + String(billRemark || 'JOB');
      return 'upi://pay?pa=' + encodeURIComponent(compUpi) + '&pn=' + encodeURIComponent(comp.name || 'AD Universe') + '&am=' + amt + '&cu=INR&tn=' + encodeURIComponent(remarkTxt);
    },
    refreshTechPayQr(complaintId, partsSum, billRemark, svcVal) {
      const svcFee = Math.max(0, Number(svcVal || 0));
      const totalDue = Math.max(0, Number(partsSum || 0) + svcFee);
      const totalEl = document.getElementById('adTechTotalDueText');
      if (totalEl) totalEl.textContent = '₹' + totalDue.toFixed(2);
      const upiUrl = this.buildTechUpiUri(totalDue, billRemark);
      const qrWrap = document.getElementById('adTechQrSvgWrap');
      if (qrWrap) qrWrap.innerHTML = this.generateUpiQrSvg(upiUrl) + '<div style="font-size:11px;color:#52525b;margin-top:4px;">Scan UPI QR · ' + this._esc(billRemark) + '</div>';
      const upiLink = document.getElementById('adTechUpiDeepLink');
      if (upiLink) upiLink.href = upiUrl;
    },
    async setTechStepStatus(complaintId, statusVal) {
      const noteEl = document.getElementById('adTechWorkNoteInput');
      const res = await this.callNoReload('update_complaint', {
        complaint_id: Number(complaintId),
        status: String(statusVal || 'On the Way'),
        engineer_remark: noteEl ? noteEl.value.trim() : ''
      });
      if (res && res.success) {
        const cardPill = document.querySelector('#adTechMobileFeed .ad-tech-job-card[data-tech-job-id="' + Number(complaintId) + '"] .ad-status-pill');
        if (cardPill) cardPill.textContent = res.complaint?.status || statusVal;
        await this.openTechJobDossier(complaintId);
      }
    },
    async saveTechPayment(complaintId, partsSum, paymentMode) {
      const svcEl = document.getElementById('adTechSvcChargeInput');
      const svcFee = Math.max(0, Number(svcEl ? svcEl.value : 350));
      const totalDue = Math.max(0, Number(partsSum || 0) + svcFee);
      const res = await this.callNoReload('update_complaint', {
        complaint_id: Number(complaintId),
        service_charge: svcFee,
        collected_amount: totalDue,
        payment_mode: String(paymentMode || 'UPI QR')
      });
      if (res && res.success) {
        await this.openTechJobDossier(complaintId);
      }
    },
    async openTechJobDossier(complaintId) {
      const dlg = document.getElementById('adTechJobModal');
      const body = document.getElementById('adTechJobModalBody');
      if (!dlg || !body) return;
      body.innerHTML = '<p class="service-sub">Loading Tech Customer View &amp; Job Workflow...</p>';
      if (!dlg.open) dlg.showModal();
      const res = await this.callNoReload('get_complaint_detail', { complaint_id: complaintId });
      if (!res || !res.complaint) {
        body.innerHTML = '<div class="ad-subbox" style="border-left:4px solid #b55132;"><strong>Step 1 Required:</strong> Please click <strong>Accept Complaint</strong> first to unlock Customer Address, Mobile Number, Map Navigation, Spare Parts &amp; OTP Verification.</div>';
        return;
      }
      const c = res.complaint;
      const cu = res.customer || {};
      const app = res.appliance || null;
      const parts = res.parts || [];
      const esc = (v) => this._esc(v);
      const dig = String(cu.mobile || '').replace(/\D+/g, '');
      const wa = dig.length === 10 ? ('91' + dig) : dig;
      const partsSum = parts.filter((p) => p.status !== 'Rejected').reduce((s, p) => s + Number(p.unit_price || 0) * Number(p.qty || 1), 0);
      let cf = {};
      try { cf = JSON.parse(c.custom_fields_json || '{}') || {}; } catch (e) {}
      const svcFee = Math.max(0, Number(cf.service_charge ?? cf.approx_cost ?? 350));
      const svcStatus = String(cf.service_charge_status || 'Ready');
      const comp = window.AD_PORTAL_COMPANY || {};
      const billNo = String(c.bill_no || c.invoice_no || c.ticket_no || ('BILL-' + c.id));
      const totalDue = Math.max(0, partsSum + svcFee);
      const upiUrl = this.buildTechUpiUri(totalDue, billNo);
      const techStockList = Array.isArray(window.AD_TECH_STOCK) ? window.AD_TECH_STOCK : null;
      const availableTechItems = techStockList
        ? techStockList.filter((it) => Number(it.available_qty || 0) > 0)
        : (window.AD_INVENTORY_INDEX || []);
      const invOpts = availableTechItems.map((it) => {
        const oid = Number(it.item_id ?? it.id ?? 0);
        const qtyAvail = Number(it.available_qty ?? it.stockQty ?? 0);
        const mrp = Number(it.selling_price ?? it.sellingPrice ?? 0);
        const stockHint = techStockList ? ('My Stock: ' + qtyAvail + ' · ') : '';
        return '<option value="' + oid + '" data-max-qty="' + qtyAvail + '">' + esc(it.name) + ' (' + stockHint + '₹' + mrp + ')</option>';
      }).join('');
      const fullAddr = [cu.address, c.area, cu.city].filter(Boolean).join(', ');
      const mapHref = (c.lat && c.lng) ? ('https://maps.google.com/?q=' + c.lat + ',' + c.lng) : ('https://maps.google.com/?q=' + encodeURIComponent(fullAddr || 'Vadodara'));

      const st = String(c.status || 'Accepted');
      const stepIdx = st === 'Accepted' ? 2 : (['In-Progress', 'In Progress', 'In Repair', 'On the Way', 'En Route', 'Arrived'].includes(st) ? 3 : (parts.length > 0 || Number(c.collected_amount || 0) > 0 || st === 'Work Completed' ? 4 : 3));
      const isDone = ['OTP Verified', 'Closed', 'Completed'].includes(st);
      const techMsgs = Array.isArray(res.technician_messages) ? res.technician_messages : (Array.isArray(res.messages) ? res.messages.filter((m) => String(m.visibility || '') !== 'customer') : []);
      const parentComp = res.parent_complaint || null;
      const techParentHtml = parentComp
        ? ('<div class="ad-subbox ad-tech-step-box" style="border-left:3px solid #2563eb;">' +
            '<div class="ad-tech-step-head"><span><i class="fa-solid fa-link" aria-hidden="true"></i> Linked Original / Previous Complaint: ' + esc(parentComp.short_ticket || parentComp.ticket_no) + '</span><span class="ad-status-pill">' + esc(parentComp.service_date || '—') + '</span></div>' +
            '<div style="font-size:12.5px;margin-top:4px;">' +
              '<strong>Past Fault:</strong> ' + esc(parentComp.problem_category || parentComp.problem_description || 'Service') +
              (parentComp.work_performed ? ('<br><strong>Previous Work:</strong> ' + esc(parentComp.work_performed)) : '') +
              (Array.isArray(parentComp.parts_used) && parentComp.parts_used.length
                ? ('<div class="ad-cust-parts-chips" style="margin-top:6px;">' + parentComp.parts_used.map((pt) => '<span class="ad-cust-part-chip">' + esc(pt.part_name || ('Spare #' + pt.item_id)) + ' × ' + esc(pt.qty) + '</span>').join('') + '</div>')
                : '') +
            '</div>' +
          '</div>')
        : '';

      const partsRows = parts.length
        ? parts.map((p) => {
            const sub = (Number(p.unit_price || 0) * Number(p.qty || 1)).toFixed(2);
            return '<div class="ad-tech-part-row"><div><strong>' + esc(p.part_name || ('Part #' + p.item_id)) + '</strong> <small>× ' + Number(p.qty || 1) + ' @ ₹' + Number(p.unit_price || 0).toFixed(0) + '</small></div><div style="display:flex;align-items:center;gap:8px;"><strong>₹' + sub + '</strong><span class="ad-status-pill">' + esc(p.status || 'Pending') + '</span></div></div>';
          }).join('')
        : '<p class="service-sub" style="margin:4px 0;">No spare parts added yet for this job.</p>';

      const stepStatuses = ['In-Progress', 'On the Way', 'Arrived', 'Work Completed'];
      const statusBtns = stepStatuses.map((sLabel) =>
        '<button type="button" class="cat-chip ad-tech-step-btn' + (st === sLabel ? ' active' : '') + '" onclick="ADERP.setTechStepStatus(' + Number(c.id) + ', \'' + esc(sLabel) + '\')">' + esc(sLabel) + '</button>'
      ).join('');

      body.innerHTML =
        '<div class="ad-tech-step-pills" role="list" aria-label="Job Steps">' +
        '<span class="ad-tech-step-pill is-done">1. Accepted</span>' +
        '<span class="ad-tech-step-pill ' + (isDone || stepIdx >= 3 ? 'is-done' : 'is-active') + '">2. In-Progress</span>' +
        '<span class="ad-tech-step-pill ' + (isDone || parts.length ? 'is-done' : 'is-active') + '">3. Tech Stock &amp; Bill Approval</span>' +
        '<span class="ad-tech-step-pill ' + (isDone || Number(c.collected_amount || 0) > 0 ? 'is-done' : '') + '">4. Dynamic UPI QR</span>' +
        '<span class="ad-tech-step-pill ' + (isDone ? 'is-done' : '') + '">5. OTP &amp; Completed</span>' +
        '</div>' +

        // Step 1: Unlocked Tech Customer View
        '<div class="ad-subbox ad-tech-step-box" id="adTechStep1Customer">' +
        '<div class="ad-tech-step-head"><span>Step 1 · Accepted &amp; Customer View</span><span class="ad-status-pill">' + esc(c.ticket_no) + ' · <span>' + esc(this._tr(st)) + '</span></span></div>' +
        '<div style="font-size:13.5px;margin:6px 0;line-height:1.5;">' +
        '<strong>' + esc(cu.full_name || 'Customer') + '</strong><br>' +
        '<strong>Mobile:</strong> ' + (dig ? ('<a href="tel:' + esc(dig) + '" class="ad-tech-tel-link">' + esc(cu.mobile) + '</a>') : esc(cu.mobile || '—')) + '<br>' +
        '<strong>Address:</strong> ' + esc(fullAddr || '—') +
        (app ? ('<br><strong>Appliance:</strong> <span>' + esc(this._tr(app.category || 'RO Purifier')) + '</span> &middot; ' + esc((app.brand || '') + ' ' + (app.model_name || '')) + ' (S/N: ' + esc(app.serial_number || '—') + ')') : '') +
        '<br><strong>Issue:</strong> <span>' + esc(this._tr(c.problem_category || 'Service')) + '</span>' + (c.problem_description ? (' &mdash; ' + esc(c.problem_description)) : '') +
        (cf.engineer_remark ? ('<br><strong>Work Note:</strong> ' + esc(cf.engineer_remark)) : '') +
        '</div>' +
        '<div class="ad-tech-card-btn-row">' +
        (dig ? ('<a class="cat-chip active" href="tel:' + esc(dig) + '"><i class="fa-solid fa-phone" aria-hidden="true"></i> Call</a>') : '') +
        (wa ? ('<a class="cat-chip" href="https://wa.me/' + esc(wa) + '" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</a>') : '') +
        '<a class="cat-chip active" href="' + esc(mapHref) + '" target="_blank" rel="noopener"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> Google Map Navigation</a>' +
        '</div></div>' +
        techParentHtml +

        // Step 2: Live Status Update (In-Progress / On the Way / Arrived / Work Completed)
        '<div class="ad-subbox ad-tech-step-box" id="adTechStep2Status">' +
        '<div class="ad-tech-step-head"><span>Step 2 · In-Progress &amp; Status Update</span><span class="ad-status-pill">' + esc(this._tr(st)) + '</span></div>' +
        '<div class="ad-tech-status-grid">' + statusBtns + '</div>' +
        '<div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">' +
        '<input type="text" id="adTechWorkNoteInput" class="clean-input" style="flex:1;min-width:180px;" value="' + esc(cf.engineer_remark || '') + '" placeholder="Work note / technical findings...">' +
        '<button type="button" class="cat-chip active" onclick="ADERP.setTechStepStatus(' + Number(c.id) + ', \'' + esc(st) + '\')">Save Note</button>' +
        '</div></div>' +

        // Step 3: Add Spare Parts From Technician Stock + Service Charge -> Office/Admin Approval
        '<div class="ad-subbox ad-tech-step-box" id="adTechStep3Parts">' +
        '<div class="ad-tech-step-head"><span>Step 3 · Tech Stock Deduction &amp; Office Bill Approval</span><strong><span>Parts:</span> ₹' + partsSum.toFixed(2) + '</strong></div>' +
        '<div style="font-size:12px;color:var(--ad-muted);margin-bottom:8px;"><span>Used parts immediately reserve/deduct from</span> <strong>My Stock</strong> <span>&amp; reconcile upon Office Bill Approval. Service charge:</span> <span class="ad-status-pill">' + esc(this._tr(svcStatus)) + '</span></div>' +
        '<div id="adTechJobPartsList" style="margin-bottom:10px;">' + partsRows + '</div>' +
        (availableTechItems.length
          ? ('<form class="ad-erp-form" id="adTechJobPartForm" onsubmit="return ADERP.submitTechJobPart(event, this)">' +
            '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '">' +
            '<label class="universe-form-field"><span>Select from My Stock *</span><select name="item_id" class="clean-input" required><option value="">Select Spare Part from My Stock...</option>' + invOpts + '</select></label>' +
            '<label class="universe-form-field"><span>Qty *</span><input type="number" name="qty" min="1" value="1" class="clean-input" required></label>' +
            '<div class="ad-form-actions"><button type="submit" class="cat-chip active"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Part &amp; Send for Office Approval</button></div>' +
            '</form>')
          : '<div class="ad-subbox" style="font-size:12px;margin-bottom:8px;">No spare parts currently available in your Technician Stock. Ask Store/Admin to issue parts if needed.</div>') +
        '</div>' +

        // Step 4: Dynamic Service Charge + Parts Payment & Auto Company Master Main UPI QR with Bill Number Remark
        '<div class="ad-subbox ad-tech-step-box" id="adTechStep4Pay">' +
        '<div class="ad-tech-step-head"><span>Step 4 · Payment &amp; Dynamic Bill UPI QR</span><strong>' + (Number(c.collected_amount || 0) > 0 ? ('<span>Collected:</span> ₹' + Number(c.collected_amount).toFixed(2) + ' (' + esc(this._tr(c.payment_mode || 'Paid')) + ')') : 'Ready to Collect') + '</strong></div>' +
        '<div class="ad-tech-qr-flex">' +
        '<div style="flex:1;min-width:210px;">' +
        '<div style="font-size:12px;margin-bottom:4px;"><span>Company UPI ID:</span> <strong>' + esc(comp.upiId || 'aduniverse@icici') + '</strong> &middot; <span>Bill Remark:</span> <strong id="adTechBillRemarkBadge">' + esc(billNo) + '</strong></div>' +
        '<div style="font-size:12.5px;margin-bottom:6px;"><span>Approved/Pending Parts:</span> <strong>₹' + partsSum.toFixed(2) + '</strong></div>' +
        '<label class="universe-form-field" style="margin-bottom:8px;"><span>Service Charge (₹ — sends for Office Approval)</span><input type="number" min="0" step="10" id="adTechSvcChargeInput" class="clean-input" value="' + svcFee.toFixed(0) + '" oninput="ADERP.refreshTechPayQr(' + Number(c.id) + ', ' + partsSum + ', \'' + esc(billNo) + '\', this.value)"></label>' +
        '<div style="font-size:1.28rem;font-weight:800;margin:4px 0 8px;"><span>Total Payable:</span> <span id="adTechTotalDueText">₹' + totalDue.toFixed(2) + '</span></div>' +
        '<div class="ad-tech-card-btn-row">' +
        '<button type="button" class="cat-chip" onclick="ADERP.saveTechServiceChargeForApproval(' + Number(c.id) + ', ' + partsSum + ')">Submit Service Fee for Approval</button>' +
        '<a id="adTechUpiDeepLink" href="' + esc(upiUrl) + '" class="cat-chip active"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Open UPI App</a>' +
        '<button type="button" class="cat-chip active" id="adTechRzpBtn" onclick="ADERP.saveTechPayment(' + Number(c.id) + ', ' + partsSum + ', \'Razorpay Link\')">Generate Razorpay Link</button>' +
        '<button type="button" class="cat-chip" onclick="ADERP.saveTechPayment(' + Number(c.id) + ', ' + partsSum + ', \'UPI QR\')">Mark UPI Paid</button>' +
        (c.razorpay_link ? ('<a href="' + esc(c.razorpay_link) + '" target="_blank" rel="noopener" class="cat-chip active" id="adTechRzpPayAnchor">Pay Link ↗</a>') : '') +
        '</div></div>' +
        '<div id="adTechQrSvgWrap" style="flex:none;text-align:center;">' + this.generateUpiQrSvg(upiUrl) + '<div style="font-size:11px;color:#52525b;margin-top:4px;"><span>Scan UPI QR</span> &middot; ' + esc(billNo) + '</div></div>' +
        '</div></div>' +

        // Step 5: 6-Digit OTP Verification & Completed
        '<div class="ad-subbox ad-tech-step-box" id="adTechStep5Otp" style="border-left:4px solid #15803d;">' +
        '<div class="ad-tech-step-head"><span>Step 5 · 6-Digit OTP Verification &amp; Completed</span><span class="ad-status-pill">' + (isDone ? 'Verified &amp; Completed' : 'Final Step') + '</span></div>' +
        (isDone
          ? '<p style="margin:6px 0 0;color:#15803d;font-weight:700;">Complaint OTP verified &amp; marked Completed today.</p>'
          : ('<form class="ad-erp-form" id="adTechOtpCloseForm" onsubmit="return ADERP.verifyTechOtpAndClose(event, this)">' +
            '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '">' +
            '<input type="hidden" name="parts_sum" value="' + partsSum + '">' +
            '<label class="universe-form-field"><span>Enter Customer 6-Digit OTP *</span><input type="text" name="otp" id="adTechOtpInput" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="clean-input" placeholder="6-digit OTP from customer" required></label>' +
            '<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill" style="width:100%;">Verify 6-Digit OTP &amp; Mark Completed</button></div>' +
            '</form>')) +
        '</div>' +

        // Role-Isolated Technician <-> Office Remarks Thread (Zero Customer Chat Exposed)
        '<div class="ad-subbox ad-tech-step-box" id="adTechOfficeThreadBox">' +
        '<div class="ad-tech-step-head"><span><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Technician ↔ Office Thread</span><span class="ad-dispatch-pill warn">Hidden from Customer</span></div>' +
        '<div style="max-height:140px;overflow:auto;display:grid;gap:6px;margin:8px 0;">' +
          (techMsgs.length
            ? techMsgs.map((m) => '<div class="ad-subbox" style="padding:7px;font-size:12px;"><strong>' + esc(m.sender_name || m.sender_role || 'Office') + ':</strong> ' + esc(m.message_text) + ' <small style="opacity:0.7;">(' + esc(m.created_at || '') + ')</small></div>').join('')
            : '<div style="font-size:12px;opacity:0.75;">No internal office remarks yet.</div>') +
        '</div>' +
        '<form id="adCompTechDossierMsgForm" onsubmit="return ADERP.submitTechDossierMessage(event, this)" style="display:flex;gap:8px;flex-wrap:wrap;">' +
          '<input type="hidden" name="complaint_id" value="' + Number(c.id) + '"><input type="hidden" name="visibility" value="technician">' +
          '<input type="text" name="message_text" class="clean-input" style="flex:1;min-width:170px;" placeholder="Message Office privately (customer cannot see)..." required>' +
          '<button type="submit" class="cat-chip active">Send to Office</button>' +
        '</form>' +
        '</div>';
      if (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') {
        window.ADUniverseI18n.applyDom(dlg);
      }
    },
    async submitTechDossierMessage(event, form) {
      event.preventDefault();
      const fd = new FormData(form);
      const cid = Number(fd.get('complaint_id') || 0);
      const res = await this.callNoReload('add_complaint_message', {
        complaint_id: cid,
        visibility: 'technician',
        message_text: fd.get('message_text') || ''
      });
      if (res && res.success) {
        await this.openTechJobDossier(cid);
      }
      return false;
    },
    async verifyTechOtpAndClose(event, form) {
      event.preventDefault();
      const fd = new FormData(form);
      const cid = Number(fd.get('complaint_id') || 0);
      const otp = String(fd.get('otp') || '').trim();
      const partsSum = Number(fd.get('parts_sum') || 0);
      const svcEl = document.getElementById('adTechSvcChargeInput');
      const svcFee = svcEl ? Math.max(0, Number(svcEl.value || 0)) : 350;
      const totalDue = Math.max(0, partsSum + svcFee);
      const res = await this.callNoReload('update_complaint', {
        complaint_id: cid,
        status: 'Completed',
        close_after_otp: 1,
        otp: otp,
        service_charge: svcFee,
        collected_amount: totalDue
      });
      if (res && res.success) {
        document.getElementById('adTechJobModal')?.close();
        const card = document.querySelector('#adTechMobileFeed .ad-tech-job-card[data-tech-job-id="' + cid + '"]');
        if (card) {
          const pill = card.querySelector('.ad-status-pill');
          if (pill) { pill.textContent = 'Completed Today'; pill.classList.add('is-paid'); }
        }
        window.location.reload();
      }
      return false;
    },
    async submitTechJobPart(event, form) {
      event.preventDefault();
      const fd = new FormData(form);
      const cid = Number(fd.get('complaint_id') || 0);
      const itemId = Number(fd.get('item_id') || 0);
      const qtyVal = Math.max(1, Number(fd.get('qty') || 1));
      const svcEl = document.getElementById('adTechSvcChargeInput');
      const svcFee = svcEl ? Math.max(0, Number(svcEl.value || 0)) : undefined;
      const payload = {
        complaint_id: cid,
        item_id: itemId || '',
        qty: qtyVal,
        from_tech_stock: 1
      };
      if (svcFee !== undefined) payload.service_charge = svcFee;
      const res = await this.callNoReload('submit_part', payload);
      if (res && res.success) {
        if (Array.isArray(window.AD_TECH_STOCK)) {
          const stk = window.AD_TECH_STOCK.find((s) => Number(s.item_id) === itemId);
          if (stk) {
            stk.pending_qty = Number(stk.pending_qty || 0) + qtyVal;
            stk.available_qty = Math.max(0, Number(stk.available_qty || 0) - qtyVal);
            if (!Array.isArray(window.AD_TECH_PARTS)) window.AD_TECH_PARTS = [];
            window.AD_TECH_PARTS.unshift({ item_id: itemId, qty: qtyVal, unit_price: stk.selling_price || 0, status: 'Pending' });
          }
          if (this.refreshTechStockDom) this.refreshTechStockDom();
        }
        await this.openTechJobDossier(cid);
      }
      return false;
    },
    async saveTechServiceChargeForApproval(complaintId, partsSum) {
      const svcEl = document.getElementById('adTechSvcChargeInput');
      const svcFee = Math.max(0, Number(svcEl ? svcEl.value : 350));
      const res = await this.callNoReload('update_complaint', {
        complaint_id: Number(complaintId),
        service_charge: svcFee,
        collected_amount: Math.max(0, Number(partsSum || 0) + svcFee)
      });
      if (res && res.success) {
        await this.openTechJobDossier(complaintId);
      }
    },
    refreshTechStockDom() {
      const box = document.getElementById('adTechMyStockList');
      const esc = (v) => this._esc(v);
      if (box && Array.isArray(window.AD_TECH_STOCK)) {
        box.innerHTML = window.AD_TECH_STOCK.length
          ? window.AD_TECH_STOCK.map((ts) => {
              const av = Number(ts.available_qty || 0);
              return '<div class="ad-tech-stock-item" data-stock-item-id="' + Number(ts.item_id) + '"><div><strong>' + esc(ts.name) + '</strong><small class="ad-cust-muted">' + esc(ts.part_code || '') + ' · ' + esc(ts.category || 'Spares') + '</small><div class="ad-tech-stock-meta"><span>MRP ₹' + Number(ts.selling_price || 0).toFixed(0) + '</span><span>Issued: ' + Number(ts.issued_qty || 0) + '</span>' + (Number(ts.pending_qty || 0) > 0 ? '<span class="ad-tech-pend-tag">Pending Approval: ' + Number(ts.pending_qty) + '</span>' : '') + '</div></div><div class="ad-tech-stock-qty ' + (av > 0 ? 'is-ok' : 'is-zero') + '"><strong>' + av + '</strong><small>Left</small></div></div>';
            }).join('')
          : '<div class="ad-subbox">No spare parts currently issued to your Technician Stock.</div>';
      }
      const sbox = document.getElementById('adTechPartSubsList');
      if (sbox && Array.isArray(window.AD_TECH_PARTS)) {
        const idx = window.AD_INVENTORY_INDEX || [];
        sbox.innerHTML = window.AD_TECH_PARTS.slice(0, 12).map((ps) => {
          const it = idx.find((i) => Number(i.id) === Number(ps.item_id));
          return '<div class="ad-tech-part-row"><div><strong>' + esc((it && it.name) || ('Part #' + ps.item_id)) + '</strong> <small>× ' + Number(ps.qty || 1) + ' @ ₹' + Number(ps.unit_price || 0).toFixed(0) + '</small></div><span class="ad-status-pill' + (ps.status === 'Approved' ? ' is-paid' : '') + '">' + esc(ps.status || 'Pending') + '</span></div>';
        }).join('') || '<div class="ad-subbox">No spare part submissions yet.</div>';
      }
    },
    openTechPwaTab(screen, navBtn) {
      const targetId = screen === 'commission' ? 'erpTab_tech_commission' : (screen === 'stock' ? 'adTechPwaScreenStock' : 'erpTab_crm');
      document.querySelectorAll('#adTechPwaFrame .ad-tech-screen').forEach((sec) => {
        const on = sec.id === targetId;
        sec.hidden = !on;
        sec.classList.toggle('active', on);
      });
      const navKey = screen === 'done' ? 'done' : (screen === 'commission' ? 'commission' : (screen === 'stock' ? 'stock' : 'jobs'));
      document.querySelectorAll('#adTechPwaFrame .ad-tech-bottom-nav button').forEach((b) => {
        b.classList.toggle('active', navBtn ? (b === navBtn) : (b.getAttribute('data-tech-nav') === navKey));
      });
      if (screen === 'done') {
        const doneCard = document.getElementById('adTechCompletedTodayCard');
        if (doneCard) doneCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } else {
        window.scrollTo(0, 0);
      }
    },
    openFirstUnlockedTechJob() {
      const unlockedCard = document.querySelector('#adTechMobileFeed .ad-tech-job-card.is-unlocked[data-tech-job-id]');
      if (unlockedCard) {
        return this.openTechJobDossier(Number(unlockedCard.getAttribute('data-tech-job-id')));
      }
      this.openTechPwaTab('jobs');
      showToast('Step 1: Accept a pending complaint first to unlock Customer View, Parts, QR & OTP.');
    },
    async installTechPwa() {
      const promptEvt = window._adTechInstallPrompt;
      if (!promptEvt) {
        showToast('Tap your browser Share / Add to Home Screen option to install AD Field.');
        return;
      }
      promptEvt.prompt();
      try { await promptEvt.userChoice; } catch (e) {}
      window._adTechInstallPrompt = null;
      const ib = document.getElementById('adTechPwaInstallBtn');
      if (ib) ib.hidden = true;
    },
    filterTechCommission(period, btn) {
      if (btn && btn.parentElement) {
        btn.parentElement.querySelectorAll('.cat-chip').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
      }
      const now = new Date();
      const today = now.toISOString().slice(0, 10);
      const wDate = new Date(now.getTime() - 7 * 86400000).toISOString().slice(0, 10);
      const mPref = today.slice(0, 7);
      document.querySelectorAll('#adTechCommissionTable tbody tr[data-comm-date]').forEach((tr) => {
        const dt = tr.getAttribute('data-comm-date') || '';
        const show = period === 'today' ? dt === today : (period === 'week' ? dt >= wDate : dt.startsWith(mPref));
        tr.hidden = !show;
      });
    },
    filterOwnerLogs(optCid) {
      const cSel = document.getElementById('adOwnerLogCompSel');
      const sSel = document.getElementById('adOwnerLogSevSel');
      const cid = optCid !== undefined ? String(optCid) : (cSel ? String(cSel.value || 'all') : 'all');
      const sev = sSel ? String(sSel.value || 'all') : 'all';
      document.querySelectorAll('#adOwnerLogsTable tbody tr[data-log-cid]').forEach((tr) => {
        const rCid = tr.getAttribute('data-log-cid') || '';
        const rSev = tr.getAttribute('data-log-sev') || 'info';
        const okCid = cid === 'all' || rCid === cid;
        const okSev = sev === 'all' || rSev === 'error' || rSev === 'warn';
        tr.hidden = !(okCid && okSev);
      });
    }
  };

  function toggleLeftRail(forceState) {
    const rail = document.getElementById('adPublicRail') || document.querySelector('.ad-portal-rail');
    const back = document.getElementById('adRailBackdrop');
    if (!rail) return;
    const next = typeof forceState === 'boolean' ? forceState : !rail.classList.contains('open');
    rail.classList.toggle('open', next);
    if (back) back.classList.toggle('open', next);
  }

  function filterPublicFeatures(cat, btn) {
    document.querySelectorAll('.pub-filters button').forEach((b) => b.setAttribute('aria-pressed', 'false'));
    if (btn) btn.setAttribute('aria-pressed', 'true');
    document.querySelectorAll('#pubFeatureGrid .pub-feature').forEach((el) => {
      const c = el.getAttribute('data-cat') || '';
      el.style.display = (cat === 'all' || c === cat) ? '' : 'none';
    });
  }

  function searchPublicFeatures(q) {
    const needle = String(q || '').trim().toLowerCase();
    document.querySelectorAll('#pubFeatureGrid .pub-feature').forEach((el) => {
      const txt = el.getAttribute('data-text') || '';
      el.style.display = (!needle || txt.includes(needle)) ? '' : 'none';
    });
  }

  async function submitPublicForm(event, wpAction, feedbackId) {
    event.preventDefault();
    const form = event.target;
    const cfg = window.ADUniverseConfig || {};
    const fb = document.getElementById(feedbackId);
    try {
      const fd = new FormData(form);
      fd.set('action', wpAction);
      fd.set('nonce', cfg.loginNonce || '');
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      if (!json || !json.success) {
        throw new Error((d && d.message) ? d.message : 'Submission failed.');
      }
      if (fb) {
        fb.textContent = d.message || 'Submitted successfully!';
        fb.className = 'ad-booking-feedback success';
        fb.style.display = 'block';
      }
      showToast(d.message || 'Success!');
      form.reset();
    } catch (e) {
      const err = (e && e.message) ? e.message : 'Request failed.';
      if (fb) {
        fb.textContent = err;
        fb.className = 'ad-booking-feedback error';
        fb.style.display = 'block';
      }
      showToast(err);
    }
    return false;
  }

  async function submitWebshopOrder(event) {
    event.preventDefault();
    const form = event.target;
    const items = getJsCart();
    if (!items.length) {
      showToast('Your shopping bag is empty.');
      return false;
    }
    const total = items.reduce((s, it) => s + (Number(it.price) || 0) * (Number(it.qty) || 1), 0);
    const cfg = window.ADUniverseConfig || {};
    const fd = new FormData(form);
    fd.set('action', 'ad_public_web_order');
    fd.set('nonce', cfg.loginNonce || '');
    fd.set('items_json', JSON.stringify(items));
    fd.set('grand_total', String(total));
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      if (!json || !json.success) {
        throw new Error((d && d.message) ? d.message : 'Order failed.');
      }
      saveJsCart([]);
      if (typeof renderJsCart === 'function') renderJsCart();
      showToast(d.message || 'Order placed!');
      toggleCartDrawer();
    } catch (e) {
      showToast((e && e.message) ? e.message : 'Order could not be placed.');
    }
    return false;
  }

  function copyText(text) {
    const val = String(text || '');
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      navigator.clipboard.writeText(val).then(() => showToast('Copied!')).catch(() => showToast(val));
      return;
    }
    const ta = document.createElement('textarea');
    ta.value = val;
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (e) {}
    ta.remove();
    showToast('Copied!');
  }

  // Whole-box click handler for date/time/datetime-local inputs + Multi-filter Jobs Queue
  document.addEventListener('click', (ev) => {
    const t = ev.target;
    let inp = t && t.closest ? t.closest('input[type="date"], input[type="time"], input[type="datetime-local"]') : null;
    if (!inp && t && t.closest) {
      const lbl = t.closest('label.universe-form-field, label.ad-dispatch-date');
      if (lbl) inp = lbl.querySelector('input[type="date"], input[type="time"], input[type="datetime-local"]');
    }
    if (inp && typeof inp.showPicker === 'function') {
      try { inp.showPicker(); } catch (err) {}
    }
  });
  let activeJobsTabStatus = 'all';
  window.adFilterJobsMulti = function () {
    const tbl = document.getElementById('adJobsQueueTable');
    if (!tbl) return;
    const q = String((document.getElementById('adJobsQueueSearchInput') || {}).value || '').trim().toLowerCase();
    const area = String((document.getElementById('adJobsAreaFilter') || {}).value || '').toLowerCase();
    const cat = String((document.getElementById('adJobsCatFilter') || {}).value || '').toLowerCase();
    const from = String((document.getElementById('adJobsFromDate') || {}).value || '');
    const to = String((document.getElementById('adJobsToDate') || {}).value || '');
    const newSet = ['New', 'Open', 'Pending'];
    const assSet = ['Assigned', 'Accepted'];
    const workSet = ['On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'On Hold'];
    const doneSet = ['Work Completed', 'OTP Verified', 'Completed', 'Closed'];
    tbl.querySelectorAll('tbody tr[data-job-status]').forEach((tr) => {
      const st = tr.getAttribute('data-job-status') || '';
      const ra = tr.getAttribute('data-job-area') || '';
      const rc = tr.getAttribute('data-job-cat') || '';
      const rd = tr.getAttribute('data-job-date') || '';
      const txt = (tr.textContent || '').toLowerCase();
      let stOk = activeJobsTabStatus === 'all';
      if (!stOk) {
        if (activeJobsTabStatus === 'open') stOk = !doneSet.includes(st) && st !== 'Cancelled';
        else if (activeJobsTabStatus === 'New') stOk = newSet.includes(st);
        else if (activeJobsTabStatus === 'Assigned') stOk = assSet.includes(st);
        else if (activeJobsTabStatus === 'In Repair') stOk = workSet.includes(st);
        else if (activeJobsTabStatus === 'Completed' || activeJobsTabStatus === 'Closed' || activeJobsTabStatus === 'Work Completed') stOk = doneSet.includes(st);
        else stOk = st === activeJobsTabStatus;
      }
      const ok = stOk && (!q || txt.includes(q)) && (!area || ra.includes(area)) && (!cat || rc.includes(cat)) && (!from || (rd && rd >= from)) && (!to || (rd && rd <= to));
      tr.hidden = !ok;
    });
  };
  window.adFilterJobsTable = function (status, btn) {
    activeJobsTabStatus = status || 'all';
    if (btn && btn.parentElement) {
      btn.parentElement.querySelectorAll('.cat-chip').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
    }
    window.adFilterJobsMulti();
  };
  window.adFilterJobsQuery = function () { window.adFilterJobsMulti(); };

  async function handleOwnerSetup(event, form) {
    event.preventDefault();
    const cfg = window.ADUniverseConfig || {};
    const fd = new FormData(form);
    fd.set('action', 'ad_owner_first_setup');
    fd.set('nonce', cfg.loginNonce || '');
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      if (!json || !json.success) {
        showToast((d && d.message) ? d.message : 'Owner setup failed.');
        return false;
      }
      showToast(d.message || 'Owner account created!');
      form.hidden = true;
      const box = document.getElementById('adOwnerSetupKeyBox');
      const kv = document.getElementById('adOwnerSetupKeyVal');
      const lb = document.getElementById('adOwnerSetupLaunchBtn');
      if (kv) kv.textContent = d.recovery_key || '';
      if (lb && d.redirect) lb.setAttribute('href', d.redirect);
      if (box) box.hidden = false;
    } catch (e) {
      showToast('Owner setup request failed.');
    }
    return false;
  }

  function toggleOwnerForgot(show) {
    const signPane = document.getElementById('adOwnerSignInPane');
    const fCard = document.getElementById('adOwnerForgotCard');
    if (signPane) signPane.hidden = !!show;
    if (fCard) fCard.hidden = !show;
  }

  function toggleOwnerResetMode(mode) {
    const otpRow = document.getElementById('adOwnerOtpInputRow');
    const recRow = document.getElementById('adOwnerRecKeyInputRow');
    const isRec = mode === 'recovery_admin';
    if (otpRow) otpRow.hidden = isRec;
    if (recRow) recRow.hidden = !isRec;
  }

  async function sendOwnerResetOtp() {
    const cfg = window.ADUniverseConfig || {};
    const emailEl = document.getElementById('adOwnerOtpReqEmail');
    const identEl = document.getElementById('adOwnerResetIdent');
    const email = (emailEl ? emailEl.value : '').trim();
    if (!email) {
      showToast('Enter your registered Owner email first.');
      return;
    }
    if (identEl && !identEl.value.trim()) identEl.value = email;
    const fd = new FormData();
    fd.set('action', 'ad_owner_forgot_request');
    fd.set('nonce', cfg.loginNonce || '');
    fd.set('email', email);
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      showToast((d && d.message) ? d.message : 'OTP sent if account matches.');
    } catch (e) {
      showToast('Could not request reset OTP.');
    }
  }

  async function handleOwnerPasswordReset(event, form) {
    event.preventDefault();
    const cfg = window.ADUniverseConfig || {};
    const fd = new FormData(form);
    fd.set('action', 'ad_owner_forgot_reset');
    fd.set('nonce', cfg.loginNonce || '');
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      if (!json || !json.success) {
        showToast((d && d.message) ? d.message : 'Password reset failed.');
        return false;
      }
      showToast(d.message || 'Password updated cleanly!');
      form.reset();
      toggleOwnerForgot(false);
    } catch (e) {
      showToast('Password reset request failed.');
    }
    return false;
  }

  function dismissCustSplash() {
    const sp = document.getElementById('adCustSplashScreen');
    if (sp) sp.hidden = true;
    try { if (window.sessionStorage) sessionStorage.setItem('ad_cust_splash_seen', '1'); } catch (e) {}
  }

  function toggleCustSplash(show) {
    const sp = document.getElementById('adCustSplashScreen');
    if (sp) sp.hidden = !show;
  }

  function dismissTechSplash() {
    const sp = document.getElementById('adTechSplashScreen');
    if (sp) sp.hidden = true;
    try { if (window.sessionStorage) sessionStorage.setItem('ad_tech_splash_seen', '1'); } catch (e) {}
  }

  function toggleTechSplash(show) {
    const sp = document.getElementById('adTechSplashScreen');
    if (sp) sp.hidden = !show;
  }

  function togglePwdVisibility(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const isPwd = inp.type === 'password';
    inp.type = isPwd ? 'text' : 'password';
    const ico = btn ? btn.querySelector('i') : null;
    if (ico) ico.className = isPwd ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
  }

  function toggleCustomerForgot(show) {
    const ls = document.getElementById('adCustLoginScreen');
    const fs = document.getElementById('adCustForgotScreen');
    const os = document.getElementById('adCustOtpLoginScreen');
    const sp = document.getElementById('adCustSplashScreen');
    if (sp && show) sp.hidden = true;
    if (os && show) os.hidden = true;
    if (ls) ls.hidden = !!show;
    if (fs) fs.hidden = !show;
  }

  function toggleCustomerOtpLogin(show) {
    const ls = document.getElementById('adCustLoginScreen');
    const fs = document.getElementById('adCustForgotScreen');
    const os = document.getElementById('adCustOtpLoginScreen');
    const sp = document.getElementById('adCustSplashScreen');
    if (sp && show) sp.hidden = true;
    if (fs && show) fs.hidden = true;
    if (ls) ls.hidden = !!show;
    if (os) os.hidden = !show;
  }

  function toggleTechOtpMode(mode) {
    const ls = document.getElementById('adTechLoginScreen');
    const os = document.getElementById('adTechOtpScreen');
    const sp = document.getElementById('adTechSplashScreen');
    if (sp && mode) sp.hidden = true;
    if (!os) return;
    if (!mode) {
      if (ls) ls.hidden = false;
      os.hidden = true;
      return;
    }
    os.setAttribute('data-otp-mode', mode);
    if (ls) ls.hidden = true;
    os.hidden = false;
    const isForgot = (mode === 'forgot');
    const t = document.getElementById('adTechOtpTitle');
    if (t) t.textContent = isForgot ? 'Reset Field Password via OTP' : 'Sign In via Email OTP';
    os.querySelectorAll('[data-otp-pass-row]').forEach((row) => {
      row.hidden = !isForgot;
      row.querySelectorAll('input').forEach((inp) => { inp.required = isForgot; });
    });
    const btnSpan = os.querySelector('[data-otp-submit-btn] span');
    if (btnSpan) btnSpan.textContent = isForgot ? 'Verify OTP & Update Password' : 'Verify OTP & Sign In';
  }

  function toggleGenericOtpPanel(boxId, mode) {
    const box = document.getElementById(boxId);
    if (!box) return;
    const isForgot = (mode === 'forgot');
    box.setAttribute('data-otp-mode', isForgot ? 'forgot' : 'login');
    box.hidden = false;
    const titleEl = box.querySelector('strong[id$="Title"]');
    if (titleEl) titleEl.textContent = isForgot ? 'Forgot Password — 6-Digit Email OTP' : 'Passwordless Sign In — 6-Digit Email OTP';
    box.querySelectorAll('[data-otp-pass-row]').forEach((row) => {
      row.hidden = !isForgot;
      row.querySelectorAll('input').forEach((inp) => { inp.required = isForgot; });
    });
    const subBtn = box.querySelector('[data-otp-submit-btn]');
    if (subBtn) subBtn.textContent = isForgot ? 'Verify OTP & Reset Password' : 'Verify OTP & Sign In';
  }

  async function requestPortalOtp(event, form, boxId) {
    event.preventDefault();
    const cfg = window.ADUniverseConfig || {};
    const box = document.getElementById(boxId);
    const mode = (box && box.getAttribute('data-otp-mode')) || 'login';
    const role = (box && box.getAttribute('data-otp-role')) || 'staff';
    const fd = new FormData(form);
    const ident = String(fd.get('identifier') || '').trim();
    if (box) box.setAttribute('data-otp-ident', ident);
    fd.set('action', mode === 'forgot' ? 'ad_portal_forgot_request' : 'ad_portal_login_otp_request');
    fd.set('nonce', cfg.loginNonce || '');
    fd.set('role', role);
    if (!fd.get('company_code')) {
      const cInp = (role !== 'platform' && role !== 'owner')
        ? (document.getElementById('adPortalCompCode') || document.getElementById('adLoginCompanyCode'))
        : null;
      if (cInp && cInp.value) fd.set('company_code', cInp.value.trim());
    }
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      showToast((d && d.message) ? d.message : 'If your account matches, a 6-digit OTP has been sent to your registered email.');
    } catch (e) {
      showToast('Could not dispatch Email OTP request.');
    }
    return false;
  }

  async function submitPortalOtp(event, form, boxId) {
    event.preventDefault();
    const cfg = window.ADUniverseConfig || {};
    const box = document.getElementById(boxId);
    const mode = (box && box.getAttribute('data-otp-mode')) || 'login';
    const role = (box && box.getAttribute('data-otp-role')) || 'staff';
    const fd = new FormData(form);
    const identInp = box ? box.querySelector('input[name="identifier"]') : null;
    const ident = (identInp && identInp.value ? identInp.value : ((box && box.getAttribute('data-otp-ident')) || '')).trim();
    fd.set('identifier', ident);
    fd.set('action', mode === 'forgot' ? 'ad_portal_forgot_reset' : 'ad_portal_login_otp_verify');
    fd.set('nonce', cfg.loginNonce || '');
    fd.set('role', role);
    const cInp = (role !== 'platform' && role !== 'owner')
      ? (box && box.querySelector('input[name="company_code"]') || document.getElementById('adPortalCompCode') || document.getElementById('adLoginCompanyCode'))
      : null;
    if (cInp && cInp.value && !fd.get('company_code')) fd.set('company_code', cInp.value.trim());
    const bInp = (role !== 'platform' && role !== 'owner')
      ? (box && box.querySelector('input[name="branch_code"]') || document.getElementById('adPortalBranchCode') || document.getElementById('adLoginBranchCode'))
      : null;
    if (bInp && bInp.value && !fd.get('branch_code')) fd.set('branch_code', bInp.value.trim());
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      if (!json || !json.success) {
        showToast((d && d.message) ? d.message : 'OTP verification failed.');
        return false;
      }
      showToast((d && d.message) ? d.message : 'Verified! Redirecting...');
      if (d && d.redirect) {
        window.setTimeout(() => { window.location.href = d.redirect; }, 350);
      }
    } catch (e) {
      showToast('OTP verification request failed.');
    }
    return false;
  }

  async function sendCustomerForgotOtp(event, form) {
    event.preventDefault();
    const cfg = window.ADUniverseConfig || {};
    const fd = new FormData(form);
    fd.set('action', 'ad_customer_forgot_request');
    fd.set('nonce', cfg.loginNonce || '');
    const cInp = document.getElementById('adPortalCompCode');
    if (cInp && cInp.value && !fd.get('company_code')) fd.set('company_code', cInp.value);
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      showToast((d && d.message) ? d.message : 'OTP dispatched if account matches.');
    } catch (e) {
      showToast('Could not send OTP request.');
    }
    return false;
  }

  async function submitCustomerForgotReset(event, form) {
    event.preventDefault();
    const cfg = window.ADUniverseConfig || {};
    const ident = (document.getElementById('adCustForgotIdent') || {}).value || '';
    const fd = new FormData(form);
    fd.set('action', 'ad_customer_forgot_reset');
    fd.set('nonce', cfg.loginNonce || '');
    fd.set('identifier', ident.trim());
    const cInp = document.getElementById('adCustForgotCompCode') || document.getElementById('adPortalCompCode');
    if (cInp && cInp.value) fd.set('company_code', cInp.value.trim());
    try {
      const endpoint = cfg.ajaxUrl || ((cfg.homeUrl || '/') + 'wp-admin/admin-ajax.php');
      const r = await fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
      const json = await r.json();
      const d = (json && json.data) ? json.data : json;
      if (!json || !json.success) {
        showToast((d && d.message) ? d.message : 'OTP verification failed.');
        return false;
      }
      showToast((d && d.message) ? d.message : 'Password updated!');
      if (d && d.redirect) {
        window.setTimeout(() => { window.location.href = d.redirect; }, 350);
      } else {
        toggleCustomerForgot(false);
      }
    } catch (e) {
      showToast('Password reset failed.');
    }
    return false;
  }

  if (window.ADERP) {
    Object.assign(window.ADERP, {
      openCustPwaTab(screen, subMode, navBtn, skipHash) {
        let targetScreen = String(screen || 'home').toLowerCase().trim().replace(/-/g, '_');
        if (targetScreen === 'pay_bills' || targetScreen === 'pay' || targetScreen === 'billing' || targetScreen === 'invoices') {
          targetScreen = 'bills';
        } else if (targetScreen === 'jobs') {
          targetScreen = 'tickets';
        } else if (targetScreen === 'overview') {
          targetScreen = 'home';
        } else if (targetScreen === 'appliances') {
          targetScreen = 'appliance_history';
        } else if (targetScreen === 'track') {
          targetScreen = (subMode === 'bills') ? 'bills' : 'complaints';
        }
        const screens = {
          home: 'adCustScreenHome',
          complaints: 'adCustScreenComplaints',
          tickets: 'adCustScreenTickets',
          bills: 'adCustScreenBills',
          book: 'adCustScreenBook',
          notifications: 'adCustScreenNotifications',
          appliance_history: 'adCustScreenApplianceHistory',
          profile: 'adCustScreenProfile'
        };
        const targetId = screens[targetScreen] || screens.home;
        document.querySelectorAll('#adCustPwaFrame .ad-cust-screen').forEach((sec) => {
          const on = sec.id === targetId;
          sec.hidden = !on;
          sec.classList.toggle('active', on);
        });
        document.querySelectorAll('#adCustPwaFrame .ad-cust-bottom-nav button').forEach((b) => b.classList.remove('active'));
        const match = (navBtn && navBtn.closest('.ad-cust-bottom-nav'))
          ? navBtn
          : document.querySelector('#adCustPwaFrame .ad-cust-bottom-nav [data-cust-nav="' + targetScreen + '"]');
        if (match) match.classList.add('active');
        const bellBtn = document.getElementById('adCustNotifBellBtn');
        const profBtn = document.getElementById('adCustProfileTopBtn');
        if (bellBtn) bellBtn.classList.toggle('active', targetScreen === 'notifications');
        if (profBtn) profBtn.classList.toggle('active', targetScreen === 'profile');

        if (!skipHash) {
          const hashStr = '#' + targetScreen.replace('_', '-');
          if (window.location.hash !== hashStr) {
            try { history.replaceState(null, '', hashStr); } catch (e) { window.location.hash = hashStr; }
          }
        }

        if (targetScreen === 'book') {
          const isApp = subMode === 'appliance';
          const paneT = document.getElementById('adCrmPaneTicket');
          const paneA = document.getElementById('adCrmPaneAppliance');
          if (paneT) paneT.hidden = isApp;
          if (paneA) paneA.hidden = !isApp;
          const bt = document.getElementById('adCustBookSubBtn');
          const ba = document.getElementById('adCustAppSubBtn');
          if (bt) bt.classList.toggle('active', !isApp);
          if (ba) ba.classList.toggle('active', isApp);
          const selfCid = (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) ? window.AD_CUSTOMER_ROW.id : 0;
          if (selfCid) {
            if (!isApp) {
              this.populateCustomerAddressesSelect(selfCid, 'adCustBookAddrSelect');
              this.onCustBookAddressChange((document.getElementById('adCustBookAddrSelect') || {}).value || 0);
            } else {
              this.populateCustomerAddressesSelect(selfCid, 'adCustAppAddrSelect');
            }
          }
        } else if (targetScreen === 'profile') {
          const selfCid = (window.AD_CUSTOMER_ROW && window.AD_CUSTOMER_ROW.id) ? window.AD_CUSTOMER_ROW.id : 0;
          if (selfCid) this.renderCustomerAddressesBox('adCustPortalAddressesBox', selfCid);
          if (typeof window.adInitLocationCascades === 'function') window.adInitLocationCascades();
          if (subMode === 'addresses') {
            const box = document.getElementById('adCrmPaneCustAddresses');
            if (box) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        }
        const activeSec = document.getElementById(targetId);
        if (activeSec && window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') {
          window.ADUniverseI18n.applyDom(activeSec);
        }
        window.scrollTo(0, 0);
      },
      filterCustComplaints(bucket, btn) {
        const b = String(bucket || 'all');
        document.querySelectorAll('#adCustComplaintsFilterBar button').forEach((tb) => {
          tb.classList.toggle('active', tb === btn || tb.getAttribute('data-comp-filter') === b);
        });
        document.querySelectorAll('#adCustComplaintsCards .ad-cust-comp-card').forEach((card) => {
          const cb = card.getAttribute('data-comp-bucket') || 'open';
          card.hidden = (b !== 'all' && cb !== b);
        });
      },
      stepPromoBanner(delta) {
        const slides = [...document.querySelectorAll('#adCustPromoTrack .ad-cust-promo-slide')];
        if (slides.length <= 1) return;
        const curIdx = Math.max(0, slides.findIndex((s) => s.classList.contains('active')));
        const nextIdx = (curIdx + Number(delta || 1) + slides.length) % slides.length;
        this.goPromoBanner(nextIdx);
      },
      goPromoBanner(idx) {
        const slides = [...document.querySelectorAll('#adCustPromoTrack .ad-cust-promo-slide')];
        if (!slides.length) return;
        const i = Math.max(0, Math.min(slides.length - 1, Number(idx) || 0));
        slides.forEach((s, k) => {
          const on = k === i;
          s.hidden = !on;
          s.classList.toggle('active', on);
        });
        document.querySelectorAll('#adCustPromoDots .ad-cust-promo-dot').forEach((d, k) => {
          d.classList.toggle('active', k === i);
        });
      },
      payLatestDueBill() {
        const dues = Array.isArray(window.AD_CUSTOMER_BILLS_DUE) ? window.AD_CUSTOMER_BILLS_DUE : [];
        if (dues.length >= 1) {
          this.openCustomerPaySheet(dues[0].id, dues[0].invoiceNo, dues[0].due);
          return;
        }
        this.openCustPwaTab('bills');
      },
      async openApplianceHistory(appId) {
        this.openCustPwaTab('appliance_history');
        const body = document.getElementById('adCustApplianceHistoryBody');
        if (!body) return;
        body.innerHTML = '<div class="ad-cust-card"><p class="ad-cust-muted">Loading complete appliance service history...</p></div>';
        const res = await this.callNoReload('get_appliance_history', { appliance_id: Number(appId) });
        if (!res || !res.success || !res.appliance) {
          body.innerHTML = '<div class="ad-cust-card"><p class="ad-booking-feedback error" style="display:block;">Could not load appliance history.</p></div>';
          return;
        }
        const esc = (v) => this._esc(v);
        const tr = (v) => esc(this._tr(v));
        const a = res.appliance;
        const amcs = Array.isArray(res.amcs) ? res.amcs : [];
        const hist = Array.isArray(res.history) ? res.history : [];
        const headHtml =
          '<div class="ad-cust-card" style="margin-bottom:12px;">' +
            '<div class="ad-cust-ticket-top">' +
              '<div><h3 style="margin:0;font-size:16px;">' + esc([a.brand, a.model_name].filter(Boolean).join(' ') || 'Appliance') + '</h3>' +
              '<small style="color:var(--ad-muted);">' + tr(a.category || 'RO Purifier') + (a.serial_number ? (' · S/N ' + esc(a.serial_number)) : '') + '</small></div>' +
              '<button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.quickBookForAppliance(' + Number(a.address_id || 0) + ', ' + Number(a.id) + ')">Book Service</button>' +
            '</div>' +
            '<div class="ad-cust-bill-nums" style="margin-top:10px;">' +
              '<div><span>Purchased</span><strong>' + esc(a.purchase_date || '—') + '</strong></div>' +
              '<div><span>Warranty Until</span><strong>' + esc(a.warranty_until || 'Standard') + '</strong></div>' +
              '<div><span>Past Visits</span><strong>' + hist.length + '</strong></div>' +
            '</div>' +
            (amcs.length ? ('<div class="ad-subbox" style="margin-top:8px;font-size:12px;"><strong>AMC:</strong> ' + esc(amcs[0].plan_name || 'Active AMC') + ' · Valid until ' + esc(amcs[0].end_date || '—') + '</div>') : '') +
          '</div>';
        const timelineHtml = hist.length
          ? ('<div class="ad-cust-timeline">' + hist.map((h) => {
              const tShort = String(h.ticket_no || '').replace(/^TKT-20(\d{2})-/, 'TKT-$1-');
              const partsArr = Array.isArray(h.parts_used) ? h.parts_used : [];
              const partsLine = partsArr.length
                ? ('<div class="ad-cust-parts-chips">' + partsArr.map((pt) => '<span class="ad-cust-part-chip">' + esc(pt.part_name) + ' &times; ' + esc(pt.qty) + (Number(pt.unit_price || 0) > 0 ? (' · ₹' + Number(pt.unit_price).toFixed(0)) : '') + '</span>').join('') + '</div>')
                : '<small style="display:block;margin-top:4px;color:var(--ad-muted);">No spare parts replaced.</small>';
              const revBadge = (h.customer_review && h.customer_review.rating)
                ? ('<span class="ad-cust-rate-pill is-done"><i class="fa-solid fa-star" aria-hidden="true"></i> ' + Number(h.customer_review.rating) + '/5</span>')
                : '';
              return '<article class="ad-cust-card ad-cust-timeline-item">' +
                '<div class="ad-cust-ticket-top">' +
                  '<div><strong>' + esc(tShort) + '</strong><small style="display:block;color:var(--ad-muted);">' + esc(h.service_date || '—') + '</small></div>' +
                  '<span class="ad-status-pill">' + tr(h.status || 'Open') + '</span>' +
                '</div>' +
                '<h4 style="margin:8px 0 4px;font-size:14px;">' + tr(h.problem_category || 'Service Visit') + '</h4>' +
                (h.technician_name ? ('<p class="ad-cust-tech-line"><i class="fa-solid fa-user-check" aria-hidden="true"></i> Technician: <strong>' + esc(h.technician_name) + '</strong></p>') : '') +
                (h.work_performed ? ('<p style="margin:6px 0;font-size:12.5px;"><strong>Work Performed:</strong> ' + esc(h.work_performed) + '</p>') : '') +
                partsLine +
                '<div class="ad-cust-ticket-foot" style="margin-top:10px;">' + (revBadge || '<span class="ad-cust-muted" style="font-size:11.5px;">Click details for full breakdown</span>') +
                  '<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openComplaintDetail(' + Number(h.complaint_id) + ')">Details</button></div>' +
              '</article>';
            }).join('') + '</div>')
          : '<div class="ad-cust-card" style="text-align:center;"><p class="ad-cust-muted">No past complaints or service visits recorded for this appliance yet.</p></div>';
        body.innerHTML = headHtml + timelineHtml;
        if (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') {
          window.ADUniverseI18n.applyDom(body);
        }
      },
      switchCustTrackPane(mode, btn) {
        this.openCustPwaTab(mode === 'bills' ? 'bills' : 'complaints', null, btn);
      },
      quickBookForAppliance(addrId, appId) {
        this.openCustPwaTab('book', 'complaint');
        const aSel = document.getElementById('adCustBookAddrSelect');
        if (aSel && Number(addrId) > 0) {
          this._setSelectSafe(aSel, String(addrId));
        }
        this.onCustBookAddressChange(aSel ? aSel.value : addrId);
        const appSel = document.getElementById('adCustBookAppSelect');
        if (appSel && Number(appId) > 0) {
          this._setSelectSafe(appSel, String(appId));
        }
      },
      toggleCustomerNotifSheet() {
        this.openCustPwaTab('notifications');
      },
      async markCustomerNotifsRead() {
        const res = await this.callNoReload('mark_customer_notifications_read', {});
        if (res && res.success) {
          const badge = document.getElementById('adCustNotifCount');
          if (badge) badge.remove();
          document.querySelectorAll('#adCustScreenNotifications .ad-cust-notif-item.is-unread').forEach((n) => n.classList.remove('is-unread'));
        }
      },
      async submitCustomerProfileUpdate(event, form) {
        event.preventDefault();
        const fd = new FormData(form);
        const res = await this.callNoReload('update_customer_profile', {
          full_name: fd.get('full_name') || '',
          email: fd.get('email') || ''
        });
        if (res && res.success) {
          if (window.AD_CUSTOMER_ROW) {
            window.AD_CUSTOMER_ROW.name = res.full_name || window.AD_CUSTOMER_ROW.name;
            if (res.email) window.AD_CUSTOMER_ROW.email = res.email;
          }
        }
        return false;
      },
      openCustomerPaySheet(invId, invNo, dueAmt) {
        const dlg = document.getElementById('adCustPayModal');
        const body = document.getElementById('adCustPayBody');
        if (!dlg || !body) return;
        const comp = window.AD_PORTAL_COMPANY || {};
        const dues = Array.isArray(window.AD_CUSTOMER_BILLS_DUE) ? window.AD_CUSTOMER_BILLS_DUE : [];
        const curInvId = Number(invId || 0);
        const upiUrl = this.buildTechUpiUri(dueAmt, invNo);
        const qrSvg = this.generateUpiQrSvg(upiUrl);
        const esc = (v) => this._esc(v);
        const rzp = comp.razorpayUrl || ('https://rzp.io/i/' + String(invNo || 'pay').toLowerCase().replace(/[^a-z0-9]/g, ''));
        const billTabsHtml = dues.length > 1
          ? ('<div class="ad-cust-pay-bill-tabs" role="tablist" aria-label="Select Due Bill">' +
              '<small style="width:100%;font-weight:700;color:var(--ad-muted);">Switch Bill to Pay:</small>' +
              dues.map((d) => {
                const isAct = Number(d.id) === curInvId;
                return '<button type="button" class="ad-cust-pay-bill-tab' + (isAct ? ' active' : '') + '" data-bill-id="' + Number(d.id) + '" data-bill-no="' + esc(d.invoiceNo || '') + '" data-bill-due="' + Number(d.due || 0) + '" onclick="ADERP.openCustomerPaySheet(this.dataset.billId, this.dataset.billNo, this.dataset.billDue)">' + esc(d.invoiceNo) + ' · ₹' + Number(d.due || 0).toFixed(0) + '</button>';
              }).join('') +
            '</div>')
          : '';
        body.innerHTML =
          billTabsHtml +
          '<div class="ad-subbox" style="text-align:center;margin-bottom:12px;">' +
          '<strong>' + esc(invNo) + '</strong> · <span style="font-size:18px;font-weight:800;color:var(--ad-cust-accent,#b55132);">₹' + Number(dueAmt || 0).toFixed(2) + '</span>' +
          '<div style="margin:12px auto 8px;display:flex;justify-content:center;">' + qrSvg + '</div>' +
          '<div style="font-size:12px;color:var(--ad-muted);margin-bottom:8px;">UPI ID: <strong>' + esc(comp.upiId || 'aduniverse@icici') + '</strong></div>' +
          '<div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">' +
            '<a href="' + esc(upiUrl) + '" class="cat-chip active"><i class="fa-solid fa-qrcode"></i> Open UPI App</a>' +
            '<button type="button" class="cat-chip" onclick="ADUniverseUI.copyText(\'' + esc(comp.upiId || 'aduniverse@icici') + '\')">Copy UPI ID</button>' +
            '<a href="' + esc(rzp) + '" target="_blank" rel="noopener noreferrer" class="cat-chip active">Pay via Razorpay ↗</a>' +
          '</div></div>' +
          '<form class="ad-cust-form-stack" onsubmit="return ADERP.submitCustomerUpiRef(event, this, ' + Number(invId) + ')">' +
          '<label class="universe-form-field"><span>Already Paid via UPI? Submit 12-Digit UTR / Ref # *</span><input type="text" name="utr_ref" class="clean-input" placeholder="e.g. 429108554321" minlength="6" required></label>' +
          '<button type="submit" class="ad-cust-primary-btn">Submit Payment Reference</button></form>';
        if (window.ADUniverseI18n && window.ADUniverseI18n.getLang() !== 'en') {
          window.ADUniverseI18n.applyDom(dlg);
        }
        if (!dlg.open) {
          if (typeof dlg.showModal === 'function') dlg.showModal();
          else dlg.setAttribute('open', 'open');
        }
      },
      async submitCustomerUpiRef(event, form, invId) {
        event.preventDefault();
        const fd = new FormData(form);
        const res = await this.callNoReload('submit_customer_upi_ref', {
          invoice_id: Number(invId),
          utr_ref: fd.get('utr_ref') || ''
        });
        if (res && res.success) {
          const pill = document.querySelector('[data-bill-status-pill="' + Number(invId) + '"]');
          if (pill) pill.textContent = res.payment_status || 'Verification Pending';
          document.getElementById('adCustPayModal')?.close();
        }
        return false;
      },
      async installCustomerPwa() {
        const promptEvt = window._adCustInstallPrompt;
        if (!promptEvt) {
          showToast('Tap your browser Share / Add to Home Screen option to install AD Care.');
          return;
        }
        promptEvt.prompt();
        try { await promptEvt.userChoice; } catch (e) {}
        window._adCustInstallPrompt = null;
        const ib = document.getElementById('adCustPwaInstallBtn');
        if (ib) ib.hidden = true;
      }
    });
  }

  // Customer PWA Hash Route Sync + Quick Service Reminder Autoplay
  document.addEventListener('DOMContentLoaded', () => {
    const trfFrom = document.getElementById('adTransferFromBranch');
    if (trfFrom && window.ADERP && typeof window.ADERP.filterTransferItemsByBranch === 'function') {
      window.ADERP.filterTransferItemsByBranch(trfFrom.value);
    }
    if (document.getElementById('adDispatchMiniGoogleMap') && window.ADERP && typeof window.ADERP.initMiniDispatchMap === 'function') {
      window.ADERP.initMiniDispatchMap();
    }
    if (!document.getElementById('adCustPwaShell')) return;
    const syncCustHash = () => {
      const raw = String(window.location.hash || '').replace(/^#/, '').toLowerCase();
      if (!raw) return;
      const valid = ['home', 'overview', 'complaints', 'tickets', 'jobs', 'bills', 'pay-bills', 'pay', 'invoices', 'billing', 'book', 'notifications', 'appliance-history', 'appliances', 'profile'];
      if (valid.includes(raw) && window.ADERP && typeof window.ADERP.openCustPwaTab === 'function') {
        window.ADERP.openCustPwaTab(raw, null, null, true);
      }
    };
    syncCustHash();
    window.addEventListener('hashchange', syncCustHash);
    const pendingRevId = Number(window.AD_CUST_PENDING_REVIEW_ID || 0);
    if (pendingRevId > 0 && window.ADERP && typeof window.ADERP.openComplaintDetail === 'function') {
      setTimeout(() => {
        if (Number(window.AD_CUST_PENDING_REVIEW_ID || 0) > 0) {
          window.ADERP.openComplaintDetail(pendingRevId);
        }
      }, 320);
    }
    const slides = document.querySelectorAll('#adCustPromoTrack .ad-cust-promo-slide');
    if (slides.length > 1) {
      let promoPaused = false;
      const carousel = document.getElementById('adCustPromoCarousel');
      if (carousel) {
        carousel.addEventListener('mouseenter', () => { promoPaused = true; });
        carousel.addEventListener('mouseleave', () => { promoPaused = false; });
        carousel.addEventListener('touchstart', () => { promoPaused = true; }, { passive: true });
      }
      setInterval(() => {
        if (!promoPaused && window.ADERP && typeof window.ADERP.stepPromoBanner === 'function') {
          const home = document.getElementById('adCustScreenHome');
          if (home && !home.hidden) window.ADERP.stepPromoBanner(1);
        }
      }, 6000);
    }
  });

  window.ADUniverseUI = {
    dismissCustSplash,
    toggleCustSplash,
    dismissTechSplash,
    toggleTechSplash,
    togglePwdVisibility,
    toggleCustomerForgot,
    toggleCustomerOtpLogin,
    toggleTechOtpMode,
    toggleGenericOtpPanel,
    requestPortalOtp,
    submitPortalOtp,
    sendCustomerForgotOtp,
    submitCustomerForgotReset,
    copyText,
    toggleLeftRail,
    filterPublicFeatures,
    searchPublicFeatures,
    submitPublicForm,
    submitWebshopOrder,
    switchStoreView,
    switchStoreViewOrNav,
    filterCategory,
    filterLocalCatalog,
    filterCatalog,
    togglePriceSort,
    openProductDetail,
    changeVariantColor,
    spinDetailProduct,
    adjustDetailQty,
    buyCurrentDetail,
    quickAddToCart,
    changeJsCartQty,
    checkoutViaWhatsApp,
    toggleCartDrawer,
    toggleMobileMenu,
    openSoonModal,
    closeSoonModal,
    openLoginModal,
    closeLoginModal,
    switchLoginRole,
    handleAuthSubmit,
    handleOwnerSetup,
    toggleOwnerForgot,
    toggleOwnerResetMode,
    sendOwnerResetOtp,
    handleOwnerPasswordReset,
    toggleWishlist,
    toggleDetailWishlist,
    submitServiceBooking,
    showToast,
  };
})();
