/* AD Universe office workspace interactions */
(() => {
  'use strict';

  function init() {
    const workspace = document.querySelector('.ad-reference-workspace');
    if (!workspace || !window.ADERP) return;
    const board = document.getElementById('erpTab_dispatch');
    const search = document.getElementById('adTopGlobalSearchInput');
    const searchDrop = document.getElementById('adTopSearchDrop');
    function getTickets() {
      return board ? [...board.querySelectorAll('[data-job]')] : [];
    }

    function goTo(tabId, destination) {
      const nav = workspace.querySelector('.ad-portal-rail [data-erp-tab="' + tabId + '"]');
      window.ADERP.switchTab(tabId, nav);
      const parent = nav?.closest('details');
      if (parent) parent.open = true;
      destination?.focus({ preventScroll: true });
      destination?.scrollIntoView({ block: 'start' });
    }

    function hideSearch() {
      searchDrop.classList.remove('open');
      searchDrop.replaceChildren();
    }

    if (search && searchDrop) {
      let searchSeq = 0;
      let searchTimer = null;
      const renderSearchResults = (results) => {
        searchDrop.replaceChildren();
        if (!results.length) {
          searchDrop.classList.remove('open');
          return;
        }
        results.slice(0, 10).forEach((result) => {
          const item = document.createElement('button');
          item.type = 'button';
          item.className = 'ad-topsearch-item';
          const title = document.createElement('strong');
          title.textContent = result.title;
          item.append(title);
          if (result.subtitle) {
            const detail = document.createElement('small');
            detail.textContent = result.subtitle;
            item.append(detail);
          }
          item.addEventListener('click', () => {
            hideSearch();
            result.open();
          });
          searchDrop.append(item);
        });
        searchDrop.classList.add('open');
      };

      window.adGlobalTopSearch = (value) => {
        if (searchTimer) {
          clearTimeout(searchTimer);
          searchTimer = null;
        }
        hideSearch();
        const termRaw = String(value || '').trim();
        const term = termRaw.toLowerCase();
        if (!term) return;

        const shell = document.querySelector('.ad-portal-shell');
        const portalRole = shell ? (shell.getAttribute('data-portal-role') || '') : '';
        const isOwnerPortal = portalRole === 'platform';
        const includes = (...fields) => fields.join(' ').toLowerCase().includes(term);

        if (isOwnerPortal) {
          // Owner Portal (?ad_portal=owner): search strictly company/tenant entities ONLY.
          const localCompanies = (window.AD_OWNER_COMPANIES || [])
            .filter((co) => includes(co.name, co.company_code, co.owner_email, co.company_slug))
            .map((co) => ({
              key: 'co:' + String(co.id),
              title: co.name || co.company_code || ('Company #' + co.id),
              subtitle: [co.company_code, co.owner_email, co.package_tier].filter(Boolean).join(' · '),
              open: () => {
                if (window.ADERP && typeof window.ADERP.loadCompanyToEdit === 'function') {
                  window.ADERP.loadCompanyToEdit(Number(co.id));
                }
              }
            }));
          renderSearchResults(localCompanies);
          const mySeq = ++searchSeq;
          searchTimer = setTimeout(async () => {
            if (!window.ADERP || typeof window.ADERP.callNoReload !== 'function') return;
            const res = await window.ADERP.callNoReload('global_search', { query: termRaw, portal_context: 'owner' }, { silent: true });
            if (mySeq !== searchSeq || !res || !res.success || !Array.isArray(res.companies)) return;
            const merged = res.companies.map((co) => ({
              key: 'co:' + String(co.id),
              title: co.name || co.company_code || ('Company #' + co.id),
              subtitle: [co.company_code, co.owner_email, co.package_tier].filter(Boolean).join(' · '),
              open: () => {
                if (window.ADERP && typeof window.ADERP.loadCompanyToEdit === 'function') {
                  window.ADERP.loadCompanyToEdit(Number(co.id));
                }
              }
            }));
            renderSearchResults(merged);
          }, 220);
          return;
        }

        // Tenant Portals: immediate local scoped index matches + strict server-side company_id filtered search.
        const customerHits = (window.AD_CUSTOMER_INDEX || [])
          .filter((record) => includes(record.name, record.mobile, record.code, record.area))
          .map((record) => ({
            key: 'cust:' + String(record.id),
            title: record.name,
            subtitle: ['Customer', record.code, record.mobile].filter(Boolean).join(' · '),
            open: () => window.ADERP && window.ADERP.openCustomer360 && window.ADERP.openCustomer360(record.id)
          }));
        const applianceHits = (window.AD_APPLIANCE_INDEX || [])
          .filter((record) => includes(record.label, record.serial, record.brand, record.modelName))
          .map((record) => ({
            key: 'app:' + String(record.id),
            title: record.label || [record.brand, record.modelName].filter(Boolean).join(' '),
            subtitle: ['Appliance', record.serial].filter(Boolean).join(' · '),
            open: () => window.ADERP && window.ADERP.openCustomer360 && window.ADERP.openCustomer360(record.customerId)
          }));
        const ticketHits = getTickets()
          .filter((ticket) => includes(ticket.querySelector('strong')?.textContent || '', ticket.textContent || ''))
          .map((ticket) => {
            const ticketLabel = ticket.querySelector('strong')?.textContent || '';
            const tidAttr = Number(ticket.getAttribute('data-job') || ticket.getAttribute('data-id') || 0);
            return {
              key: tidAttr > 0 ? ('tkt:' + String(tidAttr)) : ('tktlbl:' + ticketLabel),
              title: ticketLabel,
              subtitle: ['Ticket', ticket.querySelector('.ad-dispatch-customer')?.textContent.trim()].filter(Boolean).join(' · '),
              open: () => {
                if (tidAttr > 0 && window.ADERP && typeof window.ADERP.openComplaintDetail === 'function') {
                  window.ADERP.openComplaintDetail(tidAttr);
                  return;
                }
                const f = document.getElementById('adDispatchFilters');
                if (f) f.reset();
                ticket.setAttribute('tabindex', '-1');
                goTo('dispatch', ticket);
              }
            };
          });
        const initialResults = [...customerHits, ...ticketHits, ...applianceHits];
        renderSearchResults(initialResults);

        const mySeq = ++searchSeq;
        searchTimer = setTimeout(async () => {
          if (!window.ADERP || typeof window.ADERP.callNoReload !== 'function') return;
          const res = await window.ADERP.callNoReload('global_search', { query: termRaw, portal_context: portalRole || 'tenant' }, { silent: true });
          if (mySeq !== searchSeq || !res || !res.success || res.scope !== 'tenant') return;
          const seen = new Set();
          const combined = [];
          const pushUnique = (entry) => {
            if (!entry || seen.has(entry.key)) return;
            seen.add(entry.key);
            combined.push(entry);
          };
          (res.customers || []).forEach((c) => pushUnique({
            key: 'cust:' + String(c.id),
            title: c.full_name || c.customer_code,
            subtitle: ['Customer', c.customer_code, c.mobile].filter(Boolean).join(' · '),
            open: () => window.ADERP && window.ADERP.openCustomer360 && window.ADERP.openCustomer360(Number(c.id))
          }));
          (res.tickets || []).forEach((t) => pushUnique({
            key: 'tkt:' + String(t.id),
            title: t.ticket_no || ('#' + t.id),
            subtitle: ['Ticket', t.problem_category, t.customer_name].filter(Boolean).join(' · '),
            open: () => window.ADERP && window.ADERP.openComplaintDetail && window.ADERP.openComplaintDetail(Number(t.id))
          }));
          (res.appliances || []).forEach((a) => pushUnique({
            key: 'app:' + String(a.id),
            title: [a.brand, a.model_name].filter(Boolean).join(' ') || a.category || ('Appliance #' + a.id),
            subtitle: ['Appliance', a.serial_number, a.customer_name].filter(Boolean).join(' · '),
            open: () => {
              if (Number(a.customer_id) > 0 && window.ADERP && window.ADERP.openCustomer360) {
                window.ADERP.openCustomer360(Number(a.customer_id));
              }
            }
          }));
          initialResults.forEach(pushUnique);
          renderSearchResults(combined);
        }, 220);
      };
      document.addEventListener('click', (event) => {
        if (!search.closest('.ad-crm-topsearch').contains(event.target)) hideSearch();
      });
      document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
          event.preventDefault();
          search.focus();
          search.select();
        }
        if (event.key === 'Escape' && searchDrop.classList.contains('open')) {
          hideSearch();
          search.focus();
          hideSearch();
        }
        if (event.key === 'ArrowDown' && document.activeElement === search && searchDrop.firstElementChild) {
          event.preventDefault();
          searchDrop.firstElementChild.focus();
        }
      });
    }

    if (!board) return;
    const filters = document.getElementById('adDispatchFilters');
    const range = document.getElementById('adDispatchRange');
    const lanes = [...board.querySelectorAll('.ad-dispatch-lane')];
    const datePicker = document.getElementById('adDispatchScheduleDate');
    const scheduleRows = [...board.querySelectorAll('[data-visit-date]')];

    function filterTickets() {
      const form = new FormData(filters);
      const query = String(form.get('query') || '').trim().toLowerCase();
      const stages = form.getAll('status');
      const period = form.get('period');
      const area = form.get('area');
      const today = board.dataset.today;
      const lastWeek = new Date(today + 'T00:00:00Z');
      lastWeek.setUTCDate(lastWeek.getUTCDate() - 6);
      const from = period === 'custom' ? form.get('from') : period === 'today' ? today : period === 'week' ? lastWeek.toISOString().slice(0, 10) : '';
      const to = period === 'custom' ? form.get('to') : period === 'all' ? '' : today;

      getTickets().forEach((ticket) => {
        const { stage, date, area: ticketArea } = ticket.dataset;
        ticket.hidden = Boolean(
          (query && !ticket.textContent.toLowerCase().includes(query)) ||
          (stages.length && !stages.includes(stage)) ||
          (area && area !== ticketArea) || (from && date < from) || (to && date > to)
        );
      });
      lanes.forEach((lane) => {
        const count = lane.querySelectorAll('[data-job]:not([hidden])').length;
        lane.querySelector('.ad-dispatch-count').textContent = count;
        lane.querySelector('.ad-dispatch-empty').hidden = count > 0;
      });
    }

    filters.addEventListener('submit', (event) => {
      event.preventDefault();
      filterTickets();
    });
    filters.addEventListener('change', (event) => {
      if (event.target.name === 'period') range.hidden = event.target.value !== 'custom';
    });
    filters.addEventListener('reset', () => {
      // The browser applies form defaults after dispatching the reset event.
      window.requestAnimationFrame(() => {
        range.hidden = true;
        filters.querySelectorAll('select').forEach((select) => select.dispatchEvent(new Event('change', { bubbles: true })));
        filterTickets();
      });
    });
    datePicker.addEventListener('change', () => {
      scheduleRows.forEach((row) => { row.hidden = row.dataset.visitDate !== datePicker.value; });
      document.getElementById('adDispatchNoSchedule').hidden = scheduleRows.some((row) => !row.hidden);
    });

    board.querySelectorAll('[data-dispatch-jump]').forEach((button) => {
      button.addEventListener('click', () => {
        const destId = button.dataset.dispatchJump || '';
        if (destId === 'adNewServiceTicket' && window.ADERP && window.ADERP.openJobsMode) {
          window.ADERP.openJobsMode('create');
          return;
        }
        if (destId === 'adJobQueueHeading' && window.ADERP && window.ADERP.openJobsMode) {
          window.ADERP.openJobsMode('list');
          return;
        }
        const dest = document.getElementById(destId);
        const ownerPanel = dest?.closest('.ad-erp-panel');
        const targetTab = ownerPanel ? ownerPanel.id.replace(/^erpTab_/, '') : (document.getElementById('erpTab_jobs') ? 'jobs' : 'crm');
        goTo(targetTab, dest);
      });
    });

    const cmpSearch = document.getElementById('adDispatchComplaintSearch');
    const cmpTable = document.getElementById('adDispatchComplaintsTable');
    const cmpChips = [...board.querySelectorAll('[data-dispatch-cmp-status]')].filter((el) => el.tagName === 'BUTTON');
    let activeCmpStatus = 'all';

    function filterBottomComplaints() {
      if (window.ADERP && typeof window.ADERP.applyDispatchBottomMultiFilter === 'function') {
        window.ADERP.applyDispatchBottomMultiFilter();
        return;
      }
      if (!cmpTable) return;
      const q = String(cmpSearch?.value || '').trim().toLowerCase();
      cmpTable.querySelectorAll('tbody tr[data-dispatch-cmp-status]').forEach((row) => {
        const st = row.getAttribute('data-dispatch-cmp-status') || '';
        const txt = (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
        const statusOk = activeCmpStatus === 'all' || st === activeCmpStatus;
        const queryOk = !q || txt.includes(q);
        row.hidden = !(statusOk && queryOk);
      });
    }
    if (cmpSearch) cmpSearch.addEventListener('input', filterBottomComplaints);
    cmpChips.forEach((chip) => {
      chip.addEventListener('click', () => {
        activeCmpStatus = chip.dataset.dispatchCmpStatus || 'all';
        cmpChips.forEach((b) => b.classList.toggle('active', b === chip));
        filterBottomComplaints();
      });
    });

    const dialog = document.getElementById('adDispatchAssign');
    const jobSelect = dialog ? dialog.querySelector('[name="complaint_id"]') : null;
    if (dialog) {
    const techSelect = dialog.querySelector('[name="technician_id"]');
    const help = document.getElementById('adDispatchAutoHelp');
    const techOptions = [...techSelect.options].filter((option) => option.value);
    let auto = false;

    function suggest() {
      const area = (jobSelect.selectedOptions[0]?.dataset.area || '').toLowerCase();
      const cat = (jobSelect.selectedOptions[0]?.dataset.category || '').trim();
      const eligible = techOptions.filter((option) => !option.disabled);
      const catMatch = (option) => Number(window.ADERP && window.ADERP._matchTechCategory ? window.ADERP._matchTechCategory(cat, option.dataset.categories || '') : true);
      const areaMatch = (option) => Number(Boolean(area && (option.dataset.areas || '').toLowerCase().includes(area)));
      const sorted = [...eligible].sort((a, b) => (
        (catMatch(b) - catMatch(a)) ||
        (areaMatch(b) - areaMatch(a)) ||
        (Number(b.dataset.online) - Number(a.dataset.online)) ||
        (Number(a.dataset.workload) - Number(b.dataset.workload))
      ));
      techSelect.value = sorted[0]?.value || '';
      techSelect.dispatchEvent(new Event('change', { bubbles: true }));
    }

    board.querySelectorAll('[data-dispatch-assign]').forEach((button) => {
      button.addEventListener('click', () => {
        const mode = button.dataset.dispatchAssign;
        auto = mode === 'auto';
        help.hidden = !auto;
        jobSelect.value = /^\d+$/.test(mode) ? mode : jobSelect.options[0].value;
        techSelect.value = '';
        if (window.ADERP && typeof window.ADERP.filterAssignTechOptions === 'function') {
          window.ADERP.filterAssignTechOptions(jobSelect);
        }
        jobSelect.dispatchEvent(new Event('change', { bubbles: true }));
        if (!auto) techSelect.dispatchEvent(new Event('change', { bubbles: true }));
        dialog.showModal();
      });
    });
    jobSelect.addEventListener('change', () => { if (auto) suggest(); });
    dialog.querySelector('[data-dispatch-close]').addEventListener('click', () => dialog.close());
    dialog.querySelector('form').addEventListener('submit', () => {
      // Render API feedback inside the top layer when assignment fails.
      const feedback = document.getElementById('adErpToast');
      if (feedback) dialog.querySelector('form').append(feedback);
    });
    dialog.addEventListener('close', () => {
      const feedback = dialog.querySelector('#adErpToast');
      if (feedback) {
        feedback.style.display = 'none';
        workspace.querySelector('.ad-suite-content').prepend(feedback);
      }
    });
    }

    function recountDispatchLanes() {
      lanes.forEach((lane) => {
        const count = lane.querySelectorAll('[data-job]:not([hidden])').length;
        const cntEl = lane.querySelector('.ad-dispatch-count');
        const emptyEl = lane.querySelector('.ad-dispatch-empty');
        if (cntEl) cntEl.textContent = String(count);
        if (emptyEl) emptyEl.hidden = count > 0;
        const laneClass = Array.from(lane.classList).find((c) => c.startsWith('is-'));
        if (laneClass) {
          const stKey = laneClass.replace(/^is-/, '');
          const totalInLane = lane.querySelectorAll('[data-job]').length;
          const kpiEl = board.querySelector('.ad-dispatch-kpi.is-' + stKey + ' strong');
          if (kpiEl) kpiEl.textContent = String(totalInLane);
          const chkSpan = filters ? filters.querySelector('input[name="status"][value="' + stKey + '"]')?.closest('label')?.querySelector('span[data-ad-i18n], span') : null;
          if (chkSpan && chkSpan.parentElement) {
            const labelSpan = chkSpan.querySelector('span[data-ad-i18n]') || chkSpan;
            const labelTxt = labelSpan.textContent.trim();
            if (chkSpan !== labelSpan) {
              chkSpan.innerHTML = '<span data-ad-i18n>' + labelTxt + '</span> (' + totalInLane + ')';
            }
          }
        }
      });
    }

    const isStrictAdmin = board.getAttribute('data-is-strict-admin') === '1';
    const stageMap = {
      New: 'new', Open: 'new', Pending: 'new',
      Assigned: 'assigned', Accepted: 'assigned',
      'On the Way': 'working', 'En Route': 'working', Arrived: 'working', 'In Repair': 'working', 'In Progress': 'working', 'On Hold': 'working',
      'Work Completed': 'otp', 'OTP Pending': 'otp',
      'OTP Verified': 'done', Completed: 'done', Closed: 'done'
    };

    function escHtml(v) {
      return String(v == null ? '' : v).replace(/[<>&"]/g, (ch) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[ch]));
    }

    function trText(txt) {
      if (window.ADUniverseI18n && window.ADUniverseI18n.getLang && window.ADUniverseI18n.getLang() !== 'en') {
        return window.ADUniverseI18n.t(txt);
      }
      return txt;
    }

    function applyRowLockAndStatus(rowOrForm, complaint) {
      if (!rowOrForm || !complaint) return;
      const form = rowOrForm.tagName === 'FORM' ? rowOrForm : rowOrForm.querySelector('form.ad-inline-form');
      const row = rowOrForm.tagName === 'TR' ? rowOrForm : rowOrForm.closest('tr');
      const nextSt = String(complaint.status || '');
      const isLocked = Boolean(complaint.is_locked) || (nextSt === 'Closed' && Boolean(complaint.otp_verified));
      const canReopen = typeof complaint.can_reopen === 'boolean' ? complaint.can_reopen : isStrictAdmin;

      if (row) {
        row.setAttribute('data-dispatch-cmp-status', nextSt);
        row.setAttribute('data-job-status', nextSt);
        row.setAttribute('data-locked', isLocked ? '1' : '0');
        const techCell = row.querySelector('.ad-dispatch-cmp-tech');
        if (techCell && typeof complaint.technician_name === 'string') {
          techCell.innerHTML = complaint.technician_name
            ? ('<span>' + escHtml(complaint.technician_name) + '</span>')
            : '<span class="ad-dispatch-pill warn" data-i18n-orig="Unassigned">Unassigned</span>';
        }
        const stCell = row.querySelector('.ad-dispatch-cmp-status');
        if (stCell) {
          const otpHtml = complaint.completion_otp ? '<small class="ad-compact-otp">OTP: <strong>' + escHtml(complaint.completion_otp) + '</strong></small>' : '';
          const lockHtml = isLocked ? '<small class="ad-lock-pill"><i class="fa-solid fa-lock" aria-hidden="true"></i> <span data-i18n-orig="Verified & Locked">Verified &amp; Locked</span></small>' : '';
          stCell.innerHTML = '<span class="ad-status-pill" data-i18n-orig="' + escHtml(nextSt) + '">' + escHtml(nextSt) + '</span>' + otpHtml + lockHtml;
        } else {
          const jobPill = row.querySelector('td:nth-child(6) .ad-status-pill');
          if (jobPill) {
            jobPill.setAttribute('data-i18n-orig', nextSt);
            jobPill.textContent = nextSt;
            const cell = jobPill.parentElement;
            const existingLock = cell ? cell.querySelector('.ad-lock-pill') : null;
            if (isLocked && cell && !existingLock) {
              const lockEl = document.createElement('small');
              lockEl.className = 'ad-lock-pill';
              lockEl.innerHTML = '<i class="fa-solid fa-lock" aria-hidden="true"></i> <span data-i18n-orig="Verified & Locked">Verified &amp; Locked</span>';
              cell.appendChild(document.createElement('br'));
              cell.appendChild(lockEl);
            } else if (!isLocked && existingLock) {
              if (existingLock.previousSibling && existingLock.previousSibling.tagName === 'BR') existingLock.previousSibling.remove();
              existingLock.remove();
            }
          }
        }
        if (window.ADUniverseI18n && window.ADUniverseI18n.getLang && window.ADUniverseI18n.getLang() !== 'en') {
          window.ADUniverseI18n.applyDom(row);
        }
      }

      if (form) {
        form.setAttribute('data-locked', isLocked ? '1' : '0');
        form.classList.toggle('is-otp-locked', isLocked);
        const selSt = form.querySelector('select[name="status"]');
        if (selSt) {
          const isEditingThis = document.activeElement === selSt || (selSt._adCombo && document.activeElement === selSt._adCombo.trigger);
          if ((!isEditingThis || isLocked) && nextSt) {
            selSt.value = nextSt;
          }
          selSt.disabled = isLocked;
          if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(selSt);
        }
        const otpInput = form.querySelector('input[name="otp"]');
        if (otpInput) {
          if (nextSt === 'Completed' || nextSt === 'OTP Verified' || nextSt === 'Closed') otpInput.value = '';
          otpInput.disabled = isLocked;
        }
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = isLocked;
        const reopenBtn = form.querySelector('.ad-reopen-btn');
        if (reopenBtn) {
          reopenBtn.hidden = !(isLocked && canReopen);
        }
      }
    }

    function removeFromUnassignedQueue(jobId) {
      const qRow = board.querySelector('tr[data-queue-job-id="' + jobId + '"]');
      if (qRow) qRow.remove();
      const remainingQueue = board.querySelectorAll('.ad-dispatch-queue tbody tr[data-queue-job-id]').length;
      const qCountEl = document.getElementById('adDispatchQueueCount');
      if (qCountEl) qCountEl.textContent = '(' + remainingQueue + ')';
      board.querySelectorAll('.ad-dispatch-actions [data-dispatch-assign]').forEach((b) => {
        b.disabled = remainingQueue === 0 || !(window.AD_DISPATCH_MAP_DATA && (window.AD_DISPATCH_MAP_DATA.technicians || []).length);
      });
      if (jobSelect) {
        const opt = Array.from(jobSelect.options).find((o) => o.value === jobId);
        if (opt) {
          opt.remove();
          if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(jobSelect);
        }
      }
    }

    function ensureKanbanCard(c) {
      const jobId = String(c.id || '');
      if (!jobId) return null;
      let card = board.querySelector('[data-job="' + jobId + '"]');
      const nextStage = c.stage || stageMap[c.status] || 'working';
      const targetBody = board.querySelector('.ad-dispatch-lane.is-' + nextStage + ' .ad-dispatch-lane-body');
      if (!card && targetBody) {
        card = document.createElement('article');
        card.className = 'ad-dispatch-ticket';
        card.setAttribute('data-job', jobId);
        card.setAttribute('data-stage', nextStage);
        card.setAttribute('data-date', String(c.created_date || ''));
        card.setAttribute('data-area', String(c.area || ''));
        card.setAttribute('data-category', String(c.problem_category || ''));
        card.innerHTML =
          '<div class="ad-dispatch-ticket-top"><button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(' + Number(c.id) + ')"><strong>' + escHtml(c.short_ticket || c.ticket_no || ('#' + jobId)) + '</strong></button></div>' +
          (c.customer_name && c.customer_id ? ('<button type="button" class="ad-dispatch-customer" onclick="ADERP.openCustomer360(' + Number(c.customer_id) + ')"><i class="fa-regular fa-user" aria-hidden="true"></i><span>' + escHtml(c.customer_name) + '</span></button>') : '') +
          (c.area ? ('<div class="ad-dispatch-ticket-line"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>' + escHtml(c.area) + '</span></div>') : '') +
          '<p>' + escHtml(c.problem_category || 'Service') + '</p>' +
          '<div class="ad-dispatch-ticket-meta"></div>';
        targetBody.prepend(card);
      } else if (card && targetBody && card.dataset.stage !== nextStage) {
        card.dataset.stage = nextStage;
        targetBody.prepend(card);
      }
      if (card) {
        const metaEl = card.querySelector('.ad-dispatch-ticket-meta');
        if (metaEl) {
          const verifiedEl = metaEl.querySelector('.ad-dispatch-pill.good');
          if (c.otp_verified && !verifiedEl) {
            metaEl.insertAdjacentHTML('beforeend', '<span class="ad-dispatch-pill good" data-i18n-orig="OTP: Verified">OTP: Verified</span>');
          } else if (!c.otp_verified && verifiedEl) {
            verifiedEl.remove();
          }
        }
      }
      return card;
    }

    function ensureComplaintTableRow(c) {
      if (!cmpTable || !c || !c.id) return null;
      const tbody = cmpTable.querySelector('tbody');
      if (!tbody) return null;
      const jobId = String(c.id);
      let row = tbody.querySelector('tr[data-dispatch-job-id="' + jobId + '"]');
      if (row) return row;

      const emptyCell = tbody.querySelector('td[colspan]');
      if (emptyCell && emptyCell.closest('tr')) emptyCell.closest('tr').remove();

      const canEdit = Boolean(board.querySelector('.ad-dispatch-actions [data-dispatch-assign]') || tbody.querySelector('form.ad-inline-form'));
      const statuses = ['New', 'Assigned', 'Accepted', 'On the Way', 'En Route', 'Arrived', 'In Repair', 'Work Completed', 'OTP Verified', 'Completed', 'Closed'];
      const st = String(c.status || 'New');
      const isLocked = Boolean(c.is_locked) || (st === 'Closed' && Boolean(c.otp_verified));
      const canReopen = typeof c.can_reopen === 'boolean' ? c.can_reopen : isStrictAdmin;
      const areaVal = String(c.area || '');
      const catVal = String(c.problem_category || 'Service');
      const issueTxt = String(c.problem_description || '');
      const shortTkt = String(c.short_ticket || c.ticket_no || ('#' + jobId));
      const prio = String(c.priority || 'Medium');
      const searchStr = [shortTkt, c.customer_name, c.customer_code, c.customer_mobile || c.mobile, areaVal, catVal, issueTxt, c.technician_name, st].filter(Boolean).join(' ').toLowerCase();

      row = document.createElement('tr');
      row.setAttribute('data-dispatch-job-id', jobId);
      row.setAttribute('data-dispatch-cmp-status', st);
      row.setAttribute('data-area', areaVal.toLowerCase());
      row.setAttribute('data-category', catVal.toLowerCase());
      row.setAttribute('data-date', String(c.created_date || ''));
      row.setAttribute('data-search', searchStr);
      row.setAttribute('data-locked', isLocked ? '1' : '0');

      const custHtml = c.customer_name && c.customer_id
        ? ('<button type="button" class="ad-dispatch-customer" onclick="ADERP.openCustomer360(' + Number(c.customer_id) + ')"><i class="fa-regular fa-user" aria-hidden="true"></i><span>' + escHtml(c.customer_name) + '</span></button>' + ((c.customer_mobile || c.mobile) ? ('<small class="ad-compact-sub">' + escHtml(c.customer_mobile || c.mobile) + '</small>') : ''))
        : '—';
      const techHtml = c.technician_name
        ? ('<span>' + escHtml(c.technician_name) + '</span>')
        : '<span class="ad-dispatch-pill warn" data-i18n-orig="Unassigned">Unassigned</span>';
      const prioCls = (prio === 'Urgent' || prio === 'High') ? 'danger' : 'warn';
      const otpHtml = c.completion_otp ? ('<small class="ad-compact-otp">OTP: <strong>' + escHtml(c.completion_otp) + '</strong></small>') : '';
      const lockHtml = isLocked ? '<small class="ad-lock-pill"><i class="fa-solid fa-lock" aria-hidden="true"></i> <span data-i18n-orig="Verified & Locked">Verified &amp; Locked</span></small>' : '';
      const formHtml = canEdit
        ? ('<form class="ad-inline-form ' + (isLocked ? 'is-otp-locked' : '') + '" data-locked="' + (isLocked ? '1' : '0') + '" onsubmit="return ADERP.submitComplaintStatus(event, this)">' +
            '<input type="hidden" name="complaint_id" value="' + escHtml(jobId) + '">' +
            '<select name="status" class="clean-input compact-sel"' + (isLocked ? ' disabled' : '') + '>' +
              statuses.map((s) => '<option value="' + escHtml(s) + '"' + (s === st ? ' selected' : '') + '>' + escHtml(s) + '</option>').join('') +
            '</select>' +
            '<input type="text" name="otp" class="clean-input ad-otp-wide-input" placeholder="6-Digit OTP" maxlength="6"' + (isLocked ? ' disabled' : '') + '>' +
            '<button type="submit" class="cat-chip active"' + (isLocked ? ' disabled' : '') + '>Update</button>' +
            (isStrictAdmin ? ('<button type="button" class="cat-chip ad-reopen-btn"' + ((isLocked && canReopen) ? '' : ' hidden') + ' onclick="ADERP.reopenComplaint(' + Number(c.id) + ', this)"><i class="fa-solid fa-unlock" aria-hidden="true"></i> <span>Reopen Ticket</span></button>') : '') +
          '</form>')
        : '<small>—</small>';

      row.innerHTML =
        '<td><div class="ad-ticket-inline"><button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(' + Number(c.id) + ')"><strong>' + escHtml(shortTkt) + '</strong></button><span class="ad-dispatch-pill">' + escHtml(c.source || 'CRM') + '</span></div></td>' +
        '<td>' + custHtml + '</td>' +
        '<td><span class="ad-dispatch-pill">' + escHtml(areaVal || '—') + '</span></td>' +
        '<td><div class="ad-issue-cell"><strong>' + escHtml(catVal) + '</strong>' + (issueTxt && issueTxt.toLowerCase() !== catVal.toLowerCase() ? (' · <span>' + escHtml(issueTxt.slice(0, 48)) + '</span>') : '') + '</div></td>' +
        '<td class="ad-dispatch-cmp-tech">' + techHtml + '</td>' +
        '<td><span class="ad-dispatch-pill ' + prioCls + '">' + escHtml(prio) + '</span></td>' +
        '<td class="ad-dispatch-cmp-status"><span class="ad-status-pill" data-i18n-orig="' + escHtml(st) + '">' + escHtml(st) + '</span>' + otpHtml + lockHtml + '</td>' +
        '<td>' + formHtml + '</td>';

      tbody.prepend(row);
      if (window.ADSearchSelect) window.ADSearchSelect.enhanceAll(row);
      if (window.ADUniverseI18n && window.ADUniverseI18n.getLang && window.ADUniverseI18n.getLang() !== 'en') {
        window.ADUniverseI18n.applyDom(row);
      }
      return row;
    }

    function reconcileSnapshot(payload) {
      if (!payload || !payload.success) return;
      const list = Array.isArray(payload.complaints) ? payload.complaints : [];
      const techs = Array.isArray(payload.technicians) ? payload.technicians : [];

      if (typeof payload.today_total === 'number') {
        const todayKpi = board.querySelector('.ad-dispatch-kpi[data-kpi-target="today"] strong');
        if (todayKpi) todayKpi.textContent = String(payload.today_total);
      }

      list.forEach((c) => {
        ensureKanbanCard(c);
        const jobId = String(c.id || '');
        const cmpRow = ensureComplaintTableRow(c);
        if (cmpRow) applyRowLockAndStatus(cmpRow, c);
        document.querySelectorAll('#adJobsQueueTable form[data-dispatch-job-id="' + jobId + '"]').forEach((jf) => {
          applyRowLockAndStatus(jf.closest('tr') || jf, c);
        });
      });

      recountDispatchLanes();

      if (Array.isArray(payload.queue)) {
        const queueCard = board.querySelector('.ad-dispatch-queue');
        const qCountEl = document.getElementById('adDispatchQueueCount');
        if (qCountEl) qCountEl.textContent = '(' + payload.queue.length + ')';
        if (queueCard) {
          let qTbody = queueCard.querySelector('tbody');
          const emptyQEl = queueCard.querySelector('.ad-dispatch-empty');
          if (!qTbody && payload.queue.length > 0) {
            const canAssignHdr = isStrictAdmin || board.querySelectorAll('.ad-dispatch-actions [data-dispatch-assign]').length > 0;
            const tblWrap = document.createElement('div');
            tblWrap.className = 'ad-dispatch-queue-table';
            tblWrap.innerHTML = '<table><thead><tr><th scope="col">' + escHtml(trText('Ticket No.')) + '</th><th scope="col">' + escHtml(trText('Customer')) + '</th><th scope="col">' + escHtml(trText('Area')) + '</th><th scope="col">' + escHtml(trText('Priority')) + '</th>' + (canAssignHdr ? ('<th scope="col">' + escHtml(trText('Action')) + '</th>') : '') + '</tr></thead><tbody></tbody></table>';
            queueCard.appendChild(tblWrap);
            qTbody = tblWrap.querySelector('tbody');
          }
          if (emptyQEl) emptyQEl.hidden = payload.queue.length > 0;
          if (qTbody) {
            const canAssignBtns = board.querySelectorAll('.ad-dispatch-actions [data-dispatch-assign]');
            const existingQIds = new Set(Array.from(qTbody.querySelectorAll('tr[data-queue-job-id]')).map((r) => r.getAttribute('data-queue-job-id')));
            const liveQIds = new Set(payload.queue.map((q) => String(q.id)));
            existingQIds.forEach((qid) => {
              if (!liveQIds.has(qid)) {
                const r = qTbody.querySelector('tr[data-queue-job-id="' + qid + '"]');
                if (r) r.remove();
              }
            });
            payload.queue.forEach((q) => {
              const qid = String(q.id);
              if (!qTbody.querySelector('tr[data-queue-job-id="' + qid + '"]')) {
                const tr = document.createElement('tr');
                tr.setAttribute('data-queue-job-id', qid);
                const hasActCol = qTbody.closest('table').querySelectorAll('thead th').length > 4;
                const actCell = hasActCol
                  ? ('<td><button type="button" class="ad-erp-action" data-dispatch-assign="' + Number(q.id) + '"><span>' + escHtml(trText('Assign')) + '</span></button></td>')
                  : '';
                tr.innerHTML =
                  '<td><strong>' + escHtml(q.short_ticket || q.ticket_no) + '</strong></td>' +
                  '<td>' + escHtml(q.customer_name || '—') + '</td>' +
                  '<td>' + escHtml(q.area || '—') + '</td>' +
                  '<td><span class="ad-dispatch-pill">' + escHtml(trText(q.priority || 'Medium')) + '</span></td>' +
                  actCell;
                const dynBtn = tr.querySelector('[data-dispatch-assign]');
                if (dynBtn && dialog && jobSelect) {
                  dynBtn.addEventListener('click', () => {
                    const dlgHelp = document.getElementById('adDispatchAutoHelp');
                    const dlgTech = dialog.querySelector('[name="technician_id"]');
                    if (dlgHelp) dlgHelp.hidden = true;
                    jobSelect.value = String(q.id);
                    if (dlgTech) dlgTech.value = '';
                    if (window.ADERP && typeof window.ADERP.filterAssignTechOptions === 'function') window.ADERP.filterAssignTechOptions(jobSelect);
                    jobSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    if (dlgTech) dlgTech.dispatchEvent(new Event('change', { bubbles: true }));
                    dialog.showModal();
                  });
                }
                qTbody.appendChild(tr);
              }
            });
            canAssignBtns.forEach((b) => { b.disabled = payload.queue.length === 0 || techs.length === 0; });
          }
        }
        if (jobSelect) {
          const curVal = jobSelect.value;
          jobSelect.innerHTML = '';
          payload.queue.forEach((q) => {
            const o = document.createElement('option');
            o.value = String(q.id);
            o.dataset.area = String(q.area || '');
            o.dataset.category = String(q.problem_category || '');
            o.textContent = (q.short_ticket || q.ticket_no) + ' — ' + (q.customer_name || 'Customer') + (q.area ? (' (' + q.area + ')') : '');
            jobSelect.appendChild(o);
          });
          if (curVal && Array.from(jobSelect.options).some((o) => o.value === curVal)) jobSelect.value = curVal;
          if (window.ADSearchSelect) window.ADSearchSelect.syncSelect(jobSelect);
        }
      }

      if (techs.length) {
        const onlineCnt = techs.filter((t) => Boolean(t.isOnline)).length;
        const onlineHdr = board.querySelector('.ad-dispatch-team-online');
        if (onlineHdr) onlineHdr.textContent = trText(onlineCnt + ' online / ' + techs.length + ' total');
        techs.forEach((t) => {
          const card = board.querySelector('.ad-dispatch-tech[data-tech-id="' + Number(t.id) + '"]');
          if (card) {
            card.setAttribute('data-tech-online', t.isOnline ? 'online' : 'offline');
            const pill = card.querySelector('.ad-dispatch-tech-top .ad-dispatch-pill');
            if (pill) {
              pill.classList.toggle('good', Boolean(t.isOnline));
              pill.textContent = trText(t.isOnline ? 'Online' : 'Offline');
            }
          }
        });
      }

      if (window.AD_DISPATCH_MAP_DATA) {
        if (list.length) {
          window.AD_DISPATCH_MAP_DATA.complaints = list.map((c) => ({
            id: Number(c.id),
            ticket: c.short_ticket || c.ticket_no,
            customer: c.customer_name || 'Customer',
            mobile: c.mobile || c.customer_mobile || '',
            address: c.address || c.area || '',
            area: c.area || '',
            category: c.category || c.problem_category || 'RO Purifier',
            issue: c.problem_category || '',
            appliance: c.appliance || c.problem_category || 'RO Purifier',
            status: c.status || 'New',
            date: c.created_date || '',
            schedDate: c.schedule_date || '',
            techId: Number(c.technician_id || 0),
            lat: Number(c.lat || 22.3072),
            lng: Number(c.lng || 73.1812)
          }));
        }
        if (techs.length) {
          window.AD_DISPATCH_MAP_DATA.technicians = techs;
        }
        if (window.ADERP && typeof window.ADERP.refreshDispatchMapMarkers === 'function') {
          window.ADERP.refreshDispatchMapMarkers();
        }
      }
      if (window.ADUniverseI18n && window.ADUniverseI18n.getLang && window.ADUniverseI18n.getLang() !== 'en') {
        window.ADUniverseI18n.applyDom(board);
      }
    }

    let syncInFlight = false;
    let lastSyncMs = 0;

    async function syncNow(force) {
      const shell = document.querySelector('.ad-portal-shell');
      const nonce = shell ? shell.getAttribute('data-nonce') : '';
      const ajaxUrl = shell ? shell.getAttribute('data-ajax') : '';
      if (!shell || !ajaxUrl || !nonce || syncInFlight) return null;
      const nowMs = Date.now();
      if (!force && (nowMs - lastSyncMs) < 3000) return null;
      syncInFlight = true;
      lastSyncMs = nowMs;
      try {
        const fd = new FormData();
        fd.set('action', 'ad_erp_action');
        fd.set('nonce', nonce);
        fd.set('op', 'sync_dispatch_state');
        const resp = await fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
        if (!resp.ok) return null;
        const json = await resp.json();
        const data = (json && json.data) ? json.data : json;
        if (json && json.success && data && data.success) {
          reconcileSnapshot(data);
        }
        return data;
      } catch (e) {
        return null;
      } finally {
        syncInFlight = false;
      }
    }

    const pollHandle = window.setInterval(() => {
      if (document.visibilityState === 'visible') {
        syncNow(false);
      }
    }, 15000);
    window.addEventListener('beforeunload', () => window.clearInterval(pollHandle));
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') syncNow(false);
    });
    window.addEventListener('focus', () => syncNow(false));

    window.AD_DISPATCH_LIVE_UPDATE = {
      syncNow,
      onAssigned(ticket) {
        if (!ticket || !ticket.id) return;
        const jobId = String(ticket.id);
        ensureKanbanCard(Object.assign({ status: 'Assigned', stage: 'assigned' }, ticket));
        recountDispatchLanes();
        removeFromUnassignedQueue(jobId);

        const cmpRow = board.querySelector('tr[data-dispatch-job-id="' + jobId + '"]');
        if (cmpRow) {
          applyRowLockAndStatus(cmpRow, Object.assign({ status: 'Assigned' }, ticket));
        }
        if (window.AD_DISPATCH_MAP_DATA && Array.isArray(window.AD_DISPATCH_MAP_DATA.complaints)) {
          const pin = window.AD_DISPATCH_MAP_DATA.complaints.find((c) => String(c.id) === jobId);
          if (pin) {
            pin.status = 'Assigned';
            pin.techId = Number(ticket.technician_id || 0);
            if (window.ADERP && typeof window.ADERP.refreshDispatchMapMarkers === 'function') {
              window.ADERP.refreshDispatchMapMarkers();
            }
          }
        }
      },
      onStatusUpdated(complaint) {
        if (!complaint || !complaint.id) return;
        const jobId = String(complaint.id);
        const nextSt = String(complaint.status || '');
        const nextStage = complaint.stage || stageMap[nextSt] || 'working';
        ensureKanbanCard(Object.assign({}, complaint, { stage: nextStage }));
        recountDispatchLanes();

        if (Number(complaint.technician_id || 0) > 0 || !['New', 'Open', 'Pending', 'Assigned'].includes(nextSt)) {
          removeFromUnassignedQueue(jobId);
        }

        const cmpRow = ensureComplaintTableRow(complaint) || board.querySelector('tr[data-dispatch-job-id="' + jobId + '"]');
        if (cmpRow) {
          applyRowLockAndStatus(cmpRow, complaint);
        }
        document.querySelectorAll('#adJobsQueueTable form[data-dispatch-job-id="' + jobId + '"]').forEach((jf) => {
          applyRowLockAndStatus(jf.closest('tr') || jf, complaint);
        });
        if (window.AD_DISPATCH_MAP_DATA && Array.isArray(window.AD_DISPATCH_MAP_DATA.complaints)) {
          const pin = window.AD_DISPATCH_MAP_DATA.complaints.find((c) => String(c.id) === jobId);
          if (pin && nextSt) {
            pin.status = nextSt;
            if (typeof complaint.technician_id !== 'undefined') pin.techId = Number(complaint.technician_id || 0);
            if (window.ADERP && typeof window.ADERP.refreshDispatchMapMarkers === 'function') {
              window.ADERP.refreshDispatchMapMarkers();
            }
          }
        }
        if (window.ADERP && typeof window.ADERP.applyDispatchBottomMultiFilter === 'function') {
          window.ADERP.applyDispatchBottomMultiFilter();
        }
        if (nextSt === 'New' && Number(complaint.technician_id || 0) === 0) {
          syncNow(true);
        }
      }
    };
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
