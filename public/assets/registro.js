// Validaciones del formulario de registro del lado del frontend.
// El servidor vuelve a validar todo: esto solo mejora la experiencia.
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('form-registro');
  if (!form) return;

  const campos = {
    nombre: form.elements.nombre,
    apellido: form.elements.apellido,
    usuario: form.elements.usuario,
    correo: form.elements.correo,
    clave: form.elements.clave,
    confirmar: form.elements.confirmar,
  };

  const reglasClave = {
    largo: (v) => v.length >= 8,
    mayus: (v) => /[A-Z]/.test(v),
    minus: (v) => /[a-z]/.test(v),
    numero: (v) => /\d/.test(v),
    simbolo: (v) => /[^A-Za-z0-9]/.test(v),
  };

  const reCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const reNombre = /^[\p{L}\s'-]{2,80}$/u;
  const reUsuario = /^[a-z0-9._]{4,30}$/;

  // Resultado de la consulta de disponibilidad (usuario / correo)
  const disponible = { usuario: null, correo: null };

  function marcar(input, mensaje, ok = false) {
    const label = input.closest('.campo');
    const small = label.querySelector('small.error');
    label.classList.toggle('campo--invalido', !!mensaje && !ok);
    label.classList.toggle('campo--valido', ok);
    small.textContent = mensaje || '';
    small.classList.toggle('error--ok', ok);
    small.removeAttribute('data-servidor');
  }

  function validarCampo(nombre) {
    const input = campos[nombre];
    const v = input.value.trim();

    if (v === '') return marcar(input, 'Este campo es obligatorio.'), false;

    switch (nombre) {
      case 'nombre':
      case 'apellido':
        if (!reNombre.test(v)) return marcar(input, 'Solo letras, mínimo 2.'), false;
        break;
      case 'usuario':
        if (!reUsuario.test(v)) return marcar(input, 'De 4 a 30: minúsculas, números, punto o guion bajo.'), false;
        if (disponible.usuario === false) return false; // mensaje ya puesto por la consulta
        break;
      case 'correo':
        if (!reCorreo.test(v)) return marcar(input, 'Escriba un correo válido (ej. nombre@utp.ac.pa).'), false;
        if (disponible.correo === false) return false;
        break;
      case 'clave': {
        const fallan = Object.entries(reglasClave).filter(([, f]) => !f(input.value));
        if (fallan.length) return marcar(input, 'La contraseña no cumple todos los requisitos.'), false;
        break;
      }
      case 'confirmar':
        if (input.value !== campos.clave.value) return marcar(input, 'Las contraseñas no coinciden.'), false;
        break;
    }
    if (!['usuario', 'correo'].includes(nombre)) marcar(input, '', true);
    return true;
  }

  // Indicador de fuerza y lista de requisitos
  const barraFuerza = form.querySelector('.fuerza i');
  function actualizarFuerza() {
    const v = campos.clave.value;
    let cumplidas = 0;
    for (const [regla, f] of Object.entries(reglasClave)) {
      const ok = f(v);
      form.querySelector(`[data-regla="${regla}"]`).classList.toggle('cumple', ok);
      if (ok) cumplidas++;
    }
    barraFuerza.style.width = `${(cumplidas / 5) * 100}%`;
    barraFuerza.dataset.nivel = cumplidas <= 2 ? 'baja' : cumplidas <= 4 ? 'media' : 'alta';
  }

  // Consulta al servidor si el usuario/correo ya existe (con espera de 400 ms)
  const temporizadores = {};
  function consultarDisponibilidad(nombre) {
    const input = campos[nombre];
    clearTimeout(temporizadores[nombre]);
    disponible[nombre] = null;
    const v = input.value.trim();
    const formatoOk = nombre === 'usuario' ? reUsuario.test(v) : reCorreo.test(v);
    if (!formatoOk) return;

    marcar(input, 'Verificando…');
    temporizadores[nombre] = setTimeout(async () => {
      try {
        const url = `disponibilidad.php?campo=${nombre}&valor=${encodeURIComponent(v)}`;
        const r = await fetch(url, { headers: { Accept: 'application/json' } });
        const datos = await r.json();
        if (input.value.trim() !== v) return; // la persona siguió escribiendo
        disponible[nombre] = datos.valido;
        marcar(input, datos.mensaje, datos.valido);
      } catch {
        marcar(input, ''); // si falla la red, el servidor validará al enviar
      }
    }, 400);
  }

  // Eventos
  Object.keys(campos).forEach((nombre) => {
    const input = campos[nombre];
    input.addEventListener('blur', () => validarCampo(nombre));
    input.addEventListener('input', () => {
      if (nombre === 'usuario') input.value = input.value.toLowerCase().replace(/\s/g, '');
      if (nombre === 'usuario' || nombre === 'correo') {
        consultarDisponibilidad(nombre);
      } else if (input.closest('.campo').classList.contains('campo--invalido')) {
        validarCampo(nombre);
      }
      if (nombre === 'clave') {
        actualizarFuerza();
        if (campos.confirmar.value) validarCampo('confirmar');
      }
    });
  });

  form.addEventListener('submit', (e) => {
    // Si la consulta de duplicados aún no respondió, el servidor la hará igual.
    const resultados = Object.keys(campos).map(validarCampo);
    if (resultados.includes(false)) {
      e.preventDefault();
      form.querySelector('.campo--invalido input')?.focus();
    }
  });

  if (campos.clave.value) actualizarFuerza();
});
