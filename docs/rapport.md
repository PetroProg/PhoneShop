# Déploiement d’une application PHP avec Podman
Auteur: Petro Maltsev
Classe: CIN2A

## Introduction 

Ce projet a pour objectif de m'initier aux concepts de la virtualisation par conteneur, en me permettant de créer, gérer et orchestrer des conteneurs Docker. 

## 1. Système d’exploitation

La machine virtuelle utilise **Ubuntu 24.04**. C'est la version fiable que j'utilise pour mes projets personnels.

Avant toute installation, il est recommandé de mettre à jour la liste des paquets :

```bash
sudo apt update
```

## 2. Installation de Podman
J’ai choisi Podman plutôt que Docker pour trois raisons principales :
- **Architecture sans démon (*daemonless*)** : l’exécution des conteneurs ne dépend pas d’un service central unique (aucun point de défaillance unique).
- **Mode *rootless* par défaut** : les conteneurs fonctionnent sans privilèges `root` sur la machine hôte, ce qui limite la surface d’attaque en cas de compromission.
- **Compatibilité OCI / Docker** : Podman utilise les mêmes standards que Docker (`Dockerfile`, `docker-compose.yml`, images `docker.io/...`), ce qui permet de reproduire intégralement le projet sous Docker Engine sans modifier la configuration (voir section 10.1).

Podman est installé avec les commandes suivantes :

```bash
sudo apt install podman
sudo apt install podman-docker
sudo apt install podman-compose
```

Le paquet `podman-docker` permet d’utiliser certaines commandes Docker avec Podman.  
Le paquet `podman-compose` permet également de gérer plusieurs conteneurs à partir d’un fichier `docker-compose.yml`.

Si le processus `unattended-upgrades` bloque l’installation, il peut être arrêté temporairement :

```bash
sudo systemctl stop unattended-upgrades
```

## 3. Création du projet

Les dossiers et fichiers nécessaires sont créés avec les commandes suivantes :

```bash
mkdir ProjPodman
cd ProjPodman

touch Dockerfile docker-compose.yml
```

## 4. Initialisation du dépôt Git
Pour la base du projet j'ai pris le site web en PHP développé par moi et mon ami en première année de ma formation.

Le dépôt Git est initialisé avec la branche principale `main` :

```bash
git init
git config --global init.defaultBranch main
git remote add origin https://github.com/PetroProg/PhoneShop.git
git fetch origin
```

Le fichier d’initialisation de la base de données est ensuite récupéré depuis le dépôt distant :

```bash
git checkout origin/main -- ./init.sql
```

## 5. Création des Dockerfiles

Un `Dockerfile` sert à personnaliser une image de base existante de manière reproductible. Ce projet en comporte **deux**, afin de séparer l'environnement applicatif (PHP/Apache) des outils d'administration réseau et système.

### 5.1 Image de l'application (`Dockerfile`)

```dockerfile
FROM docker.io/library/php:8.3-apache
WORKDIR /var/www/html
RUN docker-php-ext-install mysqli pdo pdo_mysql
COPY --chown=www-data:www-data www/. .
EXPOSE 80
LABEL maintainer="Petro Maltsev <petro.maltsev@eduvaud.ch>"
```

