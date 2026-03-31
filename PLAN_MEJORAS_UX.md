# Plan De Mejoras UX

## Objetivo
Reducir pantallas abrumadoras, pasos innecesarios y carga mental en la operacion diaria del sistema, sin rehacer la logica de negocio.

## Criterio De Priorizacion
- Impacto alto: mejora tareas diarias y reduce errores operativos.
- Esfuerzo bajo/medio: se puede implementar sin reestructurar todo el modulo.
- Consistencia: priorizar patrones que puedan repetirse en varios modulos.

## Prioridad 1
Estas mejoras deberian hacerse primero porque alivian uso real con poco riesgo.

### 1. Navegacion mas limpia por perfil
- Modulo: Global
- Impacto: Alto
- Esfuerzo: Medio
- Problema:
  Hoy se muestran demasiadas opciones al mismo tiempo en menu lateral y topbar.
- Mejora:
  Mostrar menos accesos rapidos por perfil y dejar solo los mas usados.
- Acciones:
  - Reducir links repetidos entre sidebar y topbar.
  - Mostrar maximo 4-6 accesos rapidos en topbar.
  - Priorizar accesos distintos segun perfil.
- Resultado esperado:
  El usuario entiende mas rapido "que hacer ahora" y navega con menos ruido.

### 2. Estandar de pantalla: resumen + filtros + tabla + acciones
- Modulo: Inventario, Compras, Ventas, Comercial, Reportes
- Impacto: Alto
- Esfuerzo: Medio
- Problema:
  Muchas pantallas entran directo a filtros y tablas sin dar contexto.
- Mejora:
  Un patron comun para listados.
- Acciones:
  - Agregar resumen superior con 3-5 metricas clave.
  - Mantener filtros compactos.
  - Pasar acciones secundarias a menus o modales.
- Resultado esperado:
  El usuario entiende que esta viendo antes de empezar a operar.

### 3. Campos avanzados colapsados por defecto
- Modulo: Usuarios, Productos, Compras, Clientes, Proveedores
- Impacto: Alto
- Esfuerzo: Bajo
- Problema:
  Formularios largos intimidan y retrasan tareas simples.
- Mejora:
  Mostrar solo campos esenciales primero.
- Acciones:
  - Crear bloque "Datos opcionales" o "Configuracion avanzada".
  - Dejar visible solo lo necesario para completar la accion principal.
- Resultado esperado:
  Menos abandono, menos errores y altas mas rapidas.

### 4. Estados mucho mas visibles
- Modulo: Compras, Ventas, Devoluciones, Pedidos, Caja
- Impacto: Alto
- Esfuerzo: Bajo
- Problema:
  El estado existe, pero no siempre domina visualmente.
- Mejora:
  Convertir el estado en una pieza central de cada ficha y listado.
- Acciones:
  - Badges mas notorios.
  - Resumen superior tipo "Estado actual".
  - Acciones segun estado.
- Resultado esperado:
  Menos errores operativos y menos dudas sobre que se puede hacer.

## Prioridad 2
Estas mejoras ordenan el sistema y aceleran operacion frecuente.

### 5. Inventario con modo mas operativo
- Modulo: Inventario
- Impacto: Alto
- Esfuerzo: Medio
- Problema:
  Productos, stock y kardex son utiles, pero pueden sentirse tecnicos.
- Mejora:
  Diferenciar mejor catalogo, operacion y trazabilidad.
- Acciones:
  - Productos: foco en crear, buscar y ver stock.
  - Stock: resumen por almacen y acceso rapido a ajuste.
  - Kardex: modo basico por defecto y filtros avanzados colapsados.
- Resultado esperado:
  Menos fatiga visual y mejor lectura del flujo real del inventario.

### 6. Flujo mas claro entre solicitudes y compras
- Modulo: Compras
- Impacto: Medio/Alto
- Esfuerzo: Medio
- Problema:
  Solicitudes y compras pueden sentirse como piezas separadas.
- Mejora:
  Hacer visible el flujo.
- Acciones:
  - Mostrar origen de la solicitud dentro de la compra.
  - Acciones rapidas aprobar/rechazar/convertir.
  - Timeline o badges de progreso.
- Resultado esperado:
  El proceso de abastecimiento se entiende mejor.

