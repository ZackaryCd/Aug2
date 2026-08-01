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
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>My Profile | EuFile Team Leader</title>
        <link href="../styles.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        <script src="https://unpkg.com/lucide@latest"></script>
        
        <style>
            body { font-family: 'Inter', sans-serif; }
            ::-webkit-scrollbar { width: 6px; }
            ::-webkit-scrollbar-track { background: transparent; }
            ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            
            #sidebar { transition: transform 0.3s ease-in-out; }
            @media (max-width: 1024px) { #sidebar { transform: translateX(-100%); } #sidebar.open { transform: translateX(0); } }

            #sysModalOverlay { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(8px); z-index: 50000; align-items: center; justify-content: center; }
            .sys-modal { background: white; width: 100%; max-width: 420px; border-radius: 32px; padding: 40px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.15); }

            @keyframes toast-in { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
            .animate-toast { animation: toast-in 0.3s ease-out forwards; }
            .no-scrollbar::-webkit-scrollbar { display: none; }

            .profile-container { display: grid; grid-template-columns: 1fr; gap: calc(var(--spacing) * 8); }
            @media (min-width: 1024px) { .profile-container { grid-template-columns: 320px 1fr; } }

            .premium-card { background-color: var(--color-white); border: 1px solid var(--color-slate-200); border-radius: var(--radius-3xl); padding: calc(var(--spacing) * 8); box-shadow: var(--shadow-sm); position: relative; overflow: hidden; transition: box-shadow 0.3s var(--ease-out), transform 0.3s var(--ease-out); }
            .premium-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }

            .avatar-ring-container { position: relative; width: 128px; height: 128px; margin: 0 auto calc(var(--spacing) * 4); cursor: pointer; border-radius: var(--radius-full); padding: 4px; background: linear-gradient(135deg, #03acfa, var(--color-indigo-500)); transition: transform 0.3s ease; }
            .avatar-ring-container:hover { transform: scale(1.05); }
            .avatar-ring-inner { width: 100%; height: 100%; border-radius: var(--radius-full); background: var(--color-white); padding: 3px; overflow: hidden; position: relative; }
            #profilePreview { width: 100%; height: 100%; border-radius: var(--radius-full); overflow: hidden; background-color: var(--color-slate-50); }
            .avatar-hover-overlay { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.6); border-radius: var(--radius-full); display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.25s ease; color: var(--color-white); }
            .avatar-ring-container:hover .avatar-hover-overlay { opacity: 1; }

            .form-grid-2 { display: grid; grid-template-columns: 1fr; gap: calc(var(--spacing) * 6); }
            @media (min-width: 768px) { .form-grid-2 { grid-template-columns: repeat(2, 1fr); } .col-span-2 { grid-column: span 2; } }

            .premium-input-group { display: flex; flex-direction: column; gap: calc(var(--spacing) * 2); position: relative; }
            .premium-label { font-size: var(--text-xs); font-weight: var(--font-weight-black); color: var(--color-slate-500); text-transform: uppercase; letter-spacing: var(--tracking-wider); }
            .premium-input-wrapper { position: relative; display: flex; align-items: center; }
            .premium-input-icon { position: absolute; left: 20px; color: var(--color-slate-400); pointer-events: none; transition: color 0.2s ease; }
            .premium-input { width: 100%; padding: calc(var(--spacing) * 4) calc(var(--spacing) * 5) calc(var(--spacing) * 4) 52px; background-color: var(--color-slate-50); border: 1px solid var(--color-slate-200); border-radius: var(--radius-2xl); font-weight: var(--font-weight-bold); font-size: var(--text-sm); color: var(--color-slate-700); outline: none; transition: all 0.2s var(--ease-out); }
            .premium-input:focus { border-color: #03acfa; background-color: var(--color-white); box-shadow: 0 0 0 4px rgba(3, 172, 250, 0.12); }
            .premium-input:focus ~ .premium-input-icon { color: #03acfa; }
            .premium-input[readonly] { background-color: var(--color-slate-100); color: var(--color-slate-400); border-color: var(--color-slate-200); cursor: not-allowed; }

            .premium-btn-primary { background-color: #03acfa; color: var(--color-white); padding: calc(var(--spacing) * 4) calc(var(--spacing) * 8); border-radius: var(--radius-2xl); font-weight: var(--font-weight-black); font-size: var(--text-xs); text-transform: uppercase; letter-spacing: var(--tracking-widest); cursor: pointer; box-shadow: 0 10px 15px -3px rgba(3, 172, 250, 0.2); transition: all 0.2s var(--ease-out); }
            .premium-btn-primary:hover { opacity: 0.95; transform: translateY(-1px); box-shadow: 0 20px 25px -5px rgba(3, 172, 250, 0.3); }
            .premium-btn-secondary { background-color: var(--color-slate-900); color: var(--color-white); padding: calc(var(--spacing) * 4) calc(var(--spacing) * 8); border-radius: var(--radius-2xl); font-weight: var(--font-weight-black); font-size: var(--text-xs); text-transform: uppercase; letter-spacing: var(--tracking-widest); cursor: pointer; transition: all 0.2s var(--ease-out); }
            .premium-btn-secondary:hover { background-color: var(--color-slate-800); transform: translateY(-1px); }

            .checklist-item { display: flex; align-items: center; gap: calc(var(--spacing) * 3); font-size: var(--text-xs); font-weight: var(--font-weight-semibold); color: var(--color-slate-600); }
            .checklist-icon { width: 16px; height: 16px; color: var(--color-emerald-500); }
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
                    <a href="TeamLeader_Cabinet.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl transition-all group">
                        <i data-lucide="folder-open" class="w-5 h-5 group-hover:text-[#03acfa] transition-colors"></i>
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
                    <a href="TeamLeader_Profile.php" class="flex items-center gap-3 px-4 py-3 bg-[#03acfa] text-white rounded-xl shadow-md shadow-[#03acfa]/20 transition-all group">
                        <i data-lucide="user" class="w-5 h-5"></i>
                        <span class="font-semibold text-sm">My Profile</span>
                    </a>
                </div>
            </nav>

            <div class="p-6 border-t border-slate-800">
                <button onclick="handleLogout()" class="w-full flex items-center justify-center gap-2 px-4 py-3 text-rose-400 border border-rose-400/20 hover:bg-rose-500 hover:text-white rounded-xl font-bold transition-all text-sm">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    Log Out
                </button>
            </div>
        </aside>

        <main class="flex-1 overflow-y-auto scroll-smooth w-full relative bg-slate-50">
            <div class="lg:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between sticky top-0 z-30">
                <span class="font-black text-slate-900 uppercase">EuFile Team Leader</span>
                <button onclick="toggleSidebar()" class="p-2 bg-slate-100 rounded-lg"><i data-lucide="menu"></i></button>
            </div>

            <div class="p-6 lg:p-12 max-w-[1200px] mx-auto w-full">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 bg-white p-8 rounded-[40px] border border-slate-200 shadow-sm mb-6">
                    <div>
                        <h1 class="text-3xl font-black tracking-tight text-slate-900 uppercase">My Profile</h1>
                        <p class="text-sm font-medium text-slate-500 mt-1">Manage and secure your Team Leader credentials.</p>
                    </div>
                </div>

                <div class="profile-container">
                    <div class="flex flex-col gap-6">
                        <div class="premium-card text-center">
                            <div class="avatar-ring-container" onclick="document.getElementById('profilePicInput').click()">
                                <div class="avatar-ring-inner shadow-lg">
                                    <div id="profilePreview">
                                        <img src="https://ui-avatars.com/api/?name=Team+Leader&background=03acfa&color=fff" alt="Profile" class="w-full h-full object-cover">
                                    </div>
                                    <div class="avatar-hover-overlay">
                                        <i data-lucide="camera" class="w-6 h-6 mb-1"></i>
                                        <span>Upload</span>
                                    </div>
                                </div>
                            </div>

                            <h2 id="display_full_name" class="text-xl font-black text-slate-900 uppercase">Team Leader</h2>
                            <p id="display_dept" class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">Department</p>
                            
                            <div class="mt-4">
                                <span class="px-4 py-1.5 bg-[#03acfa]/10 text-[#03acfa] rounded-lg text-[9px] font-black uppercase tracking-widest">Team Leader</span>
                            </div>
                            
                            <button onclick="document.getElementById('profilePicInput').click()" class="mt-6 px-6 py-2.5 bg-slate-100 text-slate-600 rounded-full font-black text-[10px] uppercase tracking-widest hover:bg-slate-200 transition-colors">
                                Select Photo
                            </button>
                            <input type="file" id="profilePicInput" accept="image/*" class="hidden" onchange="previewImage(this)">
                        </div>

                        <div class="premium-card">
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 block">Team Activity Overview</span>
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-slate-600">Pending Endorsements</span>
                                <span id="tl_pending_count" class="text-lg font-black text-amber-500">0</span>
                            </div>
                        </div>

                        <div class="premium-card">
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Account Integrity</span>
                                <span class="text-[10px] font-bold text-emerald-500 uppercase bg-emerald-50 px-2 py-0.5 rounded-full">Secure</span>
                            </div>
                            
                            <div class="space-y-3">
                                <div class="checklist-item">
                                    <i data-lucide="shield-check" class="checklist-icon"></i>
                                    <span>SSL Connection Active</span>
                                </div>
                                <div class="checklist-item">
                                    <i data-lucide="shield-check" class="checklist-icon"></i>
                                    <span>End-to-End Cryptography</span>
                                </div>
                                <div class="checklist-item">
                                    <i data-lucide="shield-check" class="checklist-icon"></i>
                                    <span>Session Auto-Clean Guard</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-8">
                        <div class="premium-card">
                            <h3 class="text-lg font-black text-slate-900 uppercase mb-8">Personal Information</h3>
                            <form id="profileForm" class="form-grid-2">
                                <div class="premium-input-group">
                                    <label class="premium-label">First Name</label>
                                    <div class="premium-input-wrapper">
                                        <input type="text" id="first_name" name="first_name" class="premium-input" placeholder="Enter first name">
                                        <i data-lucide="user" class="w-5 h-5 premium-input-icon"></i>
                                    </div>
                                </div>
                                
                                <div class="premium-input-group">
                                    <label class="premium-label">Last Name</label>
                                    <div class="premium-input-wrapper">
                                        <input type="text" id="last_name" name="last_name" class="premium-input" placeholder="Enter last name">
                                        <i data-lucide="user" class="w-5 h-5 premium-input-icon"></i>
                                    </div>
                                </div>
                                
                                <div class="premium-input-group col-span-2">
                                    <label class="premium-label">Email Address</label>
                                    <div class="premium-input-wrapper">
                                        <input type="email" id="email" name="email" class="premium-input" placeholder="Enter email address">
                                        <i data-lucide="mail" class="w-5 h-5 premium-input-icon"></i>
                                    </div>
                                </div>
                                
                                <div class="premium-input-group col-span-2">
                                    <label class="premium-label">Department</label>
                                    <div class="premium-input-wrapper">
                                        <input type="text" id="dept_input" readonly class="premium-input">
                                        <i data-lucide="building" class="w-5 h-5 premium-input-icon"></i>
                                    </div>
                                </div>
                                
                                <div class="col-span-2 flex justify-end">
                                    <button type="button" onclick="updateProfile()" class="premium-btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>

                        <div class="premium-card">
                            <h3 class="text-lg font-black text-slate-900 uppercase mb-8">Change Password</h3>
                            <form id="securityForm" class="space-y-6">
                                <div class="premium-input-group">
                                    <label class="premium-label">Current Password</label>
                                    <div class="premium-input-wrapper">
                                        <input type="password" id="current_password" class="premium-input" placeholder="••••••••">
                                        <i data-lucide="lock" class="w-5 h-5 premium-input-icon"></i>
                                    </div>
                                </div>
                                
                                <div class="form-grid-2">
                                    <div class="premium-input-group">
                                        <label class="premium-label">New Password</label>
                                        <div class="premium-input-wrapper">
                                            <input type="password" id="new_password" class="premium-input" placeholder="••••••••">
                                            <i data-lucide="shield-alert" class="w-5 h-5 premium-input-icon"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="premium-input-group">
                                        <label class="premium-label">Confirm Password</label>
                                        <div class="premium-input-wrapper">
                                            <input type="password" id="confirm_password" class="premium-input" placeholder="••••••••">
                                            <i data-lucide="shield-check" class="w-5 h-5 premium-input-icon"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex justify-end">
                                    <button type="button" onclick="changePassword()" class="premium-btn-secondary">Update Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- SYSTEM MODAL -->
        <div id="sysModalOverlay" class="flex">
            <div class="sys-modal animate-toast">
                <div id="modalIcon" class="w-20 h-20 bg-slate-50 rounded-[30px] flex items-center justify-center mx-auto mb-8 border border-slate-100"></div>
                <h3 id="sysModalTitle" class="text-2xl font-black text-slate-900 text-center uppercase tracking-tight mb-4">Notification</h3>
                <p id="sysModalMsg" class="text-sm font-medium text-slate-500 text-center mb-10 leading-relaxed"></p>
                <div id="modalButtons" class="flex gap-4"></div>
            </div>
        </div>

        <!-- TOAST CONTAINER -->
        <div id="toastContainer" class="fixed top-8 right-8 z-[10000] flex flex-col gap-4 w-80 font-sans"></div>

        <script>
            const sysModal = {
                overlay: document.getElementById('sysModalOverlay'),
                title: document.getElementById('sysModalTitle'),
                msg: document.getElementById('sysModalMsg'),
                icon: document.getElementById('modalIcon'),
                btnContainer: document.getElementById('modalButtons'),

                show(config) {
                    this.title.innerText = config.title || 'Notice';
                    this.msg.innerText = config.message || '';
                    this.icon.innerHTML = `<i data-lucide="${config.icon || 'info'}" class="w-10 h-10 ${config.iconColor || 'text-[#03acfa]'}"></i>`;
                    this.btnContainer.innerHTML = '';

                    if(config.type === 'confirm') {
                        const cancelBtn = document.createElement('button');
                        cancelBtn.className = 'flex-1 py-4 bg-white border border-slate-200 text-slate-500 rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-50 transition-all';
                        cancelBtn.innerText = 'Cancel';
                        cancelBtn.onclick = () => { this.close(); if(config.onCancel) config.onCancel(); };
                        this.btnContainer.appendChild(cancelBtn);
                    }

                    const confirmBtn = document.createElement('button');
                    confirmBtn.className = `flex-1 py-4 ${config.danger ? 'bg-rose-500' : 'bg-[#03acfa]'} text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl hover:opacity-90 transition-all`;
                    confirmBtn.innerText = config.confirmText || 'Close';
                    confirmBtn.onclick = () => { 
                        this.close(); 
                        if(config.onConfirm) config.onConfirm(); 
                    };
                    this.btnContainer.appendChild(confirmBtn);

                    this.overlay.style.display = 'flex';
                    lucide.createIcons();
                },
                close() { this.overlay.style.display = 'none'; }
            };

            document.addEventListener('DOMContentLoaded', () => {
                sysModal.close();
                lucide.createIcons();
                fetchUserProfile();
            });

            function previewImage(input) {
                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('profilePreview').innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                    }
                    reader.readAsDataURL(input.files[0]);
                }
            }

            async function fetchUserProfile() {
                try {
                    const res = await fetch('../TeamLeader_Backend/TeamLeader_get_profile.php');
                    const data = await res.json();

                    if (data.status === 'success' && data.user) {
                        const u = data.user;
                        const firstName = u.first_name || '';
                        const lastName = u.last_name || '';
                        const fullName = `${firstName} ${lastName}`.trim() || 'TEAM LEADER';
                        const deptName = u.dept_name || 'Department';
                        
                        document.getElementById('display_full_name').innerText = fullName;
                        document.getElementById('display_dept').innerText = deptName;
                        document.getElementById('tl_pending_count').innerText = data.pending_requests || 0;

                        document.getElementById('first_name').value = firstName;
                        document.getElementById('last_name').value = lastName;
                        document.getElementById('email').value = u.email || '';
                        document.getElementById('dept_input').value = deptName;

                        const avatarPic = u.profile_pic;
                        if (avatarPic) {
                            document.getElementById('profilePreview').innerHTML = `<img src="../uploads/avatars/${avatarPic}" class="w-full h-full object-cover">`;
                        } else {
                            document.getElementById('profilePreview').innerHTML = `<img src="https://ui-avatars.com/api/?name=${encodeURIComponent(fullName)}&background=03acfa&color=fff" class="w-full h-full object-cover">`;
                        }
                    } else {
                        showToast(data.message || 'Error fetching profile data.', 'error');
                    }
                } catch (err) { 
                    console.error(err); 
                    showToast('Profile sync error.', 'error'); 
                }
            }

            async function updateProfile() {
                const formData = new FormData();
                formData.append('action', 'update_info');
                formData.append('first_name', document.getElementById('first_name').value);
                formData.append('last_name', document.getElementById('last_name').value);
                formData.append('email', document.getElementById('email').value);

                if (document.getElementById("profilePicInput").files[0]) {
                    formData.append("profile_pic", document.getElementById("profilePicInput").files[0]);
                }

                try {
                    const res = await fetch('../TeamLeader_Backend/TeamLeader_profile_actions.php', { method: 'POST', body: formData });
                    const result = await res.json();
                    
                    if (result.status === 'success') {
                        showToast('Profile Updated!');
                        fetchUserProfile();
                    } else { 
                        showToast(result.message, 'error'); 
                    }
                } catch (err) { 
                    showToast('Operation failure.', 'error'); 
                }
            }

            async function changePassword() {
                const current = document.getElementById('current_password').value;
                const newPass = document.getElementById('new_password').value;
                const confirm = document.getElementById('confirm_password').value;

                if (!current || !newPass) {
                    showToast('Fields must be complete.', 'error');
                    return;
                }

                if (newPass !== confirm) {
                    showToast('Credential mismatch.', 'error');
                    return;
                }

                const formData = new FormData();
                formData.append('action', 'change_password');
                formData.append('current_password', current);
                formData.append('new_password', newPass);

                try {
                    const res = await fetch('../TeamLeader_Backend/TeamLeader_profile_actions.php', { method: 'POST', body: formData });
                    const result = await res.json();
                    
                    if (result.status === 'success') {
                        showToast('Password Successfully Changed!');
                        document.getElementById('securityForm').reset();
                    } else { 
                        showToast(result.message, 'error'); 
                    }
                } catch (err) { 
                    showToast('Execution failure.', 'error'); 
                }
            }

            function showToast(message, type = 'success') {
                const container = document.getElementById('toastContainer');
                const toast = document.createElement('div');
                const styles = { success: 'bg-white border-emerald-500 text-emerald-700', error: 'bg-white border-rose-500 text-rose-700' };
                toast.className = `p-5 rounded-[28px] border-l-4 shadow-2xl flex items-center gap-4 animate-toast ${styles[type] || styles.success} font-sans`;
                toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-6 h-6 shrink-0"></i><span class="text-[10px] font-black uppercase tracking-[2px] leading-none">${message}</span>`;
                container.appendChild(toast);
                lucide.createIcons();
                setTimeout(() => { toast.classList.add('opacity-0', '-translate-y-4', 'transition-all', 'duration-500'); setTimeout(() => toast.remove(), 500); }, 3500);
            }

            function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('hidden'); }
            
            function handleLogout() { 
                sysModal.show({
                    type: 'confirm', title: 'Security Alert', message: 'Sign out from the workspace?', danger: true, confirmText: 'Log Out',
                    onConfirm: () => window.location.href = "../Backend/logout.php"
                });
            }
        </script>
        <script src="../common.js"></script>
    </body>
    </html>