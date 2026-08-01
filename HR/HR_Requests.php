<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['hr', 'admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Requests | EuFile HR</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; letter-spacing: -0.01em; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">HR Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <a href="HR_Dashboard.php" data-nav="dashboard" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Dashboard</span>
                </a>
                <a href="HR_Employees.php" data-nav="employees" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="users" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Employees</span>
                </a>
                <a href="HR_Requests.php" data-nav="requests" class="nav-link flex items-center justify-between px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">Access Requests</span>
                    </div>
                    <span id="badge-requests" class="nav-badge">0</span>
                </a>
                <a href="HR_Ecabinet.php" data-nav="ecabinet" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Shared E-Cabinet</span>
                </a>
            </div>
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records</p>
                <a href="HR_Archive.php" data-nav="archives" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="archive-restore" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Archive</span>
                </a>
                <a href="HR_Trash.php" data-nav="trash" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Trash</span>
                </a>
            </div>
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <a href="HR_Profile.php" data-nav="profile" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Profile</span>
                </a>
            </div>
        </nav>

        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile HR</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-10 max-w-[1600px] mx-auto w-full">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-8">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2">Access Requests</h1>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Review Pending Approvals</span>
                    </div>
                </div>
                <button onclick="fetchRequestsData()" class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 shadow-sm transition-all active:scale-95">
                    <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Pending Account Registrations -->
            <div class="bg-white rounded-[32px] border border-slate-200 shadow-sm overflow-hidden flex flex-col mb-10">
                <div class="p-8 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest">Pending Account Registrations</h2>
                </div>
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Name</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Email</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Department</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Date Registered</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="accountsTableBody" class="divide-y divide-slate-50">
                            <tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading requests...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pending File Access Requests -->
            <div class="bg-white rounded-[32px] border border-slate-200 shadow-sm overflow-hidden flex flex-col mb-10">
                <div class="p-8 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-widest">Pending File Requests</h2>
                </div>
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Requester</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Target File</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Reason / Details</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">Priority</th>
                                <th class="px-8 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="filesTableBody" class="divide-y divide-slate-50">
                            <tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">Loading requests...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- LOGOUT MODAL -->
    <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                <i data-lucide="log-out" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Logout?</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans font-normal">Securely log out of the system?</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <div id="toastContainer" class="fixed top-8 right-8 z-[300] flex flex-col gap-4 w-80 font-sans"></div>

    <script src="../common.js"></script>
    <script>
        lucide.createIcons();

        document.addEventListener('DOMContentLoaded', () => {
            fetchRequestsData();
        });

        async function fetchRequestsData() {
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('animate-spin');

            try {
                const res = await fetch('../HR_Backend/HR_get_requests.php');
                const textData = await res.text();
                
                let result;
                try {
                    result = JSON.parse(textData);
                } catch (parseErr) {
                    console.error("Non-JSON Server Response:", textData);
                    showToast("Server returned invalid response format.", "error");
                    return;
                }
                
                if (result.status === 'success') {
                    renderAccountsTable(result.pending_users || []);
                    renderFilesTable(result.pending_files || []);
                    
                    const totalPending = (result.pending_users?.length || 0) + (result.pending_files?.length || 0);
                    if (typeof updateNavBadge === 'function') {
                        updateNavBadge('badge-requests', totalPending);
                    }
                } else {
                    showToast(result.message || "Failed to load data.", "error");
                }
            } catch (err) {
                console.error("Fetch Exception:", err);
                showToast("Network failure while fetching requests.", "error");
            } finally {
                if (icon) setTimeout(() => icon.classList.remove('animate-spin'), 500);
            }
        }

        function renderAccountsTable(users) {
            const tbody = document.getElementById('accountsTableBody');
            if (!users || users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No pending accounts</td></tr>';
                return;
            }

            tbody.innerHTML = users.map(user => `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-8 py-5 text-sm font-black text-slate-900 tracking-tight">${user.first_name || ''} ${user.last_name || ''}</td>
                    <td class="px-8 py-5 text-xs font-bold text-slate-500">${user.email || ''}</td>
                    <td class="px-8 py-5 text-sm font-bold text-slate-700">${user.department_name || 'Unassigned'}</td>
                    <td class="px-8 py-5 text-[11px] font-bold text-slate-400 uppercase tracking-widest">${user.created_at || '-'}</td>
                    <td class="px-8 py-5 text-right">
                        <div class="flex justify-end gap-2">
                            <button onclick="processAccount(${user.id}, 'approve')" class="px-4 py-2 bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-lg font-bold text-xs uppercase tracking-wider transition-colors shadow-sm">Approve</button>
                            <button onclick="processAccount(${user.id}, 'reject')" class="px-4 py-2 bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white rounded-lg font-bold text-xs uppercase tracking-wider transition-colors shadow-sm">Reject</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function renderFilesTable(files) {
            const tbody = document.getElementById('filesTableBody');
            if (!files || files.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-8 py-10 text-center font-black text-slate-300 uppercase text-xs">No pending file requests</td></tr>';
                return;
            }

            tbody.innerHTML = files.map(file => {
                let priorityColor = 'bg-slate-100 text-slate-600';
                if (file.priority === 'Urgent') priorityColor = 'bg-rose-100 text-rose-600';
                if (file.priority === 'High') priorityColor = 'bg-amber-100 text-amber-600';

                return `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-8 py-5 text-sm font-black text-slate-900 tracking-tight">${file.first_name || ''} ${file.last_name || ''}</td>
                    <td class="px-8 py-5 text-sm font-bold text-slate-700">${file.target_file_name || '-'}</td>
                    <td class="px-8 py-5 text-xs font-bold text-slate-500">
                        <p class="italic">"${file.reason || ''}"</p>
                        ${file.date_needed ? `<p class="text-[10px] font-bold text-slate-400 mt-1 uppercase">Needed: ${file.date_needed}</p>` : ''}
                        ${file.remarks ? `<p class="text-[10px] font-bold text-[#03acfa] mt-0.5">Remarks: ${file.remarks}</p>` : ''}
                    </td>
                    <td class="px-8 py-5">
                        <span class="text-[10px] font-black px-2 py-1 rounded uppercase tracking-widest ${priorityColor}">${file.priority || 'Low'}</span>
                    </td>
                    <td class="px-8 py-5 text-right">
                        <div class="flex justify-end gap-2">
                            <button onclick="processFileRequest(${file.id}, 'approve')" class="px-4 py-2 bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-lg font-bold text-xs uppercase tracking-wider transition-colors shadow-sm">Approve</button>
                            <button onclick="processFileRequest(${file.id}, 'deny')" class="px-4 py-2 bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white rounded-lg font-bold text-xs uppercase tracking-wider transition-colors shadow-sm">Deny</button>
                        </div>
                    </td>
                </tr>
            `}).join('');
        }

        async function processAccount(id, action) {
            const formData = new FormData();
            formData.append('request_type', 'account');
            formData.append('id', id);
            formData.append('action', action);

            try {
                const res = await fetch('../HR_Backend/HR_process_request.php', { method: 'POST', body: formData });
                const result = await res.json();
                if (result.status === 'success') {
                    showToast(`Account ${action}d successfully.`, 'success');
                    fetchRequestsData();
                } else {
                    showToast(result.message || "Operation failed.", "error");
                }
            } catch (err) {
                showToast("Action failed due to server error.", "error");
            }
        }

        async function processFileRequest(id, action) {
            const formData = new FormData();
            formData.append('request_type', 'file');
            formData.append('id', id);
            formData.append('action', action);

            try {
                const res = await fetch('../HR_Backend/HR_process_request.php', { method: 'POST', body: formData });
                const result = await res.json();
                if (result.status === 'success') {
                    showToast(`File request ${action}d.`, 'success');
                    fetchRequestsData();
                } else {
                    showToast(result.message || "Operation failed.", "error");
                }
            } catch (err) {
                showToast("Action failed due to server error.", "error");
            }
        }

        function showToast(msg, type = "success") {
            const c = document.getElementById("toastContainer");
            if (!c) return;
            const t = document.createElement("div");
            t.className = `p-4 rounded-[24px] border-l-4 shadow-xl flex items-center gap-4 animate-toast bg-white ${type === 'success' ? 'border-emerald-500 text-emerald-700' : 'border-rose-500 text-rose-700'}`;
            t.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6"></i><span class="text-[10px] font-black uppercase tracking-[2px] leading-none">${msg}</span>`;
            c.appendChild(t); lucide.createIcons();
            setTimeout(() => { t.classList.add('opacity-0', '-translate-y-4', 'transition-all', 'duration-500'); setTimeout(() => t.remove(), 500); }, 3500);
        }

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
    </script>
</body>
</html>