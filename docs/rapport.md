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
J’ai choisi Podman plutôt que Docker car Podman fonctionne sans démon central permanent. Ainsi, l’exécution des conteneurs ne dépend pas d’un service Docker unique. Cela améliore notamment la sécurité et réduit les risques liés à l’arrêt d’un démon central.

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

## 5. Création du Dockerfile

Dockerfile sert à personnaliser une image de base existante.

Par exemple, regardons mon Dockerfile

```dockerfile
FROM docker.io/library/php:8.3-apache
WORKDIR /var/www/html
RUN docker-php-ext-install mysqli pdo pdo_mysql 
COPY www/. .
```

Cette image utilise Apache avec PHP 8.3 et installe les extensions nécessaires pour communiquer avec une base de données MySQL ou MariaDB.

## 6. Docker Compose

### 6.1 Adressage IP et communication réseau

![Architecture réseau — PhoneShop](./images/architecture.png)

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
db_magasin - 10.89.1.2
site_web - 10.89.1.310.89.2.2
phpmyadmin - 10.89.1.4
proxy - 10.89.2.3
```

> **Remarque :** le conteneur `site_web` affiche deux adresses IP concaténées (`10.89.1.3` et `10.89.2.2`) car il est rattaché simultanément aux deux réseaux : `backend_network` (`10.89.1.0/24`) et `frontend_network` (`10.89.2.0/24`).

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
### 6.7 Le network et les données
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

# Démarrer également phpMyAdmin (profil debug)
podman-compose --profile debug up -d

# Vérifier l'état des conteneurs et du healthcheck
podman ps

# Arrêter et supprimer les conteneurs (le volume db_data est conservé)
podman-compose down
```

Accès depuis le navigateur de la machine hôte :
- **Boutique PhoneShop** : `http://localhost` (via le reverse proxy Nginx sur le port `80`)
- **phpMyAdmin** *(profil `debug` uniquement)* : `http://127.0.0.1:8080`

![Site Web](./images/site-web.png)

## 11. Utilisation de l'IA (Méthode CRAFT)

Durant ce projet, l'intelligence artificielle a été utilisée comme outil d'accompagnement et de revue technique (et non pour générer l'infrastructure à ma place), en structurant les demandes selon la méthode **CRAFT** :

- **C — Contexte** : conteneurisation de l'application PHP/MariaDB *PhoneShop* sous Ubuntu 24.04 avec Podman rootless (`Dockerfile`, `docker-compose.yml`, `nginx.conf`, `.dockerignore`) et audit du code PHP existant.
- **R — Rôle** : mentor / relecteur technique spécialisé en conteneurisation, réseaux Docker/Podman et sécurité web PHP.
- **A — Action** : analyser mes fichiers de configuration existants, identifier les erreurs (conflits de ports, isolation réseau, `healthcheck`, volumes nommés, port privilégié 80 en rootless), puis auditer et corriger les failles de sécurité et l'architecture du code PHP (CSRF, sessions, transactions SQL, refactorisation), ainsi que relire la documentation (`README.md` et rapport).
- **F — Format** : retours structurés par priorité (problèmes critiques, sécurité, bonnes pratiques) avec pistes d'amélioration étape par étape.
- **T — Ton / Contraintes** : ton pédagogique et concis, avec interdiction explicite de fournir directement les solutions ou de modifier `Dockerfile` et `docker-compose.yml` afin que je réalise moi-même toute la configuration d'infrastructure.

## 12. Conclusion

Podman permet de déployer l’application PHP dans des conteneurs indépendants. L’architecture utilisée sépare le serveur Web et la base de données, ce qui facilite la maintenance, l’isolation et la gestion du projet.

## 13. Sources
1. [Nginx documentation](https://nginx.org/en/docs/beginners_guide.html)
2. [Networking Docker](https://docs.docker.com/compose/how-tos/networking/)
3. [Proxy module](https://nginx.org/en/docs/http/ngx_http_proxy_module.html)
4. [Profiles Docker](https://docs.docker.com/compose/how-tos/profiles/)
5. [Dockerignore](https://medium.com/@bounouh.fedi/mastering-the-dockerignore-file-boosting-docker-build-efficiency-398719f4a0e1)
6. [Healthcheck MariaDB](https://mariadb.com/docs/server/server-management/automated-mariadb-deployment-and-administration/docker-and-mariadb/using-healthcheck-sh)