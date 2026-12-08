# PhoneShop — Architecture conteneurisée (Docker / Podman)

Projet scolaire réalisé à l'ETML (**P_Bulle : Docker Network Toolkit**).  
Conteneurisation et orchestration de l'application e-commerce PHP/MariaDB **PhoneShop** avec isolation réseau, reverse proxy Nginx, persistance des données et durcissement de la sécurité.

---

## Architecture des services

| Service | Conteneur | Image / Build | Exposition | Réseaux | Rôle |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `proxy` | `proxy` | `nginx:1.25` | `80:80` | `frontend_network` | Reverse proxy (point d'entrée unique) |
| `app` | `site_web` | `Dockerfile` (`php:8.3-apache`) | Interne (`80`) | `frontend_network`, `backend_network` | Application PHP 8.3 + Apache (`mysqli`, `pdo_mysql`) |
| `db` | `db_magasin` | `mariadb:10.11` | Interne (`3306`) | `backend_network` | Base MariaDB (`utf8mb4`), `healthcheck` |
| `phpmyadmin` | `phpmyadmin` | `phpmyadmin:5.2` | `127.0.0.1:8080:80` | `backend_network` | Administration BDD (profil `debug` uniquement) |

### Points clés

- **Isolation réseau** : `proxy` n'accède pas directement à `db` ; seul `proxy` est exposé publiquement.
- **Persistance & configs** : volume nommé `db_data` pour MariaDB ; `init.sql` et `nginx.conf` montés en lecture seule (`:ro`).
- **Sécurité** : identifiants via `.env` (utilisateur dédié non-root), sessions sécurisées (`httponly`, `SameSite=Lax`, `session_regenerate_id`), protection CSRF, actions sensibles en `POST` et transactions SQL à la commande.

---

## Structure du projet

```text
PhoneShop/
├── Dockerfile             # Image PHP 8.3 / Apache + pilotes MySQL/PDO
├── .dockerignore          # Exclusion des fichiers sensibles/inutiles au build
├── docker-compose.yml     # Orchestration des services, réseaux et volumes
├── nginx.conf             # Configuration du reverse proxy Nginx
├── init.sql               # Initialisation de la base MariaDB
├── www/                   # Code source PHP de PhoneShop (db.php, security.php, ...)
└── docs/                  # Rapport technique, présentation et journal de travail
```

---

## Documentation et licence

Les détails d'installation, de configuration et de tests sont documentés dans le rapport :

- Rapport technique : [docs/rapport.md](docs/rapport.md)
- Présentation : [docs/Presentation_MaltsevPetro.md](docs/Presentation_MaltsevPetro.md)
- Licence : [LICENSE](LICENSE) (MIT)
