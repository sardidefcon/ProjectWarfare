<p align="center"><img src="public/img/brand/emblem.png" alt="Stratcom emblem" width="120" /></p>

# Stratcom

Stratcom is a browser strategy game of modern, mostly naval, warfare. Players build bases, develop technology and send their fleets to fight other players for control of the sea.

"Stratcom" is a working title. The name shown in the game comes from `APP_NAME` in `.env`, and the emblem is stored in `public/img/brand/`, so both can be changed without touching the code.

The project is based on [OGameX](https://github.com/lanedirt/OGameX), and its internal code still uses the names of that project (namespaces, container names, console commands).

## 📝 Table of Contents
- [1. Installation](#installation)
  - [a) Local development](#development)
  - [b) Production](#production)
- [2. Upgrade](#upgrade)
- [3. License and credits](#license)

## <a name="installation"></a> 🖥️ 1. Installation
The recommended way to install Stratcom is by running the bundled Docker containers. This takes care of all the dependencies and is the easiest way to get started.

If you instead wish to install Stratcom manually, note that Stratcom requires PHP ^8.5. See the list of requirements for Laravel 13.x and how to deploy manually to a server here: https://laravel.com/docs/13.x/deployment.

### <a name="development"></a> a) Install for local development
For local development use the default docker-compose file that is included in this repository. This configuration is optimized for development and includes several tools that are useful for debugging and testing.

Please note that performance of the development mode is slow on Windows (compared to MacOS/Linux) due to overhead of running Docker on Windows. Loading pages with development mode enabled can take multiple seconds on Windows. If you want to run Stratcom on Windows, I advise to use the production mode instead. One of the main differences is that the production configuration enables PHP OPcache which speeds up the application, but this also means that the PHP files are not updated (instantly) when you change them. This makes it less suitable for development.

1. Clone the repository.
  ```
  $ git clone https://github.com/sardidefcon/ProjectWarfare.git
  $ cd ProjectWarfare
  ```

2. Launch the project using Docker Compose:
  ```
  $ docker compose up -d
  ```
  > The default setup binds to ports 80/443. Modify `docker-compose.yml` if needed. PhpMyAdmin is also included for database management and is bound to port 8080. If you don't create a .env, the default .env.example will be copied to create it.

**Important:** it can take up to 10 minutes for the `ogamex-app` container to start, this is because of composer initialization and Rust compiling that happens on the first run. Please be patient and wait for all containers to have fully started.

After the docker containers have started, visit http://localhost to access Stratcom.

Create a new account to start using Stratcom. The first account created will be automatically assigned the admin role.

> Note: if you need to run manual `php artisan` commands, you can SSH into the `ogamex-app` container with the `docker compose exec -it ogamex-app bash` command.

### <a name="production"></a> b) Install for production
For production there is a separate docker-compose file called `docker-compose.prod.yml`. This configuration contains
several performance optimizations and security settings that are not present in the development configuration.

***Caution:*** the production configuration is not yet fully optimized and should be used with caution. As an example, the database root user uses a default password which should be changed to something unique. You should review all settings before deploying this project to a publicly accessible server.

The instructions below are for Linux. Stratcom should also work under Docker for Windows but the steps might be a little bit different.

1. Clone the git repo.
  ```
  $ git clone https://github.com/sardidefcon/ProjectWarfare.git
  $ cd ProjectWarfare
  ```

2. Copy `.env.example-prod` to `.env`.
  ```
  $ cp .env.example-prod .env
  ```

3. Launch the project using Docker Compose:
  ```
  $ docker compose -f docker-compose.prod.yml up -d --build --force-recreate
  ```

  > The default setup binds to ports 80/443, to change it modify `docker-compose.prod.yml`. PhpMyAdmin is also included for database management and is bound to port 8080, however to access it you need to explicitly specify your IP addresses via `./docker/phpmyadmin/.htaccess` for safety purposes.

**Important:** it can take up to 10 minutes for the `ogamex-app` container to start, this is because of composer initialization and Rust compiling that happens on the first run. Please be patient and wait for all containers to have fully started.

After the docker containers have started, visit https://localhost to access Stratcom.

Create a new account to start using Stratcom. The first account created will be automatically assigned the admin role.

> Note: The production version runs in forced-HTTPS (redirect) mode by default using a self-signed SSL certificate. If you want to access the application via HTTP, open `.env` and change `APP_ENV` from `production` to `local`.

## <a name="upgrade"></a> 🖥️ 2. Upgrade and misc instructions

### Upgrade Stratcom to a new version
If you want to upgrade an existing installation of Stratcom to a new version, follow these steps:

1. Stop the existing containers:

  **For development:**
  ```
  $ docker compose down
  ```
  **For production:**
  ```
  $ docker compose -f docker-compose.prod.yml down
  ```
  2. Pull the latest changes from the main branch:
  ```
  $ git pull origin main
  ```
  3. Pull the latest prebuilt images. The phpMyAdmin image ships its own PHP and is only updated when it is pulled explicitly:

  **For development:**
  ```
  $ docker compose pull ogamex-phpmyadmin
  ```
  **For production:**
  ```
  $ docker compose -f docker-compose.prod.yml pull ogamex-phpmyadmin
  ```
  4. Rebuild and start the containers:

  **For development:**
  ```
  $ docker compose up -d --build --force-recreate --remove-orphans
  ```
  **For production:**
  ```
  $ docker compose -f docker-compose.prod.yml up -d --build --force-recreate --remove-orphans
  ```
  > When the docker containers are started, the entrypoint script in `./docker/entrypoint.sh` will automatically run the appropriate laravel install commands to upgrade the database schema and refresh the cache. Note that depending on the migrations this might take a short while. After the containers are started, you can visit the application at `https://localhost` (or http://localhost) to check if the upgrade was successful. If you run into any issues, please check the logs for more information or open an issue on GitHub.

### Assigning admin role
By default, the first registered user is assigned the admin role which can see the admin bar and is able to change server settings. You can also assign the admin role manually via the command line (run inside the `ogamex-app` container; see the development note above for `docker compose exec`):
  ```
  $ docker compose exec ogamex-app php artisan ogamex:admin:assign-role {username}
  ```
  To remove the admin role from a user, use the following command:
  ```
  $ docker compose exec ogamex-app php artisan ogamex:admin:remove-role {username}
  ```
  For production, add `-f docker-compose.prod.yml` to the `docker compose` commands above.

## <a name="license"></a> 📰 3. License and credits

The server code comes from [OGameX](https://github.com/lanedirt/OGameX) and is open-source software licensed under the MIT license. See the [LICENSE](LICENSE) file for details.

According to OGameX, the rights to the original frontend it reproduces belong to Gameforge. Stratcom replaces its names, texts and artwork, but the page layout, stylesheets and scripts still derive from it.

Interface icons: [Tabler Icons](https://tabler.io/icons) (MIT). Fonts: Saira Stencil One and Saira Condensed (SIL Open Font License, see `public/fonts/brand/`).
