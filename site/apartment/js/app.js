// =============================================
// ApartHub v2 — App JS
// =============================================
const API = 'php/api.php';
let CU = null; // current user

// ---- FETCH HELPERS ----
async function get(action, params = {}) {
    const q = new URLSearchParams({ action, ...params });
    const r = await fetch(`${API}?${q}`);
    return r.json();
}
async function post(action, data = {}) {
    const fd = new FormData();
    fd.append('action', action);
    for (const k in data) fd.append(k, data[k]);
    const r = await fetch(API, { method: 'POST', body: fd });
    return r.json();
}
async function postForm(action, fd) {
    fd.append('action', action);
    const r = await fetch(API, { method: 'POST', body: fd });
    return r.json();
}

// ---- TOAST ----
function toast(msg, type = 'ok') {
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    const icons = { ok: '✓', err: '✕', warn: '!' };
    el.innerHTML = `<span>${icons[type] || '!'}</span> ${msg}`;
    document.querySelector('.toast-stack').appendChild(el);
    setTimeout(() => el.remove(), 3500);
}

// ---- MODAL ----
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-bg')) e.target.classList.remove('open');
});

// ---- MONEY / DATE ----
const rs = n => '₹' + parseFloat(n || 0).toLocaleString('en-IN');
const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const MONTH_FULL = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-IN', { day:'numeric', month:'short', year:'numeric' }) : '—';
const initials = name => (name || '').split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
const roleLabel = { owner:'Owner', owner_tenant:'Owner+Tenant', tenant:'Tenant', super_admin:'Super Admin' };
const catIcons  = { eb_bill:'⚡', cleaning:'🧹', electrician:'🔌', plumber:'🔧', water_tank:'💧', security:'🔒', other:'📋' };
const catLabel  = { eb_bill:'EB Bill', cleaning:'Cleaning', electrician:'Electrician', plumber:'Plumber', water_tank:'Water Tank', security:'Security', other:'Other' };
const catColors = ['#6366F1','#10B981','#F59E0B','#3B82F6','#EC4899','#14B8A6','#8B5CF6'];
const issueStatusPill = { open:'pill-red', in_progress:'pill-amb', fixed:'pill-grn', cannot_fix:'pill-gray' };
const issueStatusLabel = { open:'Open', in_progress:'In Progress', fixed:'Fixed', cannot_fix:'Cannot Fix' };
const contactIcons = { whatsapp_group:'💬', plumber:'🔧', electrician:'🔌', security:'🛡️', admin:'👤', other:'📞' };

// ---- SIDEBAR NAV ----
let currentPage = 'dashboard';
function navigate(page) {
    document.querySelectorAll('.nav-link').forEach(l => l.classList.toggle('active', l.dataset.page === page));
    document.querySelectorAll('.page').forEach(p => p.classList.toggle('active', p.id === `pg-${page}`));
    currentPage = page;
    document.querySelector('.page-title').textContent = {
        dashboard:'Dashboard', maintenance:'Maintenance', expenses:'Expenses',
        issues:'Issues', people:'People Directory', contacts:'Contacts',
        admin:'Admin Panel'
    }[page] || page;
    loadPage(page);
    // Mobile: close sidebar
    closeSidebar();
}

function loadPage(p) {
    if (p === 'dashboard')   loadDashboard();
    if (p === 'maintenance') loadMaintenance();
    if (p === 'expenses')    loadExpenses();
    if (p === 'issues')      loadIssues();
    if (p === 'people')      loadPeople();
    if (p === 'contacts')    loadContacts();
    if (p === 'admin')       loadAdmin();
}

// ---- INIT ----
async function init() {
    try {
        const u = await get('get_session');
        if (!u || u.error) { showLogin(); return; }
        CU = u;
        showApp();
    } catch { showLogin(); }
}

function showLogin() {
    document.getElementById('login-screen').style.display = 'flex';
    document.getElementById('app-shell').style.display   = 'none';
}

function showApp() {
    document.getElementById('login-screen').style.display = 'none';
    document.getElementById('app-shell').style.display    = 'flex';
    document.getElementById('sb-user-name').textContent = CU.name;
    document.getElementById('sb-user-role').textContent = roleLabel[CU.role] || CU.role;
    document.getElementById('sb-avatar').textContent    = initials(CU.name);
    document.getElementById('tb-avatar').textContent    = initials(CU.name);

    // Show/hide admin nav
    const isAdmin = CU.role === 'super_admin';
    document.querySelectorAll('.admin-nav').forEach(el => el.style.display = isAdmin ? '' : 'none');

    loadNotifications();
    navigate('dashboard');
}

