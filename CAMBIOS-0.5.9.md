# Cambios 0.5.9 · Cancelación, diagnóstico y reintentos

- Durante un envío automático, el botón cambia a **Cancelar envío**. Si hay un lote procesándose, se termina ese lote y no se programa el siguiente. Durante la espera, la cancelación es inmediata.
- Después de cancelar, el botón permite continuar con las cotizaciones pendientes sin repetir las ya aceptadas.
- El intervalo normal aumenta de 12 a 30 segundos para reducir bloqueos por frecuencia en SMTP o en el servicio de correo del hosting.
- Si un lote no consigue enviar ningún mensaje, el panel realiza hasta tres reintentos con pausas progresivas de 30, 60 y 90 segundos.
- Se captura el mensaje real de `wp_mail_failed`, PHPMailer o cualquier excepción del transporte. El registro muestra el ticket y el motivo técnico para diferenciar límites temporales, credenciales, conexión y rechazos del servidor.
- El proceso sigue consultando en cada lote únicamente las cotizaciones publicadas que existen, en orden de la más antigua a la más nueva.
