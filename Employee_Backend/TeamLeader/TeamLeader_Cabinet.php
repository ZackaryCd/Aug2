<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['team_leader', 'manager', 'admin', 'super_admin'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared E-Cabinet | EuFile Team Leader</title>
    <link href="../styles.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; letter-spacing: -0.01em; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        
        #sidebar { transition: transform 0.3s ease-in-out; }
        @media (max-width: 1024px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
        }

        #bulkActionsBar { transition: all 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28); backdrop-filter: blur(16px); }
        .item-card { position: relative; transition: all 0.3s ease; }
        .item-card.selected { border-color: #03acfa !important; background-color: rgba(3, 172, 250, 0.05) !important; }
        .is-cutting { opacity: 0.5; border-style: dashed !important; }

        @keyframes toast-in { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .animate-toast { animation: toast-in 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards; }

        .custom-checkbox {
            appearance: none;
            -webkit-appearance: none;
            background-color: white;
            background-position: center;
            background-repeat: no-repeat;
            background-size: 100% 100%;
        }
        .custom-checkbox:checked {
            background-color: #10b981;
            border-color: #10b981;
            background-image: url('data:image/svg+xml;utf8,<svg viewBox="0 0 16 16" fill="white" xmlns="http://www.w3.org/2000/svg"><path d="M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z"/></svg>');
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden">

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden"></div>

    <aside id="sidebar" class="fixed lg:static w-72 bg-[#00001e] text-white flex flex-col h-full z-50 shrink-0 overflow-y-auto border-r border-white/5">
        <div class="p-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center">
                    <img src="../EUGRACE_LOGO-removebg-preview.png" alt="EuFile Logo" class="w-full h-full object-contain mix-blend-screen">
                </div>
                <div class="flex flex-col">
                    <span class="font-black text-xl tracking-tight text-white uppercase leading-none">EuFile</span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-[1px] mt-1">Team Leader Panel</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 p-1 hover:text-white">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-8 pt-4">
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Workspace</p>
                <a href="TeamLeader_Dashboard.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Dashboard</span>
                </a>
                <a href="TeamLeader_Requests.php" class="flex items-center justify-between px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                        <span class="font-semibold text-sm">Access Requests</span>
                    </div>
                    <span id="badge-requests" class="text-xs font-bold bg-amber-500 text-white px-2 py-0.5 rounded-full hidden">0</span>
                </a>
                <a href="TeamLeader_Cabinet.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                    <i data-lucide="folder-open" class="w-5 h-5"></i>
                    <span class="font-semibold text-sm">Shared E-Cabinet</span>
                </a>
            </div>
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Records</p>
                <a href="TeamLeader_Logs.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="scroll-text" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">Activity Logs</span>
                </a>
            </div>
            <div>
                <p class="px-4 text-[11px] font-bold text-slate-600 uppercase tracking-[2px] mb-4">Account</p>
                <a href="TeamLeader_Profile.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                    <i data-lucide="user" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
                    <span class="font-semibold text-sm">My Profile</span>
                </a>
            </div>
        </nav>

        <div class="p-6 border-t border-slate-800">
            <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Log Out
            </button>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto scroll-smooth w-full relative">
        <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
            <span class="font-black text-slate-900 uppercase">EuFile Team Leader</span>
            <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
        </div>

        <div class="p-6 lg:p-12 max-w-[1600px] mx-auto w-full">
            <div class="bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6">
                <div id="breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-black text-slate-400 uppercase tracking-widest mb-4"></div>
                <h1 class="text-3xl font-black tracking-tight text-slate-900 mb-8 uppercase leading-none">Team Shared E-Cabinet</h1>
                
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-6">
                    <div class="flex flex-wrap items-center gap-3">
                        <button onclick="openCreateModal('folder')" class="px-6 py-3 bg-[#03acfa] text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg shadow-[#03acfa]/20 hover:-translate-y-1 transition-all flex items-center gap-2">
                            <i data-lucide="folder-plus" class="w-4 h-4"></i> New Folder
                        </button>
                        <button onclick="openCreateModal('file')" class="px-6 py-3 bg-white border-2 border-slate-100 text-slate-600 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-50 hover:border-[#03acfa]/30 transition-all flex items-center gap-2">
                            <i data-lucide="upload-cloud" class="w-4 h-4"></i> Upload File
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 w-full xl:w-auto">
                        <select id="sortFilter" onchange="applyFilters()" class="px-5 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-[10px] font-black text-slate-500 uppercase tracking-widest outline-none cursor-pointer focus:ring-4 focus:ring-[#03acfa]/10 transition-all shadow-sm">
                            <option value="name_asc">Name (A-Z)</option>
                            <option value="name_desc">Name (Z-A)</option>
                            <option value="date_new">Newest First</option>
                            <option value="date_old">Oldest First</option>
                            <option value="size_large">Largest Size</option>
                        </select>

                        <div class="relative w-full sm:w-64 group">
                            <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-[#03acfa] transition-colors"></i>
                            <input type="text" id="vaultSearch" class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-sm font-bold outline-none focus:ring-4 focus:ring-[#03acfa]/10 focus:border-[#03acfa] transition-all shadow-sm" placeholder="Search">
                        </div>

                        <div class="flex gap-2 bg-white p-1.5 rounded-2xl border border-slate-200 shadow-sm">
                            <button id="gridToggle" onclick="toggleViewMode('grid')" class="p-3 rounded-xl transition-all bg-[#03acfa] text-white shadow-md"><i data-lucide="layout-grid" class="w-4 h-4"></i></button>
                            <button id="listToggle" onclick="toggleViewMode('list')" class="p-3 rounded-xl text-slate-400 hover:bg-slate-50"><i data-lucide="list" class="w-4 h-4"></i></button>
                        </div>
                    </div>
                </div>
                
                <div id="navActions" class="mt-6 hidden">
                    <button onclick="goBack()" class="px-4 py-2 bg-slate-100 text-slate-500 rounded-xl font-bold text-xs uppercase tracking-widest hover:bg-slate-200 transition-colors flex items-center gap-2">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
                    </button>
                </div>
            </div>

            <div id="vaultGrid" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-6 mb-12"></div>
            
            <div id="vaultList" class="hidden bg-white rounded-[40px] border border-slate-200 shadow-sm overflow-hidden mb-12">
                <div class="overflow-x-auto no-scrollbar">
                    <table class="w-full text-left min-w-[900px]">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] w-20 text-center border-b border-slate-100">
                                    <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll()" class="custom-checkbox w-6 h-6 rounded-lg border-2 border-slate-300 cursor-pointer transition-all">
                                </th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">File Name</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Format</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Size</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100">Date and Time</th>
                                <th class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] border-b border-slate-100 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="vaultTableBody" class="divide-y divide-slate-50"></tbody>
                    </table>
                </div>
            </div>

            <div id="paginationContainer" class="py-8 border-t border-slate-100 flex flex-col md:flex-row items-center justify-between gap-6"></div>
        </div>
        
        <!-- BATCH PROTOCOL BAR (ALIGNMENT: Download -> Copy -> Cut -> Archive -> Trash -> Cancel) -->
        <div id="bulkActionsBar" class="fixed bottom-10 left-1/2 -translate-x-1/2 bg-slate-900/90 text-white px-10 py-5 rounded-[32px] shadow-2xl z-[100] flex items-center gap-10 translate-y-[200%] opacity-0 border border-white/20">
            <div class="flex items-center gap-4 pr-10 border-r border-white/10">
                <div class="w-10 h-10 bg-[#03acfa] text-white rounded-full flex items-center justify-center font-black text-sm" id="selectedCount">0</div>
                <div class="text-left font-sans">
                    <p class="text-[10px] font-black uppercase tracking-widest text-[#03acfa]">Batch Protocol</p>
                    <p class="text-xs font-bold text-slate-300 italic">E-Cabinet Selected</p>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <!-- 1. Download -->
                <button onclick="batchDownload()" class="px-5 py-2.5 bg-slate-800 border border-slate-700 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-700 transition-all flex items-center gap-2">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i> Download
                </button>

                <!-- 2. Copy -->
                <button onclick="batchCopy('copy')" class="px-5 py-2.5 bg-slate-800 border border-slate-700 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-700 transition-all flex items-center gap-2">
                    <i data-lucide="copy" class="w-3.5 h-3.5"></i> Copy
                </button>

                <!-- 3. Cut -->
                <button onclick="batchCopy('cut')" class="px-5 py-2.5 bg-slate-800 border border-slate-700 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-700 transition-all flex items-center gap-2">
                    <i data-lucide="scissors" class="w-3.5 h-3.5"></i> Cut
                </button>

                <!-- 4. Archive (GREEN) -->
                <button id="bulkArchiveBtn" onclick="batchArchive()" class="px-5 py-2.5 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-emerald-600 transition-all shadow-lg shadow-emerald-500/20 flex items-center gap-2">
                    <i data-lucide="archive" class="w-3.5 h-3.5"></i> <span id="archiveBtnText">Archive</span>
                </button>

                <!-- 5. Trash -->
                <button id="bulkDeleteBtn" onclick="batchDelete()" class="px-5 py-2.5 bg-rose-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-rose-600 transition-all shadow-lg flex items-center gap-2">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> <span id="trashBtnText">Trash</span>
                </button>

                <!-- Separator -->
                <div class="w-px h-6 bg-white/20 mx-1"></div>

                <!-- 6. Cancel -->
                <button onclick="clearSelection()" class="px-4 py-2 text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest transition-colors font-sans">
                    Cancel
                </button>
            </div>
        </div>
    </main>

    <!-- DRAG AND DROP OVERLAY -->
    <div id="dragOverlay" class="fixed inset-0 bg-[#03acfa]/90 backdrop-blur-md z-[20000] hidden items-center justify-center flex-col text-white border-8 border-dashed border-white/50 m-6 rounded-[48px] pointer-events-none transition-all">
        <i data-lucide="upload-cloud" class="w-24 h-24 mb-6 animate-bounce"></i>
        <h2 class="text-4xl font-black uppercase tracking-tight mb-2">Drop Protocol</h2>
        <p class="text-sm font-bold uppercase tracking-widest opacity-80">Release to upload files to current vault.</p>
    </div>

    <!-- MODALS -->
    <div id="modalOverlay" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md hidden items-center justify-center z-[2000] p-4">
        <div class="bg-white rounded-[40px] p-10 w-full max-w-md shadow-2xl animate-toast my-auto">
            <h3 id="modalTitle" class="text-2xl font-black text-slate-900 mb-8 uppercase tracking-tight">Upload File</h3>
            <input type="text" id="itemName" class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl outline-none focus:border-[#03acfa] transition-all font-semibold text-sm mb-6 hidden" placeholder="Enter Folder Name...">
            <div id="uploadArea" class="border-2 border-dashed border-[#03acfa]/30 bg-[#03acfa]/5 rounded-[24px] p-10 text-center cursor-pointer hover:bg-[#03acfa]/10 transition-all group" onclick="document.getElementById('itemFile').click()">
                <i data-lucide="cloud-upload" class="w-12 h-12 text-[#03acfa] mx-auto mb-4 group-hover:-translate-y-2 transition-transform"></i>
                <p id="uploadText" class="text-sm font-black text-slate-700 uppercase tracking-wide">Select File</p>
                <p id="fileCount" class="text-[10px] font-black text-emerald-500 uppercase tracking-widest mt-2 hidden"></p>
            </div>
            <input type="file" id="itemFile" class="hidden" multiple onchange="updateFileLabel(this)">
            <div id="uploadProgressContainer" class="hidden w-full h-3 bg-slate-100 rounded-full mt-6 overflow-hidden">
                <div id="uploadProgressBar" class="h-full bg-[#03acfa] w-0 transition-all duration-300"></div>
            </div>
            <div id="uploadProgressText" class="hidden text-right text-[10px] font-black text-slate-400 mt-2">0%</div>
            <div class="flex gap-4 mt-10">
                <button id="cancelBtn" class="flex-1 py-4 bg-white border border-slate-200 text-slate-500 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-50 transition-all" onclick="closeModal()">Cancel</button>
                <button id="confirmBtn" class="flex-1 py-4 bg-[#03acfa] text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 transition-all flex justify-center items-center gap-2" onclick="saveItem()">Confirm</button>
            </div>
        </div>
    </div>

    <div id="renameModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md hidden items-center justify-center z-[5000] p-4">
        <div class="bg-white rounded-[40px] p-10 w-full max-w-md shadow-2xl animate-toast my-auto text-center">
            <div class="w-20 h-20 bg-blue-50 text-[#03acfa] rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic"><i data-lucide="edit-3" class="w-10 h-10"></i></div>
            <h3 class="text-2xl font-black text-slate-900 mb-2 uppercase tracking-tight">Rename</h3>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-8">Enter new name</p>
            <input type="hidden" id="renameId">
            <input type="hidden" id="renameType">
            <input type="text" id="renameInput" class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl outline-none focus:border-[#03acfa] transition-all font-semibold text-sm mb-8 text-center">
            <div class="flex gap-4">
                <button class="flex-1 py-4 bg-white border border-slate-200 text-slate-500 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-50 transition-all" onclick="closeRenameModal()">Cancel</button>
                <button class="flex-1 py-4 bg-[#03acfa] text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 transition-all" onclick="executeRename()">Save Name</button>
            </div>
        </div>
    </div>

    <div id="actionModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md hidden items-center justify-center z-[5000] p-4">
        <div class="bg-white rounded-[40px] p-10 w-full max-w-md shadow-2xl animate-toast my-auto text-center">
            <div id="actionIcon" class="w-20 h-20 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic"></div>
            <h3 id="actionTitle" class="text-2xl font-black text-slate-900 mb-4 uppercase tracking-tight">Confirm Action</h3>
            <p id="actionDesc" class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4"></p>
            <div class="flex gap-4">
                <button class="flex-1 py-4 bg-white border border-slate-200 text-slate-500 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-50 transition-all" onclick="closeActionModal()">Cancel</button>
                <button id="actionConfirmBtn" class="flex-1 py-4 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 transition-all" onclick="executeActionModal()">Proceed</button>
            </div>
        </div>
    </div>

    <div id="previewOverlay" class="fixed inset-0 bg-slate-900/90 backdrop-blur-xl hidden items-center justify-center z-[10000] p-6">
        <div class="w-full max-w-7xl h-[90vh] bg-white rounded-[40px] flex flex-col overflow-hidden shadow-2xl">
            <div class="px-8 py-5 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-[#03acfa]/10 text-[#03acfa] rounded-2xl flex items-center justify-center">
                        <i data-lucide="file-text" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 id="prevName" class="text-lg font-black text-slate-900 uppercase tracking-tight">Document.pdf</h3>
                        <small id="prevType" class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Protocol Type</small>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button id="prevDownloadBtn" class="px-5 py-2.5 bg-emerald-500 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-emerald-600 transition-all flex items-center gap-2 shadow-md">
                        <i data-lucide="download" class="w-4 h-4"></i> Save
                    </button>
                    <div class="w-px h-8 bg-slate-200 mx-2"></div>
                    <button onclick="closePreview()" class="w-10 h-10 flex items-center justify-center text-slate-400 hover:bg-slate-200 rounded-full transition-all">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>
            <div class="flex flex-1 overflow-hidden bg-slate-100">
                <div id="previewContent" class="flex-3 flex justify-center items-center p-10 overflow-auto w-full"></div>
                <div class="w-96 bg-white border-l border-slate-200 p-8 flex flex-col gap-6 overflow-y-auto">
                    <h4 class="text-[11px] font-black text-slate-900 uppercase tracking-[2px] mb-2">Vault Meta-Data</h4>
                    <div class="p-5 bg-slate-50 border border-slate-100 rounded-[20px]">
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Path Target</p>
                        <p id="prevPath" class="text-sm font-black text-slate-700 truncate">/Root</p>
                    </div>
                    <div class="p-5 bg-slate-50 border border-slate-100 rounded-[20px]">
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Data Weight</p>
                        <p id="prevSize" class="text-sm font-black text-[#03acfa]">0.00 KB</p>
                    </div>
                    <div class="p-5 bg-slate-50 border border-slate-100 rounded-[20px]">
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Timestamp</p>
                        <p id="prevDate" class="text-sm font-black text-slate-700">-</p>
                    </div>
                </div>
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
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-10 leading-relaxed px-4 font-sans font-normal">Are you sure you want to log out?</p>
            <div class="flex gap-4 font-sans">
                <button onclick="closeLogoutModal()" class="flex-1 py-4 text-xs font-black text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors">Cancel</button>
                <button onclick="window.location.href='../Backend/logout.php'" class="flex-1 py-5 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all">Log Out</button>
            </div>
        </div>
    </div>

    <div id="screenContextMenu" class="fixed bg-white/95 backdrop-blur-xl border border-slate-200 rounded-2xl shadow-xl min-w-[200px] z-[10000] hidden p-2 flex-col font-sans"></div>
    <div id="toastContainer" class="fixed top-8 right-8 z-[30000] flex flex-col gap-4 w-80 font-sans"></div>

    <script src="../common.js"></script>
    <script>
        let vaultState = { items: [], filtered: [], currentPage: 1, limit: 12 }; 
        let currentParentId = null, currentDeptId = null, currentPath = []; 
        let viewMode = "grid", currentModalType = null, selectedItems = new Set();
        let pendingAction = null; 

        document.addEventListener("DOMContentLoaded", () => {
            initUI();
            renderVaultFiles();
        });

        function initUI() {
            lucide.createIcons();
            document.getElementById("vaultSearch")?.addEventListener("keyup", () => { vaultState.currentPage = 1; applyFilters(); });
            
            document.querySelector("main").addEventListener("contextmenu", (e) => {
                if (e.target.closest(".item-card") || e.target.closest("tr")) return;
                e.preventDefault(); showGlobalContextMenu(e.clientX, e.clientY);
            });
            
            document.addEventListener("click", () => { 
                const menu = document.getElementById("screenContextMenu"); 
                if (menu) menu.classList.add("hidden"); 
            });
            
            document.addEventListener('keydown', (e) => { 
                if (e.key === 'Escape') { closePreview(); clearSelection(); closeRenameModal(); closeActionModal(); } 
                if (e.ctrlKey && e.key === 'a' && e.target.tagName !== 'INPUT') { e.preventDefault(); toggleSelectAll(); }
            });

            const dragOverlay = document.getElementById("dragOverlay");
            let dragCounter = 0;
            window.addEventListener("dragenter", (e) => { e.preventDefault(); if (e.dataTransfer.types.includes("Files")) { dragCounter++; dragOverlay.classList.remove("hidden"); dragOverlay.classList.add("flex"); } });
            window.addEventListener("dragleave", (e) => { e.preventDefault(); dragCounter--; if (dragCounter === 0) { dragOverlay.classList.add("hidden"); dragOverlay.classList.remove("flex"); } });
            window.addEventListener("dragover", (e) => e.preventDefault());
            window.addEventListener("drop", (e) => { e.preventDefault(); dragCounter = 0; dragOverlay.classList.add("hidden"); dragOverlay.classList.remove("flex"); if (e.dataTransfer.files.length > 0) handleDropUpload(e.dataTransfer.files); });
        }

        async function renderVaultFiles() {
            const grid = document.getElementById("vaultGrid");
            grid.innerHTML = `<div class="col-span-full py-20 text-center"><i data-lucide="loader-2" class="w-10 h-10 animate-spin text-[#03acfa] mx-auto"></i></div>`;
            lucide.createIcons();
            
            try {
                const parent = currentParentId ?? ""; 
                const dept = currentDeptId ?? "";
                const res = await fetch(`../TeamLeader_Backend/TeamLeader_get_vault.php?parent_id=${parent}&dept_id=${dept}`);
                
                const textData = await res.text();
                let data;
                try {
                    data = JSON.parse(textData);
                } catch (parseError) {
                    console.error("Invalid JSON format mula sa server:", textData);
                    showToast("Server returned invalid data.", "error");
                    return;
                }
                
                if (data.status === "error") {
                    showToast(data.message, "error");
                    return;
                }
                
                let foldersList = data.folders || [];
                let filesList = data.files || [];

                vaultState.items = [...foldersList.map(f => ({ ...f, type: f.type || 'folder' })), ...filesList.map(f => ({ ...f, type: 'file' }))];
                applyFilters();
                
            } catch (err) { 
                console.error("Fetch operation failed:", err);
                showToast("System fetch failure.", "error"); 
            }
        }

        function applyFilters() {
            const q = document.getElementById("vaultSearch")?.value.toLowerCase() || "";
            const sortMode = document.getElementById("sortFilter")?.value || "name_asc";
            
            vaultState.filtered = vaultState.items.filter(i => i.name.toLowerCase().includes(q));
            
            vaultState.filtered.sort((a, b) => {
                if (a.type === 'department' && b.type !== 'department') return -1;
                if (a.type !== 'department' && b.type === 'department') return 1;
                if (a.type === 'folder' && b.type !== 'folder') return -1;
                if (a.type !== 'folder' && b.type === 'folder') return 1;
                
                if (sortMode === 'name_asc') return a.name.localeCompare(b.name);
                if (sortMode === 'name_desc') return b.name.localeCompare(a.name);
                if (sortMode === 'date_new') return new Date(b.date || 0) - new Date(a.date || 0);
                if (sortMode === 'date_old') return new Date(a.date || 0) - new Date(b.date || 0);
                if (sortMode === 'size_large') return (b.size || 0) - (a.size || 0);
                return 0;
            });
            displayResults(); 
            updateBreadcrumbs(); 
            updateSelectionUI(false); 
        }

        function displayResults() {
            const grid = document.getElementById("vaultGrid"), list = document.getElementById("vaultTableBody");
            grid.innerHTML = ""; list.innerHTML = "";
            const paginatedItems = vaultState.filtered.slice((vaultState.currentPage - 1) * vaultState.limit, vaultState.currentPage * vaultState.limit);

            if (!vaultState.filtered.length) {
                grid.innerHTML = `<div class="col-span-full py-40 text-center font-sans"><div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-8 text-slate-300 italic"><i data-lucide="folder-search" class="w-12 h-12"></i></div><p class="font-black text-slate-200 uppercase tracking-[8px] text-[11px]">Vault Empty</p></div>`;
                list.innerHTML = `<tr><td colspan="6" class="py-20 text-center font-black text-slate-300 uppercase tracking-widest text-xs">No Content Available</td></tr>`;
            } else {
                paginatedItems.forEach(item => renderItem(item, item.type, grid, list));
            }
            toggleViewMode(viewMode); renderPaginationUI(); lucide.createIcons();
            updateSelectionUI(true); 
        }

        function getProfessionalIcon(type, ext) {
            if (type === "department" || type === "folder") return `<i data-lucide="folder" class="w-12 h-12 text-[#03acfa]"></i>`;
            if (ext === "pdf") return `<i data-lucide="file-text" class="w-12 h-12 text-rose-500"></i>`;
            else if (["jpg", "jpeg", "png", "webp", "gif"].includes(ext)) return `<i data-lucide="image" class="w-12 h-12 text-purple-500"></i>`;
            else if (["xlsx", "xls", "csv"].includes(ext)) return `<i data-lucide="table" class="w-12 h-12 text-emerald-500"></i>`;
            else return `<i data-lucide="file" class="w-12 h-12 text-slate-400"></i>`;
        }

        function renderItem(item, type, grid, listBody) {
            const ext = type === "file" ? item.name.split(".").pop().toLowerCase() : "";
            const clipboard = JSON.parse(sessionStorage.getItem("eufile_clipboard") || "null");
            const isCutting = clipboard && clipboard.mode === "cut" && clipboard.items.some(i => Number(i.id) === Number(item.id));
            const iconHTML = getProfessionalIcon(type, ext);
            
            const isLocked = item.is_locked;
            const itemJson = JSON.stringify(item).replace(/'/g, "\\'").replace(/"/g, '&quot;');

            const lockOverlay = isLocked ? `
                <div style="position:absolute; inset:0; background:rgba(248, 250, 252, 0.6); backdrop-filter: grayscale(1); z-index:5; border-radius:32px; display:flex; align-items:center; justify-content:center;">
                    <div style="background:white; border-radius:50%; padding:12px; box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);">
                        <i data-lucide="lock" class="w-6 h-6 text-rose-500"></i>
                    </div>
                </div>` : '';

            const isSelected = selectedItems.has(item.id);

            const card = document.createElement("div");
            card.className = `item-card bg-white p-10 rounded-[32px] border border-slate-200 shadow-sm relative group transition-all font-sans select-none ${isLocked ? 'cursor-not-allowed opacity-80' : 'cursor-pointer hover:shadow-xl hover:border-[#03acfa]/20'} ${isCutting ? 'is-cutting' : ''} ${isSelected ? 'selected border-emerald-500 bg-emerald-50/20' : ''}`;
            card.setAttribute('data-id', item.id);
            
            card.innerHTML = `
                ${isLocked ? lockOverlay : `
                <div class="select-indicator absolute top-5 left-5 w-7 h-7 rounded-lg border-2 flex items-center justify-center shadow-md transition-all duration-200 ease-out ${isSelected ? 'bg-emerald-500 border-emerald-500 opacity-100 scale-100 shadow-lg' : 'border-slate-300 bg-white opacity-0 scale-90 group-hover:opacity-100 group-hover:scale-100'}" onclick="event.stopPropagation(); toggleSelect(event, '${item.id}')">
                    ${isSelected ? '<i data-lucide="check" class="w-4 h-4 text-white"></i>' : ''}
                </div>
                <button class="absolute top-5 right-5 w-8 h-8 rounded-full flex items-center justify-center text-slate-300 hover:bg-slate-100 hover:text-slate-900 transition-colors" onclick="event.stopPropagation(); showContextMenu(event, ${itemJson})"><i data-lucide="more-vertical" class="w-5 h-5 pointer-events-none"></i></button>
                `}
                <div class="mb-6 flex justify-center opacity-80 group-hover:scale-110 transition-all">${iconHTML}</div>
                <h4 class="text-xs font-black text-slate-900 text-center uppercase tracking-tight truncate px-2 mb-2 leading-none" title="${item.name}">${item.name}</h4>
                <p class="text-[9px] font-bold text-slate-400 text-center uppercase tracking-widest">${type === 'department' ? 'DEPARTMENT' : type === 'folder' ? 'DIRECTORY' : formatSize(item.size)}</p>
            `;
            
            card.onclick = (e) => { 
                if (isLocked) showToast('Access Denied. You are restricted to your assigned department.', 'error');
                else e.ctrlKey ? toggleSelect(e, item.id) : handleItemClick(item, type, item.name); 
            };
            if (!isLocked) card.oncontextmenu = (e) => showContextMenu(e, item);
            grid.appendChild(card);

            const tr = document.createElement("tr");
            tr.className = `transition-all group select-none ${isLocked ? 'bg-[#f8fafc] cursor-not-allowed opacity-60' : 'cursor-pointer hover:bg-slate-50'} ${isSelected ? 'bg-emerald-50/30' : ''}`;
            tr.setAttribute('data-id', item.id);
            
            tr.onclick = (e) => { 
                if(e.target.closest('.action-cell') || e.target.closest('.select-cell')) return;
                if (isLocked) showToast('Access Denied. You are restricted to your assigned department.', 'error');
                else e.ctrlKey ? toggleSelect(e, item.id) : handleItemClick(item, type, item.name); 
            };
            
            tr.innerHTML = `
                <td class="select-cell px-8 py-6 text-center" ${!isLocked ? `onclick="event.stopPropagation(); toggleSelect(event, '${item.id}')"` : ''}>
                    ${isLocked ? `<i data-lucide="lock" class="w-5 h-5 text-rose-500 mx-auto"></i>` : `<input type="checkbox" class="custom-checkbox w-5 h-5 rounded-lg border-2 border-slate-300 cursor-pointer transition-colors pointer-events-none" ${isSelected ? 'checked' : ''}>`}
                </td>
                <td class="px-8 py-6 flex items-center gap-4">
                    <div class="w-8 h-8 flex items-center justify-center">${iconHTML.replace('w-12 h-12', 'w-5 h-5')}</div>
                    <span class="text-sm font-black text-slate-900 uppercase tracking-tight break-all">${item.name}</span>
                </td>
                <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">${type === 'department' ? 'DEPT' : type === 'folder' ? 'DIR' : ext.toUpperCase() || 'FILE'}</td>
                <td class="px-8 py-6 text-[10px] font-black text-[#03acfa] uppercase tracking-widest">${type === 'folder' || type === 'department' ? '-' : formatSize(item.size)}</td>
                <td class="px-8 py-6 text-[10px] font-black text-slate-400 uppercase tracking-widest whitespace-nowrap">${item.date || '-'}</td>
                <td class="action-cell px-8 py-6 text-right" ${!isLocked ? `onclick="event.stopPropagation(); showContextMenu(event, ${itemJson})"` : ''}>
                    ${!isLocked ? `<button class="p-2 -mr-2 text-slate-300 hover:bg-slate-100 hover:text-[#03acfa] rounded-full transition-colors"><i data-lucide="more-vertical" class="w-5 h-5 pointer-events-none"></i></button>` : ''}
                </td>
            `;
            if (!isLocked) tr.oncontextmenu = (e) => showContextMenu(e, item);
            listBody.appendChild(tr);
        }

        function handleItemClick(item, type, name) {
            if (type === "department" || type === "folder") {
                let nextDeptId = currentDeptId === null ? (item.id.toString().includes('_') ? item.id.split('_')[1] : item.id) : currentDeptId;
                let nextParentId = currentDeptId === null ? null : (item.id.toString().includes('_') ? item.id.split('_')[1] : item.id);
                
                currentPath.push({ id: item.id, deptId: nextDeptId, name: name });
                currentParentId = nextParentId;
                currentDeptId = nextDeptId;
                vaultState.currentPage = 1; renderVaultFiles();
            } else previewFile(item);
        }

        function goBack() {
            if (currentPath.length > 0) {
                currentPath.pop();
                if (!currentPath.length) { currentParentId = null; currentDeptId = null; } 
                else { const last = currentPath[currentPath.length - 1]; currentParentId = (currentPath.length === 1) ? null : last.id; currentDeptId = last.deptId; }
                vaultState.currentPage = 1; renderVaultFiles();
            }
        }

        function updateBreadcrumbs() {
            const bc = document.getElementById("breadcrumb"), navActions = document.getElementById("navActions");
            if (!currentPath.length) { bc.innerHTML = "<span>All Departments</span>"; navActions.classList.add("hidden"); } 
            else {
                navActions.classList.remove("hidden"); bc.innerHTML = '';
                currentPath.forEach((p, i) => {
                    if (i > 0) bc.innerHTML += `<span class="mx-2 opacity-30">/</span>`;
                    const style = i === currentPath.length - 1 ? 'text-[#03acfa]' : 'text-slate-400 hover:text-slate-900 cursor-pointer transition-colors';
                    bc.innerHTML += `<span class="${style}" onclick="jumpToPath(${i})">${p.name}</span>`;
                });
            }
        }

        function jumpToPath(index) {
            if (index === -1) { currentPath = []; currentParentId = null; currentDeptId = null; } 
            else { currentPath = currentPath.slice(0, index + 1); const last = currentPath[index]; currentParentId = (index === 0) ? null : last.id; currentDeptId = last.deptId; }
            vaultState.currentPage = 1; renderVaultFiles();
        }

        async function executeVaultAction(actionType, itemsArray, targetFolderId = null) {
            const fd = new FormData(); fd.append("action", actionType); fd.append("items", JSON.stringify(itemsArray));
            fd.append("target_folder_id", targetFolderId !== null ? targetFolderId : (currentParentId || "")); 
            fd.append("dept_id", currentDeptId || "");
            
            try {
                const res = await fetch("../TeamLeader_Backend/TeamLeader_manage_vault.php", { method: "POST", body: fd });
                const data = await res.json();
                if (data.status === "success" || data.success) { showToast(`System operation executed.`); clearSelection(); renderVaultFiles(); return true; } 
                else { showToast("Protocol Denied.", "error"); return false; }
            } catch (err) { showToast("Server link timeout.", "error"); return false; }
        }

        function renameItem(id, type, old) { 
            document.getElementById('renameId').value = id;
            document.getElementById('renameType').value = type;
            document.getElementById('renameInput').value = old;
            document.getElementById('renameModal').classList.replace('hidden', 'flex');
            setTimeout(() => document.getElementById('renameInput').focus(), 100);
        }
        function closeRenameModal() { document.getElementById('renameModal').classList.replace('flex', 'hidden'); }
        async function executeRename() { 
            const id = document.getElementById('renameId').value;
            const type = document.getElementById('renameType').value;
            const n = document.getElementById('renameInput').value.trim();
            
            if (n) { 
                const fd = new FormData(); 
                fd.append("action", "rename");
                fd.append("id", id); 
                fd.append("type", type); 
                fd.append("new_name", n); 
                
                try {
                    const response = await fetch("../TeamLeader_Backend/TeamLeader_manage_vault.php", { method: "POST", body: fd });
                    const result = await response.json();
                    
                    if (result.status === "success") {
                        showToast(`System updated: ${type} renamed to "${n}".`, "success");
                        renderVaultFiles();
                    } else {
                        showToast(result.message || "Operation denied by server.", "error");
                    }
                } catch (error) { showToast("Protocol failure: Unable to reach server.", "error"); }
            } 
            closeRenameModal();
        }

        function showActionModal(action, itemsArray, title, desc, color) {
            pendingAction = { action, items: itemsArray };
            const icon = document.getElementById('actionIcon');
            const btn = document.getElementById('actionConfirmBtn');
            document.getElementById('actionTitle').innerText = title;
            document.getElementById('actionDesc').innerText = desc;
            
            if (color === 'rose') {
                icon.className = `w-20 h-20 bg-rose-50 text-rose-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic`;
                icon.innerHTML = `<i data-lucide="trash-2" class="w-10 h-10"></i>`;
                btn.innerText = "Move to Trash";
                btn.className = `flex-1 py-4 bg-rose-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-rose-500/20 active:scale-95 transition-all`;
            } else {
                icon.className = `w-20 h-20 bg-emerald-50 text-emerald-500 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-inner italic`;
                icon.innerHTML = `<i data-lucide="archive" class="w-10 h-10"></i>`;
                btn.className = `flex-1 py-4 bg-emerald-500 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-emerald-500/20 active:scale-95 transition-all`;
                btn.innerText = "Archive";
            }
            document.getElementById('actionModal').classList.replace('hidden', 'flex');
            lucide.createIcons();
        }    

        function closeActionModal() { document.getElementById('actionModal').classList.replace('flex', 'hidden'); pendingAction = null; }
        async function executeActionModal() {
            if (pendingAction) {
                const btn = document.getElementById('actionConfirmBtn');
                const originalText = btn.innerText;
                btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin inline"></i> Processing...`;
                btn.disabled = true;

                await executeVaultAction(pendingAction.action, pendingAction.items); 
                
                btn.innerHTML = originalText;
                btn.disabled = false;
                closeActionModal();
            }
        }

        function downloadSingleItem(item) {
            if (item.type === 'file') {
                const fileName = item.storage_name || item.name;
                const a = document.createElement("a");
                a.href = `../uploads/vault/${fileName}`;
                a.download = item.name;
                document.body.appendChild(a);
                a.click();
                a.remove();
                showToast(`Downloading "${item.name}"...`);
            } else {
                showToast("Folder download requires compression.", "info");
            }
        }

        function batchDownload() {
            const selectedFiles = Array.from(selectedItems)
                .map(id => vaultState.items.find(x => String(x.id) === String(id)))
                .filter(item => item && item.type === 'file');

            if (!selectedFiles.length) {
                showToast("Select at least one file to download.", "error");
                return;
            }

            selectedFiles.forEach((file, index) => {
                setTimeout(() => {
                    const fileName = file.storage_name || file.name;
                    const a = document.createElement("a");
                    a.href = `../uploads/vault/${fileName}`;
                    a.download = file.name;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                }, index * 400);
            });

            showToast(`Downloading ${selectedFiles.length} file(s)...`);
            clearSelection();
        }

        function archiveItem(id, type) { showActionModal('archive', [{id: id, type: type}], 'Archive Object', 'Archive this object for cold storage?', 'emerald'); }
        function batchArchive() { 
            const items = Array.from(selectedItems).map(id => { const i = vaultState.items.find(x => String(x.id) === String(id)); return {id: i.id, type: i.type}; }); 
            if(items.length) showActionModal('archive', items, 'Archive', `Archive ${items.length} items?`, 'emerald'); 
        }
        function moveToTrash(id, type, name) { showActionModal('delete', [{ id: id, type: type }], 'Move to Trash', `Are you sure you want to move "${name}" to the trash bin?`, 'rose'); }
        function batchCopy(mode) { 
            const items = Array.from(selectedItems).map(id => { const i = vaultState.items.find(x => String(x.id) === String(id)); return {id: i.id, type: i.type}; });
            if (!items.length) return; sessionStorage.setItem("eufile_clipboard", JSON.stringify({ mode, items })); showToast(`${items.length} object(s) ready to ${mode}.`); clearSelection(); renderVaultFiles(); 
        }
        async function performPaste(targetFolderId = null) {
            const clip = JSON.parse(sessionStorage.getItem("eufile_clipboard")); if (!clip || !clip.items.length) return showToast("Clipboard empty.", "error");
            const success = await executeVaultAction(`paste_${clip.mode}`, clip.items, targetFolderId); if (success && clip.mode === 'cut') sessionStorage.removeItem("eufile_clipboard");
        }
        function batchDelete() {
            const items = Array.from(selectedItems).map(id => vaultState.items.find(x => String(x.id) === String(id))).filter(item => item !== undefined).map(item => ({ id: item.id, type: item.type }));
            if (items.length > 0) { showActionModal('delete', items, 'Move to Trash', `Move ${items.length} selected item(s) to the trash bin?`, 'rose'); } 
            else { showToast("No valid items selected for deletion.", "error"); clearSelection(); }
        }

        function showContextMenu(e, item) {
            e.preventDefault(); e.stopPropagation();
            const menu = document.getElementById("screenContextMenu"); const hasClip = !!sessionStorage.getItem("eufile_clipboard");
            const itemJson = JSON.stringify(item).replace(/'/g, "\\'").replace(/"/g, '&quot;');
            const menuItemClass = "flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-slate-600 uppercase tracking-widest hover:bg-slate-50 hover:text-[#03acfa] rounded-xl cursor-pointer transition-colors";
            const isDept = item.type === 'department';

            menu.innerHTML = `
                <div class="${menuItemClass}" onclick="handleItemClick(${itemJson}, '${item.type}', '${item.name}')"><i data-lucide="eye" class="w-4 h-4"></i> Open</div>
                ${item.type === 'file' ? `<div class="${menuItemClass}" onclick="downloadSingleItem(${itemJson})"><i data-lucide="download" class="w-4 h-4"></i> Download</div>` : ''}
                ${!isDept ? `<div class="${menuItemClass}" onclick="renameItem('${item.id}', '${item.type}', '${item.name}')"><i data-lucide="edit-3" class="w-4 h-4"></i> Rename</div>` : ''}
                <div class="h-px bg-slate-100 my-1"></div>
                ${!isDept ? `<div class="${menuItemClass}" onclick="copyAction('${item.id}', '${item.type}', 'copy')"><i data-lucide="copy" class="w-4 h-4"></i> Copy</div>` : ''}
                ${!isDept ? `<div class="${menuItemClass}" onclick="copyAction('${item.id}', '${item.type}', 'cut')"><i data-lucide="scissors" class="w-4 h-4"></i> Cut</div>` : ''}
                ${(item.type === 'folder' || item.type === 'department') && hasClip ? `<div class="${menuItemClass} text-emerald-500 hover:bg-emerald-50 hover:text-emerald-600" onclick="performPaste('${item.id.toString().includes('_') ? item.id.split('_')[1] : item.id}')"><i data-lucide="clipboard" class="w-4 h-4"></i> Paste Inside</div>` : ''}
                <div class="h-px bg-slate-100 my-1"></div>
                ${!isDept ? `<div class="${menuItemClass}" onclick="archiveItem('${item.id}', '${item.type}')"><i data-lucide="archive" class="w-4 h-4"></i> Archive</div>` : ''}
                ${!isDept ? `<div class="${menuItemClass} text-rose-500 hover:bg-rose-50 hover:text-rose-600" onclick="moveToTrash('${item.id}', '${item.type}', '${item.name}')"><i data-lucide="trash" class="w-4 h-4"></i> Move to Trash</div>` : ''}
            `;
            displayMenu(menu, e.clientX, e.clientY);
        }
        
        function showGlobalContextMenu(x, y) {
            const menu = document.getElementById("screenContextMenu"); const hasClip = !!sessionStorage.getItem("eufile_clipboard");
            const menuItemClass = "flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-slate-600 uppercase tracking-widest hover:bg-slate-50 hover:text-[#03acfa] rounded-xl cursor-pointer transition-colors";
            const isRoot = currentDeptId === null;

            menu.innerHTML = `
                <div class="${menuItemClass}" onclick="renderVaultFiles()"><i data-lucide="refresh-cw" class="w-4 h-4"></i> Refresh</div>
                <div class="h-px bg-slate-100 my-1"></div>
                ${!isRoot ? `<div class="${menuItemClass}" onclick="openCreateModal('folder')"><i data-lucide="folder-plus" class="w-4 h-4"></i> New Folder</div>` : ''}
                ${!isRoot ? `<div class="${menuItemClass}" onclick="openCreateModal('file')"><i data-lucide="upload-cloud" class="w-4 h-4"></i> Upload File</div>` : ''}
                ${!isRoot && hasClip ? `<div class="${menuItemClass} text-emerald-500 hover:bg-emerald-50 hover:text-emerald-600" onclick="performPaste()"><i data-lucide="clipboard" class="w-4 h-4"></i> Paste Here</div>` : ''}
            `;
            displayMenu(menu, x, y);
        }
        
        function displayMenu(menu, x, y) { menu.classList.remove("hidden"); menu.classList.add("flex"); const ww=window.innerWidth, wh=window.innerHeight, mw=menu.offsetWidth, mh=menu.offsetHeight; if (x+mw>ww) x-=mw; if (y+mh>wh) y-=mh; menu.style.left=`${x}px`; menu.style.top=`${y}px`; lucide.createIcons(); }
        function copyAction(id, type, mode) { sessionStorage.setItem("eufile_clipboard", JSON.stringify({ mode: mode, items: [{id: id, type: type}] })); showToast(`Object flagged to ${mode}.`); renderVaultFiles(); }

        function openCreateModal(type) {
            if (currentDeptId === null) return showToast("Navigate into a department folder to create/upload items.", "info");
            currentModalType = type; document.getElementById("itemName").classList.toggle("hidden", type !== "folder"); document.getElementById("uploadArea").classList.toggle("hidden", type !== "file");
            document.getElementById("modalTitle").innerText = type === "folder" ? "Name a folder" : "Upload File"; document.getElementById("modalOverlay").classList.replace("hidden", "flex");
        }
        function closeModal() { document.getElementById("modalOverlay").classList.replace("flex", "hidden"); }
        
        function updateFileLabel(input) {
            const lc = document.getElementById("fileCount"), ut = document.getElementById("uploadText");
            if (input.files.length) { lc.innerText = `${input.files.length} Files prepared for upload`; lc.classList.remove("hidden"); ut.innerText = "Ready to upload files"; ut.classList.add("text-emerald-500"); } 
            else { lc.classList.add("hidden"); ut.innerText = "Select Payload"; ut.classList.remove("text-emerald-500"); }
        }

        function uploadWithProgress(fd, cb) {
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest(); xhr.open("POST", "../TeamLeader_Backend/TeamLeader_manage_vault.php", true);
                xhr.upload.onprogress = e => { if (e.lengthComputable) cb(Math.round((e.loaded / e.total) * 100)); };
                xhr.onload = () => { if (xhr.status === 200) { try { resolve(JSON.parse(xhr.responseText)); } catch { reject(); } } else reject(); };
                xhr.onerror = () => reject(); xhr.send(fd);
            });
        }

        async function saveItem() {
            if (currentDeptId === null) return showToast("Select a target department unit.", "error");
            const n = document.getElementById("itemName"), f = document.getElementById("itemFile"), btn = document.getElementById("confirmBtn");
            const pc = document.getElementById("uploadProgressContainer"), pb = document.getElementById("uploadProgressBar"), pt = document.getElementById("uploadProgressText");
            
            const fd = new FormData();
            if (currentModalType === "folder") { if (!n.value.trim()) return; fd.append("action", "create_folder"); fd.append("name", n.value.trim()); } 
            else { if (!f.files.length) return; fd.append("action", "upload_file"); for (let i = 0; i < f.files.length; i++) fd.append("files[]", f.files[i]); }
            fd.append("parent_id", currentParentId || ""); fd.append("dept_id", currentDeptId);

            btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Processing`; btn.disabled = true;
            if (currentModalType === "file") { pc.classList.remove("hidden"); pt.classList.remove("hidden"); pb.style.width = "0%"; }

            try {
                let res = currentModalType === "file" ? await uploadWithProgress(fd, p => { pb.style.width = p + "%"; pt.innerText = p + "%"; }) : await (await fetch("../TeamLeader_Backend/TeamLeader_manage_vault.php", { method: "POST", body: fd })).json();
                if (res.status === "success") { showToast("System execution standard met."); closeModal(); renderVaultFiles(); } else showToast(res.message, "error");
            } catch { showToast("Execution failed.", "error"); } 
            finally { btn.innerHTML = "Confirm"; btn.disabled = false; setTimeout(() => { pc.classList.add("hidden"); pt.classList.add("hidden"); }, 1000); }
        }
        
        async function handleDropUpload(files) {
            if (currentDeptId === null) return showToast("Target unit unspecified.", "error");
            const over = document.getElementById("dragOverlay"); over.classList.replace("hidden", "flex");
            over.innerHTML = `<i data-lucide="loader-2" class="w-24 h-24 mb-6 animate-spin"></i><h2 class="text-4xl font-black uppercase tracking-tight mb-6">Processing Packets</h2><div class="w-96 h-4 bg-white/20 rounded-full overflow-hidden"><div id="dBar" class="h-full bg-white w-0 transition-all"></div></div><div id="dText" class="mt-4 font-black uppercase tracking-widest text-sm">0%</div>`;
            lucide.createIcons();
            const fd = new FormData(); fd.append("action", "upload_file"); for (let i = 0; i < files.length; i++) fd.append("files[]", files[i]); fd.append("parent_id", currentParentId || ""); fd.append("dept_id", currentDeptId);
            try {
                let res = await uploadWithProgress(fd, p => { document.getElementById("dBar").style.width = p + "%"; document.getElementById("dText").innerText = p + "%"; });
                if (res.status === "success") { showToast("Payload received."); renderVaultFiles(); }
            } catch { showToast("Drop failed.", "error"); } 
            finally { over.classList.replace("flex", "hidden"); setTimeout(() => over.innerHTML=`<i data-lucide="upload-cloud" class="w-24 h-24 mb-6 animate-bounce"></i><h2 class="text-4xl font-black uppercase tracking-tight mb-2">Drop Protocol</h2><p class="text-sm font-bold uppercase tracking-widest opacity-80">Release to upload files to current vault.</p>`, 500); }
        }
        
        function toggleSelect(e, id) { 
            if (e) e.stopPropagation(); 
            selectedItems.has(id) ? selectedItems.delete(id) : selectedItems.add(id); 
            updateSelectionUI(true); 
        }
        
        function updateSelectionUI(forceReRender = false) { 
            const b = document.getElementById("bulkActionsBar"), c = document.getElementById("selectedCount"); 
            if (forceReRender) { 
                document.querySelectorAll('.item-card').forEach(card => {
                    const id = card.getAttribute('data-id');
                    const isSelected = selectedItems.has(id);
                    const checkDiv = card.querySelector('.select-indicator');
                    
                    if (checkDiv) {
                        if(isSelected) {
                            card.classList.add('border-emerald-500', 'bg-emerald-50/20');
                            checkDiv.classList.add('bg-emerald-500', 'border-emerald-500', 'opacity-100', 'scale-100');
                            checkDiv.classList.remove('border-slate-300', 'bg-white', 'opacity-0', 'scale-90');
                            if (!checkDiv.querySelector('i[data-lucide="check"]')) {
                                checkDiv.innerHTML = '<i data-lucide="check" class="w-4 h-4 text-white"></i>';
                                lucide.createIcons();
                            }
                        } else {
                            card.classList.remove('border-emerald-500', 'bg-emerald-50/20');
                            checkDiv.classList.remove('bg-emerald-500', 'border-emerald-500', 'opacity-100', 'scale-100');
                            checkDiv.classList.add('border-slate-300', 'bg-white', 'opacity-0', 'scale-90');
                            checkDiv.innerHTML = '';
                        }
                    }
                });
                document.querySelectorAll('#vaultTableBody tr').forEach(tr => {
                    const id = tr.getAttribute('data-id');
                    const isSelected = selectedItems.has(id);
                    const cb = tr.querySelector('input[type="checkbox"]');
                    if(isSelected) {
                        tr.classList.add('bg-emerald-50/30');
                        if(cb) cb.checked = true;
                    } else {
                        tr.classList.remove('bg-emerald-50/30');
                        if(cb) cb.checked = false;
                    }
                });
                const selectAllCb = document.getElementById('selectAllCheckbox');
                if (selectAllCb) selectAllCb.checked = (selectedItems.size === vaultState.filtered.length && vaultState.filtered.length > 0);
            } 
            
            const count = selectedItems.size;
            if (count > 0) { 
                c.innerText = count; 
                b.classList.remove("translate-y-[200%]", "opacity-0"); 
                
                const archiveBtnText = document.getElementById("archiveBtnText");
                const trashBtnText = document.getElementById("trashBtnText");
                if (count > 1) {
                    if (archiveBtnText) archiveBtnText.innerText = "Archive All";
                    if (trashBtnText) trashBtnText.innerText = "Trash All";
                } else {
                    if (archiveBtnText) archiveBtnText.innerText = "Archive";
                    if (trashBtnText) trashBtnText.innerText = "Trash";
                }
            } 
            else b.classList.add("translate-y-[200%]", "opacity-0"); 
        }
        
        function toggleSelectAll() { 
            const cb = document.getElementById('selectAllCheckbox'); 
            const isAll = cb ? cb.checked : false; 
            vaultState.filtered.forEach(i => {
                if (!i.is_locked) isAll ? selectedItems.add(i.id.toString()) : selectedItems.delete(i.id.toString());
            }); 
            updateSelectionUI(true);
        }

        function clearSelection() { selectedItems.clear(); if(document.getElementById('selectAllCheckbox')) document.getElementById('selectAllCheckbox').checked = false; updateSelectionUI(true); }
        function toggleViewMode(m) { viewMode = m; document.getElementById("vaultGrid").classList.toggle("hidden", m !== "grid"); document.getElementById("vaultList").classList.toggle("hidden", m !== "list"); document.getElementById("gridToggle").className = m === "grid" ? "p-3 rounded-xl transition-all bg-[#03acfa] text-white shadow-md" : "p-3 rounded-xl text-slate-400 hover:bg-slate-50"; document.getElementById("listToggle").className = m === "list" ? "p-3 rounded-xl transition-all bg-[#03acfa] text-white shadow-md" : "p-3 rounded-xl text-slate-400 hover:bg-slate-50"; }
        function renderPaginationUI() { const c = document.getElementById("paginationContainer"), t = Math.ceil(vaultState.filtered.length / vaultState.limit); if (!t) { c.innerHTML = ""; return; } c.innerHTML = `<p class="text-[11px] font-black text-slate-400 uppercase tracking-[2px]">Page ${vaultState.currentPage} of ${t}</p><div class="flex gap-2"><button class="p-3 bg-white border border-slate-200 rounded-xl active:scale-95 shadow-sm disabled:opacity-30" onclick="vaultState.currentPage--; displayResults();" ${vaultState.currentPage === 1 ? 'disabled' : ''}><i data-lucide="chevron-left" class="w-4 h-4"></i></button><button class="p-3 bg-white border border-slate-200 rounded-xl active:scale-95 shadow-sm disabled:opacity-30" onclick="vaultState.currentPage++; displayResults();" ${vaultState.currentPage === t ? 'disabled' : ''}><i data-lucide="chevron-right" class="w-4 h-4"></i></button></div>`; lucide.createIcons(); }
        
        function previewFile(i) { 
            const fileName = i.storage_name || i.name;
            const e = fileName.split(".").pop().toLowerCase();
            const p = `../uploads/vault/${fileName}`; 
            document.getElementById("prevName").innerText = i.name; 
            document.getElementById("prevType").innerText = e || "Protocol Data"; 
            document.getElementById("prevSize").innerText = formatSize(i.size); 
            document.getElementById("prevDate").innerText = i.date || "-"; 
            document.getElementById("prevPath").innerText = currentPath.length ? currentPath.map(x=>x.name).join(' / ') : '/Root'; 
            const c = document.getElementById("previewContent"); 
            c.innerHTML = ""; 
            if(["jpg","jpeg","png","gif","webp"].includes(e)) c.innerHTML = `<img src="${p}" class="max-w-full max-h-full rounded-2xl shadow-2xl">`; 
            else if(e==="pdf") c.innerHTML = `<iframe src="${p}#toolbar=0" class="w-full h-full rounded-2xl shadow-2xl"></iframe>`; 
            else c.innerHTML = `<div class="text-center text-slate-400 font-black tracking-widest uppercase"><i data-lucide="file-question" class="w-24 h-24 mx-auto mb-4 opacity-50"></i>No Visual Protocol</div>`; 
            document.getElementById("prevDownloadBtn").onclick = () => { const a = document.createElement("a"); a.href = p; a.download = i.name; a.click(); }; 
            document.getElementById("previewOverlay").classList.replace("hidden", "flex"); 
            lucide.createIcons(); 
        }
        
        function closePreview() { document.getElementById("previewOverlay").classList.replace("flex", "hidden"); }
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
        function handleLogout() { document.getElementById('logoutModal').classList.remove('hidden'); document.getElementById('logoutModal').classList.add('flex'); }
        function closeLogoutModal() { document.getElementById('logoutModal').classList.add('hidden'); document.getElementById('logoutModal').classList.remove('flex'); }
    </script>
</body>
</html>