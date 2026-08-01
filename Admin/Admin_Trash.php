<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trash Bin | EuFile Admin</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; letter-spacing: -0.01em; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        
        .dropdown-container { max-height: 0; overflow: hidden; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .dropdown-container.show { max-height: 500px; }

        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
        }

        #bulkActionsBar { transition: all 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28); backdrop-filter: blur(16px); }
        @keyframes toast-in { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .animate-toast { animation: toast-in 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        @media print {
            #sidebar, header, .no-print { display: none !important; }
            main { padding: 0 !important; overflow: visible !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-transparent flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Admin Panel</span>
                </div>
            </div>

            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <div class="space-y-1">
                    <a href="Admin_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Dashboard</span>
                    </a>
                    <a href="Admin_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="bell" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                            <span class="font-semibold text-sm">Access Requests</span>
                        </div>
                        <span id="badge-requests" class="nav-badge hidden">0</span>
                    </a>
                    <a href="Admin_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="hard-drive" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">E-Cabinet</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records & Analytics</p>
                <div class="space-y-1">
                    <a href="Admin_Reports.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="bar-chart-3" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Reports</span>
                    </a>
                    <a href="Admin_Logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="scroll-text" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Activity Logs</span>
                    </a>
                    <a href="Admin_Archive.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="archive" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Archives</span>
                    </a>
                    <!-- ACTIVE: Trash Bin -->
                    <a href="Admin_Trash.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">Trash Bin</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <div class="space-y-1">
                    <a href="Admin_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">My Profile</span>
                    </a>
                </div>
            </div>
        </nav>

        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30 font-sans">
            <span class="font-[900] text-slate-900 uppercase">EuFile Admin</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full relative">
            
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-8 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">Trash Bin</h1>
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] font-black text-rose-500 bg-rose-50 px-3 py-1.5 rounded-lg uppercase tracking-widest">Files Scheduled for Deletion</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                    <div class="relative w-full sm:w-80">
                        <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="searchInput" onkeyup="applyFilters()" placeholder="Search deleted files..." class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all">
                    </div>

                    <div class="bg-white p-1 rounded-xl border border-slate-200 flex shadow-sm">
                        <button onclick="switchView('grid')" id="gridBtn" class="p-3 rounded-xl transition-all bg-rose-500 text-white shadow-lg"><i data-lucide="layout-grid" class="w-4 h-4"></i></button>
                        <button onclick="switchView('list')" id="listBtn" class="p-3 rounded-xl text-slate-400 hover:bg-slate-50"><i data-lucide="list" class="w-4 h-4"></i></button>
                    </div>
                    
                    <button onclick="fetchTrash()" class="p-4 bg-white border border-slate-200 text-slate-600 rounded-2xl hover:bg-slate-50 shadow-sm transition-all active:scale-95 group">
                        <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5 group-active:rotate-180 transition-transform"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 mb-12">
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm transition-all hover:border-rose-200">
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">Total Items</p>
                    <h3 id="countTotal" class="text-4xl font-black text-slate-900 leading-none">0</h3>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm transition-all hover:border-rose-200">
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">Expiring Soon</p>
                    <h3 id="nearExpiry" class="text-4xl font-black text-rose-500 leading-none">0</h3>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm transition-all hover:border-rose-200">
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">Trash Size</p>
                    <h3 id="trashSize" class="text-4xl font-black text-slate-900 leading-none tracking-tighter">0 KB</h3>
                </div>
            </div>

            <div id="gridView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-6"></div>
            
            <div id="listView" class="hidden bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-12">
                <div class="overflow-x-auto no-scrollbar">
                    <table class="w-full text-left min-w-[900px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] w-20 text-center border-b border-slate-100">
                                    <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll()" class="w-5 h-5 rounded-lg border-slate-300 text-rose-500 focus:ring-rose-500 cursor-pointer">
                                </th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Name</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Department</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Remaining</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] text-right border-b border-slate-100">Action</th>
                            </tr>
                        </thead>
                        <tbody id="listBody" class="divide-y divide-slate-50"></tbody>
                    </table>
                </div>
            </div>

            <div id="paginationContainer" class="py-10 border-t border-slate-100 flex flex-col md:flex-row items-center justify-between gap-6"></div>
        </div>

        <!-- BULK ACTIONS BAR (WITH RED DELETE BUTTON) -->
        <div id="bulkActionsBar" class="fixed bottom-10 left-1/2 -translate-x-1/2 bg-slate-900/90 text-white px-10 py-5 rounded-[32px] shadow-2xl z-[100] flex items-center gap-10 translate-y-[200%] opacity-0 border border-white/20">
            <div class="flex items-center gap-4 pr-10 border-r border-white/10">
                <div class="w-10 h-10 bg-rose-500 text-white rounded-full flex items-center justify-center font-black text-sm" id="selectedCount">0</div>
                <div class="text-left font-sans">
                    <p class="text-[10px] font-black uppercase tracking-widest text-rose-400 leading-none mb-1">Selected Items</p>
                    <p class="text-xs font-bold text-slate-300 italic">Ready for action</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <button onclick="askConfirm('restore')" class="px-8 py-3 bg-emerald-500 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest hover:bg-emerald-600 active:scale-95 transition-all shadow-lg shadow-emerald-500/20">Restore</button>
                <!-- SOLID RED DELETE BUTTON -->
                <button onclick="askConfirm('delete')" class="px-8 py-3 bg-red-700 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest hover:bg-red-800 active:scale-95 transition-all shadow-lg shadow-red-700/40">Delete</button>
                <button onclick="clearSelection()" class="px-4 py-2 text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest transition-colors">Cancel</button>
            </div>
        </div>
    </main>

    <div id="toastContainer" class="fixed top-8 right-8 z-[300] flex flex-col gap-4 w-80 font-sans"></div>

    <div id="confirmModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[400] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[48px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div id="confirmIconContainer" class="w-24 h-24 rounded-[32px] flex items-center justify-center mx-auto mb-8 shadow-inner italic transition-all">
                <i data-lucide="help-circle" class="w-12 h-12"></i>
            </div>
            <h3 id="confirmTitle" class="text-2xl font-[900] text-slate-900 mb-3 uppercase tracking-tight">Are you sure?</h3>
            <p id="confirmDesc" class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4">Please confirm this action before continuing.</p>
            <div class="flex gap-4">
                <button onclick="closeConfirmModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest">Cancel</button>
                <button id="executeBtn" class="flex-1 py-5 text-white rounded-[20px] font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 transition-all">Confirm</button>
            </div>
        </div>
    </div>
    
    <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                <i data-lucide="log-out" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Logout?</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans">Are you sure you want to log out?</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <script>
        let trashState = { items: [], filtered: [], currentPage: 1, limit: 12 };
        let departmentsMap = {}, selectedItems = new Set(), currentView = 'grid', activeAction = null;

        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
            loadDepartments().then(() => fetchTrash());
            
            document.getElementById('executeBtn').addEventListener('click', async () => {
                if(!activeAction) return;
                const items = Array.from(selectedItems).map(key => { const [type, id] = key.split('-'); return { type, id: parseInt(id) }; });
                
                try {
                    if (activeAction === 'restore') {
                        for(let item of items) {
                            const fd = new FormData();
                            fd.append('action', 'restore_trash');
                            fd.append('id', item.id);
                            fd.append('type', item.type);
                            await fetch("../Admin_Backend/Admin_cabinet_actions.php", { method: 'POST', body: fd });
                        }
                    } else if (activeAction === 'delete') {
                        const fd = new FormData();
                        fd.append('action', 'permanent_delete');
                        fd.append('items', JSON.stringify(items));
                        await fetch("../Admin_Backend/Admin_cabinet_actions.php", { method: 'POST', body: fd });
                    }

                    showToast(`Items successfully ${activeAction === 'restore' ? 'restored' : 'deleted'}.`, "success");
                    selectedItems.clear(); 
                    fetchTrash();
                } catch (e) { showToast("Something went wrong. Please try again.", "error"); }
                finally { closeConfirmModal(); }
            });
        });

        async function loadDepartments() {
            try {
                const res = await fetch("../Admin_Backend/Admin_get_reports.php");
                const result = await res.json();
                if (result.status === 'success' && result.departments) {
                    result.departments.forEach(d => departmentsMap[d.id] = d.dept_name);
                }
            } catch (e) { console.error(e); }
        }

        async function fetchTrash() {
            const icon = document.getElementById('refreshIcon');
            icon?.classList.add('animate-spin');
            try {
                const res = await fetch('../Admin_Backend/Admin_get_trash.php');
                const response = await res.json();
                
                if (response.status === 'success') {
                    trashState.items = (response.data || []).map(item => {
                        const deletedDate = new Date(item.deleted_at || Date.now());
                        const diffTime = Math.abs(Date.now() - deletedDate.getTime());
                        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                        const remaining = Math.max(0, 30 - diffDays);
                        return { ...item, days_remaining: remaining, size: parseInt(item.file_size) || 0 };
                    });
                    applyFilters();
                } else {
                    trashState.items = [];
                    applyFilters();
                }
            } catch (e) { 
                console.error(e);
                showToast("Failed to load deleted files.", "error"); 
            }
            finally { setTimeout(() => icon?.classList.remove('animate-spin'), 600); }
        }

        function render() {
            const grid = document.getElementById("gridView"), list = document.getElementById("listBody");
            const paginated = trashState.filtered.slice((trashState.currentPage-1)*trashState.limit, trashState.currentPage*trashState.limit);
            
            const totalItems = trashState.filtered.length;
            const totalSize = trashState.filtered.reduce((acc, curr) => acc + (curr.size || 0), 0);
            const expiringCount = trashState.filtered.filter(i => i.days_remaining <= 5).length;

            document.getElementById("countTotal").innerText = totalItems;
            document.getElementById("trashSize").innerText = formatSize(totalSize);
            document.getElementById("nearExpiry").innerText = expiringCount;
                    
            const bar = document.getElementById("bulkActionsBar");
            if (selectedItems.size > 0) { bar.classList.remove('translate-y-[200%]', 'opacity-0'); document.getElementById("selectedCount").innerText = selectedItems.size; }
            else { bar.classList.add('translate-y-[200%]', 'opacity-0'); }

            if (!paginated.length) {
                grid.innerHTML = `<div class="col-span-full py-40 text-center font-sans"><div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-8 text-slate-300 italic"><i data-lucide="trash" class="w-12 h-12"></i></div><p class="font-black text-slate-200 uppercase tracking-[8px] text-[11px]">No deleted files found.</p></div>`;
                list.innerHTML = `<tr><td colspan="5" class="py-20 text-center font-black text-slate-200 uppercase tracking-widest text-xs">Zero Data Entries</td></tr>`;
                lucide.createIcons(); return;
            }

            grid.innerHTML = paginated.map(item => {
                const isSelected = selectedItems.has(`${item.type}-${item.id}`);
                const color = item.days_remaining <= 5 ? 'text-rose-500' : 'text-slate-400';
                return `
                    <div class="item-card bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm relative group hover:shadow-xl transition-all cursor-pointer font-sans select-none ${isSelected ? 'border-rose-500 bg-rose-50/20' : ''}" data-id="${item.id}" data-type="${item.type}" onclick="toggleSelect('${item.id}', '${item.type}', event)">
                        <div class="check-container absolute top-5 left-5 w-7 h-7 rounded-lg border-2 flex items-center justify-center shadow-md transition-all duration-200 ease-out cursor-pointer 
                            ${isSelected ? 'bg-rose-500 border-rose-500 opacity-100 scale-100' : 'border-slate-100 bg-white opacity-0 scale-90 group-hover:opacity-100 group-hover:scale-100 group-hover:bg-rose-50 group-hover:border-rose-600'}" 
                            onclick="toggleSelect('${item.id}', '${item.type}', event)">
                            <i data-lucide="check" class="w-4 h-4 text-white"></i>
                        </div> 
                        <div class="mb-6 flex justify-center text-rose-400 transition-all">
                            <i data-lucide="${item.type === 'folder' ? 'folder' : 'file'}" class="w-16 h-16 pointer-events-none"></i>
                        </div>
                        <h4 class="text-sm font-black text-slate-900 text-center uppercase tracking-tight truncate px-2 mb-2 leading-none">${item.name}</h4>
                        <p class="text-[9px] font-[900] ${color} text-center uppercase tracking-[1px] mb-4">${item.days_remaining} Days Remaining</p>
                    </div>`;
            }).join('');

            list.innerHTML = paginated.map(item => {
                const isSelected = selectedItems.has(`${item.type}-${item.id}`);
                return `
                    <tr class="hover:bg-slate-50 transition-all group cursor-pointer ${isSelected ? 'bg-rose-50/30' : ''}" onclick="toggleSelect('${item.id}', '${item.type}', event)">
                        <td class="px-8 py-6 text-center"><input type="checkbox" onclick="event.stopPropagation(); toggleSelect('${item.id}', '${item.type}', event)" class="w-5 h-5 rounded-lg border-slate-300 text-rose-500 focus:ring-rose-500 cursor-pointer" ${isSelected ? 'checked' : ''}></td>
                        <td class="px-8 py-6 flex items-center gap-4"><i data-lucide="${item.type === 'folder' ? 'folder' : 'file'}" class="w-5 h-5 text-slate-300"></i><span class="text-sm font-black text-slate-900 uppercase tracking-tight">${item.name}</span></td>
                        <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">${departmentsMap[item.dept_id] || item.dept_name || 'General'}</td>
                        <td class="px-8 py-6 text-[10px] font-black uppercase tracking-widest text-rose-500">${item.days_remaining} Days</td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex justify-end gap-2">
                                <button onclick="event.stopPropagation(); restoreSingle(${item.id}, '${item.type}')" class="px-3 py-1.5 bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white rounded-lg font-bold text-[10px] uppercase tracking-wider transition-colors">Restore</button>
                                <button onclick="event.stopPropagation(); deleteSingle(${item.id}, '${item.type}')" class="px-3 py-1.5 bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white rounded-lg font-bold text-[10px] uppercase tracking-wider transition-colors">Delete</button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');

            lucide.createIcons(); renderPagination();
        }

        async function restoreSingle(id, type) {
            if(!confirm("Restore this item back to E-Cabinet?")) return;
            const fd = new FormData();
            fd.append('action', 'restore_trash');
            fd.append('id', id);
            fd.append('type', type);

            try {
                const res = await fetch("../Admin_Backend/Admin_cabinet_actions.php", { method: 'POST', body: fd });
                const result = await res.json();
                if(result.status === 'success') {
                    showToast("Restored successfully.", "success");
                    fetchTrash();
                } else showToast("Failed to restore.", "error");
            } catch(e) { showToast("Server error.", "error"); }
        }

        async function deleteSingle(id, type) {
            if(!confirm("Permanently delete this item?")) return;
            const fd = new FormData();
            fd.append('action', 'permanent_delete');
            fd.append('items', JSON.stringify([{ id: id, type: type }]));

            try {
                const res = await fetch("../Admin_Backend/Admin_cabinet_actions.php", { method: 'POST', body: fd });
                const result = await res.json();
                if(result.status === 'success') {
                    showToast("Permanently deleted.", "success");
                    fetchTrash();
                } else showToast("Action failed.", "error");
            } catch(e) { showToast("Server error.", "error"); }
        }

        function applyFilters() {
            const q = document.getElementById("searchInput").value.toLowerCase();
            trashState.filtered = trashState.items.filter(i => i.name.toLowerCase().includes(q));
            trashState.currentPage = 1; 
            render();
        }

        function askConfirm(action) {
            activeAction = action;
            const m = document.getElementById('confirmModal'), i = document.getElementById('confirmIconContainer'), b = document.getElementById('executeBtn');
            const color = action === 'restore' ? 'emerald' : 'rose';
            i.className = `w-24 h-24 bg-${color}-50 text-${color}-500 rounded-[32px] flex items-center justify-center mx-auto mb-8 shadow-inner`;
            b.className = `flex-1 py-5 bg-${color === 'emerald' ? 'emerald-500' : 'rose-600'} text-white rounded-[20px] font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 transition-all`;
            document.getElementById('confirmTitle').innerText = action === 'restore' ? "Confirm Restore" : "Confirm Delete";
            document.getElementById('confirmDesc').innerText = `You are about to ${action} ${selectedItems.size} selected item(s).`;
            m.classList.remove('hidden'); m.classList.add('flex');
            lucide.createIcons();
        }

        function switchView(m) {
            currentView = m;
            document.getElementById('gridView').classList.toggle('hidden', m !== 'grid');
            document.getElementById('listView').classList.toggle('hidden', m !== 'list');
            document.getElementById('gridBtn').className = m === 'grid' ? 'p-3 rounded-xl bg-rose-500 text-white shadow-lg' : 'p-3 rounded-xl text-slate-400 hover:bg-slate-50';
            document.getElementById('listBtn').className = m === 'list' ? 'p-3 rounded-xl bg-rose-500 text-white shadow-lg' : 'p-3 rounded-xl text-slate-400 hover:bg-slate-50';
            render();
        }

        function toggleSelect(id, type, e) { e.stopPropagation(); const key = `${type}-${id}`; selectedItems.has(key) ? selectedItems.delete(key) : selectedItems.add(key); render(); }
        
        function toggleSelectAll() {
            const all = document.getElementById('selectAllCheckbox').checked;
            trashState.filtered.forEach(i => all ? selectedItems.add(`${i.type}-${i.id}`) : selectedItems.delete(`${i.type}-${i.id}`));
            render();
        }

        function changePage(d) { trashState.currentPage += d; render(); }
        function clearSelection() { selectedItems.clear(); render(); }
        function closeConfirmModal() { document.getElementById('confirmModal').classList.add('hidden'); document.getElementById('confirmModal').classList.remove('flex'); }

        function formatSize(bytes) {
            if (!bytes) return "0 KB";
            const kb = bytes / 1024;
            if (kb < 1024) return kb.toFixed(1) + ' KB';
            const mb = kb / 1024;
            if (mb < 1024) return mb.toFixed(1) + ' MB';
            return (mb / 1024).toFixed(1) + ' GB';
        }

        function showToast(message, type = "success") {
            const container = document.getElementById("toastContainer");
            const toast = document.createElement("div");
            const styles = { success: 'bg-white border-emerald-500 text-emerald-700', error: 'bg-white border-rose-500 text-rose-700' };
            toast.className = `p-4 rounded-[24px] border-l-4 shadow-xl flex items-center gap-4 animate-toast ${styles[type] || styles.success} font-sans`;
            toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6 shrink-0"></i><span class="text-[10px] font-black uppercase tracking-[2px] leading-none">${message}</span>`;
            container.appendChild(toast); lucide.createIcons();
            setTimeout(() => { toast.classList.add('opacity-0', '-translate-y-4', 'transition-all', 'duration-500'); setTimeout(() => toast.remove(), 500); }, 3500);
        }

        function renderPagination() {
            const container = document.getElementById("paginationContainer"), total = trashState.filtered.length, totalPages = Math.ceil(total / trashState.limit);
            if (!total) { container.innerHTML = ""; return; }
            container.innerHTML = `<p class="text-[11px] font-black text-slate-400 uppercase tracking-[2px]">Index Page ${trashState.currentPage} of ${totalPages}</p>
                <div class="flex gap-2">
                    <button class="p-4 bg-white border border-slate-200 rounded-2xl active:scale-90 shadow-sm" onclick="changePage(-1)" ${trashState.currentPage === 1 ? 'disabled opacity-30' : ''}><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button class="p-4 bg-white border border-slate-200 rounded-2xl active:scale-90 shadow-sm" onclick="changePage(1)" ${trashState.currentPage === totalPages ? 'disabled opacity-30' : ''}><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                </div>`;
            lucide.createIcons();
        }
    </script>
    <script src="../common.js"></script>
</body>
</html>