// ---- LOGIN ----
document.getElementById('login-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('login-btn');
    btn.disabled = true; btn.textContent = 'Signing in…';
    const res = await post('login', {
        email: document.getElementById('l-email').value,
        password: document.getElementById('l-pass').value
    });
    if (res.success) {
        CU = await get('get_session');
        showApp();
    } else {
        toast(res.message || 'Invalid credentials', 'err');
    }
    btn.disabled = false; btn.textContent = 'Sign In';
});

// ---- LOGOUT ----
async function logout() {
    await post('logout');
    CU = null;
    closeModal('profile-modal');
    showLogin();
}

// ---- MOBILE SIDEBAR ----
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebar-overlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebar-overlay').classList.remove('show');
}
document.getElementById('sidebar-overlay')?.addEventListener('click', closeSidebar);

// ---- NOTIFICATIONS ----
async function loadNotifications() {
    const data = await get('get_notifications');
    const dot  = document.getElementById('notif-dot');
    dot.classList.toggle('show', data.unread > 0);
    const list = document.getElementById('notif-list');
    list.innerHTML = (data.items || []).length
        ? data.items.map(n => `
            <div class="notif-item ${n.is_read ? '' : 'unread'}">
                <div class="notif-msg">${n.title}</div>
                <div class="notif-time">${n.message.slice(0,60)}${n.message.length>60?'…':''}</div>
                <div class="notif-time" style="margin-top:3px">${fmtDate(n.created_at)}</div>
            </div>`).join('')
        : '<div class="empty" style="padding:24px"><p>No notifications</p></div>';
}

function toggleNotif() {
    const p = document.getElementById('notif-panel');
    p.classList.toggle('open');
    if (p.classList.contains('open')) {
        post('mark_read');
        document.getElementById('notif-dot').classList.remove('show');
    }
}
document.addEventListener('click', e => {
    const panel = document.getElementById('notif-panel');
    if (!panel.contains(e.target) && !document.getElementById('notif-btn').contains(e.target))
        panel.classList.remove('open');
});

// ---- PROFILE MODAL ----
function showProfile() {
    const u = CU;
    document.getElementById('pm-avatar').textContent  = initials(u.name);
    document.getElementById('pm-name').textContent    = u.name;
    document.getElementById('pm-role').textContent    = roleLabel[u.role];
    document.getElementById('pm-email').textContent   = u.email;
    document.getElementById('pm-phone').textContent   = u.phone;
    document.getElementById('pm-apt').textContent     = u.flat_number || '—';
    document.getElementById('pm-work').textContent    = u.work || '—';
    document.getElementById('pm-native').textContent  = u.native_place || '—';
    openModal('profile-modal');
}

// ===================== DASHBOARD =====================
async function loadDashboard() {
    const d = await get('get_dashboard');
    const isAdmin = CU.role === 'super_admin';
    const el = id => document.getElementById(id);

    if (isAdmin) {
        document.getElementById('admin-dash').style.display = '';
        document.getElementById('user-dash').style.display  = 'none';
        el('ds-users').textContent    = d.total_users;
        el('ds-apts').textContent     = d.total_apts;
        el('ds-pending').textContent  = rs(d.total_pending);
        el('ds-expense').textContent  = rs(d.month_expense);
        el('ds-issues').textContent   = d.open_issues;
        el('ds-preq').textContent     = d.pending_req;

        // Collection progress
        const pct = d.month_due > 0 ? Math.round(d.month_collected / d.month_due * 100) : 0;
        el('ds-collection-bar').style.width   = pct + '%';
        el('ds-collection-pct').textContent   = pct + '%';
        el('ds-collection-text').textContent  = `${rs(d.month_collected)} collected of ${rs(d.month_due)}`;

        // Apt summary table
        const tbody = el('ds-apt-tbody');
        tbody.innerHTML = (d.apt_summary || []).map(a => `
            <tr>
                <td data-label="Flat"><strong>${a.flat_number}</strong></td>
                <td data-label="Users">${a.users}</td>
                <td data-label="Pending"><span class="pill ${parseFloat(a.pending) > 0 ? 'pill-red' : 'pill-grn'}">${rs(a.pending)}</span></td>
            </tr>`).join('');
    } else {
        document.getElementById('admin-dash').style.display = 'none';
        document.getElementById('user-dash').style.display  = '';
        el('du-pending').textContent = rs(d.current_balance);
        el('du-paid').textContent    = rs(d.my_paid);
        el('du-issues').textContent  = d.open_issues;
    }

    // Announcement
    const ann = document.getElementById('ds-announcement');
    if (d.latest_announcement) {
        ann.style.display = '';
        ann.innerHTML = `
            <div class="ann-card">
                <h3>📢 ${d.latest_announcement.title}</h3>
                <p>${d.latest_announcement.message}</p>
                <div class="ann-meta">${fmtDate(d.latest_announcement.created_at)}</div>
            </div>`;
    } else ann.style.display = 'none';
}

