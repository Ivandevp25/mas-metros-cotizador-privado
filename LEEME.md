# Más Metros Cotizador · 0.5.27

> **0.5.27:** modo solo captura (sin precios ni pagos para el cliente), activable en Ajustes. Consulta `CAMBIOS-0.5.27.md`.
> **0.5.26:** eventos `cotizacion_enviada` y `reserva_pagada` para Tag Manager. Consulta `CAMBIOS-0.5.26.md`.
> **0.5.25:** nuevo fondo de la sección fundido con #122F4B. Consulta `CAMBIOS-0.5.25.md`.
> **0.5.24:** colores de marca #122F4B / #E55200, sección centrada y nuevo fondo. Consulta `CAMBIOS-0.5.24.md` y `CAMBIOS-0.5.23.md`.
> **0.5.23:** rediseño visual de la sección del cotizador en la home. Consulta `CAMBIOS-0.5.23.md`.

Esta versión integra el cotizador con el sistema de pedidos de WooCommerce, deja el pago listo para pasar por la pasarela Wompi instalada en WooCommerce y corrige el retorno, la superposición del mensaje final y el reintento seguro de pagos fallidos. El cotizador no recibe números de tarjeta ni guarda credenciales de Wompi. El único importe pagable es el anticipo comercial del 20 %.

El cotizador completo ahora cuenta con una capa responsive específica para tableta, celular y pantallas estrechas. La navegación por pasos, formularios, fechas, inventario, cantidades, revisión, propuesta, botones y ventanas de pago se reorganizan sin desplazamiento horizontal, con campos legibles y controles táctiles cómodos. La pantalla de pago de WooCommerce también adapta sus tablas, marcas y acciones a celulares.

El reporte inferior de Cotizaciones respeta el contenedor adaptable del administrador de WordPress, tanto con el menú lateral abierto como contraído. Presenta únicamente las cuatro cotizaciones más recientes desde el 6 de noviembre de 2026, coloca la más nueva primero y actualiza la vista cada 30 segundos. Cada registro permite reenviar el informe completo solamente a los correos comerciales o copias que aún figuran pendientes, sin repetir los destinatarios ya confirmados.

De manera temporal, la cabecera de este reporte incluye **Enviar correo de inicio**. Este botón remite un comunicado visual de Más Metros a todos los correos comerciales y CC configurados, explicando el cierre de la etapa de pruebas, el uso anterior del Excel y el inicio del flujo automático por correo. Cada dirección se registra por separado para impedir duplicados y permitir que un fallo se reintente solo para el destinatario pendiente.

La ruta **Solo bodega** omite las pantallas exclusivas de una mudanza (destino, cuidado especial y la pregunta de interés en bodega), pero conserva origen, inventario y revisión para elegir la capacidad adecuada. Las rutas de mudanza no cambian.

La exportación de cotizaciones descarga un archivo **Excel (.xlsx)** con dos hojas: **Cotizaciones**, para la gestión comercial, e **Inventario**, con una fila por artículo o categoría solicitada. Conserva teléfonos, fechas y coordenadas como texto, traduce los estados al español y distingue una cotización normal de una solicitud de reserva, pago pendiente, reserva pagada, pago fallido o reembolso.

Cada cotización creada envía una confirmación completa al cliente y un informe completo al equipo comercial. En **Más Metros > Ajustes** se configuran nombre, correo remitente, correo para responder y uno o varios destinatarios internos. Los destinatarios se separan con coma, punto y coma o una línea nueva. Estos campos deben coincidir con una cuenta real autenticada por SMTP en el dominio de Más Metros; el plugin usa `wp_mail`, por lo que funciona con el proveedor SMTP transaccional que se configure en WordPress.

Todos los mensajes tienen una plantilla visual de Más Metros e incluyen datos del cliente, estado, reserva/pago, ubicaciones, barrio, tipo de inmueble, unidad, piso, ascensor, interés en bodega, inventario detallado, desglose, importes y coordenadas disponibles.

En **Más Metros > Cotizaciones**, al final del listado, está el panel **Enviar cotizaciones por correo**. Permite enviar una copia completa de las cotizaciones a un correo de prueba o seguimiento en lotes de 1 a 5. Sin SMTP, el modo seguro es 1 por vez; con SMTP, el lote recomendado es 3. Al iniciarlo, el panel envía el primer grupo, espera 60 segundos y continúa automáticamente hasta terminar; muestra una barra de progreso, los tickets procesados, los pendientes y cualquier error devuelto por el servidor de correo. Si aparece un error del transporte, cambia automáticamente a una cotización por lote y usa pausas de recuperación de 120, 180 y 300 segundos. El botón cambia a **Cancelar envío automático** durante el proceso.

