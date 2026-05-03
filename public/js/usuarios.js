requireLogin();
renderNav('usuarios');

async function loadUsers() {
    const target = document.getElementById('usersTable');
    target.innerHTML = '<p>Cargando usuarios...</p>';
    try {
        const response = await apiFetch('usuarios');
        const users = response.data || [];
        if (!users.length) {
            target.innerHTML = '<p class="small">No hay usuarios registrados.</p>';
            return;
        }
        target.innerHTML = `
            <table>
                <thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Roles</th><th>Estado</th></tr></thead>
                <tbody>
                    ${users.map(user => `
                        <tr>
                            <td>${escapeHtml(user.id_usuario)}</td>
                            <td>${escapeHtml(user.nombre)}</td>
                            <td>${escapeHtml(user.email)}</td>
                            <td>${(user.roles || []).map(role => `<span class="badge">${escapeHtml(role)}</span>`).join(' ')}</td>
                            <td>${escapeHtml(user.estado)}</td>
                        </tr>`).join('')}
                </tbody>
            </table>`;
    } catch (error) {
        target.innerHTML = `<div class="error">${escapeHtml(error.message)}</div>`;
    }
}

document.getElementById('userForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage('message');
    const form = event.currentTarget;
    try {
        await apiFetch('usuarios', {
            method: 'POST',
            body: {
                nombre: form.nombre.value.trim(),
                email: form.email.value.trim(),
                password: form.password.value,
                rol: form.rol.value
            }
        });
        form.reset();
        showMessage('message', 'Usuario creado correctamente.', 'success');
        await loadUsers();
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
});

loadUsers();
