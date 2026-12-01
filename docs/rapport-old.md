
A ameliorer

3. Архитектура, безопасность и надёжность в docker-compose.yml

Безопасность базы данных (db) (docker-compose.yml)

Порт наружу: порт 3306 открыт на хосте, хотя база уже изолирована в backend_network. Подумай, нужен ли доступ к БД с хоста вообще (и если нужен только для локальной отладки — как ограничить его только localhost).
Принцип наименьших привилегий: сейчас задан только root-пароль, без отдельного пользователя приложения с ограниченными правами. Также стоит проверить актуальные названия переменных окружения для MariaDB 10.11 (у MariaDB есть собственные префиксы вместо устаревающих MYSQL_*).
Передача конфигурации в app: у сервиса app не проброшены переменные окружения для подключения к БД — проверь, как именно PHP-код получает хост, имя базы, логин и пароль.

Зависимость запуска vs готовность сервиса (depends_on) (docker-compose.yml)

Обычный depends_on ждёт только старта контейнера, но не того, что MariaDB реально поднялась, выполнила init.sql и готова принимать соединения.
Над чем подумать: изучи механизм healthcheck в Docker Compose и как связать с ним depends_on, чтобы app стартовал только после реальной готовности БД.

Хранение данных БД и режим монтирования (docker-compose.yml)

Для /var/lib/mysql используется bind mount в локальную папку ./db_data. Особенно на Windows/Docker Desktop это часто приводит к проблемам с правами доступа, блокировками файлов и низкой скоростью работы, плюс есть риск случайно закоммитить файлы БД в Git.
Над чем подумать: в чём преимущества именованных томов (named volumes) Docker для данных СУБД перед bind mount? А для конфигураций и скриптов инициализации (init.sql, nginx.conf) — стоит ли монтировать их в режиме «только для чтения» (read-only)?

Мелкие улучшения и гигиена конфигурации

Опечатка в имени сети: fontend_network (docker-compose.yml, L44, L48) — пропущена буква r.
Политика перезапуска: ни у одного сервиса не задана стратегия поведения при падении контейнера или перезапуске Docker (restart). Подумай, какая политика подходит для твоей среды.
Жёсткие container_name: они удобны на старте, но мешают масштабированию сервисов и запуску нескольких копий стека. Стоит осознанно решить, нужны ли они здесь.




1. разница между unless-stopped и always
2. обьяснение нетворков
3. обьяснение пшпмайадмина, портов наружу и профиль
4. обьяснение докеригнор
5. обьяснение докерфайл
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

