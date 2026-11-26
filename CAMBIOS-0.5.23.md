# Cambios 0.5.23

Ajuste **solo visual** de la sección del cotizador en la home ("Hacer más visible y atractivo el cotizador en línea"). No cambia la lógica, los cálculos, el envío a HubSpot, WooCommerce/Wompi ni los correos.

- Nueva hoja `assets/hero.css`. Solo se carga con los shortcodes de diseño `[mas_metros_cotizador_diseno_1]` a `[mas_metros_cotizador_diseno_4]`. El cotizador simple `[mas_metros_cotizador]` (página de calculadora) queda igual.
- Encabezado alineado a la izquierda, con insignia de punto naranja, título en dos líneas (la segunda en naranja), subtítulo más visible y fondo azul con una puerta enrollable naranja difuminada a la derecha.
- Si el Diseño 1 conserva los textos originales, se muestran los de la propuesta: "Fácil, rápido y en línea", "Tu bodega y mudanza, a unos clics." y "Cotiza tu bodega o mudanza y completa tu reserva en línea, a tu ritmo." Lo que se edite en **Más Metros > Ajustes** siempre manda. En el título, `|` separa la parte blanca de la naranja.
- Tarjeta sin la barra azul superior. En el primer paso se ocultan "EMPECEMOS" y el pie gris, y el botón pasa a ser un CTA naranja a todo el ancho que dice **Cotizar servicio →**.
- El texto, el ID (`next-empecemos`) y el `data-ref` del botón no cambian, así que GTM/Analytics no se ven afectados. El rótulo "Cotizar servicio" se dibuja solo con CSS.
- Debajo del CTA, solo en el primer paso: "1. Elige tu servicio · 2. Conoce el precio · 3. Reserva y paga" y el enlace "¿Prefieres acompañamiento? Habla con un asesor", que usa el WhatsApp configurado en los ajustes.
- Desde el segundo paso, el asistente se ve igual que en 0.5.22 (botones Anterior y Siguiente).
- Foto de fondo real opcional: `.mmq--hero{--mmq-photo:url('URL-de-la-foto')}` en el CSS adicional.