Personnalisations et bonnes pratiques appliquées :
- **`FROM php:8.3-apache`** : version précise de PHP 8.3 avec Apache (évite l'étiquette `:latest`).
- **`RUN docker-php-ext-install ...`** : compilation des pilotes `mysqli`, `pdo` et `pdo_mysql` absents de l'image de base.
- **`COPY --chown=www-data:www-data`** : attribution directe des fichiers à l'utilisateur système d'Apache (`www-data`) plutôt qu'à `root`, combinée à un fichier `.dockerignore` (section 8).
- **`EXPOSE 80` et `LABEL`** : documentation explicite du port interne écouté et des métadonnées du mainteneur.

### 5.2 Image boîte à outils réseau et système (`Dockerfile.tools`)

```dockerfile
FROM docker.io/library/alpine:3.20
RUN apk add --no-cache iputils bind-tools curl nmap nmap-scripts netcat-openbsd iproute2 bash nano htop procps mariadb-client
CMD ["sleep", "infinity"]
```

Personnalisations et bonnes pratiques appliquées :
- **`FROM alpine:3.20`** : base Linux minimaliste (~7 Mo) pour garder l'image légère.
- **`apk add --no-cache`** : installation en une seule couche sans conserver le cache des paquets, regroupant les outils réseau (`ping`, `dig`, `curl`, `nmap`, `nc`, `ip`) et système (`htop`, `ps`, `mariadb-client`).
- **`CMD ["sleep", "infinity"]`** : maintient le conteneur disponible en arrière-plan pour y accéder à la demande via `podman exec -it tools bash` (détails et tests en section 6.7).

## 6. Docker Compose

### 6.1 Adressage IP et communication réseau

![Architecture réseau — PhoneShop](./images/architecture.svg)

L'inspection des réseaux (`podman network inspect`) montre deux réseaux `bridge` isolés avec DNS interne activé (`dns_enabled: true`), permettant aux conteneurs de communiquer par nom de service (`app`, `db`) sans dépendre d'IP fixes :

![Adresse IP](./images/adresse-ip.png)

La commande suivante permet d'afficher les adresses IP attribuées à chaque conteneur actif :

```bash
docker inspect -f '{{.Name}} - {{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' $(docker ps -q)
```

Sortie obtenue :

```text
Emulate Docker CLI using podman. Create /etc/containers/nodocker to quiet msg.
Emulate Docker CLI using podman. Create /etc/containers/nodocker to quiet msg.
db_magasin - 10.89.1.5
site_web - 10.89.1.710.89.2.5
phpmyadmin - 10.89.1.8
proxy - 10.89.2.6
tools - 10.89.1.1010.89.2.8
```

> **Remarque :** les conteneurs `site_web` (`10.89.1.7` et `10.89.2.5`) et `tools` (`10.89.1.10` et `10.89.2.8`) affichent deux adresses IP concaténées car ils sont rattachés simultanément aux deux réseaux : `backend_network` (`10.89.1.0/24`) et `frontend_network` (`10.89.2.0/24`).

### 6.2 Conteneur de la base de données

```yaml
    db:
        image: docker.io/library/mariadb:10.11 # L'image de la base de données
        container_name: db_magasin # Le nom du conteneur
        environment: # Les variables d'environnement
          MARIADB_DATABASE: ${DATABASE}
          MARIADB_ROOT_PASSWORD: ${PASSWORD_ROOT}
          MARIADB_USER: ${USER_BD}
          MARIADB_PASSWORD: ${PASSWORD}
        networks: # La séparation réseau
          - backend_network
        healthcheck: # La vérification avec le script de MariaDB si la base de données est prête à accepter des connexions.
          test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
          start_period: 20s
          interval: 5s
          timeout: 5s
          retries: 3
        volumes: # Les données de la base de données avec le script. :ro signifie lecture seule
          - ./init.sql:/docker-entrypoint-initdb.d/init.sql:ro
          - db_data:/var/lib/mysql
        command: --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci # Character set pour la base de données
        restart: unless-stopped # Le lancement du conteneur
```

#### 6.2.1 Version de Docker
Dans les versions récentes de Docker Compose, la ligne `version: '3.8'` est considérée comme obsolète et n'est plus nécessaire. Elle peut être omise du fichier de configuration.
```yaml
version: 3.8
```

#### 6.2.2 La différence entre unless-stopped et always
Dans mon docker compose on peut trouver cette ligne:
```yaml
restart: unless-stopped
```
La différence est simple.  
`Always` va lancer les conteneurs après n'importe quel arrêt tandis que `unless-stopped` va lancer les conteneurs seulement quand il y avait la panne.  
Quand on éteint les conteneurs manuellement ils ne vont plus démarrer.

### 6.3 Conteneur du site web

```yaml
    app:
        container_name: site_web # nom du conteneur
        build: # l'image avec la configuration du conteneur
          context: .
          dockerfile: Dockerfile
        environment: # les variables de l'environnement
          DB_HOST: db
          DB_NAME: ${DATABASE}
          DB_USER: ${USER_BD}
          DB_PASS: ${PASSWORD}
        volumes: # le dossier du site web. Pour le PROD n'est pas utilisé. Le chemin principal est dans Dockerfile
          - ./www:/var/www/html
        depends_on: # Dépend du conteneur avec la base de données à condition qu'il soit fonctionnel.
          db:
            condition: service_healthy
        networks: # Il se trouve dans les 2 réseaux en même temps pour communiquer avec la base de données et renvoyer les pages web.
          - backend_network
          - frontend_network
        restart: unless-stopped # Le lancement du conteneur
```

### 6.4 Conteneur du proxy

```yaml
    proxy:
        image: docker.io/library/nginx:1.25 # l'image officielle du proxy
        container_name: proxy # nom du conteneur
        ports: # les ports pour le réseau local
          - "80:80"
        volumes: # le fichier de config est en lecture seule
          - ./nginx.conf:/etc/nginx/conf.d/default.conf:ro
        depends_on: # la dépendance du conteneur app
          - app
        networks: # séparation du réseau
          - frontend_network
        restart: unless-stopped # lancement du conteneur
```

### 6.5 Config du proxy
Voilà le fichier de configuration du proxy
```conf
server {
    listen 80;
    server_name localhost;

    location / {
        proxy_pass http://app:80;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }
}
```

Pendant le lancement des conteneurs j'ai dû résoudre une erreur qui est lié à un port du proxy.

```sh
Error: unable to start container "d29b7a4595f1ab3cf3061b44a002a5200bb9a8896f5b34a2074721394bb4210a": rootlessport cannot expose privileged port 80, you can add 'net.ipv4.ip_unprivileged_port_start=80' to /etc/sysctl.conf (currently 1024), or choose a larger port number (>= 1024): listen tcp 0.0.0.0:80: bind: permission denied
exit code: 125
```

La raison est que Podman est rootless. Du coup il n'a pas d'accès aux ports 1 - 1023.

C'est pourquoi il faut aller dans le fichier de config et autoriser le port 80 par défaut.

```sh
sudo nano /etc/sysctl.conf
    net.ipv4.ip_unprivileged_port_start = 80

sudo sysctl -p # pour appliquer immédiatement la règle dans le noyau Linux
```

### 6.6 Config du phpmyadmin

```yaml
    phpmyadmin:
        image: docker.io/phpmyadmin/phpmyadmin:5.2 # image officielle de phpmyadmin
        container_name: phpmyadmin # nom du conteneur
        environment: # les variables d'environnement
          PMA_HOST: db
          PMA_PORT: 3306
        ports: # port exposé uniquement en local
          - "127.0.0.1:8080:80"
        depends_on:
          - db
        networks:
          - backend_network
        profiles: # profile permet de démarrer phpmyadmin seulement au besoin avec --profile debug
          - debug
```

### 6.7 Conteneur des tools d'admin
Pour le conteneur de gestion et administration j'ai décidé de créer un autre Dockerfile pour ne pas mélanger l'environnement de production et les outils d'administration.  
La commande `CMD ["sleep", "infinity"]` maintient le conteneur actif en arrière-plan afin de pouvoir s'y connecter avec `podman exec -it tools bash`.
```dockerfile 
FROM docker.io/library/alpine:3.20
RUN apk add --no-cache iputils bind-tools curl nmap nmap-scripts netcat-openbsd iproute2 bash nano htop procps mariadb-client
CMD ["sleep", "infinity"] 
```

```yaml
    tools:
        build:
          context: .
          dockerfile: Dockerfile.tools # le fichier de build
        container_name: tools
        networks:
          - backend_network
          - frontend_network
        profiles:
          - debug
        cap_add:
          - NET_RAW # accorde la capacité raw sockets nécessaire à nmap -sV sans passer le conteneur en mode privileged
```
![Test curl sur le proxy et app](./images/test-curl.png)

**Analyse du test `curl` :** les deux requêtes confirment la résolution DNS interne (`proxy`, `app`), le bon fonctionnement du reverse proxy (`Server: nginx/1.25.5` via `http://proxy` contre `Server: Apache/2.4.71` directement sur `http://app:80`), la version `PHP/8.3.37` ainsi que les attributs de sécurité des cookies de session (`HttpOnly; SameSite=Lax`).

![Test Nmap sur le réseau](./images/test-nmap.png)

**Analyse du test `nmap` :** le scan `nmap -sV 10.89.1.0/24` depuis le conteneur `tools` identifie les services exposés dans `backend_network` : `MariaDB 10.11` sur le port `3306` (`10.89.1.5`), `Apache` sur `site_web` (`10.89.1.7`) et `phpmyadmin` (`10.89.1.8`) sur le port `80`, tandis que le conteneur `tools` lui-même (`10.89.1.10`) n'expose aucun port ouvert.

> **Remarque sur l'adressage IP :** les adresses IP détectées par `nmap` (`10.89.1.5`, `10.89.1.7`, `10.89.1.8`, `10.89.1.10`) correspondent exactement à la sortie `docker inspect` de la section 6.1. Ces adresses étant attribuées dynamiquement par l'IPAM de Podman, la communication reste totalement indépendante des IP grâce au DNS interne (`proxy`, `app`, `db`).

**Problèmes rencontrés et résolus avec `nmap` :**
- *Erreur `could not locate nse_main.lua`* : sous Alpine Linux, le moteur de scripts NSE requis par `nmap -sV` est fourni dans un paquet séparé ; l'ajout de `nmap-scripts` dans `Dockerfile.tools` a résolu le problème.
- *Erreur `dnet: Failed to open device eth0`* : en mode rootless, Podman restreint l'accès aux raw sockets nécessaires au scan ARP d'un sous-réseau ; l'ajout ciblé de `cap_add: [NET_RAW]` permet d'exécuter `nmap -sV` sans passer le conteneur en mode `privileged`.

### 6.8 Le network et les données
```yaml
networks:
    backend_network:
        driver: bridge
    frontend_network:
        driver: bridge
volumes:
    db_data:
```

## 7. Le fichier `.env`

Les variables `${DATABASE}`, `${PASSWORD_ROOT}`, `${USER_BD}` et `${PASSWORD}` doivent être définies dans un fichier `.env` à la racine du projet (exclu de Git et du build via `.gitignore` et `.dockerignore`) :

```env
DATABASE=db_magasin_electronique
PASSWORD_ROOT=mot_de_passe_root_securise
USER_BD=site_user
PASSWORD=mot_de_passe_utilisateur_securise
```

La variable `${USER}` a été renommée en `${USER_BD}` afin d'éviter un conflit avec la variable système Linux `USER`.

## 8. Le fichier `.dockerignore`

Le fichier `.dockerignore` sert à ne pas envoyer les fichiers comme `.env`, `.git`.

```dockerignore
.env
*.env

*.log
*.tmp

.dockerignore
Dockerfile
Dockerfile.tools
docker-compose.yml
nginx.conf
init.sql
db_data/*

.git
.nojekyll
docs/*
LICENSE
README.md
.github/*
```

## 9. Redémarrage automatique des conteneurs

Pour activer le redémarrage automatique des conteneurs après une déconnexion ou un redémarrage de la machine, il faut exécuter les commandes suivantes :

```bash
systemctl --user enable --now podman-restart.service
sudo loginctl enable-linger $USER
```

La première commande active et démarre le service utilisateur `podman-restart.service`. La seconde autorise les services utilisateur à continuer de fonctionner même lorsqu’aucune session n’est ouverte, afin que les conteneurs puissent redémarrer automatiquement après le démarrage du système.


## 10. Lancement et accès à l’application

Une fois les fichiers créés et le `.env` complété, l'infrastructure se lance avec les commandes suivantes :

```bash
# Construire l'image et démarrer l'application (proxy, app, db)
podman-compose up -d --build

# Démarrer également phpMyAdmin et tools (profil debug)
# Avec Docker Compose ou podman-compose >= 1.1 :
docker compose --profile debug up -d --build

# Avec podman-compose 1.0.6 (Ubuntu 24.04), --profile n'est pas supporté en CLI :
COMPOSE_PROFILES=debug podman-compose up -d --build
# ou en ciblant explicitement les services :
podman-compose up -d --build tools phpmyadmin

# Vérifier l'état des conteneurs et du healthcheck
podman ps

# Arrêter et supprimer les conteneurs (le volume db_data est conservé)
podman-compose down
```

Accès depuis la machine hôte :
- **Boutique PhoneShop** : `http://localhost` (via le reverse proxy Nginx sur le port `80`)
- **phpMyAdmin** *(profil `debug` uniquement)* : `http://127.0.0.1:8080`
- **Boîte à outils réseau (`tools`)** *(profil `debug` uniquement)* : `podman exec -it tools bash`

![Site Web](./images/site-web.png)

### 10.1 Reproduction avec Docker (commandes équivalentes)

Le projet respectant les standards OCI, un informaticien disposant de **Docker Engine** et **Docker Compose** peut le reproduire sans modifier `Dockerfile`, `Dockerfile.tools` ni `docker-compose.yml` :

| Action | Commande Podman (utilisée dans ce projet) | Équivalent Docker |
| :--- | :--- | :--- |
| Construire et démarrer la stack | `podman-compose up -d --build` | `docker compose up -d --build` |
| Démarrer avec le profil `debug` (`phpmyadmin` + `tools`) | `COMPOSE_PROFILES=debug podman-compose up -d --build` | `docker compose --profile debug up -d --build` |
| Vérifier l'état des conteneurs | `podman ps` | `docker ps` |
| Ouvrir un shell dans `tools` | `podman exec -it tools bash` | `docker exec -it tools bash` |
| Inspecter les réseaux | `podman network inspect <reseau>` | `docker network inspect <reseau>` |
| Inspecter les adresses IP | `podman inspect -f '{{.Name}} - {{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' $(podman ps -q)` | `docker inspect -f '{{.Name}} - {{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' $(docker ps -q)` |
| Arrêter et supprimer les conteneurs | `podman-compose down` | `docker compose down` |
| Redémarrage auto au boot | `systemctl --user enable --now podman-restart.service` + `sudo loginctl enable-linger $USER` | `sudo systemctl enable --now docker` (géré par le démon Docker) |

> **Différences notables sous Docker :** le démon Docker s'exécutant par défaut avec les privilèges système, la configuration noyau `net.ipv4.ip_unprivileged_port_start = 80` (section 6.5) ainsi que l'activation de `podman-restart.service` et `enable-linger` (section 9) ne sont pas nécessaires.

## 11. Utilisation de l'IA (Méthode CRAFT)

Durant ce projet, l'intelligence artificielle a été utilisée comme outil d'accompagnement, de revue technique et d'audit de sécurité, en structurant les demandes selon la méthode **CRAFT** :

- **C — Contexte** : conteneurisation de l'application PHP/MariaDB *PhoneShop* sous Ubuntu 24.04 avec Podman rootless (`Dockerfile`, `Dockerfile.tools`, `docker-compose.yml`, `nginx.conf`, `.dockerignore`) et reprise du code PHP de première année.
- **R — Rôle** : mentor / relecteur technique spécialisé en conteneurisation, réseaux Docker/Podman et sécurité web PHP.
- **A — Action** : relire mes fichiers d'infrastructure et signaler les erreurs/améliorations, auditer et corriger les failles de sécurité et l'architecture du code PHP, aider à concevoir les schémas réseau, relire la documentation et corriger l'orthographe ainsi que la formulation en français (le français n'étant pas ma langue maternelle).
- **F — Format** : retours structurés par priorité (critique, sécurité, bonnes pratiques) avec pistes d'amélioration étape par étape.
- **T — Ton / Contraintes** : ton pédagogique et concis, avec contrainte explicite de ne pas modifier directement `Dockerfile`, `Dockerfile.tools` ni `docker-compose.yml` afin que je réalise moi-même toute la configuration d'infrastructure.

