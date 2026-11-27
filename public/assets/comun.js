// Comportamiento compartido por todas las páginas.

// ---------- Mantener la sesión activa mientras la página esté abierta ----------
const CADA_4_MINUTOS = 4 * 60 * 1000;

async function renovarToken() {
  const r = await fetch('mantener_sesion.php', {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
    cache: 'no-store',
  });
  const { token } = await r.json();
  document.querySelectorAll('input[name="csrf_token"]').forEach((i) => { i.value = token; });
}

if (document.querySelector('input[name="csrf_token"]')) {
  setInterval(() => renovarToken().catch(() => {}), CADA_4_MINUTOS);
  // Al volver a la pestaña o despertar la computadora
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') renovarToken().catch(() => {});
  });
}

// Antes de enviar, se pide un token fresco. Se escucha en `document` para que
// corran primero las validaciones del formulario: si alguna lo canceló, no se envía.
document.addEventListener('submit', async (e) => {
  const form = e.target;
  if (e.defaultPrevented || !form.querySelector('input[name="csrf_token"]') || form.dataset.enviando) return;
  e.preventDefault();
  form.dataset.enviando = '1';
  try {
    await renovarToken();
  } catch {
    // Sin conexión: se envía igual y el servidor decide.
  }
  form.submit();
});

// Si se regresa con el botón "Atrás", el formulario vuelve a quedar listo.
window.addEventListener('pageshow', () => {
  document.querySelectorAll('form[data-enviando]').forEach((f) => delete f.dataset.enviando);
});

document.addEventListener('DOMContentLoaded', () => {
  // Mostrar / ocultar contraseña
  document.querySelectorAll('.ver-clave').forEach((boton) => {
    boton.addEventListener('click', () => {
      const input = boton.parentElement.querySelector('input');
      const oculto = input.type === 'password';
      input.type = oculto ? 'text' : 'password';
      boton.textContent = oculto ? 'Ocultar' : 'Ver';
      boton.setAttribute('aria-label', oculto ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
  });

  // Campo del código 2FA: solo dígitos y envío automático al completar 6
  document.querySelectorAll('input.codigo').forEach((input) => {
    input.addEventListener('input', () => {
      input.value = input.value.replace(/\D/g, '').slice(0, 6);
      if (input.value.length === 6) {
        input.form.requestSubmit();
      }
    });
  });

  // Barra que muestra cuánto le queda al código actual (ventanas de 30 s)
  const barra = document.querySelector('.temporizador i');
  if (barra) {
    const actualizar = () => {
      const restante = 30 - (Math.floor(Date.now() / 1000) % 30);
      barra.style.width = `${(restante / 30) * 100}%`;
      barra.parentElement.classList.toggle('temporizador--final', restante <= 5);
    };
    actualizar();
    setInterval(actualizar, 1000);
  }
});
