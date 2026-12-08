
2. обьяснение нетворков
3. обьяснение пшпмайадмина, портов наружу и профиль
4. обьяснение докеригнор
6. обьяснение докер композ
7. обьяснение прокси
8. закончить раппорт









## 6. Configuration des conteneurs

Le fichier `docker-compose.yml` décrit deux services :

Dans les versions récentes de Docker Compose, la ligne `version: '3.8'` est considérée comme obsolète et n'est plus nécessaire. Elle peut être omise du fichier de configuration.

- `db` : conteneur MariaDB contenant la base de données ;
- `site` : conteneur Apache exécutant l’application PHP.

```yaml
services:
  db:
    image: mariadb:10.11
    container_name: db_magasin
    environment:
      MYSQL_DATABASE: ${DATABASE}
      MYSQL_ROOT_PASSWORD: ${PASSWORD}
    ports:
      - "3306:3306"
    volumes:
      - ./init.sql:/docker-entrypoint-initdb.d/init.sql
      - ./db_data:/var/lib/mysql
    command: --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci

  site:
    container_name: site_web
    build:
      context: .
      dockerfile: Dockerfile
    ports:
      - "80:80"
    volumes:
      - ./www:/var/www/html
    depends_on:
      - db
```

Les variables `${DATABASE}` et `${PASSWORD}` doivent être définies dans un fichier `.env`.

Le dossier `db_data` se trouve localement dans le dossier du projet, sur la machine hôte. Le montage `./db_data:/var/lib/mysql` le relie au répertoire où MariaDB stocke ses fichiers. Ainsi, même si le conteneur est arrêté de force ou supprimé, les données déjà enregistrées restent dans `db_data` et sont réutilisées au prochain démarrage. La suppression ou l'altération de ce dossier sur la machine hôte peut toutefois entraîner la perte des données.

## 7. Lancement de l’application

Les conteneurs peuvent être démarrés avec la commande suivante :

```bash
podman-compose up -d
```

L’option `-d` permet d’exécuter les conteneurs en arrière-plan.

## 8. Redémarrage automatique des conteneurs

Pour activer le redémarrage automatique des conteneurs après une
déconnexion ou un redémarrage de la machine, il faut exécuter les commandes
suivantes :

```bash
systemctl --user enable --now podman-restart.service
sudo loginctl enable-linger $USER
```

La première commande active et démarre le service utilisateur
`podman-restart.service`. La seconde autorise les services utilisateur à
continuer de fonctionner même lorsqu’aucune session n’est ouverte, afin que
les conteneurs puissent redémarrer automatiquement après le démarrage du
système.

L’application Web est ensuite accessible depuis un navigateur à l’adresse :

```text
http://localhost:8080
```

## Conclusion

Podman permet de déployer l’application PHP dans des conteneurs indépendants. L’architecture utilisée sépare le serveur Web et la base de données, ce qui facilite la maintenance, l’isolation et la gestion du projet.