### 11.1 Parties du code PHP modifiées avec l'aide de l'IA

La configuration d'infrastructure (Dockerfiles, Compose, Nginx, tests Podman) a été écrite et testée manuellement. En revanche, l'IA a été utilisée pour corriger la sécurité et restructurer le code PHP hérité de mon projet de première année, en deux commits distincts :

1. **Durcissement de la sécurité (commit `3b826c3` — *`fix: security bugs: CSRF, cookie, PDO`*) :**
   - **`www/security.php`** *(nouveau)* : démarrage centralisé de sessions sécurisées (`use_strict_mode`, `httponly`, `SameSite=Lax`, détection HTTPS via `HTTP_X_FORWARDED_PROTO`) et gestion des jetons CSRF (`csrf_token`, `csrf_field`, `require_valid_csrf` avec `hash_equals`).
   - **`www/config/database.php`** *(nouveau)* : remplacement des identifiants en dur de l'ancien `www/db.php` par les variables d'environnement (`getenv('DB_HOST'|'DB_NAME'|'DB_USER'|'DB_PASS')`), encodage `utf8mb4` et masquage des erreurs PDO côté client (`error_log`).
   - **`www/cookie.php` et `www/signout.php`** : suppression du cookie hérité non sécurisé `utilisateur`, passage de la déconnexion en `POST` protégé par CSRF avec invalidation propre du cookie de session.
   - **`www/login.php`, `www/add-to-cart.php`, `www/remove_from_cart.php`, `www/clear_cart.php`, `www/panier.php`** : protection CSRF et passage en `POST` des actions sensibles, validation stricte des entiers (`FILTER_VALIDATE_INT`), ajout de `session_regenerate_id(true)` et régénération du jeton CSRF à la connexion.
   - **`www/commande.php`** : encapsulation de la commande dans une transaction SQL (`beginTransaction` / `commit` / `rollBack`) avec verrouillage `SELECT ... FOR UPDATE`, vérification du stock avant décrémentation atomique (`quantite >= ?`) et rollback automatique en cas d'erreur.

