# Cambios 0.5.4 · Entregabilidad de correo

## Qué cambió

- Cuando se crea una cotización, el cliente recibe una confirmación y el correo comercial recibe los datos para seguimiento.
- Los avisos de pago de WooCommerce y las nuevas cotizaciones usan un mismo remitente, nombre visible y correo de respuesta configurables en **Más Metros > Ajustes**.
- Todos los mensajes salen por `wp_mail`, de modo que el SMTP transaccional instalado en WordPress puede aplicar TLS y autenticación al envío.
- Cada aviso exitoso queda marcado en la cotización o pedido para no duplicarse ante reintentos o eventos repetidos.

## Configuración obligatoria fuera del plugin

La llegada a bandeja de entrada no se puede garantizar únicamente desde código. Antes de producción hay que configurar un proveedor SMTP transaccional con una cuenta del dominio de Más Metros y publicar/verificar SPF, DKIM y DMARC en el DNS del dominio. El correo configurado como remitente debe pertenecer al mismo dominio autenticado. Después se debe enviar una prueba a Gmail y revisar en “Mostrar original” que SPF, DKIM y DMARC aparezcan como `PASS`.
