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
    <title>Trash Bin | EuFile HR</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
        }
        #bulkActionsBar { transition: all 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28); backdrop-filter: blur(12px); }
        @keyframes toast-in { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .animate-toast { animation: toast-in 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">

        <!-- Logo -->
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

        <!-- Navigation -->
        <nav class="flex-1 px-4 space-y-8 pt-4">

            <!-- Workspace -->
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

                <a href="HR_Requests.php" data-nav="requests" class="nav-link flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Access Requests</span>
                    </div>
                    <span id="badge-requests" class="nav-badge hidden">0</span>
                </a>

                <a href="HR_Ecabinet.php" data-nav="ecabinet" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Shared E-Cabinet</span>
                </a>
            </div>

            <!-- Records -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records</p>

                <a href="HR_Archive.php" data-nav="archives" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="archive-restore" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Archives</span>
                </a>

                <!-- ACTIVE: Trash Bin Link -->
                <a href="HR_Trash.php" data-nav="trash" class="nav-link flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                    <span class="font-semibold text-sm">Trash Bin</span>
                </a>
            </div>

            <!-- Account -->
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>

                <a href="HR_Profile.php" data-nav="profile" class="nav-link flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">My Profile</span>
                </a>
            </div>

        </nav>

        <!-- Logout -->
        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Log Out
            </button>
        </div>

    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase tracking-tighter">EuFile HR</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full relative">
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-8 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">Trash Bin</h1>
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] font-black text-rose-500 bg-rose-50 px-3 py-1.5 rounded-lg uppercase tracking-widest">Deleted items storage</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div class="bg-white p-1 rounded-xl border border-slate-200 flex shadow-sm">
                        <button onclick="switchView('grid')" id="gridBtn" class="p-3 rounded-xl transition-all bg-[#03acfa] text-white shadow-lg shadow-indigo-500/20"><i data-lucide="layout-grid" class="w-4 h-4"></i></button>
                        <button onclick="switchView('list')" id="listBtn" class="p-3 rounded-xl text-slate-400 hover:bg-slate-50"><i data-lucide="list" class="w-4 h-4"></i></button>
                    </div>
                    <div class="relative flex-1 min-w-[180px] sm:flex-none sm:w-80">
                        <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="searchInput" onkeyup="applyFilters()" placeholder="Search trash" class="w-full pl-11 pr-4 py-4 bg-white border border-slate-200 rounded-2xl text-sm font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm">
                    </div>
                    <button onclick="fetchTrash()" class="p-4 bg-white border border-slate-200 text-slate-600 rounded-2xl hover:bg-slate-50 shadow-sm transition-all active:scale-95">
                        <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm transition-all hover:border-[#03acfa]/30">
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3 text-center sm:text-left">Trashed Items</p>
                    <h3 id="countTotal" class="text-4xl font-black text-slate-900 leading-none text-center sm:text-left">0</h3>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm transition-all hover:border-[#03acfa]/30 text-center sm:text-left">
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">Trashed Files</p>
                    <h3 id="deptFiles" class="text-4xl font-black text-rose-500 leading-none">0</h3>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-200 shadow-sm transition-all hover:border-[#03acfa]/30 text-center sm:text-left">
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">Pending Clean Storage</p>
                    <h3 id="deptStorage" class="text-4xl font-black text-amber-500 leading-none tracking-tighter">0 KB</h3>
                </div>
            </div>

            <div id="gridView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-6"></div>
            
            <div id="listView" class="hidden bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-12">
                <div class="overflow-x-auto no-scrollbar">
                    <table class="w-full text-left min-w-[900px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] w-20 text-center">
                                    <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll()" class="w-5 h-5 rounded-lg border-slate-300 text-[#03acfa] focus:ring-[#03acfa] cursor-pointer">
                                </th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px]">Item Name</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px]">Type</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px]">Deleted Date</th>
                            </tr>
                        </thead>
                        <tbody id="listBody" class="divide-y divide-slate-50"></tbody>
                    </table>
                </div>
            </div>

            <div id="paginationContainer" class="py-10 border-t border-slate-100 flex flex-col md:flex-row items-center justify-between gap-6"></div>
        </div>

        <div id="bulkActionsBar" class="fixed bottom-10 left-1/2 -translate-x-1/2 bg-slate-900/90 text-white px-10 py-5 rounded-[32px] shadow-2xl z-[100] flex items-center gap-10 translate-y-[200%] opacity-0 border border-white/20">
            <div class="flex items-center gap-4 pr-10 border-r border-white/10">
                <div class="w-10 h-10 bg-[#03acfa] text-white rounded-full flex items-center justify-center font-black text-sm" id="selectedCount">0</div>
                <div class="text-left font-sans">
                    <p class="text-[10px] font-black uppercase tracking-widest text-[#03acfa]">Batch Protocol</p>
                    <p class="text-xs font-bold text-slate-300 italic">Manage Selection</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <button onclick="askConfirm('restore')" class="px-8 py-3 bg-emerald-500 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest hover:bg-emerald-600 transition-all active:scale-95 shadow-lg shadow-emerald-500/20">Restore</button>
                <button onclick="askConfirm('delete_perm')" class="px-8 py-3 bg-rose-500 text-white rounded-2xl text-[11px] font-black uppercase tracking-widest hover:bg-rose-600 transition-all active:scale-95 shadow-lg shadow-rose-500/20">Delete</button>
                <button onclick="clearSelection()" class="px-4 py-2 text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest transition-colors font-sans">Cancel</button>
            </div>
        </div>
    </main>

    <div id="toastContainer" class="fixed top-8 right-8 z-[300] flex flex-col gap-4 w-80 font-sans"></div>

    <div id="confirmModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[400] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[48px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div id="confirmIconContainer" class="w-24 h-24 rounded-[32px] flex items-center justify-center mx-auto mb-8 shadow-inner italic transition-all">
                <i data-lucide="help-circle" class="w-12 h-12"></i>
            </div>
            <h3 id="confirmTitle" class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Are you sure?</h3>
            <p id="confirmDesc" class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans font-normal">Confirm action for selected items.</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeConfirmModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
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
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans font-normal">Securely log out of the system?</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <script src="../common.js"></script>
    <script>
        lucide.createIcons();
        let trashState = { items: [], filtered: [], currentPage: 1, limit: 12 };
        let selectedItems = new Set(), currentView = 'grid', activeAction = null;

        document.addEventListener('DOMContentLoaded', () => {
            fetchTrash();

            document.getElementById('executeBtn').addEventListener('click', async () => {
                if(!activeAction) return;
                const items = Array.from(selectedItems).map(key => { 
                    const [type, id] = key.split('-'); 
                    return { type, id: parseInt(id) }; 
                });

                if (items.length === 0) {
                    showToast("No items selected.", "error");
                    closeConfirmModal();
                    return;
                }
                
                const fd = new FormData();
                fd.append("action", activeAction);
                fd.append("items", JSON.stringify(items));
                
                try {
                    const res = await fetch('../HR_Backend/HR_trash_actions.php', { method: 'POST', body: fd });
                    const resText = await res.text();
                    let result;
                    try {
                        result = JSON.parse(resText);
                    } catch (parseErr) {
                        showToast("Server error during action execution.", "error");
                        closeConfirmModal();
                        return;
                    }
                    
                    if (result.status === 'success') {
                        showToast(`Items successfully ${activeAction === 'restore' ? 'restored' : 'deleted'}`, "success");
                        selectedItems.clear(); 
                        fetchTrash(); 
                    } else {
                        showToast("Action failed: " + (result.message || "Unknown error"), "error");
                    }
                } catch (e) { 
                    showToast("System error", "error"); 
                }
                finally { closeConfirmModal(); }
            });
        });

        async function fetchTrash() {
            const icon = document.getElementById('refreshIcon');
            icon?.classList.add('animate-spin');
            try {
                const res = await fetch('../HR_Backend/HR_get_trash.php');
                const data = await res.json();
                
                if (data.status === 'success' && Array.isArray(data.trashed_items)) {
                    trashState.items = data.trashed_items;
                } else if (Array.isArray(data)) {
                    trashState.items = data;
                } else {
                    trashState.items = [];
                }
                
                applyFilters();
            } catch (e) { 
                trashState.items = [];
                applyFilters();
                showToast("System fetch failed", "error"); 
            }
            finally { setTimeout(() => icon?.classList.remove('animate-spin'), 600); }
        }

        function applyFilters() {
            const q = document.getElementById("searchInput").value.toLowerCase();
            trashState.filtered = trashState.items.filter(i => (i.display_name || i.name || "").toLowerCase().includes(q));
            trashState.currentPage = 1; render();
        }

        function render() {
            const grid = document.getElementById("gridView"), list = document.getElementById("listBody");
            const paginated = trashState.filtered.slice((trashState.currentPage-1)*trashState.limit, trashState.currentPage*trashState.limit);
            
            const totalSize = trashState.filtered.reduce((acc, curr) => acc + (parseInt(curr.file_size || curr.size) || 0), 0);
            
            document.getElementById("countTotal").innerText = trashState.filtered.length;
            document.getElementById("deptFiles").innerText = trashState.filtered.filter(i => i.type === 'file').length;
            document.getElementById("deptStorage").innerText = formatSize(totalSize);
                    
            const bar = document.getElementById("bulkActionsBar");
            if (selectedItems.size > 0) { bar.classList.remove('translate-y-[200%]', 'opacity-0'); document.getElementById("selectedCount").innerText = selectedItems.size; }
            else { bar.classList.add('translate-y-[200%]', 'opacity-0'); }

            if (!paginated.length) {
                const empty = `<div class="col-span-full py-40 text-center"><div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-8 text-slate-300 italic"><i data-lucide="trash-2" class="w-12 h-12"></i></div><p class="font-black text-slate-200 uppercase tracking-[8px] text-[11px]">Trash Bin Empty</p></div>`;
                grid.innerHTML = empty; list.innerHTML = `<tr><td colspan="4" class="py-24 text-center font-black text-slate-300 uppercase tracking-widest text-xs">No Trash Found</td></tr>`;
                lucide.createIcons(); return;
            }

            grid.innerHTML = paginated.map(item => {
                const name = item.display_name || item.name;
                const isSelected = selectedItems.has(`${item.type}-${item.id}`);
                return `
                    <div class="item-card bg-white p-10 rounded-[32px] border border-slate-200 shadow-sm relative group hover:shadow-xl hover:border-rose-400/30 transition-all cursor-pointer select-none font-sans ${isSelected ? 'border-rose-500 bg-rose-50/20' : ''}" data-id="${item.id}" data-type="${item.type}" onclick="toggleSelect('${item.id}', '${item.type}', event)">
                        <div class="absolute top-5 left-5 w-7 h-7 rounded-lg border-2 flex items-center justify-center shadow-md transition-all duration-200 ease-out cursor-pointer 
                            ${isSelected ? 'bg-rose-500 border-rose-500 opacity-100 scale-100' : 'border-slate-100 bg-white opacity-0 scale-90 group-hover:opacity-100 group-hover:scale-100 group-hover:bg-rose-50 group-hover:border-rose-600'}" 
                            onclick="toggleSelect('${item.id}', '${item.type}', event)">
                            <i data-lucide="check" class="w-4 h-4 text-white"></i>
                        </div>
                        <div class="mb-6 flex justify-center text-rose-500 opacity-80 group-hover:scale-110 transition-all">
                            <i data-lucide="${item.type === 'folder' ? 'folder' : 'file-text'}" class="w-16 h-16 pointer-events-none"></i>
                        </div>
                        <h4 class="text-xs font-black text-slate-900 text-center uppercase tracking-tight truncate px-2 mb-2 leading-none font-sans">${name}</h4>
                    </div>`;
            }).join('');

            list.innerHTML = paginated.map(item => {
                const name = item.display_name || item.name;
                const isSelected = selectedItems.has(`${item.type}-${item.id}`);
                const ext = item.type === 'file' ? name.split('.').pop().toLowerCase() : 'dir';
                const date = item.deleted_at || item.date || '-';
                
                return `
                    <tr class="hover:bg-slate-50 transition-all group cursor-pointer ${isSelected ? 'bg-rose-50/30' : ''}" onclick="toggleSelect('${item.id}', '${item.type}', event)">
                        <td class="px-8 py-6 text-center"><input type="checkbox" class="w-5 h-5 rounded-lg border-slate-300 text-[#03acfa] focus:ring-[#03acfa]" ${isSelected ? 'checked' : ''} onclick="event.stopPropagation(); toggleSelect('${item.id}', '${item.type}', event)"></td>
                        <td class="px-8 py-6 flex items-center gap-4"><i data-lucide="${item.type === 'folder' ? 'folder' : 'file'}" class="w-5 h-5 text-slate-300 group-hover:text-rose-500 transition-colors"></i><span class="text-sm font-bold text-slate-900 uppercase tracking-tight font-sans">${name}</span></td>
                        <td class="px-8 py-6 text-[9px] font-black bg-slate-100 text-slate-500 rounded-lg uppercase tracking-widest text-center italic">${ext}</td>
                        <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest font-sans">${date}</td>
                    </tr>`;
            }).join('');

            lucide.createIcons(); renderPagination();
        }

        function askConfirm(action) {
            activeAction = action;
            const m = document.getElementById('confirmModal'), i = document.getElementById('confirmIconContainer'), b = document.getElementById('executeBtn');
            const isRestore = action === 'restore';
            const color = isRestore ? 'emerald' : 'rose';
            
            i.className = `w-24 h-24 bg-${color}-50 text-${color}-500 rounded-[32px] flex items-center justify-center mx-auto mb-8 shadow-inner`;
            b.className = `flex-1 py-5 bg-${color}-500 text-white rounded-[20px] font-black text-xs uppercase tracking-widest shadow-xl shadow-${color}-500/20 active:scale-95 transition-all`;
            
            document.getElementById('confirmTitle').innerText = isRestore ? "Confirm Restore" : "Delete Permanently";
            document.getElementById('confirmDesc').innerText = isRestore ? "Restore selected items back to workspace?" : "This operation cannot be undone. Delete selected items permanently?";
            
            m.classList.remove('hidden'); m.classList.add('flex');
            lucide.createIcons();
        }

        function renderPagination() {
            const container = document.getElementById("paginationContainer"), total = trashState.filtered.length, totalPages = Math.ceil(total / trashState.limit);
            if (!total) { container.innerHTML = ""; return; }
            container.innerHTML = `<p class="text-[11px] font-black text-slate-400 uppercase tracking-[2px]">Page ${trashState.currentPage} of ${totalPages}</p>
                <div class="flex gap-2">
                    <button class="p-4 bg-white border border-slate-200 rounded-2xl active:scale-90 shadow-sm" onclick="changePage(-1)" ${trashState.currentPage === 1 ? 'disabled opacity-30' : ''}><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                    <button class="p-4 bg-white border border-slate-200 rounded-2xl active:scale-90 shadow-sm" onclick="changePage(1)" ${trashState.currentPage === totalPages ? 'disabled opacity-30' : ''}><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                </div>`;
            lucide.createIcons();
        }

        function switchView(m) {
            currentView = m;
            document.getElementById('gridView').classList.toggle('hidden', m !== 'grid');
            document.getElementById('listView').classList.toggle('hidden', m !== 'list');
            document.getElementById('gridBtn').className = m === 'grid' ? 'p-3 rounded-xl bg-[#03acfa] text-white shadow-lg' : 'p-3 rounded-xl text-slate-400 hover:bg-slate-50';
            document.getElementById('listBtn').className = m === 'list' ? 'p-3 rounded-xl bg-[#03acfa] text-white shadow-lg' : 'p-3 rounded-xl text-slate-400 hover:bg-slate-50';
            render();
        }

        function formatSize(bytes) {
            if (!bytes) return "0 KB";
            const kb = bytes / 1024;
            return kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb.toFixed(0) + ' KB';
        }

        function toggleSelect(id, type, e) { e.stopPropagation(); const key = `${type}-${id}`; selectedItems.has(key) ? selectedItems.delete(key) : selectedItems.add(key); render(); }
        function toggleSelectAll() { const all = document.getElementById('selectAllCheckbox').checked; trashState.filtered.forEach(i => { const key = `${i.type}-${i.id}`; all ? selectedItems.add(key) : selectedItems.delete(key); }); render(); }
        function changePage(d) { trashState.currentPage += d; render(); }
        function clearSelection() { selectedItems.clear(); render(); }
        function closeConfirmModal() { document.getElementById('confirmModal').classList.add('hidden'); document.getElementById('confirmModal').classList.remove('flex'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
    </script>
</body>
</html>