2. **Refactorisation de l'architecture PHP (commit `6f7afa2` — *`refactor: new architecture of the website`*) :**
   - **`www/services/catalog.php`** *(nouveau)* : extraction des requêtes SQL EAV et du filtrage (marques, couleurs, recherche) dans `getCatalogProducts()`, auparavant mélangés dans `www/db.php`.
   - **`www/includes/auth.php`** *(nouveau)* : centralisation de la gestion d'utilisateur connecté et des rôles (`currentUserLogin`, `getCurrentClientId`, `getCurrentPrivilege`, `requireAdmin`, `redirectAdminToDashboard`).
   - **`www/includes/header.php`** *(nouveau)* : factorisation de l'en-tête HTML (incluant le formulaire `POST` de déconnexion avec jeton CSRF) réutilisé dans `index.php`, `login.php`, `panier.php`, `commande.php` et `dashboard-adm.php`.
   - **`www/db.php`** : réduit à un simple `require_once __DIR__ . '/config/database.php'` pour préserver la compatibilité avec les scripts existants.

### 11.2 Annexe — Prompts utilisés (méthode CRAFT)

> **Prompt 1 — Revue de l'infrastructure Docker / Podman (sans génération directe)**
> *« Contexte : je déploie mon projet PHP/MariaDB PhoneShop sur Ubuntu 24.04 avec Podman et `podman-compose` pour le projet scolaire P_Bulle Docker Network Toolkit. Rôle : agis comme un mentor DevOps spécialisé en conteneurisation et réseaux. Action : analyse le `Dockerfile` et le `docker-compose.yml` que j'ai écrits pour détecter les problèmes de sécurité, d'isolation réseau, de `healthcheck` ou de bonnes pratiques. Format : liste priorisée (critique, sécurité, améliorations). Contrainte : j'écris toute la configuration moi-même — ne modifie pas mes fichiers et ne me donne pas le YAML tout fait, signale uniquement les erreurs et pistes de correction. »*

