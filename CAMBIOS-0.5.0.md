# Más Metros Cotizador 0.5.0

## Reglas comerciales incorporadas

- El único pago disponible desde el cotizador es el **anticipo del 20 %**. La regla se impone en el servidor y no depende de valores guardados en el navegador ni de opciones antiguas.
- El seguro se calcula sobre el valor declarado por el cliente, con base mínima asegurable de **$5.000.000 COP**: 0,7 % para mudanza local, 1 % para mudanza nacional y 0,3 % para bodega.
- Las bodegas de 1, 2, 4, 5, 6, 8, 9, 45, 55 y 75 m³ se retiran del selector y del cálculo. Si un volumen queda entre capacidades, se ofrece la siguiente disponible.
- Las mudanzas locales inferiores a 10 m³ se cobran usando el mínimo comercial de 10 m³.
- Para mudanzas locales y nacionales se informa la distribución operativa de vehículos, con una capacidad máxima de 38 m³ por vehículo. El navegador recibe esta información desde el cálculo validado por el servidor.

## Correos después del pago aprobado

- Una vez WooCommerce confirma el pago, el cliente recibe una confirmación con el valor pagado y el saldo estimado pendiente.
- El correo configurado en **Más Metros > Ajustes > Correo de notificaciones comerciales** recibe la cotización, el cliente, las ciudades y los importes. El valor inicial es `cotizar@masmetros.com.co`.
- Los metadatos del pedido impiden que una repetición del evento de Wompi/WooCommerce envíe mensajes duplicados.

## Pendiente deliberadamente

El correo comercial establece un mínimo de empaque de 8 m³, pero no indica la tarifa por m³ ni si el empaque se cobra a todos los clientes o solo cuando lo solicitan. Esta versión no inventa ese importe. Antes de activarlo se debe confirmar esa tarifa y condición.

## Verificación realizada

- Sintaxis de todos los PHP y JavaScript del plugin.
- Pruebas de seguros, mínimos de mudanza, capacidades de bodega y reparto por vehículos.
- Pruebas del envío único de correos para un pago aprobado.
- Prueba del modal de pago tras moverlo al nivel superior del documento.
