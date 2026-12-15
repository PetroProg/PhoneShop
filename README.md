# PhoneShop — Architecture conteneurisée (Docker / Podman)

Projet scolaire réalisé à l'ETML (**P_Bulle : Docker Network Toolkit**).  
Conteneurisation et orchestration de l'application e-commerce PHP/MariaDB **PhoneShop** avec isolation réseau, reverse proxy Nginx, boîte à outils d'administration réseau/système, persistance des données et durcissement de la sécurité.

---

## Architecture des services

![Architecture réseau — PhoneShop](docs/images/architecture.svg)

| Service | Conteneur | Image / Build | Exposition | Réseaux | Rôle |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `proxy` | `proxy` | `nginx:1.25` | `80:80` | `frontend_network` | Reverse proxy (point d'entrée unique) |
| `app` | `site_web` | `Dockerfile` (`php:8.3-apache`) | Interne (`80`) | `frontend_network`, `backend_network` | Application PHP 8.3 + Apache (`mysqli`, `pdo_mysql`) |
| `db` | `db_magasin` | `mariadb:10.11` | Interne (`3306`) | `backend_network` | Base MariaDB (`utf8mb4`), `healthcheck` |
| `phpmyadmin` | `phpmyadmin` | `phpmyadmin:5.2` | `127.0.0.1:8080:80` | `backend_network` | Administration BDD (profil `debug`) |
| `tools` | `tools` | `Dockerfile.tools` (`alpine:3.20`) | Interne | `frontend_network`, `backend_network` | Boîte à outils réseau & système (`nmap`, `curl`, `dig`, `ping`, `htop`, profil `debug`) |

### Points clés

- **Isolation réseau** : deux réseaux `bridge` dédiés (`frontend_network` et `backend_network`) avec DNS interne. `proxy` n'a aucun accès direct à `db`, et seul `proxy` est exposé sur le port `80`.
- **Boîte à outils d'infrastructure** : conteneur `tools` basé sur Alpine Linux avec `cap_add: [NET_RAW]` pour les diagnostics réseau (`nmap -sV`, `curl`, `dig`, `ping`, `nc`) et système (`htop`, `mariadb-client`), isolé dans le profil `debug`.
- **Persistance et configurations** : volume nommé `db_data` pour MariaDB ; `init.sql` et `nginx.conf` montés en lecture seule (`:ro`).
- **Sécurité** : identifiants externalisés via `.env` (utilisateur dédié non-root), sessions sécurisées (`httponly`, `SameSite=Lax`, `session_regenerate_id`), protection CSRF, actions sensibles en `POST` et transactions SQL à la commande.
- **Compatibilité OCI** : développé avec Podman (daemonless / rootless) et directement reproductible sous Docker Engine.

---

## Démarrage rapide (Podman / Docker)

1. Créer un fichier `.env` à la racine du projet :

   ```env
   DATABASE=db_magasin_electronique
   PASSWORD_ROOT=mot_de_passe_root_securise
   USER_BD=site_user
   PASSWORD=mot_de_passe_utilisateur_securise
   ```

2. Lancer l'infrastructure :

   ```bash
   # Avec Docker Compose
   docker compose up -d --build
   docker compose --profile debug up -d --build   # avec phpMyAdmin et tools

   # Avec Podman Compose (Ubuntu 24.04 / podman-compose 1.0.6)
   podman-compose up -d --build
   COMPOSE_PROFILES=debug podman-compose up -d --build
   ```

3. Accès :
   - Boutique : `http://localhost`
   - phpMyAdmin *(profil `debug`)* : `http://127.0.0.1:8080`
   - Boîte à outils *(profil `debug`)* : `podman exec -it tools bash` (ou `docker exec -it tools bash`)

---

## Structure du projet

```text
PhoneShop/
├── Dockerfile             # Image PHP 8.3 / Apache + pilotes MySQL/PDO
├── Dockerfile.tools       # Image Alpine 3.20 + outils réseau et système (nmap, curl, dig, ...)
├── .dockerignore          # Exclusion des fichiers sensibles et inutiles au build
├── docker-compose.yml     # Orchestration des 5 services, réseaux, profils et volumes
├── nginx.conf             # Configuration du reverse proxy Nginx
├── init.sql               # Initialisation du schéma et des données MariaDB
├── www/                   # Application PHP (config/, includes/, services/, security.php, ...)
└── docs/                  # Rapport technique, schémas, présentation et journal de travail
```

---

## Documentation et licence

Les détails d'installation, de configuration, de tests réseau et d'équivalences Docker/Podman sont documentés dans le rapport :

- Rapport technique : [docs/rapport.md](docs/rapport.md)
- Présentation : [docs/Presentation_MaltsevPetro.md](docs/Presentation_MaltsevPetro.md)
- Journal de travail : [docs/Jornal_de_Travail_MaltsevPetro.md](docs/Jornal_de_Travail_MaltsevPetro.md)
- Licence : [LICENSE](LICENSE) (MIT)