> **Prompt 2 — Vérification du reverse proxy Nginx, du port 80 en rootless et du `.dockerignore`**
> *« Contexte : j'ai rédigé moi-même un fichier `nginx.conf` pour placer Nginx devant le conteneur `app` sur `frontend_network`, ainsi qu'un `.dockerignore` pour sécuriser le contexte de build, mais le conteneur `proxy` échoue au démarrage avec `rootlessport cannot expose privileged port 80: bind: permission denied`. Rôle : administrateur système Linux / Nginx. Action : vérifie mon `nginx.conf` et mon `.dockerignore` (oublis de fichiers sensibles, lecture seule `:ro`, en-têtes proxy), puis explique-moi l'origine de l'erreur sur le port 80 en mode rootless et comment la corriger proprement sous Ubuntu 24.04. Format : vérification point par point et explication technique courte. Contrainte : ne modifie pas mes fichiers, laisse-moi appliquer les correctifs moi-même. »*

> **Prompt 3 — Conception du conteneur d'outils réseau (`tools`) et diagnostic `nmap`**
> *« Contexte : le cahier des charges demande une boîte à outils pour l'informaticien orienté infrastructure (tests réseau et système : `ping`, `dig`, `curl`, `nmap`...). J'ai créé mon propre `Dockerfile.tools` et ajouté le service `tools` dans `docker-compose.yml`, mais j'obtiens des erreurs lors du build et à l'exécution de `nmap -sV` (`could not locate nse_main.lua`, `dnet: Failed to open device eth0` et `--profile` refusé par `podman-compose 1.0.6`). Rôle : ingénieur infrastructure Linux / Podman. Action : relis mon `Dockerfile.tools` et mon service `tools` pour repérer mes erreurs de syntaxe ou de configuration, puis explique-moi la cause de chaque erreur `nmap` / `podman-compose`. Format : diagnostic concis avec les pistes de résolution pour que je corrige moi-même. »*

