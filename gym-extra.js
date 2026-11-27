// CRUD de rutinas y coaches para PHP + MySQL (XAMPP).
// Endpoints REST (ver api/router.php):
//   GET api/rutinas · POST api/rutinas · PUT api/rutinas/{id} · DELETE api/rutinas/{id}
//   GET api/coaches · POST api/coaches · PUT api/coaches/{id} · DELETE api/coaches/{id}
const API_RUTINAS = './api/rutinas';
const API_COACHES = './api/coaches';

const routineForm = document.getElementById('routineForm');
const exerciseList = document.getElementById('exerciseList');
const routineStatus = document.getElementById('routineStatus');
const routineResults = document.getElementById('routineResults');
const coachForm = document.getElementById('coachForm');
const coachResults = document.getElementById('coachResults');
const coachStatus = document.getElementById('coachStatus');
const coachAdminStatus = document.getElementById('coachAdminStatus');
const cancelRoutineEdit = document.getElementById('cancelRoutineEdit');
const cancelCoachEdit = document.getElementById('cancelCoachEdit');
const coachCert = document.getElementById('coachCert');
const coachCertHint = document.getElementById('coachCertHint');
const CERT_HINT = 'Formatos: JPG, PNG, WEBP o PDF · Máximo 5 MB';
const CERT_MAX_BYTES = 5 * 1024 * 1024;
const CERT_TIPOS = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

function showExtraStatus(element, message, type) {
    element.textContent = message;
    element.className = `extra-status ${type || ''}`;
}

function makeButton(label, className, onClick) {
    const button = document.createElement('button');
    button.type = 'button'; button.className = className; button.textContent = label;
    button.addEventListener('click', onClick);
    return button;
}

function addExerciseRow(exercise = {}) {
    const row = document.createElement('div'); row.className = 'exercise-row';
    const name = document.createElement('input'); name.name = 'ejercicio'; name.type = 'text'; name.placeholder = 'Nombre del ejercicio'; name.maxLength = 80; name.required = true; name.value = exercise.nombre || '';
    const series = document.createElement('input'); series.name = 'series'; series.type = 'number'; series.min = 1; series.max = 20; series.placeholder = 'Series'; series.required = true; series.value = exercise.series || '';
    const reps = document.createElement('input'); reps.name = 'repeticiones'; reps.type = 'text'; reps.placeholder = 'Repeticiones (ej. 10-12)'; reps.maxLength = 20; reps.required = true; reps.value = exercise.repeticiones || '';
    const remove = makeButton('×', 'remove-exercise', () => {
        if (exerciseList.querySelectorAll('.exercise-row').length === 1) { showExtraStatus(routineStatus, 'La rutina debe tener al menos un ejercicio.', 'error'); return; }
        row.remove();
    });
    remove.setAttribute('aria-label', 'Eliminar ejercicio');
    row.append(name, series, reps, remove); exerciseList.appendChild(row);
}

document.getElementById('addExercise').addEventListener('click', () => addExerciseRow());

function resetRoutineForm() {
    routineForm.reset(); document.getElementById('routineId').value = '';
    exerciseList.replaceChildren(); addExerciseRow();
    document.getElementById('saveRoutine').textContent = 'Guardar rutina';
    cancelRoutineEdit.hidden = true;
}
cancelRoutineEdit.addEventListener('click', resetRoutineForm);

function renderRoutines(routines) {
    routineResults.replaceChildren();
    if (!routines.length) { const empty = document.createElement('p'); empty.className = 'extra-empty'; empty.textContent = 'Todavía no hay rutinas guardadas.'; routineResults.appendChild(empty); return; }
    routines.forEach(routine => {
        const card = document.createElement('article'); card.className = 'routine-card';
        const title = document.createElement('h4'); title.textContent = routine.nombre; card.appendChild(title);
        const meta = document.createElement('p'); meta.textContent = `${routine.grupoMuscular} · ${routine.nivel}`; card.appendChild(meta);
        const list = document.createElement('ul');
        routine.ejercicios.forEach(ex => { const li = document.createElement('li'); li.textContent = `${ex.nombre} — ${ex.series} series × ${ex.repeticiones}`; list.appendChild(li); });
        card.appendChild(list);
        if (routine.notas) { const notes = document.createElement('p'); notes.textContent = `Notas: ${routine.notas}`; card.appendChild(notes); }
        const actions = document.createElement('div'); actions.className = 'crud-card-actions';
        actions.append(makeButton('Editar', 'btn btn-ghost-dark btn-small', () => editRoutine(routine)));
        actions.append(makeButton('Eliminar', 'btn btn-danger-outline btn-small', () => deleteRoutine(routine)));
        card.appendChild(actions); routineResults.appendChild(card);
    });
}