El interruptor **Modo seguro sin SMTP** está activado de forma predeterminada. Fuerza una sola cotización por ejecución y programa la siguiente 60 segundos después, independientemente del valor visible en el selector. En condiciones ideales procesa hasta 60 cotizaciones por hora; los fallos y las pausas de recuperación reducen ese máximo.

La página debe permanecer abierta para que continúe el temporizador, pero salir de ella solo pausa el proceso: cada entrega queda registrada por cotización y destinatario. Al regresar, el panel reconstruye el avance, muestra las últimas enviadas y las próximas pendientes, y ofrece **Continuar envío restante**. Los avisos comerciales enviados automáticamente al crear una cotización también se reconocen, por lo que la herramienta de recuperación no vuelve a enviarlos a la misma cuenta. Si el correo falla pero la cotización sí se guardó en WordPress, permanece pendiente para intentarla después.

Al escribir o cambiar el correo destinatario, el panel consulta su historial sin recargar la página. Una cuenta sin registros muestra **0 enviadas** y todas las cotizaciones actuales como pendientes; una cuenta conocida recupera su avance y habilita **Continuar envío restante**. El campo opcional **Con copia (CC)** adjunta una segunda cuenta a cada mensaje y registra también las entregas de esa copia. El orden del lote siempre es cronológico: comienza con la cotización publicada más antigua y termina con la más reciente.

Al actualizar desde la versión anterior se conservan las opciones existentes. Antes de pasar a producción deben seguir activos WooCommerce, el plugin oficial de Wompi y el modo de pruebas de Wompi.

## Flujo implementado

1. El cliente completa la calculadora y el servidor vuelve a calcular el valor con las reglas internas del plugin.
2. El cotizador crea un pedido de WooCommerce con un identificador único de cotización. El navegador no decide el precio.
3. WooCommerce entrega el pedido al método de pago Wompi configurado y muestra su pantalla segura.
4. Wompi informa el resultado a WooCommerce. El estado registrado en WooCommerce es la fuente de verdad.
5. Al confirmarse el pago, se envía un correo al cliente con el anticipo y saldo estimado, y otro al correo comercial configurado con los datos de la reserva.
6. Al regresar al cotizador, una ventana oscurece el fondo y muestra pago aprobado, pendiente, rechazado o reembolsado. El mensaje de éxito puede editarse en los ajustes.
7. Si WooCommerce confirma un fallo o cancelación, el cliente puede reabrir Wompi sin crear otro pedido. Si el estado sigue pendiente, pagado o reembolsado, el reintento queda bloqueado.

El mapa de OpenStreetMap fue retirado. Origen y destino ahora exigen ciudad, dirección con estructura reconocible y barrio. Cuando el cliente marca que el inmueble es un apartamento, también se vuelven obligatorios apartamento y piso. Esta validación evita entradas evidentemente incompletas, pero no afirma que la dirección exista: la verificación real mediante autocompletado requerirá una clave restringida de Google Places y facturación habilitada.

Si la cotización necesita revisión de un asesor, no tiene un valor válido o no encuentra Wompi activo, no se genera un cobro. En ese caso se conserva el flujo de solicitud de asesor.

## Instalación segura

1. Haz una copia de seguridad de archivos y base de datos.
2. Comprueba que WooCommerce esté actualizado y que **Wompi Portal de Pagos** esté activo y configurado en modo de pruebas.
3. Sube el ZIP como actualización del plugin existente. La carpeta interna conserva el nombre `mas-metros-cotizador`, por lo que WordPress debe reconocerlo como el mismo plugin.
4. Purga la caché de WordPress/LiteSpeed y la del navegador.
5. En **Más Metros > Ajustes**, revisa la sección **Pagos con WooCommerce y Wompi** y activa **Permitir pagos desde el cotizador**.
6. En **Más Metros > Ajustes**, revisa el correo comercial y configura el mismo remitente y cuenta de respuesta que utilizará el SMTP autenticado.
7. Para la primera validación, usa **Cobrar la reserva**. El valor mínimo predeterminado es $1.500 COP.
8. Realiza un pedido completo con los datos Sandbox de Wompi y confirma que el mismo pedido quede aprobado tanto en WooCommerce como en el cotizador.

No introduzcas las llaves de Wompi en este plugin. Se administran exclusivamente desde los ajustes del plugin oficial de Wompi para WooCommerce.

## Controles de seguridad y consistencia

