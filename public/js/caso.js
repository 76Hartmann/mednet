const loggedUser = requireLogin();
renderNav('casos');

const idCaso = new URLSearchParams(window.location.search).get('id');
let caseData = null;

function renderCaseDetail(item) {
    const target = document.getElementById('caseDetail');
    target.innerHTML = `
        <h1>${escapeHtml(item.titulo)}</h1>
        <p>${escapeHtml(item.descripcion || 'Sin descripcion')}</p>
        <p><span class="badge">${escapeHtml(item.asignatura || 'Sin asignatura')}</span><span class="badge">${escapeHtml(item.estado)}</span></p>
        <p class="small">Docente: ${escapeHtml(item.docente || 'No asignado')}</p>
        <h2>Contexto del paciente</h2>
        <p style="white-space:pre-wrap;">${escapeHtml(item.contexto_paciente)}</p>
        ${(hasRole('DOCENTE') || hasRole('ADMIN')) && item.diagnostico_referencia ? `
            <h2>Diagnostico de referencia</h2>
            <p style="white-space:pre-wrap;">${escapeHtml(item.diagnostico_referencia)}</p>` : ''}
        <h2>Preguntas</h2>
        <ol>
            ${(item.preguntas || []).map(q => `<li>${escapeHtml(q.enunciado)} <span class="badge">${escapeHtml(q.tipo)}</span></li>`).join('')}
        </ol>`;
}

function renderAnswerForm(item) {
    if (!hasRole('ESTUDIANTE')) return;
    document.getElementById('answerCard').classList.remove('hidden');
    const form = document.getElementById('answerForm');
    form.innerHTML = (item.preguntas || []).map((q, index) => {
        if (q.tipo === 'opcion_multiple') {
            return `
                <div class="question-card" data-question-id="${escapeHtml(q.id_pregunta)}" data-type="opcion_multiple">
                    <h3>${index + 1}. ${escapeHtml(q.enunciado)}</h3>
                    ${(q.opciones || []).map(option => `
                        <label class="small">
                            <input type="radio" name="q-${escapeHtml(q.id_pregunta)}" value="${escapeHtml(option.id_opcion)}" required>
                            ${escapeHtml(option.texto)}
                        </label>
                    `).join('')}
                </div>`;
        }
        return `
            <div class="question-card" data-question-id="${escapeHtml(q.id_pregunta)}" data-type="abierta">
                <h3>${index + 1}. ${escapeHtml(q.enunciado)}</h3>
                <textarea class="open-answer" required placeholder="Escribe tu respuesta"></textarea>
            </div>`;
    }).join('') + '<button type="submit">Enviar respuestas</button>';
}

function collectAnswers() {
    const answers = [];
    for (const card of document.querySelectorAll('#answerForm .question-card')) {
        const idPregunta = Number(card.dataset.questionId);
        const type = card.dataset.type;
        if (type === 'opcion_multiple') {
            const selected = card.querySelector(`input[name="q-${idPregunta}"]:checked`);
            if (!selected) throw new Error('Responde todas las preguntas de opcion multiple.');
            answers.push({ id_pregunta: idPregunta, id_opcion: Number(selected.value), respuesta_texto: null });
        } else {
            const text = card.querySelector('.open-answer').value.trim();
            if (!text) throw new Error('Responde todas las preguntas abiertas.');
            answers.push({ id_pregunta: idPregunta, respuesta_texto: text, id_opcion: null });
        }
    }
    return answers;
}

function renderStudentResult(result) {
    document.getElementById('studentResultCard').classList.remove('hidden');
    const score = result.nota_sobre_5 === null ? 'Pendiente de revision manual' : `${result.nota_sobre_5} / 5`;
    document.getElementById('studentResult').innerHTML = `
        <div class="notice">
            Respondidas: ${escapeHtml(result.preguntas_respondidas)} / ${escapeHtml(result.total_preguntas)}<br>
            Opcion multiple correctas: ${escapeHtml(result.correctas_opcion_multiple)} / ${escapeHtml(result.preguntas_opcion_multiple)}<br>
            Nota automatica: <strong>${escapeHtml(score)}</strong>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Pregunta</th><th>Respuesta</th><th>Estado</th></tr></thead>
                <tbody>
                    ${(result.detalle || []).map(row => {
                        const answer = row.tipo === 'opcion_multiple' ? row.opcion_texto : row.respuesta_texto;
                        const state = row.tipo === 'opcion_multiple'
                            ? (row.es_correcta ? 'Correcta' : (row.respondida ? 'Incorrecta' : 'Sin responder'))
                            : (row.respondida ? 'Recibida para revision' : 'Sin responder');
                        return `<tr><td>${escapeHtml(row.enunciado)}</td><td>${escapeHtml(answer || '')}</td><td>${escapeHtml(state)}</td></tr>`;
                    }).join('')}
                </tbody>
            </table>
        </div>`;
}

async function loadTeacherResults() {
    if (!(hasRole('DOCENTE') || hasRole('ADMIN'))) return;
    document.getElementById('teacherResultCard').classList.remove('hidden');
    const target = document.getElementById('teacherResults');
    target.innerHTML = '<p>Cargando resultados...</p>';
    try {
        const response = await apiFetch('resultados', { params: { id_caso: idCaso } });
        const rows = response.data || [];
        if (!rows.length) {
            target.innerHTML = '<p class="small">Aun no hay respuestas de estudiantes.</p>';
            return;
        }
        target.innerHTML = `
            <table>
                <thead><tr><th>Estudiante</th><th>Email</th><th>Respondidas</th><th>Aciertos</th><th>Nota</th><th>Ultima respuesta</th></tr></thead>
                <tbody>
                    ${rows.map(row => {
                        const r = row.resultado || {};
                        return `<tr>
                            <td>${escapeHtml(row.nombre)}</td>
                            <td>${escapeHtml(row.email)}</td>
                            <td>${escapeHtml(r.preguntas_respondidas)} / ${escapeHtml(r.total_preguntas)}</td>
                            <td>${escapeHtml(r.correctas_opcion_multiple)} / ${escapeHtml(r.preguntas_opcion_multiple)}</td>
                            <td>${escapeHtml(r.nota_sobre_5 ?? 'Manual')}</td>
                            <td>${escapeHtml(row.ultima_respuesta)}</td>
                        </tr>`;
                    }).join('')}
                </tbody>
            </table>`;
    } catch (error) {
        target.innerHTML = `<div class="error">${escapeHtml(error.message)}</div>`;
    }
}

document.getElementById('answerForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage('message');
    try {
        const respuestas = collectAnswers();
        const response = await apiFetch('respuestas', {
            method: 'POST',
            body: {
                id_estudiante: loggedUser.id_usuario,
                respuestas
            }
        });
        showMessage('message', 'Respuestas enviadas correctamente.', 'success');
        renderStudentResult(response.data.resultado);
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
});

(async function init() {
    if (!idCaso) {
        showMessage('message', 'Falta el parametro id del caso.', 'error');
        return;
    }
    try {
        const response = await apiFetch('casos', { params: { id: idCaso } });
        caseData = response.data;
        renderCaseDetail(caseData);
        renderAnswerForm(caseData);

        if (hasRole('ESTUDIANTE')) {
            const result = await apiFetch('resultados', { params: { id_caso: idCaso, id_estudiante: loggedUser.id_usuario } });
            if (result.data && result.data.preguntas_respondidas > 0) {
                renderStudentResult(result.data);
            }
        }
        await loadTeacherResults();
    } catch (error) {
        showMessage('message', error.message, 'error');
    }
})();
