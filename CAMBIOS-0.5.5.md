# Cambios 0.5.5 · Envío manual de cotizaciones

## Panel de prueba y seguimiento

- Se añade al final de **Más Metros > Cotizaciones** un panel para enviar por correo la copia completa de las cotizaciones.
- El administrador escribe el correo destinatario y elige lotes de 3, 4 o 5; el valor recomendado es 3 por clic.
- El botón entrega el siguiente lote pendiente y muestra cuántas cotizaciones quedan para ese destinatario.
- Cada cotización enviada queda marcada por dirección de destino. Así se evitan duplicados si se actualiza la pantalla, se presiona dos veces o se continúa con el lote siguiente.
- El envío está protegido por permisos de administrador, token de seguridad y un bloqueo temporal para no procesar dos lotes al mismo tiempo.

El límite de 3 no es una cuota de Gmail: es una medida de seguridad operativa para revisar la entrega y no generar un envío masivo por error. La autenticación SMTP, SPF, DKIM y DMARC siguen siendo necesarias para una buena entregabilidad.