- El importe se recalcula en el servidor antes de crear o actualizar el pedido.
- Un valor enviado desde JavaScript no puede reemplazar el precio calculado.
- El acceso a cada cotización y al resultado del pago requiere tokens independientes.
- Los clics repetidos reutilizan el mismo pedido pendiente para evitar duplicados.
- Los reintentos solo se habilitan después de un estado definitivo fallido o cancelado y reutilizan el pedido original.
- Los pedidos ya pagados que vuelvan a abrir la URL de pago regresan al cotizador y muestran la confirmación; nunca ofrecen un segundo cobro.
- Se aplica un bloqueo breve mientras se crea el pedido para evitar carreras entre solicitudes simultáneas.
- La URL de pago debe pertenecer al mismo sitio de WordPress.
- El retorno usa un token opaco; no acepta como verdadero un estado escrito en la URL.
- Las cotizaciones que requieren asesor no se pueden cobrar automáticamente.
- La calculadora no procesa ni almacena datos de tarjeta.
- El anticipo se vuelve a calcular en el servidor y siempre corresponde al 20 % de la cotización válida.
- Los avisos de pago guardan una marca en el pedido para evitar correos duplicados ante eventos repetidos.
- Las confirmaciones de cotización guardan una marca independiente para evitar avisos duplicados.

## Prueba recomendada antes de producción

- WooCommerce y Wompi activos, pero Wompi todavía en Sandbox.
- Crear una cotización cuyo valor ya haya sido contrastado manualmente.
- Pulsar el botón de pago dos veces y verificar que exista un solo pedido.
- Aprobar el pago de prueba y comprobar el mensaje verde en el cotizador.
- Probar también un pago rechazado o cancelado.
- Revisar en WooCommerce el valor cobrado, número de cotización, origen, destino y saldo estimado.
- Verificar la recepción de eventos de Wompi y la transición final del pedido.
- Probar en computador y móvil, con la caché vacía.

Para pasar a producción, primero rota las credenciales de producción que hayan sido expuestas en capturas o conversaciones, configura las nuevas únicamente en Wompi/WooCommerce, desactiva Sandbox y ejecuta un cobro real de valor mínimo controlado. No se recomienda activar pagos reales antes de completar esa lista.

## Shortcodes

- `[mas_metros_cotizador]`: calculadora sola.
- `[mas_metros_cotizador_diseno_1]`: calculadora con diseño y textos del perfil 1.
- `[mas_metros_cotizador_diseno_2]`: perfil 2.
- `[mas_metros_cotizador_diseno_3]`: perfil 3.
- `[mas_metros_cotizador_diseno_4]`: perfil 4.

Los textos de los cuatro perfiles siguen siendo independientes. No pegues el antiguo bloque HTML junto al shortcode, porque mostraría otra calculadora con estilos diferentes.

## Compatibilidad y alcance

La actualización conserva las cotizaciones y opciones existentes. El sistema busca un método de pago habilitado cuyo identificador o nombre corresponda a Wompi; no reemplaza ni modifica las llaves del plugin de la pasarela.

La integración se validó con pruebas automatizadas locales y una revisión visual del modal. Antes de publicarla debe probarse en el WordPress real con Elementor, WooCommerce, caché y Wompi Sandbox activos.

Consulta `CAMBIOS-0.4.3.md` para la corrección del modal de preparación del pago, `CAMBIOS-0.4.2.md` para la validación de ubicaciones y reintentos, `CAMBIOS-0.4.1.md` para el rediseño de las pantallas de pago, `CAMBIOS-0.4.0.md` para la integración transaccional y `CAMBIOS-0.3.0.md` para el origen de las tarifas y cambios anteriores.

Consulta `CAMBIOS-0.5.14.md` para el ritmo fijo de una cotización por minuto; `CAMBIOS-0.5.13.md` para el modo seguro sin SMTP y las pausas adaptativas; `CAMBIOS-0.5.12.md` para la detección en tiempo real y el campo CC; `CAMBIOS-0.5.11.md` para el seguimiento unificado y la continuación de pendientes; `CAMBIOS-0.5.10.md` para la etiqueta de cancelación y la conservación visual del progreso; `CAMBIOS-0.5.9.md` para cancelación, diagnóstico y reintentos de correo; `CAMBIOS-0.5.8.md` para la alineación del panel, el orden en tiempo real y el rediseño azul de Inventario; `CAMBIOS-0.5.7.md` para la corrección estructural del archivo Excel.

Consulta `CAMBIOS-0.5.15.md` para el reporte de entrega de cotizaciones recientes y la copia comercial configurable, `CAMBIOS-0.5.16.md` para la adaptación responsive completa del cotizador y la pantalla de pago, `CAMBIOS-0.5.17.md` para el panel adaptable y el reenvío individual a destinatarios pendientes, `CAMBIOS-0.5.18.md` para el comunicado temporal de inicio, `CAMBIOS-0.5.19.md` para la consola temporal de WhatsApp, `CAMBIOS-0.5.20.md` para el filtro de revisiones y cachés, `CAMBIOS-0.5.21.md` para la corrección por lotes ligera y `CAMBIOS-0.5.22.md` para la migración del número oficial y el evento explícito de HubSpot.
