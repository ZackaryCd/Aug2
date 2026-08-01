document.addEventListener("DOMContentLoaded", () => {
    highlightActiveNav();
    checkLiveNotifications();
});

let notificationShown = false;

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    if (sidebar) sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('hidden');
}

function handleLogout() {
    let modal = document.getElementById('logoutModal');
    
    const isUserModule = window.location.pathname.includes('/User_') || window.location.pathname.includes('/User/');
    const logoutEndpoint = isUserModule ? '../Backend/logout.php' : '../Backend/logout.php';

    if (!modal) {
        const modalHTML = `
        <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
            <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
                <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                    <i data-lucide="log-out" class="w-10 h-10"></i>
                </div>
                <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Logout?</h3>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans">Are you sure you want to securely log out of EuFile?</p>
                <div class="flex gap-4 font-sans">
                    <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                    <button onclick="window.location.href='${logoutEndpoint}'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
                </div>
            </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        modal = document.getElementById('logoutModal');
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function showToast(message, type = "success") {
    let container = document.getElementById("toastContainer") || document.getElementById("notification-container");
    
    if (!container) {
        container = document.createElement("div");
        container.id = "notification-container";
        container.className = "fixed top-6 right-6 z-[100] flex flex-col gap-3 w-80";
        document.body.appendChild(container);
    }
    
    const toast = document.createElement("div");
    const styles = {
        success: 'bg-white border-emerald-500 text-emerald-700',
        error: 'bg-white border-rose-500 text-rose-700',
        info: 'bg-white border-[#03acfa] text-[#03acfa]'
    };
    
    toast.className = `p-4 rounded-[24px] border-l-4 shadow-xl flex items-center gap-4 animate-toast ${styles[type]} font-sans`;
    toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6"></i><span class="text-[10px] font-black uppercase tracking-[2px] leading-none">${message}</span>`;
    container.appendChild(toast);
    
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    setTimeout(() => {
        toast.classList.add('opacity-0', '-translate-y-4', 'transition-all', 'duration-500');
        setTimeout(() => toast.remove(), 500);
    }, 4000);
}

function formatSize(bytes) {
    if (!bytes) return "0 KB";
    const kb = bytes / 1024;
    return kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb.toFixed(0) + ' KB';
}

function highlightActiveNav() {
    const path = window.location.pathname.toLowerCase();
    let current = 'dashboard';
    
    if (path.includes('/settings/')) current = 'settings';
    else if (path.includes('/request/')) current = 'requests';
    else if (path.includes('/document/')) current = 'ecabinet';
    else if (path.includes('/archive/')) current = 'archives';
    else if (path.includes('/trash/')) current = 'trash';
    else if (path.includes('/departments/')) current = 'departments';

    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.toggle('active', link.dataset.nav === current);
    });
}

function updateNavBadge(badgeId, count) {
    const badge = document.getElementById(badgeId);
    if (!badge) return;

    if (count > 0) {
        badge.classList.remove('hidden');
        // Kung standard badge (may numero), i-update ang textContent
        if (!badge.querySelector('.animate-ping')) {
            badge.textContent = count > 99 ? '99+' : count;
        }
    } else {
        badge.classList.add('hidden');
    }
}

async function checkLiveNotifications() {
    try {
        const res = await fetch('../Backend/get_notifications.php', { credentials: 'include' });
        const json = await res.json();
        
        if (json.status === 'success') {
            const staffPending = json.staff_pending || 0;
            const unreadNotifs = json.unread_notifs || 0;

            // 1. I-ON ANG BADGE SA TEAM PANEL (Halimbawa: 1)
            updateNavBadge('badge-team-panel', staffPending);

            // 2. I-ON DIN ANG BADGE SA ACCESS REQUESTS (Halimbawa: 1, dahil andun din ang Staff Requests)
            updateNavBadge('badge-requests', staffPending);

            // 3. I-ON ANG BADGE SA INNER TAB NG STAFF REQUESTS
            updateNavBadge('badge-staff-requests', staffPending);

            // Toast Alert Trigger
            if (json.total_new > 0 && !notificationShown) {
                notificationShown = true;
                const msg = staffPending > 0 
                    ? `You have ${staffPending} pending request(s) requiring attention.` 
                    : `You have ${unreadNotifs} new notification(s).`;
                
                showToast(msg, "info");
                setTimeout(() => { notificationShown = false; }, 4000);
            }
        }
    } catch (e) {
        console.error("Notification poll failed:", e);
    }
}

// Poll every 10 seconds
setInterval(checkLiveNotifications, 10000);