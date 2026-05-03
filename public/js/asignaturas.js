const user = requireLogin();
renderNav('asignaturas');

if (user && (hasRole('DOCENTE') || hasRole('ADMIN'))) {
    document.getElementById('createSubjectCard').classList.remove('hidden');
}

async function loadSubjects() {
    const container = document.getElementById('subjectsList');
    container.innerHTML = '<p>Cargando asignaturas...</p>';
    try {
        const response = await apiFetch('asignaturas');
        const subjects = response.data || [];
        if (!subjects.length) {
            container.innerHTML = '<p class="small">Aun no hay asignaturas registradas.</p>';
            return;
        }
        container.innerHTML = subjects.map(subject => `
            <article class="card">
                <h3>${escapeHtml(subject.nombre)}</h3>
                <p>${escapeHtml(subject.descripcion || 'Sin descripcion')}</p>
                <p><span class="badge">${escapeHtml(subject.estado)}</span></p>
                <p class="small">Docentes: ${escapeHtml(subject.docentes || 'Sin asignar')}</p>
                <p class="small">Estudiantes: ${escapeHtml(subject.total_estudiantes || 0)}</p>
                <a class="button" href="${APP_BASE}/public/casos.html">Ver casos</a>
            </article>
        `).join('');
    } catch (error) {
        container.innerHTML = `<div class="error">${escapeHtml(error.message)}</div>`;
    }
}

document.getElementById('subjectForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage('message');
    const form = event.currentTarget;
    try {
        await apiFetch('asignaturas', {
            method: 'POST',
            body: {
                nombre: form.nombre.value.trim(),
                descripcion: form.descripcion.value.trim(),
                id_docente: user.id_usuario
            }
        });
        form.reset();
        showMessage('message', 'Asignatura creada correctamente.', 'success');
        await loadSubjects();
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
});

loadSubjects();
