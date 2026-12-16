# Estadísticas de encuestas

## Configuración local

Usa `MENSAJERIA_API_URL` (la misma URL de Campañas) y verifica TLS.
Si el servidor utiliza una CA interna que no está instalada en el almacén
de confianza, configurar `MENSAJERIA_CA_BUNDLE` con la ruta del certificado
de CA, accesible desde PHP. No desactivar la validación TLS.

Ejecutar las migraciones y limpiar la configuración:

```sh
php artisan migrate
php artisan optimize:clear
```

El tablero muestra estadísticas institucionales. Sus fechas se aplican a
`start` y `end` de los endpoints de mensajería, independientemente de
las fechas de creación de las encuestas locales. Sin fechas se consulta
todo el historial. Los tres endpoints consultados utilizan GET:

- `/encuesta-data/resumen`
- `/encuesta-data/resumen-tipo` (opcional `tipo`)
- `/encuesta-data/detalle-personas` (obligatorio `tipo`)

## Asociación con una encuesta local

El `TIPO_ID` de mensajería no es el ID local. La migración agrega
`encuestas.id_externo`, nullable y único. No se completa automáticamente
ni se puede enviar desde el formulario. Las encuestas existentes se
mantienen sin vincular hasta que se confirme su correspondencia.
Cuando se implemente el alta por API, guardar en este campo el `id`
devuelto por el servicio.

Para probar una encuesta ya existente, un operador de confianza puede
vincularla en la **base local de pruebas** después de confirmar que el tipo
externo corresponde exactamente a la encuesta del propietario. En
`php artisan tinker` (sustituir ambas variables con IDs verificados):

```php
$encuesta = App\Models\Encuesta::findOrFail($idLocalVerificado);
$encuesta->id_externo = $idExternoVerificado;
$encuesta->save();
```

No vincular usando coincidencias de nombre o ID, ni asociar encuestas
ajenas solo para ver sus resultados.

En **Ver resultados**, la consulta utiliza exclusivamente el ID externo
guardado. El seguimiento por encuesta solo se solicita al abrir su pestaña
y después de verificar autenticación, propiedad y vínculo. No muestra
nombres, teléfonos, códigos de persona, atención, agendamiento ni
observaciones, y la respuesta no se almacena en caché. Las estadísticas
por tipo no muestran información identificatoria de pacientes.

Los indicadores reflejan el total y la tasa que devuelve la API. Un cero
real no es lo mismo que una respuesta no disponible. Una lista vacía no
se considera un error. No se muestran puntuaciones ni respuestas por
pregunta porque estos endpoints aún no las devuelven. El cálculo y
envío de encuestas siguen siendo responsabilidad del backend.

## Pruebas automatizadas

Con las dependencias instaladas, un entorno de pruebas y la base SQLite
en memoria de phpunit.xml (no producción):

```sh
php artisan test --filter=EncuestaEstadisticasServiceTest
php artisan test --filter=EncuestaResultadosTest
```

Los tests configuran un dominio ficticio y `Http::fake()`, bloquean
solicitudes no simuladas y comprueban filtros, identificación externa,
respuestas vacías y errores, privacidad y autorización. No llaman a
mensajería real.
