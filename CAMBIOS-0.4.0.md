# Cambios técnicos · 0.4.0

## Integración de pedidos y pagos

- Nuevo puente de servidor entre la cotización y WooCommerce.
- Creación de un pedido pagable con el método Wompi habilitado en WooCommerce.
- Modal de resultado dentro del cotizador para estados aprobado, pendiente, rechazado y reembolsado.
- Retorno al mismo cotizador después de la pasarela mediante una URL validada del sitio.
- Sincronización de la solicitud del cotizador cuando WooCommerce confirma pago, fallo o reembolso.
- Compatibilidad con cobro de reserva o del valor completo, seleccionable desde los ajustes.

## Protección del importe

- El total se vuelve a calcular en PHP usando la cotización almacenada.
- El servidor ignora cualquier valor monetario enviado por el navegador.
- Se impide el pago automático cuando el cálculo requiere un asesor.
- Se exige un mínimo configurable en COP.
- Cada pedido guarda un resumen del cálculo y una huella de los datos usados.

## Prevención de pedidos duplicados

- Bloqueo atómico temporal por cotización durante la creación.
- Reutilización del pedido pendiente relacionado con la misma cotización.
- Un único concepto de cobro en el pedido, actualizado si el cálculo válido cambia antes de pagar.

## Seguridad del retorno

- El enlace de consulta del resultado usa un token diferente al token de acceso a la cotización.
- El estado final se consulta en WooCommerce; ningún parámetro de la URL puede aprobar un pago.
- La URL de retorno configurada por el navegador se acepta solamente cuando coincide con el origen y el esquema del sitio.
- La URL de pago devuelta por WooCommerce también debe ser del mismo sitio.

## Administración

- Nueva sección de ajustes para activar pagos, elegir reserva o valor completo, definir mínimo y personalizar el mensaje de éxito.
- Nuevos estados visuales para pago pendiente, pagado, fallido y reembolsado.
- Enlace entre la cotización administrativa y su pedido de WooCommerce.
- La función queda desactivada de manera predeterminada al instalar la actualización.

## Validación local realizada

- Sintaxis PHP y JavaScript.
- Token inválido rechazado.
- Precio manipulado desde navegador ignorado.
- Selección del método Wompi.
- Reutilización de pedido ante doble clic.
- Bloqueo de cotizaciones que requieren asesor.
- Consulta de estado protegida por token.
- Sincronización de pago aprobado hacia la cotización.
- Revisión visual de escritorio y móvil del modal de éxito.

La activación en producción no forma parte de esta versión local. Debe hacerse primero en Wompi Sandbox dentro del WordPress real.