// ===================== MAINTENANCE =====================
let maintM = new Date().getMonth() + 1, maintY = new Date().getFullYear();

function setMaintLabel() {
    document.getElementById('maint-month-label').textContent = `${MONTHS[maintM-1]} ${maintY}`;
}
function maintPrev() { if (--maintM < 1) { maintM = 12; maintY--; } loadMaintenance(); }
function maintNext() { if (++maintM > 12) { maintM = 1; maintY++; } loadMaintenance(); }

async function loadMaintenance() {
    setMaintLabel();
    const isAdmin = CU.role === 'super_admin';
    const tbody = document.getElementById('maint-tbody');
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:24px;color:var(--sub)">Loading…</td></tr>`;

    // Show/hide correct view
    document.getElementById('maint-admin-actions').style.display = isAdmin ? 'flex' : 'none';
    document.getElementById('maint-table-wrap').style.display    = isAdmin ? '' : 'none';
    document.getElementById('maint-user-view').style.display     = isAdmin ? 'none' : '';

    if (isAdmin) {
        const rows = await get('get_maintenance', { month: maintM, year: maintY });
        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="9"><div class="empty"><div class="empty-icon">💳</div><p>No records — click Recalculate to generate dues</p></div></td></tr>`;
            return;
        }
        tbody.innerHTML = rows.map(r => {
            return `<tr>
                <td data-label="Flat"><strong>${r.flat_number}</strong></td>
                <td data-label="Name">${r.name}</td>
                <td data-label="Base">${rs(r.base_amount)}</td>
                <td data-label="Carried" style="color:${parseFloat(r.carried_forward)>0?'var(--red)':'var(--sub)'}">
                    ${parseFloat(r.carried_forward) > 0 ? '<strong>'+rs(r.carried_forward)+'</strong>' : '—'}
                </td>
                <td data-label="Total Due"><strong>${rs(r.total_due)}</strong></td>
                <td data-label="Paid">${parseFloat(r.paid_amount) > 0 ? rs(r.paid_amount) : '—'}</td>
                <td data-label="Balance">
                    <span class="pill ${r.status==='paid'?'pill-grn':r.status==='partial'?'pill-amb':'pill-red'}">${rs(r.balance)}</span>
                </td>
                <td data-label="Status">
                    <span class="pill ${r.status==='paid'?'pill-grn':r.status==='partial'?'pill-amb':'pill-red'}">${r.status.charAt(0).toUpperCase()+r.status.slice(1)}</span>
                </td>
                <td data-label="Action">
                    ${r.status !== 'paid'
                        ? `<button class="btn btn-sm btn-grn" onclick="openPayModal(${r.id},${r.balance},'${r.name.replace(/'/g,"\\'")}')">Record Pay</button>`
                        : '<span style="color:var(--grn);font-size:13px;font-weight:700">✓ Paid</span>'}
                </td>
            </tr>`;
        }).join('');
    } else {
        const rows = await get('get_maintenance');
        const container = document.getElementById('maint-user-rows');
        container.innerHTML = rows.length ? rows.map(r => `
            <div class="list-row">
                <div class="avatar sm" style="background:${r.status==='paid'?'var(--grn-l)':r.status==='partial'?'var(--amb-l)':'var(--red-l)'};color:${r.status==='paid'?'var(--grn)':r.status==='partial'?'var(--amb)':'var(--red)'}">
                    ${r.status==='paid'?'✓':r.status==='partial'?'~':'!'}
                </div>
                <div class="list-main">
                    <div class="list-name">${MONTH_FULL[r.month-1]} ${r.year}</div>
                    <div class="list-meta">
                        Base: ${rs(r.base_amount)}
                        ${parseFloat(r.carried_forward) > 0 ? `· <span style="color:var(--red)">Carried: ${rs(r.carried_forward)}</span>` : ''}
                        · Total: <strong>${rs(r.total_due)}</strong>
                    </div>
                </div>
                <div style="text-align:right">
                    <span class="pill ${r.status==='paid'?'pill-grn':r.status==='partial'?'pill-amb':'pill-red'}">${r.status==='paid'?'Paid':rs(r.balance)+' due'}</span>
                    ${r.paid_date ? `<div style="font-size:11px;color:var(--sub);margin-top:3px">Paid ${fmtDate(r.paid_date)}</div>` : ''}
                </div>
            </div>`).join('') : '<div class="empty"><div class="empty-icon">💳</div><p>No dues found</p></div>';
    }
}

async function recalcMaintenance() {
    const btn = event.target;
    btn.disabled = true; btn.textContent = '⏳ Recalculating…';
    // Trigger backend recalculation by calling generate endpoint
    await post('recalculate_maintenance');
    btn.disabled = false; btn.textContent = '🔄 Recalculate';
    toast('Dues recalculated!');
    loadMaintenance();
}

function openPayModal(id, balance, name) {
    document.getElementById('pay-id').value     = id;
    document.getElementById('pay-amount').value  = balance;
    document.getElementById('pay-title').textContent = `Record Payment — ${name}`;
    document.getElementById('pay-ref').value     = '';
    openModal('pay-modal');
}

async function submitPayment() {
    const id  = document.getElementById('pay-id').value;
    const amt = document.getElementById('pay-amount').value;
    const ref = document.getElementById('pay-ref').value;
    const res = await post('record_payment', { id, amount: amt, payment_ref: ref });
    if (res.success) { toast('Payment recorded!'); closeModal('pay-modal'); loadMaintenance(); loadDashboard(); }
    else toast('Error', 'err');
}

// Maintenance rate modal
async function openRateModal() {
    const rates = await get('get_rates');
    document.getElementById('rate-history').innerHTML = rates.length
        ? rates.map(r => `
            <div class="list-row" style="padding:8px 0">
                <div class="list-main">
                    <div class="list-name">₹${r.rate}/month</div>
                    <div class="list-meta">From ${MONTHS[r.effective_from_month-1]} ${r.effective_from_year} ${r.notes ? '· '+r.notes : ''}</div>
                </div>
                <div style="font-size:12px;color:var(--sub)">by ${r.set_by_name}</div>
            </div>`).join('')
        : '<p style="color:var(--sub);font-size:13px">No rates set yet</p>';
    openModal('rate-modal');
}

async function submitRate() {
    const btn = document.getElementById('rate-save-btn');
    btn.disabled = true; btn.textContent = 'Saving…';
    const res = await post('set_rate', {
        rate:  document.getElementById('rate-amount').value,
        month: document.getElementById('rate-month').value,
        year:  document.getElementById('rate-year').value,
        notes: document.getElementById('rate-notes').value
    });
    btn.disabled = false; btn.textContent = 'Save Rate';
    if (res.success) {
        toast('Rate updated! Recalculating all dues…');
        // Reload rate history
        await openRateModal();
        // Refresh maintenance table
        loadMaintenance();
    } else toast('Error', 'err');
}

// ===================== EXPENSES =====================
let expM = new Date().getMonth() + 1, expY = new Date().getFullYear();
function setExpLabel() { document.getElementById('exp-month-label').textContent = `${MONTHS[expM-1]} ${expY}`; }
function expPrev() { if (--expM < 1) { expM = 12; expY--; } loadExpenses(); }
function expNext() { if (++expM > 12) { expM = 1; expY++; } loadExpenses(); }

async function loadExpenses() {
    setExpLabel();
    const isAdmin = CU.role === 'super_admin';
    document.getElementById('exp-admin-btn').style.display = isAdmin ? '' : 'none';

    const data = await get('get_expenses', { month: expM, year: expY });

    if (data.error === 'no_permission') {
        document.getElementById('exp-content').innerHTML = `
            <div class="empty" style="padding:60px 24px">
                <div class="empty-icon">🔒</div>
                <p style="margin-bottom:16px">You need permission to view expenses</p>
                <button class="btn btn-pri" onclick="requestExpAccess()">Request Access</button>
            </div>`;
        return;
    }

    const total = data.grand_total || 0;
    const cats  = Object.entries(data.totals || {});

    let html = `<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px">
        <div>
            <div style="font-size:12px;color:var(--sub);font-weight:700;margin-bottom:6px">TOTAL EXPENSES</div>
            <div style="font-size:28px;font-weight:800;color:var(--pri)">${rs(total)}</div>
            <div style="margin-top:16px">`;
    cats.forEach(([cat,amt],i) => {
        const pct = total > 0 ? (amt/total*100).toFixed(1) : 0;
        html += `<div class="exp-bar-row">
            <div class="exp-cat-dot" style="background:${catColors[i%catColors.length]}"></div>
            <span class="exp-label">${catIcons[cat]} ${catLabel[cat]}</span>
            <span class="exp-pct">${pct}%</span>
            <span class="exp-amount">${rs(amt)}</span>
        </div>`;
    });
    html += `</div></div><div>`;

    // Expense list
    html += (data.expenses || []).length
        ? (data.expenses || []).map((e,i) => `
            <div class="list-row">
                <div style="width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;background:${catColors[(Object.keys(catLabel).indexOf(e.category))%catColors.length]}22">${catIcons[e.category]}</div>
                <div class="list-main">
                    <div class="list-name">${e.title}</div>
                    <div class="list-meta">${catLabel[e.category]} · ${fmtDate(e.expense_date)} · by ${e.by_name}</div>
                    ${e.description ? `<div class="list-meta">${e.description}</div>` : ''}
                </div>
                <div style="text-align:right">
                    <div style="font-weight:800;font-size:15px">${rs(e.amount)}</div>
                    ${e.document_path ? `<a href="${e.document_path}" target="_blank" style="font-size:11px;color:var(--sky)">📎 Doc</a>` : ''}
                    ${isAdmin ? `<button class="btn btn-sm btn-ghost" style="margin-top:4px" onclick="deleteExpense(${e.id})">Delete</button>` : ''}
                </div>
            </div>`)
            .join('')
        : '<div class="empty"><div class="empty-icon">📊</div><p>No expenses this month</p></div>';

    html += `</div></div>`;
    document.getElementById('exp-content').innerHTML = html;
}

async function deleteExpense(id) {
    if (!confirm('Delete this expense?')) return;
    const res = await post('delete_expense', { id });
    if (res.success) { toast('Deleted'); loadExpenses(); }
}

async function requestExpAccess() {
    const res = await post('request_expense_view');
    if (res.success) {
        toast(res.auto ? '✓ Access granted!' : '📨 Request sent to admin');
        if (res.auto) loadExpenses();
    } else toast(res.message, 'err');
}

async function submitExpense(e) {
    e.preventDefault();
    const fd = new FormData(document.getElementById('expense-form'));
    const res = await postForm('add_expense', fd);
    if (res.success) { toast('Expense added!'); closeModal('exp-modal'); document.getElementById('expense-form').reset(); loadExpenses(); }
    else toast('Error', 'err');
}

// ===================== ISSUES =====================
async function loadIssues() {
    const filter = document.getElementById('issue-filter')?.value || 'all';
    const isAdmin = CU.role === 'super_admin';
    document.getElementById('issues-admin-bar').style.display = isAdmin ? '' : 'none';
    document.getElementById('issue-raise-btn').style.display  = isAdmin ? 'none' : '';

    const items = await get('get_issues', { filter });
    const container = document.getElementById('issues-container');
    container.innerHTML = items.length
        ? items.map(i => `
            <div class="issue-row ${i.status}" style="border-radius:var(--r-sm);margin-bottom:10px">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
                    <div style="flex:1">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                            <span class="pill ${i.priority==='high'?'pill-red':i.priority==='medium'?'pill-amb':'pill-sky'}">${i.priority}</span>
                            <span class="pill ${issueStatusPill[i.status]}">${issueStatusLabel[i.status]}</span>
                            <span style="font-size:12px;color:var(--sub)">${i.flat_number}</span>
                        </div>
                        <div style="font-weight:700;font-size:15px">${i.title}</div>
                        <div style="font-size:13px;color:var(--sub);margin-top:3px">${i.description}</div>
                        ${i.fix_notes ? `<div style="margin-top:8px;font-size:13px;background:var(--bg);padding:8px 10px;border-radius:7px">📝 ${i.fix_notes}</div>` : ''}
                        <div style="font-size:11px;color:var(--sub);margin-top:8px">By ${i.by_name} · ${fmtDate(i.created_at)}</div>
                    </div>
                    ${isAdmin && (i.status==='open'||i.status==='in_progress') ? `<button class="btn btn-sm btn-outline-pri" onclick="openUpdateIssue(${i.id},'${i.status}')">Update</button>` : ''}
                </div>
            </div>`).join('')
        : '<div class="empty"><div class="empty-icon">✅</div><p>No issues found</p></div>';
}

function openUpdateIssue(id, status) {
    document.getElementById('ui-id').value     = id;
    document.getElementById('ui-status').value = status;
    document.getElementById('ui-notes').value  = '';
    openModal('update-issue-modal');
}

async function submitUpdateIssue() {
    const res = await post('update_issue', {
        id:     document.getElementById('ui-id').value,
        status: document.getElementById('ui-status').value,
        notes:  document.getElementById('ui-notes').value
    });
    if (res.success) { toast('Issue updated!'); closeModal('update-issue-modal'); loadIssues(); }
    else toast('Error', 'err');
}

async function submitRaiseIssue(e) {
    e.preventDefault();
    const res = await post('raise_issue', {
        title:       document.getElementById('ri-title').value,
        description: document.getElementById('ri-desc').value,
        category:    document.getElementById('ri-cat').value,
        priority:    document.getElementById('ri-priority').value
    });
    if (res.success) { toast('Issue raised!'); closeModal('raise-issue-modal'); document.getElementById('raise-issue-form').reset(); loadIssues(); }
    else toast('Error', 'err');
}

// ===================== PEOPLE =====================
async function loadPeople() {
    const users = await get('get_users');
    const isAdmin = CU.role === 'super_admin';
    document.getElementById('people-admin-btn').style.display = isAdmin ? '' : 'none';

    const byFlat = {};
    users.forEach(u => {
        const k = u.flat_number || 'Unassigned';
        (byFlat[k] = byFlat[k] || []).push(u);
    });

    document.getElementById('people-grid').innerHTML = Object.entries(byFlat).map(([flat, list]) => `
        <div class="card">
            <div class="card-header"><div class="card-title">🏠 Flat ${flat}</div><span class="pill pill-gray">${list.length} member${list.length>1?'s':''}</span></div>
            <div class="card-body" style="padding:0 20px">
                ${list.map(u => `
                <div class="list-row">
                    <div class="avatar" style="background:var(--pri-l);color:var(--pri)">${initials(u.name)}</div>
                    <div class="list-main">
                        <div class="list-name">${u.name}</div>
                        <div class="list-meta">${u.phone} · ${u.email}</div>
                        <div style="margin-top:4px;display:flex;flex-wrap:wrap;gap:4px">
                            <span class="pill pill-pri">${roleLabel[u.role]}</span>
                            ${u.work ? `<span class="pill pill-gray">💼 ${u.work}</span>` : ''}
                            ${u.native_place ? `<span class="pill pill-sky">📍 ${u.native_place}</span>` : ''}
                            ${!u.is_active ? '<span class="pill pill-red">Inactive</span>' : ''}
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
                        <a href="tel:${u.phone}"><button class="btn btn-sm btn-outline-pri">📞</button></a>
                        ${isAdmin ? `<button class="btn btn-sm btn-ghost" onclick="openEditUser(${u.id})">Edit</button>` : ''}
                    </div>
                </div>`).join('')}
            </div>
        </div>`).join('') || '<div class="empty"><div class="empty-icon">👥</div><p>No users found</p></div>';
}

// ===================== USER ADD/EDIT =====================
let editingUserId = null;

async function openAddUser() {
    editingUserId = null;
    document.getElementById('user-modal-title').textContent = 'Add New User';
    document.getElementById('user-form').reset();
    document.getElementById('uf-pass-note').textContent = 'Default: password123';
    await loadApartmentSelect('uf-apt');
    openModal('user-modal');
}

async function openEditUser(id) {
    editingUserId = id;
    document.getElementById('user-modal-title').textContent = 'Edit User';
    const u = await get('get_user', { id });
    await loadApartmentSelect('uf-apt');
    document.getElementById('uf-name').value    = u.name || '';
    document.getElementById('uf-email').value   = u.email || '';
    document.getElementById('uf-phone').value   = u.phone || '';
    document.getElementById('uf-role').value    = u.role || 'tenant';
    document.getElementById('uf-apt').value     = u.apartment_id || '';
    document.getElementById('uf-work').value    = u.work || '';
    document.getElementById('uf-native').value  = u.native_place || '';
    document.getElementById('uf-joined').value  = u.joined_date ? u.joined_date.split('T')[0].split(' ')[0] : '';
    document.getElementById('uf-active').checked = u.is_active == 1;
    document.getElementById('uf-pass').value    = '';
    document.getElementById('uf-pass-note').textContent = 'Leave blank to keep current';
    openModal('user-modal');
}

async function loadApartmentSelect(selId) {
    const apts = await get('get_apartments');
    const sel = document.getElementById(selId);
    sel.innerHTML = `<option value="">— No Apartment —</option>` +
        apts.map(a => `<option value="${a.id}">${a.flat_number}</option>`).join('');
}

async function submitUserForm(e) {
    e.preventDefault();
    const btn = e.submitter || document.querySelector('#user-form [type=submit]');
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Saving…';

    const data = {
        name:         document.getElementById('uf-name').value,
        email:        document.getElementById('uf-email').value,
        phone:        document.getElementById('uf-phone').value,
        role:         document.getElementById('uf-role').value,
        apartment_id: document.getElementById('uf-apt').value,
        work:         document.getElementById('uf-work').value,
        native_place: document.getElementById('uf-native').value,
        joined_date:  document.getElementById('uf-joined').value,
        password:     document.getElementById('uf-pass').value,
        is_active:    document.getElementById('uf-active').checked ? 1 : 0
    };
    let res;
    if (editingUserId) {
        data.id = editingUserId;
        res = await post('update_user', data);
    } else {
        res = await post('add_user', data);
    }
    btn.disabled = false;
    btn.textContent = origText;

    if (res.success) {
        toast(editingUserId ? 'User updated!' : 'User added!');
        closeModal('user-modal');
        loadPeople();
        // Reload maintenance to reflect new user's records
        if (!editingUserId && currentPage === 'maintenance') loadMaintenance();
    } else {
        toast(res.message || 'Error saving user', 'err');
    }
}

// ===================== CONTACTS =====================
async function loadContacts() {
    const isAdmin = CU.role === 'super_admin';
    document.getElementById('contacts-admin-btn').style.display = isAdmin ? '' : 'none';
    const items = await get('get_contacts');
    const grid = document.getElementById('contacts-grid');
    grid.innerHTML = items.length
        ? items.map(c => `
            <div class="list-row">
                <div style="width:44px;height:44px;border-radius:12px;background:${c.category==='whatsapp_group'?'var(--grn-l)':'var(--pri-l)'};display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0">${contactIcons[c.category]}</div>
                <div class="list-main">
                    <div class="list-name">${c.name}</div>
                    ${c.description ? `<div class="list-meta">${c.description}</div>` : ''}
                    <div class="list-meta">${c.phone}</div>
                </div>
                <div style="display:flex;gap:6px;align-items:center">
                    ${c.category==='whatsapp_group' && c.link
                        ? `<a href="${c.link}" target="_blank"><button class="btn btn-sm btn-grn" style="background:#25D366;border-color:#25D366">Join</button></a>`
                        : `<a href="tel:${c.phone}"><button class="btn btn-sm btn-outline-pri">📞 Call</button></a>`}
                    ${isAdmin ? `<button class="btn btn-sm btn-ghost" onclick="deleteContact(${c.id})">✕</button>` : ''}
                </div>
            </div>`).join('')
        : '<div class="empty"><div class="empty-icon">📞</div><p>No contacts</p></div>';
}

async function submitContact(e) {
    e.preventDefault();
    const res = await post('save_contact', {
        name:        document.getElementById('ct-name').value,
        phone:       document.getElementById('ct-phone').value,
        category:    document.getElementById('ct-cat').value,
        description: document.getElementById('ct-desc').value,
        link:        document.getElementById('ct-link').value
    });
    if (res.success) { toast('Contact saved!'); closeModal('contact-modal'); document.getElementById('contact-form').reset(); loadContacts(); }
    else toast('Error', 'err');
}

async function deleteContact(id) {
    if (!confirm('Remove this contact?')) return;
    const res = await post('delete_contact', { id });
    if (res.success) { toast('Removed'); loadContacts(); }
}

// ===================== ADMIN PANEL =====================
async function loadAdmin() {
    if (CU.role !== 'super_admin') return;
    // Pending requests
    const reqs = await get('get_pending_requests');
    document.getElementById('adm-pending-reqs').innerHTML = reqs.length
        ? reqs.map(r => `
            <div class="list-row">
                <div class="avatar sm">${initials(r.name)}</div>
                <div class="list-main">
                    <div class="list-name">${r.name} (${r.flat_number || 'N/A'})</div>
                    <div class="list-meta">Expense view request · ${fmtDate(r.created_at)}</div>
                </div>
                <div style="display:flex;gap:6px">
                    <button class="btn btn-sm btn-grn" onclick="handleReq(${r.id},1)">Approve</button>
                    <button class="btn btn-sm btn-ghost" onclick="handleReq(${r.id},0)">Reject</button>
                </div>
            </div>`).join('')
        : '<div style="padding:16px;color:var(--sub);font-size:13px">No pending requests</div>';

    // Permissions
    const perms = await get('get_all_permissions');
    document.getElementById('adm-perms').innerHTML = perms.length
        ? perms.map(u => `
            <div class="list-row">
                <div class="avatar sm">${initials(u.name)}</div>
                <div class="list-main">
                    <div class="list-name">${u.name}</div>
                    <div class="list-meta">${u.flat_number || 'N/A'}</div>
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end">
                    <div class="toggle-wrap">
                        <span style="font-size:12px;color:var(--sub)">View Expenses</span>
                        <label class="toggle">
                            <input type="checkbox" ${u.view_expenses=='1'?'checked':''} onchange="togglePerm(${u.id},'view_expenses',this.checked)">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="toggle-wrap">
                        <span style="font-size:12px;color:var(--sub)">View All Pending</span>
                        <label class="toggle">
                            <input type="checkbox" ${u.view_all_pending=='1'?'checked':''} onchange="togglePerm(${u.id},'view_all_pending',this.checked)">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>`).join('')
        : '<div style="padding:16px;color:var(--sub);font-size:13px">No users</div>';

    // Outstanding summary
    const summary = await get('get_summary_all');
    document.getElementById('adm-outstanding').innerHTML = summary.length
        ? `<table class="tbl"><thead><tr><th>Name</th><th>Flat</th><th>Role</th><th>Outstanding</th><th>Total Paid</th></tr></thead><tbody>
            ${summary.map(s => `<tr>
                <td data-label="Name"><strong>${s.name}</strong></td>
                <td data-label="Flat">${s.flat_number||'—'}</td>
                <td data-label="Role"><span class="pill pill-gray">${roleLabel[s.role]||s.role}</span></td>
                <td data-label="Outstanding"><span class="pill ${parseFloat(s.total_outstanding)>0?'pill-red':'pill-grn'}">${rs(s.total_outstanding)}</span></td>
                <td data-label="Paid">${rs(s.total_paid)}</td>
            </tr>`).join('')}
           </tbody></table>`
        : '<div style="padding:16px;color:var(--sub);font-size:13px">No data</div>';
}

async function handleReq(id, approve) {
    const res = await post('approve_request', { request_id: id, approve });
    if (res.success) { toast(approve ? 'Approved' : 'Rejected'); loadAdmin(); }
}

async function togglePerm(uid, type, on) {
    const res = await post('manage_permission', { user_id: uid, permission_type: type, is_active: on ? 1 : 0 });
    if (!res.success) toast('Error', 'err');
    else toast(`Permission ${on ? 'granted' : 'revoked'}`);
}

// ===================== ANNOUNCEMENTS =====================
async function submitAnnouncement(e) {
    e.preventDefault();
    const res = await post('add_announcement', {
        title:   document.getElementById('an-title').value,
        message: document.getElementById('an-msg').value
    });
    if (res.success) { toast('Announcement sent to all!'); closeModal('ann-modal'); document.getElementById('ann-form').reset(); loadDashboard(); }
    else toast('Error', 'err');
}

// ---- START ----
window.addEventListener('load', init);
