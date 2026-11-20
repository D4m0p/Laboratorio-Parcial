// Comportamiento compartido por todas las páginas.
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
