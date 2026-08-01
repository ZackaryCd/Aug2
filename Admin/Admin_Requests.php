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
    <title>Access Requests | EuFile Admin</title>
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
        #bulkActionsBar { transition: all 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28); backdrop-filter: blur(12px); }
        @keyframes toast-in { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .animate-toast { animation: toast-in 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        
        .custom-checkbox {
            appearance: none;
            -webkit-appearance: none;
            position: relative;
            background-color: white;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .custom-checkbox:hover { border-color: #03acfa; }
        .custom-checkbox:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(3, 172, 250, 0.15); }
        .custom-checkbox:checked { background-color: #10b981; border-color: #10b981; }
        .custom-checkbox:checked::after {
            content: '';
            position: absolute; left: 50%; top: 42%;
            width: 5px; height: 9px;
            border: solid white; border-width: 0 2px 2px 0;
            transform: translate(-50%, -50%) rotate(45deg);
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
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <div class="space-y-1">
                    <a href="Admin_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
                        <span class="font-semibold text-sm">Dashboard</span>
                    </a>

                    <a href="Admin_Requests.php" class="flex items-center justify-between px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="bell" class="w-5 h-5"></i>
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
                    <a href="Admin_Trash.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="trash-2" class="w-5 h-5 group-hover:text-[#03acfa]"></i>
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
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile Admin</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full relative">
            
            <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-8 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-2 uppercase leading-none">Access Requests</h1>
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] font-black text-[#03acfa] bg-[#03acfa]/10 px-3 py-1.5 rounded-lg uppercase tracking-widest">Admin Oversight & Management</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div class="bg-white p-1 rounded-xl border border-slate-200 flex shadow-sm">
                        <button onclick="switchView('list')" id="view-list" class="p-2 rounded-lg transition-all bg-[#03acfa] text-white"><i data-lucide="list" class="w-4 h-4"></i></button>
                        <button onclick="switchView('grid')" id="view-grid" class="p-2 rounded-lg transition-all text-slate-400 hover:text-slate-900"><i data-lucide="layout-grid" class="w-4 h-4"></i></button>
                    </div>

                    <select id="statusFilter" onchange="applyFilters()" class="px-5 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold outline-none text-slate-600 focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm appearance-none cursor-pointer">
                        <option value="all">All Status</option>
                        <option value="pending" selected>Pending</option>
                        <option value="approved">Approved</option>
                        <option value="denied">Denied</option>
                        <option value="expired">Expired</option>
                    </select>

                    <select id="priorityFilter" onchange="applyFilters()" class="px-5 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold outline-none text-slate-600 focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm appearance-none cursor-pointer">
                        <option value="all">All Priorities</option>
                        <option value="Urgent">Urgent</option>
                        <option value="High">High</option>
                        <option value="Medium">Medium</option>
                        <option value="Low">Low</option>
                    </select>

                    <div class="relative w-full sm:w-64">
                        <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="staffSearch" onkeyup="applyFilters()" placeholder="Search employee or file..." class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm">
                    </div>
                    
                    <button onclick="renderRequests()" class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 transition-all active:scale-95 shadow-sm">
                        <i id="refreshIcon" data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- QUICK STATS CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-amber-500 uppercase tracking-widest mb-1">Pending Requests</p>
                        <h3 id="statPending" class="text-3xl font-black text-slate-900 leading-none">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center">
                        <i data-lucide="clock" class="w-6 h-6"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-emerald-500 uppercase tracking-widest mb-1">Approved Grants</p>
                        <h3 id="statApproved" class="text-3xl font-black text-slate-900 leading-none">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-500 rounded-2xl flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-6 h-6"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Denied Requests</p>
                        <h3 id="statDenied" class="text-3xl font-black text-slate-900 leading-none">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-slate-100 text-slate-500 rounded-2xl flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-6 h-6"></i>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[28px] border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-rose-500 uppercase tracking-widest mb-1">Expired Access</p>
                        <h3 id="statExpired" class="text-3xl font-black text-slate-900 leading-none">0</h3>
                    </div>
                    <div class="w-12 h-12 bg-rose-50 text-rose-500 rounded-2xl flex items-center justify-center">
                        <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>

            <!-- TABLE VIEW -->
            <div id="listViewContainer" class="bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-12">
                <div class="overflow-x-auto no-scrollbar">
                    <table class="w-full text-left min-w-[1000px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest w-20 text-center">
                                    <input type="checkbox" id="selectAll" onclick="toggleAll()" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300 cursor-pointer transition-all">
                                </th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Requested By</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Requested File</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Priority</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Department Review</th>
                                <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Admin Actions</th>
                            </tr>
                        </thead>
                        <tbody id="requestsTableBody" class="divide-y divide-slate-50"></tbody>
                    </table>
                </div>
            </div>

            <!-- GRID VIEW -->
            <div id="gridViewContainer" class="hidden grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6 mb-12"></div>
            <div id="paginationContainer" class="flex justify-between items-center w-full py-6 px-4"></div>
        </div>

        <!-- BULK ACTIONS BAR -->
        <div id="bulkActionsBar" class="fixed bottom-10 left-1/2 -translate-x-1/2 bg-slate-900 text-white px-8 py-4 rounded-[28px] shadow-2xl z-[100] flex items-center gap-8 translate-y-[200%] opacity-0 border border-white/10">
            <div class="flex items-center gap-3 pr-8 border-r border-white/10">
                <div id="selectedCount" class="w-8 h-8 rounded-full bg-[#03acfa] flex items-center justify-center font-black text-xs text-white shadow-lg">0</div>
                <div class="flex flex-col leading-none">
                    <span class="text-[10px] uppercase tracking-[2px] font-black text-[#03acfa]">Selected Items</span>
                    <span id="selectedText" class="text-xs font-semibold text-slate-200">Request File Selected</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button id="bulkApproveBtn" onclick="bulkAction('approved')" class="px-6 py-2.5 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-emerald-600 shadow-lg shadow-emerald-500/20 transition-all">Approve</button>
                <button id="bulkDenyBtn" onclick="bulkAction('denied')" class="px-6 py-2.5 bg-slate-800 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-900 shadow-lg shadow-slate-800/20 transition-all">Deny</button>
                <button id="bulkDeleteBtn" onclick="bulkAction('delete')" class="px-6 py-2.5 bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-rose-600 shadow-lg shadow-rose-500/20 transition-all">Delete</button>
                <button onclick="clearSelection()" class="px-4 py-2 text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest transition-colors">Cancel</button>
            </div>
        </div>
    </main>

    <!-- REQUEST DETAIL MODAL (UPDATED WITH DATE NEEDED & REMARKS) -->
    <div id="detailModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-8 w-full max-w-lg shadow-2xl">
            <div class="flex justify-between items-center mb-6 border-b border-slate-100 pb-4">
                <h3 class="text-xl font-black text-slate-900 uppercase tracking-tight">Request Details</h3>
                <button onclick="closeModal('detailModal')" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Requester</p>
                        <p id="detName" class="text-sm font-black text-slate-900 mt-1 uppercase"></p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Priority</p>
                        <p id="detPriority" class="text-sm font-black text-slate-900 mt-1 uppercase"></p>
                    </div>
                </div>
                <div class="bg-slate-50 p-4 rounded-2xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Email Address</p>
                    <p id="detEmail" class="text-xs font-bold text-slate-700 mt-1"></p>
                </div>
                <div class="bg-slate-50 p-4 rounded-2xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Target Document</p>
                    <p id="detFile" class="text-sm font-bold text-[#03acfa] mt-1"></p>
                </div>
                <div class="bg-slate-50 p-4 rounded-2xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Reason for Access</p>
                    <p id="detReason" class="text-xs font-medium text-slate-600 italic mt-1 leading-relaxed"></p>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Date Needed</p>
                        <p id="detDateNeeded" class="text-xs font-bold text-slate-700 mt-1 uppercase"></p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Request Date</p>
                        <p id="detDate" class="text-xs font-bold text-slate-700 mt-1 uppercase"></p>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-2xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Remarks</p>
                    <p id="detRemarks" class="text-xs font-medium text-slate-600 italic mt-1 leading-relaxed"></p>
                </div>
            </div>
            <div class="mt-8">
                <button onclick="closeModal('detailModal')" class="w-full py-4 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg hover:bg-slate-800 transition-all">Close</button>
            </div>
        </div>
    </div>

    <!-- CONFIRMATION & EXPIRY MODAL -->
    <div id="confirmModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[400] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div id="confirmIconContainer" class="w-20 h-20 rounded-3xl flex items-center justify-center mx-auto mb-8 shadow-inner italic">
                <i data-lucide="help-circle" class="w-10 h-10"></i>
            </div>
            <h3 id="confirmTitle" class="text-2xl font-black text-slate-900 mb-8 uppercase tracking-tight font-sans">Are you sure?</h3>
            <div id="expiryContainer" class="hidden mb-8 text-left">
                <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Grant Access Until (Optional)</label>
                <input type="datetime-local" id="expiry_date" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#03acfa] focus:ring-4 focus:ring-[#03acfa]/10 outline-none transition-all font-semibold text-sm">
            </div>
            <div class="flex gap-4 font-sans">
                <button onclick="closeConfirmModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest">Cancel</button>
                <button id="executeBtn" class="flex-1 py-5 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 transition-all">Confirm</button>
            </div>
        </div>
    </div>

    <!-- LOGOUT MODAL -->
    <div id="logoutModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[9999] hidden items-center justify-center p-4">
        <div class="bg-white rounded-[40px] p-12 w-full max-w-sm text-center shadow-2xl animate-toast my-auto">
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic">
                <i data-lucide="log-out" class="w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-900 mb-3 uppercase tracking-tight font-sans">Logout?</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans">Are you sure you want to securely log out of the system?</p>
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
        let requestItems = [], filteredItems = [], currentPage = 1, selectedItems = new Set();
        let viewMode = 'list'; 
        const itemsPerPage = 10;

        document.addEventListener('DOMContentLoaded', () => {
            renderRequests();
        });

        async function renderRequests() {
            const refreshIcon = document.getElementById('refreshIcon');
            refreshIcon?.classList.add('animate-spin');
            try {
                const res = await fetch('../Admin_Backend/Admin_get_requests.php');
                const result = await res.json();

                if (result.status === 'success' && Array.isArray(result.requests)) {
                    requestItems = result.requests;
                } else {
                    requestItems = [];
                }
                
                updateQuickStats();
                applyFilters();
            } catch (err) { 
                showToast("Failed to fetch records", "error"); 
            } finally { 
                setTimeout(() => refreshIcon?.classList.remove('animate-spin'), 600); 
            }
        }

        function updateQuickStats() {
            const pending = requestItems.filter(r => (r.status || '').toLowerCase() === 'pending').length;
            const approved = requestItems.filter(r => (r.status || '').toLowerCase() === 'approved' && r.current_status !== 'Expired').length;
            const denied = requestItems.filter(r => (r.status || '').toLowerCase() === 'denied').length;
            const expired = requestItems.filter(r => r.current_status === 'Expired').length;

            document.getElementById('statPending').innerText = pending;
            document.getElementById('statApproved').innerText = approved;
            document.getElementById('statDenied').innerText = denied;
            document.getElementById('statExpired').innerText = expired;

            if (typeof updateNavBadge === "function") updateNavBadge('badge-requests', pending);
        }

        function openDetailModal(id) {
            const req = requestItems.find(r => Number(r.id) === Number(id));
            if (!req) return;

            document.getElementById('detName').innerText = `${req.first_name || ''} ${req.last_name || ''}`;
            document.getElementById('detEmail').innerText = req.email || 'N/A';
            document.getElementById('detPriority').innerText = req.priority || 'Low';
            document.getElementById('detFile').innerText = req.target_file_name || req.folder || 'Unspecified File';
            document.getElementById('detReason').innerText = req.reason || 'No reason provided.';
            document.getElementById('detDateNeeded').innerText = req.date_needed ? req.date_needed : 'N/A';
            document.getElementById('detDate').innerText = req.request_date ? new Date(req.request_date).toLocaleString() : '-';
            document.getElementById('detRemarks').innerText = req.remarks ? req.remarks : 'None';

            openModal('detailModal');
        }

        function switchView(mode) {
            viewMode = mode;
            document.getElementById('listViewContainer').classList.toggle('hidden', mode !== 'list');
            document.getElementById('gridViewContainer').classList.toggle('hidden', mode !== 'grid');
            
            document.getElementById('view-list').className = mode === 'list' ? 'p-2 rounded-lg transition-all bg-[#03acfa] text-white shadow-md' : 'p-2 rounded-lg transition-all text-slate-400 hover:text-slate-900';
            document.getElementById('view-grid').className = mode === 'grid' ? 'p-2 rounded-lg transition-all bg-[#03acfa] text-white shadow-md' : 'p-2 rounded-lg transition-all text-slate-400 hover:text-slate-900';
            
            renderTable(); renderGrid();
        }

        function renderTable() {
            const tableBody = document.getElementById('requestsTableBody');
            const paginated = filteredItems.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage);
            
            if (!paginated.length) {
                tableBody.innerHTML = `<tr><td colspan="6" class="p-24 text-center font-black text-slate-200 uppercase tracking-widest text-xs">No records found</td></tr>`;
                renderPagination(1);
                return;
            }

            tableBody.innerHTML = paginated.map(req => {
                const isSelected = selectedItems.has(Number(req.id));
                const isPending = (req.status || '').toLowerCase() === 'pending';
                const isExpired = req.current_status === 'Expired';
                
                let badgeClass = 'bg-amber-100 text-amber-600'; 
                let statusText = req.status || 'Pending';

                if (isExpired) {
                    badgeClass = 'bg-rose-100 text-rose-600';
                    statusText = 'Expired';
                } else if ((req.status || '').toLowerCase() === 'approved') {
                    badgeClass = 'bg-emerald-100 text-emerald-600';
                } else if ((req.status || '').toLowerCase() === 'denied') {
                    badgeClass = 'bg-slate-100 text-slate-500';
                }

                let priorityClass = 'bg-slate-100 text-slate-600';
                if (req.priority === 'Urgent') priorityClass = 'bg-rose-100 text-rose-600';
                if (req.priority === 'High') priorityClass = 'bg-amber-100 text-amber-600';

                const tlName = req.tl_name ? req.tl_name : 'Team Leader';
                
                let deptReviewBadge = '';
                if ((req.status || '').toLowerCase() === 'approved') {
                    deptReviewBadge = `<span class="text-[9px] font-black text-emerald-600 bg-emerald-50 px-2 py-1 rounded-md uppercase border border-emerald-200">Approved by Admin</span>`;
                } else if ((req.status || '').toLowerCase() === 'denied') {
                    deptReviewBadge = `<span class="text-[9px] font-black text-rose-600 bg-rose-50 px-2 py-1 rounded-md uppercase border border-rose-200">Denied by Admin</span>`;
                } else if (req.tl_status === 'endorsed') {
                    deptReviewBadge = `<span class="text-[9px] font-black text-[#03acfa] bg-[#03acfa]/10 px-2 py-1 rounded-md uppercase border border-[#03acfa]/20">Endorsed by TL ${tlName}</span>`;
                } else if (req.tl_status === 'declined') {
                    deptReviewBadge = `<span class="text-[9px] font-black text-rose-600 bg-rose-50 px-2 py-1 rounded-md uppercase border border-rose-200" title="Reason: ${req.tl_comment || 'No reason'}">Declined by TL ${tlName}</span>`;
                } else {
                    deptReviewBadge = `<span class="text-[9px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded-md uppercase border border-slate-200">Pending Review</span>`;
                }

                let adminActions = '';
                if (isPending) {
                    adminActions = `
                        <div class="flex justify-end gap-3 action-btns">
                            <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'approved')" class="w-11 h-11 bg-emerald-500 text-white rounded-xl flex items-center justify-center shadow-md hover:bg-emerald-600 transition-all active:scale-95" title="Direct Approve"><i data-lucide="check" class="w-5 h-5"></i></button>
                            <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'denied')" class="w-11 h-11 bg-white border-2 border-slate-100 text-slate-400 rounded-xl flex items-center justify-center shadow-sm hover:border-rose-100 hover:text-rose-500 hover:bg-rose-50 transition-all active:scale-95" title="Direct Deny"><i data-lucide="x" class="w-5 h-5"></i></button>
                        </div>
                    `;
                } else {
                    adminActions = `
                        <div class="flex items-center justify-end gap-6 action-btns">
                            ${(req.status || '').toLowerCase() === 'approved' && !isExpired ? `
                                <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'approved')" class="flex flex-col items-center leading-none text-[#03acfa] hover:opacity-70 transition-all bg-[#03acfa]/10 px-3 py-1.5 rounded-lg">
                                    <span class="text-[9px] font-black uppercase tracking-widest">SET</span>
                                    <span class="text-[9px] font-black uppercase tracking-widest">EXPIRY</span>
                                </button>
                            ` : ''}
                            <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'delete')" class="text-[10px] text-rose-500 font-black uppercase tracking-widest hover:text-rose-600 transition-colors">DELETE</button>
                            <span class="px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest ${badgeClass} w-24 text-center">${statusText}</span>
                        </div>
                    `;
                }

                return `
                    <tr class="hover:bg-slate-50 transition-all cursor-pointer ${isSelected ? 'bg-indigo-50/70' : ''}" data-id="${req.id}" onclick="toggleSelect(${req.id}, event)">
                        <td class="px-8 py-6 text-center">
                            <input type="checkbox" onclick="event.stopPropagation(); toggleSelect(${req.id}, event)" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300 cursor-pointer transition-all" ${isSelected ? 'checked' : ''}>
                        </td>
                        <td class="px-8 py-6" onclick="event.stopPropagation(); openDetailModal(${req.id})">
                            <div class="flex items-center gap-4 font-sans">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center font-black text-[#03acfa] border-2 border-white shadow-sm uppercase">${(req.first_name || 'U').charAt(0)}</div>
                                <div><p class="text-[14px] font-black text-slate-900 uppercase leading-none mb-1 hover:text-[#03acfa] transition-colors">${req.first_name || ''} ${req.last_name || ''}</p><p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">${req.email || ''}</p></div>
                            </div>
                        </td>
                        <td class="px-8 py-6 font-bold text-sm text-slate-700 tracking-tight" onclick="event.stopPropagation(); openDetailModal(${req.id})">
                            <div class="flex items-center gap-2 hover:text-[#03acfa] transition-colors"><i data-lucide="file-text" class="w-4 h-4 text-slate-300"></i>${req.target_file_name || req.folder || '-'}</div>
                        </td>
                        <td class="px-8 py-6">
                            <span class="text-[10px] font-black px-2.5 py-1 rounded uppercase tracking-wider ${priorityClass}">${req.priority || 'Low'}</span>
                        </td>
                        <td class="px-8 py-6">${deptReviewBadge}</td>
                        <td class="px-8 py-6 text-right">${adminActions}</td>
                    </tr>`;
            }).join('');
            
            lucide.createIcons();
            updateSelectionUI();
            renderPagination(Math.ceil(filteredItems.length / itemsPerPage) || 1);
        }

        function renderGrid() {
            const gridContainer = document.getElementById('gridViewContainer');
            const paginated = filteredItems.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage);

            if (!paginated.length) { gridContainer.innerHTML = ""; return; }

            gridContainer.innerHTML = paginated.map(req => {
                const isSelected = selectedItems.has(Number(req.id));
                const isPending = (req.status || '').toLowerCase() === 'pending';
                const isExpired = req.current_status === 'Expired';
                
                let stStyle = 'bg-amber-100 text-amber-600';
                let displayStatus = req.status || 'Pending';

                if (isExpired) {
                    stStyle = 'bg-rose-100 text-rose-600';
                    displayStatus = 'Expired';
                } else if ((req.status || '').toLowerCase() === 'approved') {
                    stStyle = 'bg-emerald-100 text-emerald-600';
                } else if ((req.status || '').toLowerCase() === 'denied') {
                    stStyle = 'bg-slate-100 text-slate-500';
                }

                const tlName = req.tl_name ? req.tl_name : 'Team Leader';
                
                let deptReviewGridBadge = '';
                if ((req.status || '').toLowerCase() === 'approved') {
                    deptReviewGridBadge = `<span class="text-[9px] font-black px-2 py-1 bg-emerald-50 text-emerald-600 border border-emerald-200 rounded-md uppercase">Approved by Admin</span>`;
                } else if ((req.status || '').toLowerCase() === 'denied') {
                    deptReviewGridBadge = `<span class="text-[9px] font-black px-2 py-1 bg-rose-50 text-rose-600 border border-rose-200 rounded-md uppercase">Denied by Admin</span>`;
                } else if (req.tl_status === 'endorsed') {
                    deptReviewGridBadge = `<span class="text-[9px] font-black px-2 py-1 bg-[#03acfa]/10 text-[#03acfa] border border-[#03acfa]/20 rounded-md uppercase">Endorsed by TL ${tlName}</span>`;
                } else if (req.tl_status === 'declined') {
                    deptReviewGridBadge = `<span class="text-[9px] font-black px-2 py-1 bg-rose-50 text-rose-600 border border-rose-200 rounded-md uppercase">Declined by TL ${tlName}</span>`;
                } else {
                    deptReviewGridBadge = `<span class="text-[9px] font-black px-2 py-1 bg-slate-100 text-slate-400 border border-slate-200 rounded-md uppercase">Pending Review</span>`;
                }

                return `
                    <div class="bg-white p-6 rounded-[32px] border border-slate-200 shadow-sm relative group hover:border-[#03acfa]/40 transition-all cursor-pointer" data-id="${req.id}" onclick="toggleSelect(${req.id}, event)">
                        <div class="flex justify-between items-start mb-6">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" onclick="event.stopPropagation(); toggleSelect(${req.id}, event)" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300 cursor-pointer" ${isSelected ? 'checked' : ''}>
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center font-black text-[#03acfa] uppercase text-xl">${(req.first_name || 'U').charAt(0)}</div>
                            </div>
                            <span class="text-[9px] font-black px-2.5 py-1 rounded-md uppercase tracking-widest ${stStyle}">${displayStatus}</span>
                        </div>
                        <h4 onclick="event.stopPropagation(); openDetailModal(${req.id})" class="text-base font-black text-slate-900 uppercase leading-none mb-1 tracking-tight hover:text-[#03acfa] transition-colors">${req.first_name || ''} ${req.last_name || ''}</h4>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-4">${req.email || ''}</p>
                        
                        <div class="mb-4">${deptReviewGridBadge}</div>

                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 mb-6" onclick="event.stopPropagation(); openDetailModal(${req.id})">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Requested Access</p>
                            <p class="text-xs font-bold text-slate-700 truncate"><i data-lucide="file-text" class="w-3 h-3 inline mr-2 text-[#03acfa]"></i>${req.target_file_name || req.folder || '-'}</p>
                        </div>
                        <div class="flex gap-2 action-btns">
                            ${isPending ? `
                                <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'approved')" class="flex-1 py-3 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest active:scale-95 transition-all">Approve</button>
                                <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'denied')" class="flex-1 py-3 bg-slate-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest active:scale-95 transition-all">Deny</button>
                            ` : ((req.status || '').toLowerCase() === 'approved' && !isExpired ? `
                                <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'approved')" class="flex-1 py-3 bg-[#03acfa]/10 text-[#03acfa] rounded-xl text-[10px] font-black uppercase tracking-widest active:scale-95 transition-all">Set Expiry</button>
                                <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'delete')" class="flex-1 py-3 bg-rose-50 text-rose-500 rounded-xl text-[10px] font-black uppercase tracking-widest active:scale-95 transition-all">Delete</button>
                            ` : `
                                <div class="w-full text-center py-3 text-[10px] font-black uppercase tracking-widest text-slate-300">Request Resolved</div>
                                <button onclick="event.stopPropagation(); askConfirm(${req.id}, 'delete')" class="px-4 py-3 bg-rose-50 text-rose-500 rounded-xl active:scale-95 transition-all"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                            `)}
                        </div>
                    </div>`;
            }).join('');
            
            lucide.createIcons();
            updateSelectionUI();
        }

        let activeId = null, activeStatus = '';

        function askConfirm(id, status) {
            activeId = id; 
            activeStatus = status;

            if (status === 'denied') {
                processRequest(id, 'denied');
                return;
            }

            const m = document.getElementById('confirmModal');
            const i = document.getElementById('confirmIconContainer');
            const b = document.getElementById('executeBtn');
            const expiryContainer = document.getElementById('expiryContainer');
            const title = document.getElementById('confirmTitle');

            expiryContainer.classList.add('hidden');

            if(status === 'approved') {
                expiryContainer.classList.remove('hidden');
                i.className = "w-20 h-20 bg-emerald-50 text-emerald-500 rounded-3xl flex items-center justify-center mx-auto mb-8 shadow-inner"; 
                i.innerHTML = `<i data-lucide="check-circle" class="w-10 h-10"></i>`;
                b.className = "flex-1 py-5 bg-emerald-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl";
                title.innerText = "Approve / Set Expiry";
            } else if (status === 'delete') {
                i.className = "w-20 h-20 bg-rose-50 text-rose-500 rounded-3xl flex items-center justify-center mx-auto mb-8 shadow-inner";
                i.innerHTML = `<i data-lucide="trash-2" class="w-10 h-10"></i>`;
                b.className = "flex-1 py-5 bg-rose-500 hover:bg-rose-600 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/30";
                title.innerText = "Delete Request";
            }

            m.classList.remove('hidden'); 
            m.classList.add('flex');
            lucide.createIcons();
        }

        document.getElementById('executeBtn').addEventListener('click', async () => {
            if(activeId) await processRequest(activeId, activeStatus);
            closeConfirmModal();
        });

        async function processRequest(id, status) {
            const expiryDate = document.getElementById('expiry_date').value;
            const fd = new FormData(); 
            fd.append('id', id); 
            fd.append('action', status === 'delete' ? 'delete' : (status === 'approved' ? 'approve' : 'deny'));
            if (expiryDate) fd.append('expires_at', expiryDate);

            try {
                const res = await fetch('../Admin_Backend/Admin_process_request.php', { method: 'POST', body: fd });
                const result = await res.json();
                if (result.status === 'success') {
                    showToast(`Request updated successfully.`, "success");
                    document.getElementById('expiry_date').value = '';
                    renderRequests(); 
                } else { showToast("Error: " + (result.message || "Operation failed"), "error"); }
            } catch (err) { showToast("Unable to connect. Please try again.", "error"); }
        }

        async function bulkAction(status) {
            const ids = Array.from(selectedItems);
            showToast(`Processing batch: ${ids.length} entries...`, "info");
            
            for (let id of ids) {
                const fd = new FormData(); 
                fd.append('id', id); 
                fd.append('action', status === 'delete' ? 'delete' : (status === 'approved' ? 'approve' : 'deny'));
                await fetch('../Admin_Backend/Admin_process_request.php', { method: 'POST', body: fd });
            }
            
            selectedItems.clear(); 
            document.getElementById('selectAll').checked = false;
            showToast(`Batch sequence completed`, "success"); 
            renderRequests();
        }

        function toggleSelect(id, e) {
            if (e.target.closest('.action-btns')) return;
            const numId = Number(id);
            selectedItems.has(numId) ? selectedItems.delete(numId) : selectedItems.add(numId);
            updateSelectionUI();
        }

        function updateSelectionUI() {
            document.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                const row = cb.closest('tr, .group');
                if(row) {
                    const idMatch = row.getAttribute('data-id');
                    if(idMatch) {
                        cb.checked = selectedItems.has(Number(idMatch));
                    }
                }
            });

            const count = selectedItems.size;
            document.getElementById("selectedCount").textContent = count;
            document.getElementById("selectedText").textContent = count === 0 ? "Selected" : count === 1 ? "1 Selected" : `${count} Selected`;

            const bulkApproveBtn = document.getElementById("bulkApproveBtn");
            const bulkDenyBtn = document.getElementById("bulkDenyBtn");
            const bulkDeleteBtn = document.getElementById("bulkDeleteBtn");

            if (count > 1) {
                if (bulkApproveBtn) bulkApproveBtn.innerText = "Approve All";
                if (bulkDenyBtn) bulkDenyBtn.innerText = "Deny All";
                if (bulkDeleteBtn) bulkDeleteBtn.innerText = "Delete All";
            } else {
                if (bulkApproveBtn) bulkApproveBtn.innerText = "Approve";
                if (bulkDenyBtn) bulkDenyBtn.innerText = "Deny";
                if (bulkDeleteBtn) bulkDeleteBtn.innerText = "Delete";
            }

            const bulkBar = document.getElementById("bulkActionsBar");
            if (count > 0) {
                bulkBar.classList.remove("translate-y-[200%]", "opacity-0");
            } else {
                bulkBar.classList.add("translate-y-[200%]", "opacity-0");
            }
        }

        function toggleAll() {
            const check = document.getElementById('selectAll').checked;
            filteredItems.forEach(r => { 
                const rid = Number(r.id);
                check ? selectedItems.add(rid) : selectedItems.delete(rid); 
            });
            updateSelectionUI();
        }

        function applyFilters() {
            const query = document.getElementById('staffSearch').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
            const priorityFilter = document.getElementById('priorityFilter').value;

            filteredItems = requestItems.filter(req => {
                const requesterName = `${req.first_name || ''} ${req.last_name || ''}`.toLowerCase();
                const targetFile = (req.target_file_name || req.folder || '').toLowerCase();
                const searchMatch = requesterName.includes(query) || targetFile.includes(query);
                
                let currentStatus = (req.status || 'pending').toLowerCase();
                if (req.current_status === 'Expired') currentStatus = 'expired';

                const statusMatch = statusFilter === 'all' || currentStatus === statusFilter;
                const priorityMatch = priorityFilter === 'all' || req.priority === priorityFilter;

                return searchMatch && statusMatch && priorityMatch;
            });
            
            currentPage = 1; 
            selectedItems.clear(); 
            document.getElementById('selectAll').checked = false;
            
            renderTable(); 
            renderGrid();
        }

        function renderPagination(totalPages) {
            const container = document.getElementById("paginationContainer");
            const total = filteredItems.length;
            
            if (!total) { 
                container.innerHTML = ""; 
                return; 
            }
            
            container.innerHTML = `
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                    ENTRY ${currentPage} OF ${totalPages || 1}
                </span>
                <div class="flex items-center gap-2">
                    <button onclick="changePage(-1)" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl disabled:opacity-30 hover:bg-slate-50 transition-all active:scale-95 shadow-sm" ${currentPage === 1 ? 'disabled' : ''}>
                        <i data-lucide="chevron-left" class="w-4 h-4 text-slate-600"></i>
                    </button>
                    <button onclick="changePage(1)" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl disabled:opacity-30 hover:bg-slate-50 transition-all active:scale-95 shadow-sm" ${currentPage === totalPages ? 'disabled' : ''}>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-600"></i>
                    </button>
                </div>
            `;
            lucide.createIcons();
        }

        function changePage(d) { currentPage += d; renderTable(); renderGrid(); }
        function clearSelection() { selectedItems.clear(); document.getElementById('selectAll').checked = false; updateSelectionUI(); }
        function openModal(id) { const m = document.getElementById(id); if (m) { m.classList.remove('hidden'); m.classList.add('flex'); } }
        function closeModal(id) { const m = document.getElementById(id); if (m) { m.classList.add('hidden'); m.classList.remove('flex'); } }
        function closeConfirmModal() { document.getElementById('confirmModal').classList.add('hidden'); document.getElementById('confirmModal').classList.remove('flex'); document.getElementById('expiry_date').value = ''; }
        function showToast(message, type = "success") {
            const container = document.getElementById("toastContainer");
            const toast = document.createElement("div");
            const styles = { success: 'bg-white border-emerald-500 text-emerald-700', error: 'bg-white border-rose-500 text-rose-700', info: 'bg-white border-[#03acfa] text-[#03acfa]' };
            toast.className = `p-4 rounded-[24px] border-l-4 shadow-xl flex items-center gap-4 animate-toast ${styles[type] || styles.success} font-sans`;
            toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6 shrink-0"></i><span class="text-[10px] font-black uppercase tracking-[2px] leading-none">${message}</span>`;
            container.appendChild(toast); lucide.createIcons();
            setTimeout(() => { toast.classList.add('opacity-0', '-translate-y-4', 'transition-all', 'duration-500'); setTimeout(() => toast.remove(), 500); }, 3500);
        }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
    </script>
</body>
</html>