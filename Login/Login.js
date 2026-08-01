lucide.createIcons();

let currentMode = 'login';

// UI references
const card = document.getElementById('card');
const content = document.getElementById('form-content');
const signupExtras = document.getElementById('names-row');
const deptRow = document.getElementById('dept-row');
const cpwRow = document.getElementById('cpw-group');
const meter = document.getElementById('meter-box');
const forgotSection = document.getElementById('forgot-wrap');
const switchBtn = document.getElementById('switch-btn');
const footerLabel = document.getElementById('foot-txt');
const actionBtn = document.getElementById('submit-btn');
const actionLabel = document.getElementById('btn-label');
const viewTitle = document.getElementById('view-title');
const viewSubtitle = document.getElementById('view-subtitle');
const passIn = document.getElementById('password');
const confirmPassIn = document.getElementById('confirm-password');
const toastEl = document.getElementById('toast');

document.addEventListener('DOMContentLoaded', () => {
    loadDepartments();
    content.classList.add('view-active');
    handleUrlError(); // FIX: ipinapakita na ngayon ang toast base sa error param mula sa login_action.php
});

// ---- FIX: Toast helper (dati wala pang gumaganang toast, laging alert() lang) ----
let toastTimer = null;
let countdownTimer = null;

function paintToast(message, type, iconOverride) {
    const palette = {
        error:   { bg: 'bg-rose-50',    text: 'text-rose-600',    icon: 'alert-circle' },
        warning: { bg: 'bg-amber-50',   text: 'text-amber-600',   icon: 'alert-triangle' },
        success: { bg: 'bg-emerald-50', text: 'text-emerald-600', icon: 'check-circle-2' },
    };
    const style = palette[type] || palette.error;
    const icon = iconOverride || style.icon;

    toastEl.className = `absolute top-6 left-6 right-6 p-4 rounded-[20px] flex items-center gap-3 text-sm font-bold z-[100] shadow-lg animate-toast ${style.bg} ${style.text}`;
    toastEl.innerHTML = `<i data-lucide="${icon}" class="w-5 h-5 shrink-0"></i><span>${message}</span>`;
    toastEl.classList.remove('hidden');
    lucide.createIcons();
}

// Toast na basta lalabas at mawawala after a few seconds — ito ang default para sa
// karaniwang error/success messages.
function showToast(message, type = 'error') {
    if (!toastEl) return;
    clearInterval(countdownTimer); // huwag paglaruan ng ibang toast ang isang running countdown
    paintToast(message, type);

    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastEl.classList.add('hidden');
    }, 5000);
}

// ---- FIX: persistent na toast na may live countdown, para sa account_locked lang.
// Hindi ito mawawala sa loob ng 5 seconds tulad ng normal toast — mananatili ito
// habang bumibilang pababa, at saka lang matatanggal kapag natapos na ang lockout. ----
function showLockoutToast(totalSeconds) {
    if (!toastEl) return;
    clearTimeout(toastTimer);   // i-cancel ang auto-hide ng normal toast
    clearInterval(countdownTimer);

    let secondsLeft = totalSeconds;

    const render = () => {
        const mins = Math.floor(secondsLeft / 60);
        const secs = secondsLeft % 60;
        const timeStr = `${mins}:${String(secs).padStart(2, '0')}`;
        paintToast(`Account temporarily locked due to too many failed attempts. Try again in ${timeStr}.`, 'warning', 'lock');
    };

    render();

    countdownTimer = setInterval(() => {
        secondsLeft--;
        if (secondsLeft <= 0) {
            clearInterval(countdownTimer);
            paintToast('Lockout period ended. You may try logging in again.', 'success', 'check-circle-2');
            setTimeout(() => toastEl.classList.add('hidden'), 3000);
            return;
        }
        render();
    }, 1000);
}

// ---- FIX: binabasa ang ?error= param na ipinapadala ng login_action.php pagkatapos ng redirect ----
function handleUrlError() {
    const params = new URLSearchParams(window.location.search);
    const error = params.get('error');
    if (!error) return;

    // ---- FIX: account_locked gets its own persistent countdown toast ----
    if (error === 'account_locked') {
        const secs = parseInt(params.get('secs'), 10);
        showLockoutToast(!isNaN(secs) && secs > 0 ? secs : 15 * 60);
        window.history.replaceState({}, document.title, window.location.pathname);
        return;
    }

    const left = params.get('left');
    const leftSuffix = left !== null ? ` (${left} attempt${left == 1 ? '' : 's'} left)` : '';

    const messages = {
        invalid_password: `Incorrect password.${leftSuffix} Please try again.`,
        user_not_found: `No account found with that email.${leftSuffix}`,
        account_pending: 'Your account is still pending admin approval.',
        account_rejected: 'Your registration was not approved.',
        account_inactive: 'This account has been archived. Contact your administrator.',
    };

    showToast(messages[error] || 'Something went wrong. Please try again.', 'error');

    // Linisin ang URL para hindi paulit-ulit lumabas ang toast pag nag-refresh
    window.history.replaceState({}, document.title, window.location.pathname);
}

