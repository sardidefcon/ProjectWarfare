# Servidor de la beta

Cómo se instala y se maneja el servidor de la beta. Todo está en `deploy/beta` y se maneja con una sola orden, `stratcom`. `stratcom help` enumera lo que sabe hacer.

## Qué monta

- **Sistema**: actualizaciones de seguridad automáticas, 2 GB de memoria de reserva, cortafuegos con solo tres puertos abiertos (22, 80 y 443), y bloqueo de quien prueba contraseñas de SSH.
- **Juego**: web, aplicación, base de datos, correos y programador de tareas, cada uno en su contenedor. La base de datos no tiene puerto hacia fuera y su contraseña se genera en el servidor. No se instalan phpMyAdmin ni el servidor de avisos.
- **Https**: certificado de Let's Encrypt, que se pide y se renueva solo.
- **Web cerrada**: nace con un usuario y una contraseña comunes para todo el sitio. Se abre con `stratcom open`, que no deja hacerlo si falta algo.
- **Copias**: cada día a las 04:30 UTC. Se guardan 7 días en el servidor y 30 en Cloudflare R2.

## 1. Dominio

En Cloudflare, para el dominio:

1. **DNS > Records**: dos registros de tipo A, `@` y `www`, con la dirección IPv4 del servidor y la nube naranja ("Proxied"). No añadas registros AAAA (IPv6).
2. **SSL/TLS > Overview > Configure**: modo **Full (strict)**. Con "Flexible" la web entra en un bucle de redirecciones.
3. **SSL/TLS > Edge Certificates**: **Always Use HTTPS** desactivado. El servidor ya pasa todo a https, y activado puede impedir que se cree o se renueve el certificado.

Hasta que el servidor está instalado y tiene certificado, la web da error. Es normal.

### Quitar la nube naranja

Varias operadoras españolas bloquean direcciones de Cloudflare en días de fútbol. Si el juego deja de abrirse a parte de los jugadores, sobre todo en fin de semana y no con datos de otra compañía, cambia los dos registros a "DNS only" (nube gris). Surte efecto en unos minutos y en el servidor no hay que tocar nada: el certificado es el mismo y la dirección de cada jugador se lee bien de las dos formas. Se pierde la protección de Cloudflare ante ataques hasta que se vuelva a poner en naranja.

## 2. Instalar

Un servidor con Ubuntu 22.04 o posterior, vacío. Como `root`:

```
curl -fsSLO https://raw.githubusercontent.com/sardidefcon/ProjectWarfare/main/deploy/beta/install.sh
bash install.sh playstratcom.com
```

Si encuentra algo instalado, se detiene sin cambiar nada. Se puede repetir: conserva las contraseñas y los datos. Al terminar enseña el estado, y `stratcom close` da una contraseña de entrada nueva cuando haga falta.

Después conviene entrar por SSH solo con clave. Se añade desde tu ordenador con `ssh-copy-id root@IP`, se entra otra vez para comprobar que ya no pide contraseña y se ejecuta `stratcom lock-ssh`. La orden se niega si la sesión ha entrado con contraseña, para que nadie se quede fuera.

## 3. Preparar la beta

El orden importa.

1. `stratcom preset 2027-01-15`: ajustes de la beta y día de apertura. Tiene que ser antes de que haya bases, porque cambia el tamaño del mundo. Se puede repetir para cambiar solo el día.
2. **Tu cuenta**, desde la web. La primera que se registra es la del administrador.
3. `stratcom mail`: datos de Brevo, que se escriben en el servidor. Antes hay que verificar el dominio en Brevo, con los registros que da para Cloudflare. Sin eso, Brevo acepta los correos pero no los entrega. Después, `stratcom mail-test tu@correo`. Es la clave SMTP, no la de API. Si no llega nada, comprueba en Brevo (Security > Authorized IPs) que la dirección del servidor está autorizada.
4. `stratcom backup-setup`: datos de Cloudflare R2. Hace falta un bucket privado y un token de lectura y escritura solo para ese bucket. Después, `stratcom restore-test` recupera la última copia en una base aparte y la compara con el juego.
5. **Aviso legal, privacidad y condiciones**, en Administración > Reglas.
6. `stratcom start-world`, el día de la apertura o poco antes: piratas, clasificación y jugadores simulados. Hasta entonces el mundo está quieto, para que los jugadores simulados no lleven semanas de ventaja. Antes tiene que existir tu cuenta.
7. `stratcom open`: abre la web a todo el mundo. Con `--anyway` abre aunque falten los textos legales o las copias fuera del servidor.

Los valores del primer paso salen de `config/presets.php` y se guardan en la base de datos de ese servidor. Los normales del juego no cambian. Todos se pueden retocar después en Administración > Ajustes:

| Ajuste | Beta | Normal |
| --- | --- | --- |
| Velocidad de edificios, investigación y flotas | x5 | x1 |
| Influencia al empezar | 50.000 | 8.000 |
| Temporada | 14 días | 56 días |
| Méritos por nivel del pase | 150 | 600 |
| Mundo | 4 continentes de 25 regiones | 8 de 99 |
| Jugadores simulados | 60 | 0 |
| Confirmar el correo | Sí, tras 24 horas de juego | No |
| Cuentas nuevas por conexión y día | 5 | Sin límite |

En 14 días se pueden ganar unos 9.000 méritos y el pase entero pide 6.000, la misma proporción que en una temporada normal.

## 4. Día a día

| Orden | Para qué |
| --- | --- |
| `stratcom status` | Ver si todo funciona: web, copias, correos fallidos y disco |
| `stratcom update` | Copiar la base de datos e instalar la última versión de `main`. La web se para unos minutos |
| `stratcom close` | Cerrar la web con una contraseña nueva |
| `stratcom logs app` | Ver los últimos mensajes de una parte |
| `stratcom restore ARCHIVO` | Volver a una copia. Antes guarda otra de lo que hay |
| `stratcom artisan queue:retry all` | Enviar otra vez los correos que han fallado |

`https://playstratcom.com/up` responde también con la web cerrada, y sirve para un aviso de caída como UptimeRobot.

Las contraseñas están en `/etc/stratcom/server.env` y `/opt/stratcom/.env`. No hace falta guardarlas fuera: si se pierde el servidor, se instala otro, se crean nuevas y se restaura la copia. Sí hay que conservar el acceso a Cloudflare, que es donde están las copias.

## 5. Jugadores que dan problemas

En Administración > Control:

- **Expulsiones**: por días o para siempre, con el motivo. El jugador sale del juego y lo lee al intentar entrar.
- **Direcciones compartidas**: cuentas creadas o usadas desde la misma conexión.
- **Ataques suspendidos**: para todo el servidor, por si hay un fallo grave.

Contraseña nueva a mano, si a alguien no le llega el correo: `stratcom artisan ogamex:admin:reset-password correo@ejemplo.com --random`.
