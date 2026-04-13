(function() {
    'use strict';

    // ========== PASSWORD TOGGLE ==========
    document.querySelectorAll('.toggle-pwd').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const type = input.type === 'password' ? 'text' : 'password';
            input.type = type;
            this.textContent = type === 'password' ? '👁️' : '🙈';
        });
    });

    // ========== CARD TOGGLE (Login / Register) ==========
    const loginCard = document.getElementById('loginCard');
    const registerCard = document.getElementById('registerCard');
    const showRegisterBtn = document.getElementById('showRegisterBtn');
    const backToLoginBtn = document.getElementById('backToLoginBtn');

    // Load programs into registration dropdown
    async function loadPrograms() {
        const select = document.getElementById('regProgram');
        try {
            const res = await fetch('/nalikule-ssgms/backend/api/programs.php');
            if (!res.ok) throw new Error('Failed to fetch programs');
            const programs = await res.json();
            select.innerHTML = programs.map(p => 
                `<option value="${p.code}">${p.code} – ${p.name} ${p.faculty === 'Science' ? '🔬' : '🗣️'}</option>`
            ).join('');
        } catch (err) {
            console.error(err);
            select.innerHTML = `
                <option value="MAT/BIO">MAT/BIO – Mathematics & Biology</option>
                <option value="MAT/CHE">MAT/CHE – Mathematics & Chemistry</option>
                <option value="ENG/LAL">ENG/LAL – English & Linguistics</option>
            `;
        }
    }

    // Show register card and load programs
    showRegisterBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        loginCard.classList.add('hidden');
        registerCard.classList.remove('hidden');
        await loadPrograms();
    });

    // Back to login
    backToLoginBtn.addEventListener('click', (e) => {
        e.preventDefault();
        registerCard.classList.add('hidden');
        loginCard.classList.remove('hidden');
    });

    // ========== LOGIN ==========
    const loginForm = document.getElementById('loginForm');
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('loginEmail').value.trim();
        const password = document.getElementById('loginPassword').value;

        if (!email || !password) {
            alert('❌ Please fill in all fields.');
            return;
        }

        try {
            const res = await fetch('/nalikule-ssgms/backend/api/auth.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            });
            const data = await res.json();

            if (data.success) {
                sessionStorage.setItem('ssgms_user', JSON.stringify(data.user));
                sessionStorage.setItem('ssgms_token', data.token);
                // Redirect based on role
                if (data.user.role === 'admin') {
                    window.location.href = 'admin.html';
                } else if (data.user.role === 'instructor') {
                    window.location.href = 'instructor.html';
                } else {
                    window.location.href = 'dashboard.html';
                }
            } else {
                alert('❌ ' + (data.error || 'Login failed.'));
            }
        } catch (err) {
            console.error(err);
            alert('❌ Network error. Check XAMPP and file paths.');
        }
    });

    // ========== REGISTER ==========
    const registerForm = document.getElementById('registerForm');
    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const userData = {
            name: document.getElementById('regName').value.trim(),
            email: document.getElementById('regEmail').value.trim(),
            password: document.getElementById('regPassword').value,
            role: document.getElementById('regRole').value,
            faculty: document.getElementById('regFaculty').value,
            program: document.getElementById('regProgram').value,
            year: document.getElementById('regYear').value
        };

        if (!userData.name || !userData.email || !userData.password || !userData.program) {
            alert('❌ Please fill all required fields.');
            return;
        }
        if (userData.password.length < 6) {
            alert('❌ Password must be at least 6 characters.');
            return;
        }

        try {
            const res = await fetch('/nalikule-ssgms/backend/api/auth.php?action=register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(userData)
            });
            const data = await res.json();

            if (data.success) {
                alert('✅ Account created! Please sign in.');
                backToLoginBtn.click();
                document.getElementById('loginEmail').value = userData.email;
            } else {
                alert('❌ ' + (data.error || 'Registration failed.'));
            }
        } catch (err) {
            console.error(err);
            alert('❌ Network error. Please try again.');
        }
    });

    // ========== FORGOT PASSWORD ==========
    document.getElementById('forgotLink').addEventListener('click', (e) => {
        e.preventDefault();
        alert('📧 Please contact your administrator to reset your password.');
    });
})();