function loadDepartments() {
    const deptSelect = document.getElementById('department');
    fetch('../Backend/get_Departments.php')
        .then(res => res.json())
        .then(data => {
            deptSelect.innerHTML = '<option value="" disabled selected>Select Department</option>';
            data.forEach(dept => {
                const option = document.createElement('option');
                option.value = dept.name;
                option.textContent = dept.name;
                deptSelect.appendChild(option);
            });
        })
        .catch(err => console.error('Error:', err));
}

function toggleView(mode) {
    const roleRow = document.getElementById('role-row');
    currentMode = mode;
    content.classList.remove('view-active');
    
    setTimeout(() => {
        card.classList.toggle('is-signup', mode === 'signup');
        
        if(mode === 'login') {
            viewTitle.textContent = 'Log In';
            viewSubtitle.textContent = 'Enter your credentials to continue.';
            actionLabel.textContent = 'Log In';
            roleRow.classList.add('hidden');
            signupExtras.classList.add('hidden');
            deptRow.classList.add('hidden');
            cpwRow.classList.add('hidden');
            meter.classList.add('hidden');
            forgotSection.classList.remove('hidden');
            switchBtn.textContent = 'Sign Up';
            footerLabel.textContent = "New around here?";
        } else {
            viewTitle.textContent = 'Sign Up';
            viewSubtitle.textContent = 'Create your secure account.';
            actionLabel.textContent = 'Create Account';
            roleRow.classList.remove('hidden');
            signupExtras.classList.remove('hidden');
            deptRow.classList.remove('hidden');
            cpwRow.classList.remove('hidden');
            meter.classList.remove('hidden');
            forgotSection.classList.add('hidden');
            switchBtn.textContent = 'Log In';
            footerLabel.textContent = "Already a member?";
        }
        lucide.createIcons();
        setTimeout(() => content.classList.add('view-active'), 50);
    }, 400);
}

// Password toggle
document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.getAttribute('data-target'));
        
        if (input) {
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<i data-lucide="eye-off" class="w-5"></i>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<i data-lucide="eye" class="w-5"></i>';
            }
            lucide.createIcons();
        }
    });
});

switchBtn.addEventListener('click', () => toggleView(currentMode === 'login' ? 'signup' : 'login'));

// ---- FIX: helper para malaman kung kumpleto na ang password requirements ----
function getPasswordChecks(val) {
    return {
        len: val.length >= 8,
        num: /\d/.test(val),
        spec: /[!@#$%^&*(),.?":{}|<>]/.test(val),
        case: /[a-z]/.test(val) && /[A-Z]/.test(val)
    };
}

// Removed e.preventDefault() for login to allow PHP redirection.
// Registration will still need a separate register_action.php if using direct POST.
document.getElementById('auth-form').addEventListener('submit', function(e) {
    if (currentMode === 'login') {
        // Allow standard form submission for redirection
        actionLabel.textContent = 'Authenticating...';
        return; 
    }

    // ---- FIX: i-validate muna ang password requirements bago mag-AJAX submit ----
    const tests = getPasswordChecks(passIn.value);
    const allMet = Object.values(tests).every(Boolean);

    if (!allMet) {
        e.preventDefault();
        showToast('Password does not meet all the requirements below.', 'warning');
        return;
    }

    if (passIn.value !== confirmPassIn.value) {
        e.preventDefault();
        showToast('Passwords do not match.', 'warning');
        return;
    }

    // Signup logic still uses AJAX (Requires register.php to return JSON)
    e.preventDefault();
    actionBtn.disabled = true;
    const prevLabel = actionLabel.textContent;
    actionLabel.textContent = 'Processing...';

    const formData = new FormData(this);
    const payload = Object.fromEntries(formData.entries());

    fetch('../Backend/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast('Registration submitted! Await admin approval before logging in.', 'success');
            toggleView('login');
        } else {
            showToast(data.msg || 'Registration failed.', 'error');
        }
    })
    .catch(() => showToast('Server connection failed.', 'error'))
    .finally(() => {
        actionBtn.disabled = false;
        actionLabel.textContent = prevLabel;
    });
});

// Strength Meter Logic
passIn.addEventListener('input', () => {
    if (currentMode !== 'signup') return;
    const val = passIn.value;
    const tests = getPasswordChecks(val);
    
    let points = 0;
    Object.keys(tests).forEach(k => {
        const item = document.querySelector(`[data-req="${k}"]`);
        const dot = item.querySelector('.check-dot');
        if (tests[k]) {
            item.classList.add('text-emerald-500');
            dot.classList.add('bg-emerald-500', 'border-emerald-500');
            points++;
        } else {
            item.classList.remove('text-emerald-500');
            dot.classList.remove('bg-emerald-500', 'border-emerald-500');
        }
    });

    // ---- FIX: dati hindi na-a-remove ang bg-slate-100, kaya di talaga nagbabago
    // ang kulay ng bars kahit tama na ang requirements. Toggle na ngayon ito properly. ----
    const bars = document.querySelectorAll('.bar-seg');
    bars.forEach((b, i) => {
        const shouldBeGreen = points > i;
        b.classList.remove('bg-slate-100', 'bg-amber-500', 'bg-emerald-500');
        if (shouldBeGreen) {
            b.classList.add(points <= 2 ? 'bg-amber-500' : 'bg-emerald-500');
        } else {
            b.classList.add('bg-slate-100');
        }
    });
});