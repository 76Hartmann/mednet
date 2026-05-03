document.getElementById('loginForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage('message');

    const form = event.currentTarget;
    const body = {
        email: form.email.value.trim(),
        password: form.password.value
    };

    try {
        const response = await apiFetch('login', { method: 'POST', body });
        localStorage.setItem('mednet_user', JSON.stringify(response.user));
        window.location.href = `${APP_BASE}/public/asignaturas.html`;
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
});
