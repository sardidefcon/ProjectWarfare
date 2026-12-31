# Servidor de la beta

Lo que hace falta para abrir la beta en un servidor propio, en orden. Todo va con Docker y `docker-compose.prod.yml`.

## 1. Requisitos

- Linux de 64 bits con Docker y Docker Compose. Orientativo para unas decenas de jugadores, sin haberlo medido: 2 núcleos, 4 GB de memoria y 20 GB de disco.
- El dominio apuntando al servidor, y los puertos 80 y 443 abiertos. Ninguno más.
- Un certificado para el dominio, por ejemplo de Let's Encrypt, en `nginx/ssl/nginx.crt` y `nginx/ssl/nginx.key`. El juego solo funciona con https cuando `APP_ENV=production`.
- Una cuenta para enviar correos por SMTP (ver el punto 3).

## 2. Antes de arrancar

Copia `.env.example` a `.env` y cambia:

| Valor | Qué poner |
| --- | --- |
| `APP_ENV`, `APP_DEBUG` | `production` y `false` |
| `APP_URL` | La dirección con https, exacta. Los enlaces de los correos salen de aquí |
| `DB_PASSWORD` | Una contraseña nueva, y la misma en `MYSQL_ROOT_PASSWORD` de `docker-compose.prod.yml`. La que viene es pública |
| `BROADCAST_CONNECTION` | `null`. La interfaz no usa el servidor de avisos (`ogamex-reverb`), que se puede quitar |
| `SESSION_SECURE_COOKIE` | `true` |
| `TRUSTED_PROXIES` | Solo si hay delante Cloudflare u otro proxy: sus direcciones. Sin esto, todos los jugadores parecen venir del mismo sitio y el límite de registros los bloquea |

Quita `ogamex-phpmyadmin` de `docker-compose.prod.yml`: deja la base de datos a la vista en el puerto 8080.

## 3. Correo saliente

La recuperación de contraseña y la confirmación del correo lo necesitan.

```
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@tu-dominio
MAIL_FROM_NAME="Stratcom"
```

Es mejor un proveedor de envío que un servidor de correo propio, porque los mensajes de un servidor nuevo suelen acabar en correo no deseado. El proveedor da unos registros SPF y DKIM que hay que añadir al dominio.

Con `MAIL_MAILER=log` no se envía nada: los correos se escriben en `storage/logs`.

## 4. Abrir la beta

El orden importa.

```
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec -u www-data ogamex-app php artisan ogamex:admin:preset beta --starts=2027-01-15
```

1. **Ajustes de la beta**, con la segunda orden y la fecha de apertura. Tiene que ser antes de que haya bases, porque cambia el tamaño del mundo.
2. **Tu cuenta**, enseguida. La primera cuenta que se registra es la del administrador, sea de quien sea. No des la dirección a nadie hasta tenerla.
3. **Prueba del correo**: pide una contraseña nueva para tu cuenta y comprueba que llega.
4. **Jugadores simulados**: comprueba en el mapa que han aparecido. Los crea el programador de tareas (punto 5) en unos minutos. Se pueden crear al momento con `php artisan ogamex:simulated-players 60`, y quitar todos con un 0.
5. **Copias de seguridad** en marcha (punto 6), y entonces los jugadores.

La orden guarda los valores de `config/presets.php` en la base de datos de ese servidor. Los normales del juego no cambian. Todos se pueden retocar después en Administración > Ajustes:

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

## 5. Tareas programadas y colas

Ya van en `docker-compose.prod.yml`. Tienen que estar siempre en marcha:

- `ogamex-scheduler`: clasificación, subastas, plataformas piratas, jugadores simulados y limpieza.
- `ogamex-queue-worker`: envía los correos. Si se para, no llega ninguno, pero se guardan y salen al volver.

Después de actualizar el juego hay que reiniciar los dos, porque siguen con el código anterior: `docker compose -f docker-compose.prod.yml restart ogamex-queue-worker ogamex-scheduler`.

Correos que han fallado: `php artisan queue:failed`. Para enviarlos otra vez: `php artisan queue:retry all`.

## 6. Copias de seguridad

Lo que no se puede perder es la base de datos y el archivo `.env`. Copia diaria, guardada también fuera del servidor:

```
docker compose -f docker-compose.prod.yml exec -T ogamex-db sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction laravel' | gzip > copia-$(date +%F).sql.gz
```

Restaurar una copia borra lo que haya: `gunzip -c copia.sql.gz | docker compose -f docker-compose.prod.yml exec -T ogamex-db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" laravel'`. Conviene probarlo una vez antes de abrir.

## 7. Jugadores que dan problemas

En Administración > Control:

- **Expulsiones**: por días o para siempre, con el motivo. El jugador sale del juego y lo lee al intentar entrar.
- **Direcciones compartidas**: cuentas creadas o usadas desde la misma conexión.
- **Ataques suspendidos**: para todo el servidor, por si hay un fallo grave.

Contraseña nueva a mano, si a alguien no le llega el correo: `php artisan ogamex:admin:reset-password correo@ejemplo.com --random`.

## Pendiente

- Aviso legal, privacidad y condiciones: se escriben en Administración > Reglas. Tienen que estar antes de abrir el registro.
