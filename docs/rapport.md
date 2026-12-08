# Déploiement d’une application PHP avec Podman
Autheur: Petro Maltsev
Classe: CIN2A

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
Pour la base du projet j'ai pris le siteweb en PHP dévéloppé par moi et mon ami en prémière année de ma formation.

Le dépôt Git est initialisé avec la branche principale `main` :

```bash
git init
git config --global init.defaultBranch main
git remote add origin https://github.com/PetroProg/PhoneShop.git
git fetch origin
```

Le fichier d’initialisation de la base de données est ensuite récupéré depuis le dépôt distant :

```bash
git checkout origin/main -- docker/init.sql
```

## 5. Création du Dockerfile

Dockerfile sert à configurer les images qui étaient déjà fait avec leurs config de base. 

Par example, regardons mon Dockerfile

```dockerfile
FROM docker.io/library/php:8.3-apache
WORKDIR /var/www/html
RUN docker-php-ext-install mysqli pdo pdo_mysql 
COPY www/. .
```

Cette image utilise Apache avec PHP 8.3 et installe les extensions nécessaires pour communiquer avec une base de données MySQL ou MariaDB.

## 6. Docker Compose
### 6.1

#### 6.1.1 
Le fait intéréssant: La ligne version: 3.8 n'est plus utilisé de nos jours grâce à la sorite de docker compose v2.
```yaml
version: 3.8
```

### 6.2 La différence entre unless-stopped et always
Dans mon docker compose on peut trouver cette ligne:
```yaml
restart: unless-stopped
```
La différence est simple.  
`Always` va lancer les conteneurs après n'importe quel arrêt tandis que `unless-stopped` va lancer les conteneur seulement quand il y avait la panne.  
Quand on éteint les conteneurs manuellement il ne vont plus démarrer.

## 7. 

## 8. Proxy

Pendant le lancement des conteneurs j'ai dû résoudre une erreur qui est lié à un port du proxy.

```sh
Error: unable to start container "d29b7a4595f1ab3cf3061b44a002a5200bb9a8896f5b34a2074721394bb4210a": rootlessport cannot expose privileged port 80, you can add 'net.ipv4.ip_unprivileged_port_start=80' to /etc/sysctl.conf (currently 1024), or choose a larger port number (>= 1024): listen tcp 0.0.0.0:80: bind: permission denied
exit code: 125
```

La raison est que Podman est rootless. Du coup il n'a pas d'accès aux ports 1 - 1024.

C'est pourquoi il faut aller dans le fichier de config et autoriser le port 80 par défeaut.

```sh
sudo nano /etc/sysctl.conf
    net.ipv4.ip_unprivileged_port_start = 80

sudo sysctl -p # pour vérifier si la règle a été accéptée
```

## Sources
1. [Nginx documentation](https://nginx.org/en/docs/beginners_guide.html)
2. [Networking Docker](https://docs.docker.com/compose/how-tos/networking/)
3. [Proxy module](https://nginx.org/en/docs/http/ngx_http_proxy_module.html)
4. [Profiles Docker](https://docs.docker.com/compose/how-tos/profiles/)
5. [Dockerignore](https://medium.com/@bounouh.fedi/mastering-the-dockerignore-file-boosting-docker-build-efficiency-398719f4a0e1)
6. [Healtcheck MariaDB](https://mariadb.com/docs/server/server-management/automated-mariadb-deployment-and-administration/docker-and-mariadb/using-healthcheck-sh)