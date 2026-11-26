# Cambios 0.5.13 · Modo seguro sin SMTP

- La pausa normal entre lotes aumenta de 30 a 60 segundos para reducir la presión sobre la función de correo del alojamiento.
- Se habilitan lotes de 1 y 2 cotizaciones. **1 por vez** queda identificado como el modo seguro recomendado cuando todavía no existe SMTP.
- Si WordPress devuelve uno o más errores, el proceso cambia automáticamente a una cotización por lote.
- Los reintentos después de un fallo esperan 120, 180 y 300 segundos, en lugar de insistir inmediatamente contra el servidor.
- Las cotizaciones rechazadas no se marcan como enviadas: permanecen pendientes y conservan su lugar cronológico para el siguiente intento.
- El proceso sigue comenzando por la cotización más antigua y termina con la más reciente.

Estas pausas mejoran la tolerancia a límites temporales del alojamiento, pero la entrega estable sigue requiriendo un SMTP o proveedor transaccional autenticado.
