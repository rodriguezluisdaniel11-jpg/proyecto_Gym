/* =====================================================
   INSCRIPCION.JS
   Lógica del formulario de inscripción de GYM+:
   1) Abrir y cerrar el modal
   2) Preseleccionar el plan según el botón que se presionó
   3) Validar los campos (mensajes en español)
   4) Enviar los datos al servidor (/api/inscripcion)
===================================================== */

/* ---------- 1. REFERENCIAS A ELEMENTOS DEL HTML ---------- */
const signupModal   = document.getElementById('signupModal');
const signupForm    = document.getElementById('signupForm');
const signupStatus  = document.getElementById('signupStatus');
const signupSubmit  = document.getElementById('signupSubmit');
const signupOpeners = document.querySelectorAll('.open-signup-modal'); // Todos los botones "Inscríbete"
const signupClosers = document.querySelectorAll('[data-close-signup]'); // Fondo oscuro y botón X

/* ---------- 2. ABRIR / CERRAR EL MODAL ---------- */

// Abre el modal. Si el botón trae data-plan, deja ese plan marcado.
function openSignupModal(event) {
    if (event) event.preventDefault(); // Evita que el enlace salte de página

    const plan = event?.currentTarget?.dataset?.plan;
    if (plan) {
        const radio = signupForm.querySelector(`input[name="plan"][value="${plan}"]`);
        if (radio) radio.checked = true;
    }

    signupModal.classList.add('is-open');
    signupModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open'); // Bloquea el scroll de la página

    // Pone el cursor en el primer campo
    setTimeout(() => document.getElementById('fNombre').focus(), 250);
}

// Cierra el modal
function closeSignupModal() {
    signupModal.classList.remove('is-open');
    signupModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
}

signupOpeners.forEach(btn => btn.addEventListener('click', openSignupModal));
signupClosers.forEach(btn => btn.addEventListener('click', closeSignupModal));

// Tecla Escape también cierra el modal
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeSignupModal();
});

/* ---------- 3. VALIDACIÓN ---------- */

// Muestra (o limpia) el mensaje de error debajo de un campo
function setFieldError(name, message) {
    const slot = signupForm.querySelector(`[data-error-for="${name}"]`);
    if (slot) slot.textContent = message || '';

    signupForm.querySelectorAll(`[name="${name}"]`).forEach(field => {
        field.classList.toggle('has-error', Boolean(message));
    });
}

// Revisa todos los campos. Devuelve true si todo está bien.
function validateForm() {
    const f = signupForm.elements;
    const errors = {};

    // Nombre: mínimo 3 caracteres
    if (f.nombre.value.trim().length < 3) {
        errors.nombre = 'Escribe tu nombre completo.';
    }

    // Teléfono: entre 10 y 15 dígitos (se aceptan guiones, espacios y paréntesis)
    const digitos = f.telefono.value.replace(/\D/g, '');
    if (digitos.length < 10 || digitos.length > 15) {
        errors.telefono = 'Escribe un teléfono válido (mínimo 10 dígitos).';
    }

    // Correo: formato básico nombre@dominio.ext
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(f.correo.value.trim())) {
        errors.correo = 'Escribe un correo válido.';
    }

    // Plan: debe haber uno marcado
    if (!signupForm.querySelector('input[name="plan"]:checked')) {
        errors.plan = 'Elige un plan.';
    }

    // Horario y objetivo: no pueden quedar en la opción vacía
    if (!f.horario.value) errors.horario = 'Elige un horario.';
    if (!f.objetivo.value) errors.objetivo = 'Elige un objetivo.';

    // Casilla de aceptación
    if (!f.acepta.checked) errors.acepta = 'Debes aceptar para continuar.';

    // Pinta u oculta cada error
    ['nombre', 'telefono', 'correo', 'plan', 'horario', 'objetivo', 'acepta']
        .forEach(name => setFieldError(name, errors[name]));

    // Lleva el cursor al primer campo con error
    const firstError = Object.keys(errors)[0];
    if (firstError) {
        const target = signupForm.querySelector(`[name="${firstError}"]`);
        target?.focus();
    }

    return Object.keys(errors).length === 0;
}

// Mientras el usuario corrige, se quita el error de ese campo
signupForm.addEventListener('input', event => {
    if (event.target.name) setFieldError(event.target.name, '');
});

/* ---------- 4. ENVÍO DE DATOS ---------- */

// Muestra un mensaje general debajo del formulario (tipo: 'ok' o 'error')
function showStatus(message, type) {
    signupStatus.textContent = message;
    signupStatus.className = 'form-status ' + (type ? 'is-' + type : '');
}

signupForm.addEventListener('submit', async event => {
    event.preventDefault(); // Evita que el navegador recargue la página
    showStatus('', '');

    if (!validateForm()) return;

    // Arma el objeto con los datos del formulario
    const f = signupForm.elements;
    const datos = {
        nombre:      f.nombre.value.trim(),
        telefono:    f.telefono.value.trim(),
        correo:      f.correo.value.trim(),
        plan:        signupForm.querySelector('input[name="plan"]:checked').value,
        horario:     f.horario.value,
        objetivo:    f.objetivo.value,
        comentarios: f.comentarios.value.trim()
    };

    // Desactiva el botón para evitar envíos dobles
    signupSubmit.disabled = true;
    signupSubmit.textContent = 'Enviando...';

    try {
        const respuesta = await fetch('./api/inscripcion.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            showStatus(resultado.message || 'No pudimos registrar tu inscripción.', 'error');
            return;
        }

        // Éxito: mensaje, limpiar formulario y cerrar luego de unos segundos
        showStatus('✓ ¡Inscripción enviada! Pronto nos comunicaremos contigo.', 'ok');
        signupForm.reset();
        setTimeout(() => {
            closeSignupModal();
            showStatus('', '');
        }, 2800);

    } catch (error) {
        // Pasa cuando el servidor está apagado o la página se abrió como archivo (file://)
        console.error(error);
        showStatus('No se pudo conectar con el servidor. Verifica que Apache y MySQL estén iniciados en XAMPP y abre el proyecto desde http://localhost/proyecto_Gym', 'error');

    } finally {
        // Reactiva el botón pase lo que pase
        signupSubmit.disabled = false;
        signupSubmit.textContent = 'Enviar inscripción';
    }
});