### 7. Venta como centro operativo
- Modulo: Ventas
- Impacto: Alto
- Esfuerzo: Medio
- Problema:
  Muchas acciones relacionadas estan distribuidas entre pantallas.
- Mejora:
  Hacer de la ficha de venta la pantalla central.
- Acciones:
  - Mostrar saldo, estado, cliente y acciones principales arriba.
  - Dejar visibles nota, confirmacion, anulacion, cobranza y devolucion.
  - Agregar historial rapido de movimientos relacionados.
- Resultado esperado:
  Menos ida y vuelta entre pantallas.

### 8. Ruta agrupada por flujo real
- Modulo: Comercial Ruta
- Impacto: Medio/Alto
- Esfuerzo: Medio
- Problema:
  La navegacion de ruta esta dividida por entidades, no siempre por operacion.
- Mejora:
  Reordenar visualmente por flujo de trabajo.
- Acciones:
  - Planificar.
  - Salir a ruta.
  - Vender.
  - Cobrar.
  - Cerrar.
- Resultado esperado:
  El modulo se siente mas natural para el usuario de campo.

## Prioridad 3
Estas mejoras refinan experiencia y reducen trabajo repetitivo.

### 9. Acciones rapidas en listados
- Modulo: Usuarios, Clientes, Proveedores, Ventas, Compras
- Impacto: Medio
- Esfuerzo: Medio
- Problema:
  Muchas acciones requieren entrar al detalle.
- Mejora:
  Permitir operaciones frecuentes desde el listado.
- Acciones:
  - Activar/inactivar.
  - Duplicar.
  - Ver resumen rapido.
  - Exportar segun filtro actual.
- Resultado esperado:
  Menos clics y mas velocidad operativa.

### 10. Importaciones guiadas
- Modulo: Inventario, Clientes, Proveedores
- Impacto: Medio
- Esfuerzo: Medio
- Problema:
  Importar suele ser util pero intimidante.
- Mejora:
  Flujo de 3 pasos.
- Acciones:
  - Subir archivo.
  - Validar y mostrar observaciones.
  - Confirmar.
- Resultado esperado:
  Menos errores y mejor confianza al importar.

### 11. Reportes favoritos y accesos rapidos
- Modulo: Reportes
- Impacto: Medio
- Esfuerzo: Medio
- Problema:
  Reportes puede crecer demasiado y sentirse pesado.
- Mejora:
  Llevar primero a los reportes mas usados.
- Acciones:
  - Seccion "Favoritos".
  - Reportes sugeridos por perfil.
  - Recordar filtros recientes.
- Resultado esperado:
  Menos tiempo buscando reportes.

### 12. Ultimo acceso y trazabilidad basica de usuarios
- Modulo: Usuarios
- Impacto: Medio
- Esfuerzo: Medio
- Problema:
  Falta informacion operativa sobre uso real de las cuentas.
- Mejora:
  Agregar contexto de uso.
- Acciones:
  - Ultimo acceso.
  - Fecha de creacion.
  - Si la clave es temporal o ya fue cambiada.
- Resultado esperado:
  Mejor administracion de usuarios activos/inactivos.

## Mejoras Rapidas De Bajo Esfuerzo
- Agregar placeholders mas utiles en busquedas.
- Unificar textos de botones: `Guardar`, `Cancelar`, `Volver`, `Confirmar`.
- Unificar mensajes flash de exito, advertencia y error.
- Hacer badges de estado consistentes en todos los modulos.
- Mover exportaciones secundarias a menus o modales.

## Orden Recomendado De Ejecucion
1. Navegacion mas limpia por perfil.
2. Estandar de resumen + filtros + tabla.
3. Campos avanzados colapsados.
4. Estados mas visibles.
5. Venta como centro operativo.
6. Inventario mas operativo.
7. Compras como flujo.
8. Ruta por flujo real.
9. Acciones rapidas en listados.
10. Importaciones guiadas.
11. Reportes favoritos.
12. Trazabilidad basica en usuarios.

## Siguiente Paso Sugerido
Tomar una prioridad 1 y ejecutarla completa antes de abrir otra.

Recomendacion:
- Primero: limpieza de navegacion global.
- Segundo: patron comun para listados.
- Tercero: estados visibles en ventas, compras y devoluciones.