> **Prompt 4 — Audit de sécurité et refactorisation du code PHP**
> *« Contexte : l'application web PHP `www/` provient d'un projet de 1re année et contient des identifiants BDD en dur dans `db.php`, un cookie `utilisateur` et des actions panier/commande sans protection CSRF. Rôle : expert en sécurité applicative PHP et PDO. Action : 1) audite les failles critiques (CSRF, fixation de session, connexion PDO via variables d'environnement, concurrence de stock dans `commande.php`) et aide-moi à les corriger ; 2) restructure ensuite le code en séparant `config/database.php`, `services/catalog.php`, `includes/auth.php` et `includes/header.php`. Format : changements ciblés par commit (`fix` puis `refactor`) avec explication des risques corrigés. »*

> **Prompt 5 — Amélioration de la présentation (Marp), du `README.md` et déploiement GitHub Pages**
> *« Contexte : j'ai rédigé une première version de ma présentation Marp (`docs/Presentation_MaltsevPetro.md`) et un `README.md` hérité de mon ancien projet web. Rôle : relecteur pédagogique orienté présentation technique. Action : réoriente ma présentation pour qu'elle corresponde aux critères du cahier des charges Docker/Podman (et corrige les débordements de texte sur les slides Marp), réécris le `README.md` dans un style sobre sans émojis en mettant l'accent sur l'architecture conteneurisée et le cadre scolaire (ETML), puis aide-moi à publier la présentation automatiquement sur GitHub Pages. Format : slides Marp 16:9 concis, `README.md` structuré et procédure de déploiement GitHub Actions. »*

> **Prompt 6 — Schéma d'architecture réseau, relecture finale du rapport et correction du français**
> *« Contexte : j'ai finalisé ma stack à 5 conteneurs (`proxy`, `app`, `db`, `phpmyadmin`, `tools`), rédigé mon rapport technique (`docs/rapport.md`) et relevé les adresses IP réelles via `docker inspect` et `podman network inspect`. Comme je ne maîtrise pas encore le français à 100 %, j'ai besoin d'une relecture linguistique en plus de la revue technique. Rôle : relecteur technique et correcteur orthographique exigeant vis-à-vis du cahier des charges `P_Bulles-DockerNetworkToolkit.pdf`. Action : vérifie la cohérence de mon rapport avec les critères évalués (justification Podman vs Docker, commandes Docker équivalentes, section `tools` et tests `curl`/`nmap`), corrige les fautes d'orthographe, d'accords et de formulation en français sans dénaturer mes explications, puis mets à jour le schéma d'architecture réseau avec les 5 conteneurs et leurs adresses IP exactes. Format : liste des points à corriger, texte relu et schéma vectoriel propre prêt à intégrer dans le rapport. »*

## 12. Conclusion

Podman permet de déployer l’application PHP dans des conteneurs indépendants. L’architecture utilisée sépare le serveur Web et la base de données, ce qui facilite la maintenance, l’isolation et la gestion du projet.

## 13. Sources
1. [Nginx documentation](https://nginx.org/en/docs/beginners_guide.html)
2. [Networking Docker](https://docs.docker.com/compose/how-tos/networking/)
3. [Proxy module](https://nginx.org/en/docs/http/ngx_http_proxy_module.html)
4. [Profiles Docker](https://docs.docker.com/compose/how-tos/profiles/)
5. [Dockerignore](https://medium.com/@bounouh.fedi/mastering-the-dockerignore-file-boosting-docker-build-efficiency-398719f4a0e1)
6. [Healthcheck MariaDB](https://mariadb.com/docs/server/server-management/automated-mariadb-deployment-and-administration/docker-and-mariadb/using-healthcheck-sh)
7. [Podman documentation](https://docs.podman.io/en/latest/)
8. [Alpine Linux Packages (`apk` / `nmap-scripts`)](https://pkgs.alpinelinux.org/packages)
9. [Documentation PHP PDO](https://www.php.net/manual/fr/book.pdo.php)