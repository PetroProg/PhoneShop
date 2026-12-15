---
marp: true
theme: default
size: 16:9
paginate: true
header: "P_BULLE · DOCKER NETWORK TOOLKIT"
footer: "PhoneShop en conteneurs · Petro Maltsev"
---
<style>
	section {
		background: #f5f7fb;
		color: #172033;
		font-family: "Aptos", "Segoe UI", sans-serif;
		font-size: 21px;
		padding: 44px 52px 42px;
		justify-content: flex-start;
	}
	section.hero {
		justify-content: center;
	}
	section::after {
		color: #64748b;
		font-size: 14px;
	}
	header {
		color: #64748b;
		font-size: 13px;
		font-weight: 700;
		letter-spacing: 0.16em;
	}
	footer {
		color: #64748b;
		font-size: 13px;
	}
	h1, h2, h3 { font-family: "Aptos Display", "Segoe UI", sans-serif; }
	h1 { color: #0f172a; font-size: 2.55em; line-height: 1.06; margin: 0 0 0.25em; }
	h2 { color: #0f172a; font-size: 1.4em; line-height: 1.15; margin: 0 0 0.48em; }
	h3 { color: #2563eb; font-size: 0.82em; letter-spacing: 0.08em; text-transform: uppercase; margin: 0 0 5px; }
	p, li { color: #475569; line-height: 1.3; font-size: 0.86em; margin: 0.16em 0; }
	ul { margin: 0.2em 0 0; padding-left: 1.1em; }
	strong { color: #0f172a; }
	code { background: #e8eef8; color: #1d4ed8; padding: 0.05em 0.26em; border-radius: 0.25em; font-size: 0.86em; }
	.lead { color: #475569; font-size: 1.04em; max-width: 860px; margin: 0.1em 0 0.5em; }
	.eyebrow { color: #2563eb; font-size: 0.72em; font-weight: 800; letter-spacing: 0.2em; text-transform: uppercase; margin: 0 0 8px; }
	.hero { background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 58%, #dbeafe 100%); }
	.hero h1 { font-size: 2.85em; max-width: 840px; }
	.hero .lead { font-size: 1.12em; }

	.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
	.two-col-wide { display: grid; grid-template-columns: 0.92fr 1.35fr; gap: 22px; align-items: center; }
	.three-col { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
	.four-col { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
	.grid-2x2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
	.grid-3x2 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
	.stack { display: grid; grid-template-columns: 1fr; gap: 12px; }

	.mt-12 { margin-top: 12px; }
	.mt-16 { margin-top: 16px; }
	.mt-20 { margin-top: 20px; }

	.panel { background: #ffffff; border: 1px solid #dbe3ef; border-radius: 13px; padding: 14px 16px; box-shadow: 0 6px 18px #1720330a; }
	.panel-tight { background: #ffffff; border: 1px solid #dbe3ef; border-radius: 13px; padding: 11px 14px; box-shadow: 0 6px 18px #1720330a; }
	.panel-accent { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 13px; padding: 12px 16px; }
	.panel-warn { background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 11px 16px; }

	.metric { color: #0f172a; font-size: 1.6em; font-weight: 800; margin: 0; line-height: 1.1; }
	.metric-sm { color: #0f172a; font-size: 1.1em; font-weight: 800; margin: 0; line-height: 1.15; }
	.metric-label { color: #64748b; font-size: 0.76em; margin: 3px 0 0; }

	.flow { display: flex; align-items: stretch; justify-content: space-between; gap: 10px; margin: 12px 0; }
	.step { background: #ffffff; border: 1px solid #cbd5e1; border-top: 4px solid #2563eb; border-radius: 12px; flex: 1; padding: 13px 12px; box-shadow: 0 6px 16px #17203308; }
	.step b { color: #0f172a; display: block; margin: 5px 0; font-size: 0.92em; }
	.arrow { color: #2563eb; font-size: 1.3em; font-weight: 800; align-self: center; }

	.plan-item { background: #ffffff; border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 10px; padding: 8px 12px; }
	.plan-item b { color: #0f172a; font-size: 0.8em; display: block; }
	.plan-item span { color: #64748b; font-size: 0.72em; }

	.quote { border-left: 4px solid #2563eb; color: #334155; font-size: 0.98em; font-weight: 600; padding-left: 14px; margin: 4px 0 12px; }
	.small { color: #64748b; font-size: 0.76em; line-height: 1.26; }

	.codebox { background: #0f172a; border-radius: 12px; color: #dbeafe; font-family: "Cascadia Code", Consolas, monospace; font-size: 0.64em; line-height: 1.4; padding: 12px 16px; white-space: pre; }

	.img-card { background: #ffffff; border: 1px solid #dbe3ef; border-radius: 14px; padding: 10px; box-shadow: 0 8px 22px #1720330d; text-align: center; }
	.arch-img { display: block; margin: 0 auto; height: 455px; width: auto; max-width: 100%; border-radius: 8px; }
	.test-img { display: block; margin: 6px auto 6px; height: 275px; width: 100%; object-fit: contain; border-radius: 8px; background: #1e0b1a; }
	.site-img { display: block; margin: 0 auto; height: 370px; width: auto; max-width: 100%; border-radius: 8px; }
	.demo-img { display: block; margin: 6px auto 8px; height: 325px; width: 100%; object-fit: contain; border-radius: 8px; background: #ffffff; border: 1px solid #e2e8f0; }

	.placeholder { background: #f8fafc; border: 2px dashed #94a3b8; border-radius: 12px; height: 320px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 20px; }
	.placeholder b { color: #0f172a; font-size: 0.96em; margin-bottom: 6px; }
	.placeholder span { color: #64748b; font-size: 0.76em; }

	.caption { text-align: center; color: #475569; font-size: 0.76em; margin-top: 8px; }
	.tag { display: inline-block; background: #dbeafe; color: #1d4ed8; font-weight: 700; font-size: 0.68em; padding: 2px 8px; border-radius: 999px; margin-bottom: 5px; }
	.tag-green { background: #d1fae5; color: #065f46; }
	.tag-purple { background: #ede9fe; color: #6d28d9; }
	.tag-warn { background: #fef3c7; color: #92400e; }
</style>

<!-- _class: hero -->

<p class="eyebrow">ETML · CIN2A · P_Bulle Docker Network Toolkit</p>

# PhoneShop en conteneurs

## Infrastructure isolée à 5 services et boîte à outils réseau (Podman / Docker)

<p class="lead">Projet individuel de conteneurisation : de la conception réseau jusqu'aux tests de connectivité et au bilan personnel.</p>

<br>

**Petro Maltsev** · Décembre 2026

---

## Contexte, objectifs et plan

<div class="two-col">
<div>

<p class="quote">Fournir à un informaticien infrastructure une stack web reproductible et une boîte à outils de diagnostic réseau.</p>

<div class="panel mt-12">
<h3>Cahier des charges</h3>
<ul>
<li>Personnaliser des conteneurs via <code>Dockerfile</code> ;</li>
<li>Orchestrer plusieurs services avec Compose ;</li>
<li>Documenter un schéma réseau exhaustif avec IP ;</li>
<li>Intégrer des outils de tests réseau et système.</li>
</ul>
</div>

</div>
<div class="stack">
<div class="panel-tight"><p class="metric">5 conteneurs</p><p class="metric-label"><code>proxy</code> · <code>app</code> · <code>db</code> + <code>phpmyadmin</code> · <code>tools</code> (debug)</p></div>
<div class="panel-tight"><p class="metric">2 réseaux isolés</p><p class="metric-label"><code>frontend_network</code> et <code>backend_network</code> avec DNS interne</p></div>
<div class="panel-tight"><p class="metric">2 Dockerfiles</p><p class="metric-label">Image PHP 8.3 + boîte à outils Alpine 3.20</p></div>
</div>
</div>

<div class="four-col mt-16">
<div class="plan-item"><b>01 · Démarche &amp; Archi</b><span>Planning, réseau et choix</span></div>
<div class="plan-item"><b>02 · Démo &amp; Tests</b><span>Scénario, Plan B, curl &amp; nmap</span></div>
<div class="plan-item"><b>03 · Défis &amp; Ressources</b><span>Problèmes, limites, IA (CRAFT)</span></div>
<div class="plan-item"><b>04 · Bilan &amp; Suite</b><span>Apprentissages et priorités</span></div>
</div>

---

## Démarche, planning et organisation

<div class="flow">
<div class="step">
<span class="tag">Semaine 1</span>
<b>Base Podman</b>
<p class="small">VM Ubuntu 24.04, Git, premiers conteneurs <code>app</code> + <code>db</code>.</p>
</div>
<span class="arrow">→</span>
<div class="step">
<span class="tag">Semaines 2–3</span>
<b>Proxy &amp; Auto-start</b>
<p class="small"><code>podman-restart</code>, Nginx, 2 réseaux, <code>phpMyAdmin</code>, <code>.dockerignore</code>.</p>
</div>
<span class="arrow">→</span>
<div class="step">
<span class="tag tag-green">Semaine 4</span>
<b>Sécurité &amp; Rapport</b>
<p class="small"><code>healthcheck</code>, <code>.env</code>, durcissement &amp; refactorisation PHP.</p>
</div>
<span class="arrow">→</span>
<div class="step">
<span class="tag tag-purple">Semaine 5</span>
<b>Tools &amp; Finalisation</b>
<p class="small">Conteneur <code>tools</code>, tests <code>curl</code>/<code>nmap</code>, schéma 5 conteneurs.</p>
</div>
</div>

<div class="two-col mt-16">
<div class="panel">
<h3>Prévu vs Réel (adaptation)</h3>
<p><strong>Départ prévu :</strong> 2 conteneurs simples (<code>app</code> + <code>db</code>).</p>
<p><strong>Résultat réel :</strong> 5 conteneurs sécurisés après revue technique et retours à 80 % (ajout de <code>proxy</code>, <code>phpmyadmin</code> et <code>tools</code>).</p>
</div>
<div class="panel">
<h3>Outils d'organisation</h3>
<p><strong>Travail individuel :</strong> suivi hebdomadaire dans <code>Jornal_de_Travail_MaltsevPetro.md</code> (40 périodes).</p>
<p><strong>Git :</strong> branche <code>main</code>, <strong>12 commits</strong> réguliers (<code>feat</code>, <code>fix</code>, <code>refactor</code>, <code>docs</code>).</p>
</div>
</div>

---

## L'architecture finale (5 conteneurs)

<div class="img-card">
<img class="arch-img" src="./images/architecture.svg" alt="Architecture réseau PhoneShop à 5 conteneurs">
</div>

<p class="caption">Seul <strong>Nginx</strong> est exposé sur <code>:80</code> · <strong>MariaDB</strong> est isolée dans <code>backend_network</code> · <code>phpmyadmin</code> et <code>tools</code> démarrent en profil <code>debug</code>.</p>

---

## Choix techniques et alternatives envisagées

<div class="three-col">
<div class="panel">
<span class="tag">Moteur</span>
<h3>Podman vs Docker</h3>
<p><strong>Choix :</strong> Podman (<em>daemonless</em> et <em>rootless</em> par défaut).</p>
<p class="small"><strong>Alternative :</strong> Docker Engine — mes fichiers OCI restent 100 % compatibles.</p>
</div>
<div class="panel">
<span class="tag tag-green">Reverse Proxy</span>
<h3>Nginx vs Traefik / Apache</h3>
<p><strong>Choix :</strong> Nginx 1.25, léger et simple à configurer en 10 lignes (<code>:ro</code>).</p>
<p class="small"><strong>Alternative :</strong> Traefik (plus lourd pour ce besoin) ou exposer Apache directement.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Images &amp; BDD</span>
<h3>Alpine &amp; MariaDB</h3>
<p><strong>Choix :</strong> Alpine 3.20 pour <code>tools</code> (image minimale) et MariaDB 10.11.</p>
<p class="small"><strong>Alternatives :</strong> Debian (plus lourd) et MySQL / PostgreSQL.</p>
</div>
</div>

<div class="panel mt-16">
<h3>Extrait clé : mon image personnalisée <code>Dockerfile.tools</code></h3>
<div class="codebox">FROM docker.io/library/alpine:3.20
RUN apk add --no-cache iputils bind-tools curl nmap nmap-scripts netcat-openbsd iproute2 bash nano htop procps mariadb-client
CMD ["sleep", "infinity"]</div>
</div>

---

## Ce qui a bien fonctionné (Fiabilité & Sécurité)

<div class="grid-3x2 mt-12">
<div class="panel">
<span class="tag">Images</span>
<h3>2 Dockerfiles propres</h3>
<p>PHP 8.3 (<code>--chown=www-data</code>) séparé de l'image Alpine <code>tools</code> (<code>--no-cache</code>).</p>
</div>
<div class="panel">
<span class="tag">Réseau</span>
<h3>Isolation stricte</h3>
<p><code>proxy</code> ne voit pas <code>db</code> ; le port <code>3306</code> n'est jamais exposé sur l'hôte.</p>
</div>
<div class="panel">
<span class="tag tag-green">Disponibilité</span>
<h3>Healthcheck &amp; Volume</h3>
<p><code>app</code> attend MariaDB ; données persistantes dans <code>db_data</code> et configs <code>:ro</code>.</p>
</div>
<div class="panel">
<span class="tag tag-green">Secrets</span>
<h3>Zéro secret dans Git</h3>
<p>Variables dans <code>.env</code>, exclues via <code>.gitignore</code> et <code>.dockerignore</code>.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Admin</span>
<h3>Profil <code>debug</code></h3>
<p><code>phpMyAdmin</code> limité à <code>127.0.0.1:8080</code> et <code>tools</code> lancé au besoin.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Code &amp; Reboot</span>
<h3>PHP durci &amp; Auto-start</h3>
<p>CSRF, cookies <code>HttpOnly</code>, transactions SQL et <code>podman-restart</code> (gain de temps au redémarrage).</p>
</div>
</div>

---

## Démonstration en direct (scénario & Plan B)

<div class="two-col-wide">
<div class="stack">
<div class="panel-tight">
<span class="tag">1 · Infrastructure</span>
<p class="metric-sm"><code>podman ps</code></p>
<p class="metric-label">5 conteneurs actifs et <code>db_magasin</code> en état <code>healthy</code></p>
</div>
<div class="panel-tight">
<span class="tag tag-green">2 · Parcours client</span>
<p class="metric-sm"><code>http://localhost</code></p>
<p class="metric-label">Catalogue (27 produits) → filtre → panier → commande en BDD</p>
</div>
<div class="panel-tight">
<span class="tag tag-purple">3 · Diagnostic réseau</span>
<p class="metric-sm"><code>podman exec -it tools bash</code></p>
<p class="metric-label"><code>curl -I http://proxy</code> + <code>nmap -sV 10.89.1.0/24</code></p>
</div>
<div class="panel-tight">
<span class="tag tag-warn">4 · Administration BDD</span>
<p class="metric-sm"><code>http://127.0.0.1:8080</code></p>
<p class="metric-label">Vérification des données dans phpMyAdmin</p>
</div>
</div>
<div class="img-card">
<img class="site-img" src="./images/site-web.png" alt="Plan B : boutique PhoneShop fonctionnelle">
<p class="caption">Plan B — Catalogue PhoneShop servi via <code>Nginx → PHP 8.3 → MariaDB</code></p>
</div>
</div>

---

## Plan B : preuves applicatives (admin & base)

<div class="two-col mt-12">
<div class="panel-tight">
<h3>Dashboard Admin (commandes validées)</h3>
<img class="demo-img" src="./images/demo-dashboard.png" alt="Dashboard Admin avec commandes enregistrées">
<p class="small">Lecture dynamique des commandes validées en base (<strong>3 commandes</strong> actives).</p>
</div>
<div class="panel-tight">
<h3>phpMyAdmin (<code>127.0.0.1:8080</code>)</h3>
<img class="demo-img" src="./images/demo-phpmyadmin.jpg" alt="Table t_produit dans phpMyAdmin sur db:3306">
<p class="small">Connexion directe à <code>db:3306</code> · table <code>t_produit</code> de <code>db_magasin_electronique</code>.</p>
</div>
</div>

<p class="caption">Captures de secours en cas de problème de VM pendant la démonstration en direct.</p>

---

## Tests réseau, qualité et cas limites

<div class="two-col">
<div class="panel-tight">
<h3>Test HTTP &amp; Proxy (<code>curl</code>)</h3>
<img class="test-img" src="./images/test-curl.png" alt="Test curl sur proxy et app">
<p class="small">DNS interne OK · <strong>Nginx 1.25 → Apache / PHP 8.3</strong> · cookies <code>HttpOnly; SameSite=Lax</code>.</p>
</div>
<div class="panel-tight">
<h3>Scan du réseau backend (<code>nmap -sV</code>)</h3>
<img class="test-img" src="./images/test-nmap.png" alt="Scan nmap du réseau backend">
<p class="small">Détecte <strong>MariaDB (:3306)</strong> et <strong>Apache (:80)</strong> · 0 port ouvert sur <code>tools</code>.</p>
</div>
</div>

<div class="three-col mt-12">
<div class="panel-accent">
<p class="small"><strong>Démarrage BDD :</strong> <code>app</code> attend <code>service_healthy</code> avant d'accepter le trafic.</p>
</div>
<div class="panel-accent">
<p class="small"><strong>Erreurs PDO &amp; Stock :</strong> rollback transactionnel et erreurs masquées (<code>error_log</code>).</p>
</div>
<div class="panel-accent">
<p class="small"><strong>Isolement &amp; Reboot :</strong> <code>proxy</code> sans accès à <code>db</code> ; reprise auto après redémarrage.</p>
</div>
</div>

---

## Difficultés rencontrées et limites connues

<div class="grid-2x2">
<div class="panel-tight">
<span class="tag tag-warn">Rootless Linux</span>
<h3>1. Port 80 bloqué</h3>
<p><strong>Cause :</strong> ports &lt; 1024 interdits hors <code>root</code>.</p>
<p><strong>Solution :</strong> <code>ip_unprivileged_port_start=80</code> dans <code>sysctl.conf</code>.</p>
</div>
<div class="panel-tight">
<span class="tag tag-warn">Alpine &amp; Nmap</span>
<h3>2. <code>nmap -sV</code> en échec</h3>
<p><strong>Cause :</strong> <code>nse_main.lua</code> absent + raw sockets bloqués.</p>
<p><strong>Solution :</strong> paquet <code>nmap-scripts</code> + <code>cap_add: NET_RAW</code>.</p>
</div>
<div class="panel-tight">
<span class="tag tag-warn">Variables &amp; CLI</span>
<h3>3. Conflits <code>${USER}</code> et <code>--profile</code></h3>
<p><strong>Cause :</strong> variable système Linux + limite <code>podman-compose 1.0.6</code>.</p>
<p><strong>Solution :</strong> <code>${USER_BD}</code> et <code>COMPOSE_PROFILES=debug</code>.</p>
</div>
<div class="panel-tight">
<span class="tag tag-warn">Réseau IPAM</span>
<h3>4. IP dynamiques au rebuild</h3>
<p><strong>Cause :</strong> réattribution Podman (<code>10.89.1.2</code> → <code>10.89.1.5</code>).</p>
<p><strong>Solution :</strong> s'appuyer exclusivement sur le DNS interne.</p>
</div>
</div>

<div class="panel-warn mt-12">
<p><strong>Limites connues (assumées) :</strong> HTTP local sans certificat TLS/HTTPS · bind-mount <code>./www</code> conservé pour faciliter le dev · <code>--profile</code> en CLI non supporté sur <code>podman-compose 1.0.6</code>.</p>
</div>

---

## Ressources, aides et utilisation de l'IA (CRAFT)

<div class="two-col mt-12">
<div class="panel">
<span class="tag">Documentation &amp; Retours</span>
<h3>Sources utilisées</h3>
<ul>
<li><strong>Docs officielles :</strong> Podman, Docker Compose (Networking, Profiles), Nginx, MariaDB (<code>healthcheck.sh</code>), Alpine Linux ;</li>
<li><strong>Retours enseignants :</strong> évaluation intermédiaire à 80 % ayant guidé l'ajout de <code>tools</code>, des équivalences Docker et de l'annexe CRAFT.</li>
</ul>
</div>
<div class="panel">
<span class="tag tag-purple">Transparence IA</span>
<h3>Méthode CRAFT</h3>
<ul>
<li><strong>Infrastructure :</strong> 100 % écrite et testée par moi-même ; l'IA a servi de relecteur technique et d'aide au diagnostic d'erreurs ;</li>
<li><strong>Code PHP :</strong> audit sécurité (CSRF, cookies, transactions) et refactorisation assistés (commits <code>3b826c3</code> &amp; <code>6f7afa2</code>) ;</li>
<li><strong>Français :</strong> relecture orthographique du rapport et des slides.</li>
</ul>
</div>
</div>

<div class="panel-accent mt-16">
<p><strong>Règle appliquée :</strong> chaque commande, fichier de configuration et correctif intégré a été relu, testé sur ma VM Ubuntu et compris avant validation.</p>
</div>

---

## Bilan personnel et améliorations futures

<div class="two-col">
<div class="panel">
<span class="tag tag-green">Ce que je referais</span>
<h3>Points forts de la démarche</h3>
<ul>
<li>Choisir Podman <em>rootless</em> pour comprendre les permissions Linux ;</li>
<li>Isoler dès que possible <code>frontend</code> et <code>backend</code> ;</li>
<li>Séparer l'image de prod du conteneur d'outils <code>tools</code>.</li>
</ul>
</div>
<div class="panel">
<span class="tag tag-warn">Ce que je ferais différemment</span>
<h3>Leçons d'organisation</h3>
<ul>
<li>Concevoir l'architecture à 2 réseaux et le conteneur <code>tools</code> dès la semaine 1 ;</li>
<li>Vérifier plus tôt les différences entre <code>podman-compose 1.0.6</code> et <code>docker compose</code>.</li>
</ul>
</div>
</div>

<div class="three-col mt-16">
<div class="panel-accent">
<span class="tag">Priorité 1</span>
<h3>HTTPS / TLS</h3>
<p class="small">Ajouter un certificat sur Nginx et rediriger le port <code>80 → 443</code>.</p>
</div>
<div class="panel-accent">
<span class="tag">Priorité 2</span>
<h3>Backups &amp; Logs</h3>
<p class="small">Sauvegarde planifiée de <code>db_data</code> et centralisation des journaux.</p>
</div>
<div class="panel-accent">
<span class="tag">Priorité 3</span>
<h3>Mode Prod &amp; CI/CD</h3>
<p class="small">Retirer le bind-mount <code>./www</code> et automatiser les tests de stack.</p>
</div>
</div>

---

<!-- _class: hero -->

<p class="eyebrow">Conclusion · Merci pour votre attention</p>

# Questions ?

<div class="three-col mt-16">
<div class="panel">
<h3>Objectif</h3>
<p>Conteneuriser et isoler PhoneShop avec une boîte à outils réseau reproductible.</p>
</div>
<div class="panel">
<h3>Résultat</h3>
<p>5 conteneurs orchestrés, 2 réseaux validés par <code>curl</code>/<code>nmap</code> et compatibles Docker.</p>
</div>
<div class="panel">
<h3>Principal apprentissage</h3>
<p>Maîtriser le réseau conteneur, le moindre privilège et l'Infrastructure as Code.</p>
</div>
</div>

<br>

**Petro Maltsev** · ETML · CIN2A · Décembre 2026
