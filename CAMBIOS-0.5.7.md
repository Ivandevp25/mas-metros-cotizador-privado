# Cambios 0.5.7 · Corrección de interfaz y Excel

- El panel de envío por correo ahora se inserta dentro del área de contenido de WordPress. Ya no queda debajo del menú lateral en pantallas estrechas o con zoom alto.
- Los campos de correo, tamaño de lote y botón se muestran en una misma fila cuando hay espacio y se adaptan en pantallas pequeñas.
- Se corrigió el orden interno del XML de las hojas Excel. El filtro ahora se escribe antes de las celdas combinadas, que es el orden exigido por Excel; así deja de aparecer el aviso de recuperación del archivo.
- Se agregó una prueba automatizada que genera el paquete XLSX y valida ese orden, además de comprobar que incluya las hojas Cotizaciones e Inventario.
