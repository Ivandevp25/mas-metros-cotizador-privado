# Cambios 0.5.14 · Una cotización por minuto

- Se agregó un interruptor visible **Modo seguro sin SMTP**, activado de forma predeterminada.
- El modo seguro fuerza una cotización por llamada y programa la siguiente 60 segundos después: hasta 60 por hora cuando no hay fallos.
- Mientras está activo, el selector de lotes queda bloqueado en 1 para evitar envíos accidentales de 3, 4 o 5.
- El destinatario en CC viaja en el mismo mensaje; no se crea un segundo proceso paralelo.
- Si la función local de correo rechaza un mensaje, el ticket conserva su estado pendiente y se reintenta tras 120, 180 y 300 segundos.
- El orden sigue siendo de la cotización más antigua a la más reciente.

El control de ritmo reduce la probabilidad de límites temporales, pero no puede reactivar una función `mail()` deshabilitada por el alojamiento. Para garantizar el transporte se requiere SMTP o una API transaccional autenticada.