async function requestJSON(url, options = {}) {
    const response = await fetch(url, options);
    let result;
    try { result = await response.json(); } catch { throw new Error('El servidor devolvió una respuesta no válida.'); }
    if (!response.ok) throw new Error(result.message || 'No se pudo completar la operación.');
    return result;
}

async function loadRoutines() {
    try { renderRoutines(await requestJSON(API_RUTINAS)); }
    catch (error) { showExtraStatus(routineStatus, error.message || 'No se pudieron cargar las rutinas.', 'error'); }
}

function editRoutine(routine) {
    routineForm.nombre.value = routine.nombre;
    routineForm.grupoMuscular.value = routine.grupoMuscular;
    routineForm.nivel.value = routine.nivel;
    routineForm.notas.value = routine.notas || '';
    document.getElementById('routineId').value = routine.id;
    exerciseList.replaceChildren(); routine.ejercicios.forEach(ex => addExerciseRow(ex));
    document.getElementById('saveRoutine').textContent = 'Guardar cambios'; cancelRoutineEdit.hidden = false;
    showExtraStatus(routineStatus, `Editando: ${routine.nombre}`, 'success');
    routineForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function deleteRoutine(routine) {
    if (!confirm(`¿Seguro que deseas eliminar la rutina "${routine.nombre}"? También se eliminarán sus ejercicios.`)) return;
    try {
        const result = await requestJSON(`${API_RUTINAS}/${encodeURIComponent(routine.id)}`, { method: 'DELETE' });
        showExtraStatus(routineStatus, result.message, 'success');
        if (Number(document.getElementById('routineId').value) === routine.id) resetRoutineForm();
        await loadRoutines();
    } catch (error) { showExtraStatus(routineStatus, error.message, 'error'); }
}

routineForm.addEventListener('submit', async event => {
    event.preventDefault(); showExtraStatus(routineStatus, '', '');
    const ejercicios = [...exerciseList.querySelectorAll('.exercise-row')].map(row => ({
        nombre: row.querySelector('[name="ejercicio"]').value.trim(),
        series: Number(row.querySelector('[name="series"]').value),
        repeticiones: row.querySelector('[name="repeticiones"]').value.trim()
    }));
    const id = document.getElementById('routineId').value;
    const data = { id: id ? Number(id) : undefined, nombre: routineForm.nombre.value.trim(), grupoMuscular: routineForm.grupoMuscular.value, nivel: routineForm.nivel.value, ejercicios, notas: routineForm.notas.value.trim() };
    const button = document.getElementById('saveRoutine'); button.disabled = true; button.textContent = id ? 'Actualizando...' : 'Guardando...';
    try {
        const result = await requestJSON(id ? `${API_RUTINAS}/${encodeURIComponent(id)}` : API_RUTINAS, { method: id ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
        showExtraStatus(routineStatus, result.message, 'success'); resetRoutineForm(); await loadRoutines();
    } catch (error) { showExtraStatus(routineStatus, error.message, 'error'); }
    finally { button.disabled = false; button.textContent = document.getElementById('routineId').value ? 'Guardar cambios' : 'Guardar rutina'; }
});

function resetCoachForm() {
    coachForm.reset(); document.getElementById('coachId').value = '';
    document.getElementById('sendCoach').textContent = 'Enviar solicitud'; cancelCoachEdit.hidden = true;
    coachCertHint.textContent = CERT_HINT;
}
cancelCoachEdit.addEventListener('click', resetCoachForm);

function renderCoaches(coaches) {
    coachResults.replaceChildren();
    if (!coaches.length) { const empty = document.createElement('p'); empty.className = 'extra-empty'; empty.textContent = 'Todavía no hay solicitudes de coaches.'; coachResults.appendChild(empty); return; }
    coaches.forEach(coach => {
        const card = document.createElement('article'); card.className = 'routine-card coach-card';
        const title = document.createElement('h4'); title.textContent = coach.nombre; card.appendChild(title);
        const detail = document.createElement('p'); detail.textContent = `${coach.especialidad} · ${coach.experiencia}`; card.appendChild(detail);
        const contact = document.createElement('p'); contact.textContent = `Correo: ${coach.correo} | Teléfono: ${coach.telefono}`; card.appendChild(contact);
        if (coach.descripcion) { const desc = document.createElement('p'); desc.textContent = coach.descripcion; card.appendChild(desc); }
        if (coach.certificado) {
            const cert = document.createElement('p'); cert.textContent = 'Certificado: ';
            const link = document.createElement('a'); link.className = 'cert-link'; link.href = coach.certificado;
            link.target = '_blank'; link.rel = 'noopener'; link.textContent = 'Ver archivo adjunto';
            cert.appendChild(link); card.appendChild(cert);
        }
        const date = document.createElement('p'); date.className = 'crud-date'; date.textContent = `Solicitud: ${coach.fecha}`; card.appendChild(date);
        const actions = document.createElement('div'); actions.className = 'crud-card-actions';
        actions.append(makeButton('Editar', 'btn btn-ghost-dark btn-small', () => editCoach(coach)));
        actions.append(makeButton('Eliminar', 'btn btn-danger-outline btn-small', () => deleteCoach(coach)));
        card.appendChild(actions); coachResults.appendChild(card);
    });
}

async function loadCoaches() {
    try { renderCoaches(await requestJSON(API_COACHES)); }
    catch (error) { showExtraStatus(coachAdminStatus, error.message || 'No se pudieron cargar las solicitudes.', 'error'); }
}

function editCoach(coach) {
    coachForm.nombre.value = coach.nombre; coachForm.correo.value = coach.correo;
    coachForm.telefono.value = coach.telefono; coachForm.especialidad.value = coach.especialidad;
    coachForm.experiencia.value = coach.experiencia; coachForm.descripcion.value = coach.descripcion || '';
    document.getElementById('coachId').value = coach.id;
    coachCert.value = '';
    coachCertHint.textContent = coach.certificado ? 'Ya hay un certificado guardado. Sube otro solo si quieres reemplazarlo. ' + CERT_HINT : CERT_HINT;
    document.getElementById('sendCoach').textContent = 'Guardar cambios'; cancelCoachEdit.hidden = false;
    showExtraStatus(coachStatus, `Editando solicitud de ${coach.nombre}`, 'success');
    coachForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function deleteCoach(coach) {
    if (!confirm(`¿Seguro que deseas eliminar la solicitud de ${coach.nombre}? Esta acción no se puede deshacer.`)) return;
    try {
        const result = await requestJSON(`${API_COACHES}/${encodeURIComponent(coach.id)}`, { method: 'DELETE' });
        showExtraStatus(coachAdminStatus, result.message, 'success');
        if (Number(document.getElementById('coachId').value) === coach.id) resetCoachForm();
        await loadCoaches();
    } catch (error) { showExtraStatus(coachAdminStatus, error.message, 'error'); }
}

coachForm.addEventListener('submit', async event => {
    event.preventDefault();
    const id = document.getElementById('coachId').value;
    // Validación del archivo antes de enviarlo (el servidor la repite)
    const archivo = coachCert.files[0];
    if (archivo && (!CERT_TIPOS.includes(archivo.type) || archivo.size > CERT_MAX_BYTES)) {
        showExtraStatus(coachStatus, 'El certificado debe ser JPG, PNG, WEBP o PDF y pesar máximo 5 MB.', 'error');
        return;
    }
    const data = new FormData(coachForm);   // incluye el archivo (multipart/form-data)
    const button = document.getElementById('sendCoach'); button.disabled = true; button.textContent = id ? 'Actualizando...' : 'Enviando...';
    showExtraStatus(coachStatus, '', '');
    try {
        // Con archivo se usa POST (PHP no recibe archivos en PUT); al editar: POST api/coaches/{id}/actualizar
        const result = await requestJSON(id ? `${API_COACHES}/${encodeURIComponent(id)}/actualizar` : API_COACHES, { method: 'POST', body: data });
        showExtraStatus(coachStatus, id ? '✓ Datos actualizados correctamente.' : '✓ ¡Solicitud enviada! Gracias por tu interés en formar parte de GYM+.', 'success');
        resetCoachForm(); await loadCoaches();
    } catch (error) { showExtraStatus(coachStatus, error.message || 'No se pudo completar la solicitud.', 'error'); }
    finally { button.disabled = false; button.textContent = document.getElementById('coachId').value ? 'Guardar cambios' : 'Enviar solicitud'; }
});

loadRoutines();
loadCoaches();
