const user = requireLogin();
renderNav('casos');

let questionCounter = 0;

if (user && (hasRole('DOCENTE') || hasRole('ADMIN'))) {
    document.getElementById('createCaseCard').classList.remove('hidden');
}

function addQuestion(type = 'opcion_multiple') {
    questionCounter++;
    const id = questionCounter;
    const container = document.getElementById('questionsContainer');
    const card = document.createElement('div');
    card.className = 'question-card';
    card.dataset.questionId = String(id);
    card.innerHTML = `
        <div class="grid">
            <div>
                <label>Enunciado</label>
                <textarea class="q-enunciado" required placeholder="Escribe la pregunta"></textarea>
            </div>
            <div>
                <label>Tipo</label>
                <select class="q-type">
                    <option value="opcion_multiple" ${type === 'opcion_multiple' ? 'selected' : ''}>Opcion multiple</option>
                    <option value="abierta" ${type === 'abierta' ? 'selected' : ''}>Abierta</option>
                </select>
                <button type="button" class="danger remove-question">Eliminar</button>
            </div>
        </div>
        <div class="q-options">
            <p class="small">Marca la opcion correcta para calificacion automatica.</p>
            ${[1, 2, 3, 4].map(n => `
                <div class="option-row">
                    <input class="q-option-text" placeholder="Opcion ${n}">
                    <label class="small"><input type="radio" class="q-correct" name="correct-${id}" ${n === 1 ? 'checked' : ''}> Correcta</label>
                </div>
            `).join('')}
        </div>`;

    container.appendChild(card);
    updateQuestionVisibility(card);

    card.querySelector('.q-type').addEventListener('change', () => updateQuestionVisibility(card));
    card.querySelector('.remove-question').addEventListener('click', () => card.remove());
}

function updateQuestionVisibility(card) {
    const type = card.querySelector('.q-type').value;
    card.querySelector('.q-options').classList.toggle('hidden', type !== 'opcion_multiple');
}

function collectQuestions() {
    const cards = [...document.querySelectorAll('.question-card')];
    const questions = cards.map((card, index) => {
        const tipo = card.querySelector('.q-type').value;
        const enunciado = card.querySelector('.q-enunciado').value.trim();
        const question = { enunciado, tipo, orden: index + 1 };

        if (tipo === 'opcion_multiple') {
            question.opciones = [...card.querySelectorAll('.option-row')]
                .map(row => ({
                    texto: row.querySelector('.q-option-text').value.trim(),
                    es_correcta: row.querySelector('.q-correct').checked
                }))
                .filter(option => option.texto !== '');
        }
        return question;
    });

    if (!questions.length) {
        throw new Error('Agrega al menos una pregunta.');
    }
    for (const question of questions) {
        if (!question.enunciado) throw new Error('Todas las preguntas deben tener enunciado.');
        if (question.tipo === 'opcion_multiple') {
            if (!question.opciones || question.opciones.length < 2) throw new Error('Cada pregunta de opcion multiple requiere al menos dos opciones.');
            if (!question.opciones.some(option => option.es_correcta)) throw new Error('Marca una opcion correcta por cada pregunta de opcion multiple.');
        }
    }
    return questions;
}

async function loadSubjectsForSelect() {
    const select = document.getElementById('id_asignatura');
    if (!select) return;
    const response = await apiFetch('asignaturas');
    const subjects = response.data || [];
    select.innerHTML = subjects.map(subject => `<option value="${escapeHtml(subject.id_asignatura)}">${escapeHtml(subject.nombre)}</option>`).join('');
    if (!subjects.length) {
        select.innerHTML = '<option value="">Crea primero una asignatura</option>';
    }
}

async function loadCases() {
    const target = document.getElementById('casesList');
    target.innerHTML = '<p>Cargando casos...</p>';
    try {
        const response = await apiFetch('casos');
        const cases = response.data || [];
        if (!cases.length) {
            target.innerHTML = '<p class="small">Aun no hay casos clinicos registrados.</p>';
            return;
        }
        target.innerHTML = cases.map(item => `
            <article class="card">
                <h3>${escapeHtml(item.titulo)}</h3>
                <p>${escapeHtml(item.descripcion || 'Sin descripcion')}</p>
                <p><span class="badge">${escapeHtml(item.asignatura || 'Sin asignatura')}</span><span class="badge">${escapeHtml(item.estado)}</span></p>
                <p class="small">Docente: ${escapeHtml(item.docente || 'No asignado')}</p>
                <p class="small">Preguntas: ${escapeHtml((item.preguntas || []).length)}</p>
                <a class="button" href="${APP_BASE}/public/caso.html?id=${encodeURIComponent(item.id_caso)}">Abrir caso</a>
            </article>
        `).join('');
    } catch (error) {
        target.innerHTML = `<div class="error">${escapeHtml(error.message)}</div>`;
    }
}

document.getElementById('addQuestionBtn')?.addEventListener('click', () => addQuestion());

document.getElementById('caseForm')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage('message');
    const form = event.currentTarget;
    try {
        const preguntas = collectQuestions();
        await apiFetch('casos', {
            method: 'POST',
            body: {
                titulo: form.titulo.value.trim(),
                descripcion: form.descripcion.value.trim(),
                id_asignatura: form.id_asignatura.value,
                id_docente: user.id_usuario,
                contexto_paciente: form.contexto_paciente.value.trim(),
                diagnostico_referencia: form.diagnostico_referencia.value.trim(),
                preguntas
            }
        });
        form.reset();
        document.getElementById('questionsContainer').innerHTML = '';
        addQuestion();
        showMessage('message', 'Caso clinico creado correctamente.', 'success');
        await loadCases();
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
});

(async function init() {
    try {
        await loadSubjectsForSelect();
        addQuestion();
        await loadCases();
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
})();
