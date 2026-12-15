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
		font-size: 22px;
		padding: 46px 54px 44px;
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
	h1 { color: #0f172a; font-size: 2.5em; line-height: 1.06; margin: 0 0 0.3em; }
	h2 { color: #0f172a; font-size: 1.42em; line-height: 1.15; margin: 0 0 0.5em; }
	h3 { color: #2563eb; font-size: 0.84em; letter-spacing: 0.08em; text-transform: uppercase; margin: 0 0 6px; }
	p, li { color: #475569; line-height: 1.32; font-size: 0.86em; margin: 0.18em 0; }
	ul { margin: 0.25em 0 0; padding-left: 1.1em; }
	strong { color: #0f172a; }
	code { background: #e8eef8; color: #1d4ed8; padding: 0.06em 0.28em; border-radius: 0.25em; font-size: 0.86em; }
	.lead { color: #475569; font-size: 1.02em; max-width: 860px; margin: 0.1em 0 0.55em; }
	.eyebrow { color: #2563eb; font-size: 0.72em; font-weight: 800; letter-spacing: 0.2em; text-transform: uppercase; margin: 0 0 8px; }
	.hero { background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 58%, #dbeafe 100%); }
	.hero h1 { font-size: 2.9em; max-width: 820px; }
	.hero .lead { font-size: 1.14em; }

	.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; align-items: start; }
	.two-col-wide { display: grid; grid-template-columns: 0.78fr 1.42fr; gap: 24px; align-items: center; }
	.three-col { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
	.grid-2x2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
	.grid-3x2 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
	.stack { display: grid; grid-template-columns: 1fr; gap: 16px; }

	.mt-16 { margin-top: 16px; }
	.mt-20 { margin-top: 20px; }
	.mt-24 { margin-top: 24px; }

	.panel { background: #ffffff; border: 1px solid #dbe3ef; border-radius: 13px; padding: 16px 18px; box-shadow: 0 6px 18px #1720330a; }
	.panel-tight { background: #ffffff; border: 1px solid #dbe3ef; border-radius: 13px; padding: 12px 14px; box-shadow: 0 6px 18px #1720330a; }
	.panel-accent { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 13px; padding: 14px 18px; }

	.metric { color: #0f172a; font-size: 1.75em; font-weight: 800; margin: 0; line-height: 1.1; }
	.metric-sm { color: #0f172a; font-size: 1.25em; font-weight: 800; margin: 0; line-height: 1.15; }
	.metric-label { color: #64748b; font-size: 0.78em; margin: 4px 0 0; }

	.flow { display: flex; align-items: stretch; justify-content: space-between; gap: 10px; margin: 22px 0; }
	.step { background: #ffffff; border: 1px solid #cbd5e1; border-top: 4px solid #2563eb; border-radius: 12px; flex: 1; padding: 16px 14px; box-shadow: 0 6px 16px #17203308; }
	.step b { color: #0f172a; display: block; margin: 6px 0; font-size: 0.94em; }
	.arrow { color: #2563eb; font-size: 1.35em; font-weight: 800; align-self: center; }

	.quote { border-left: 4px solid #2563eb; color: #334155; font-size: 1.02em; font-weight: 600; padding-left: 16px; margin: 6px 0 16px; }
	.small { color: #64748b; font-size: 0.78em; line-height: 1.28; }

	.img-card { background: #ffffff; border: 1px solid #dbe3ef; border-radius: 14px; padding: 10px; box-shadow: 0 8px 22px #1720330d; text-align: center; }
	.arch-img { display: block; margin: 0 auto; height: 455px; width: auto; max-width: 100%; border-radius: 8px; }
	.test-img { display: block; margin: 6px auto 8px; height: 325px; width: 100%; object-fit: contain; border-radius: 8px; background: #1e0b1a; }
	.site-img { display: block; margin: 0 auto; height: 390px; width: auto; max-width: 100%; border-radius: 8px; }

	.caption { text-align: center; color: #475569; font-size: 0.76em; margin-top: 8px; }
	.tag { display: inline-block; background: #dbeafe; color: #1d4ed8; font-weight: 700; font-size: 0.7em; padding: 2px 9px; border-radius: 999px; margin-bottom: 6px; }
	.tag-green { background: #d1fae5; color: #065f46; }
	.tag-purple { background: #ede9fe; color: #6d28d9; }
	.tag-warn { background: #fef3c7; color: #92400e; }
</style>

<!-- _class: hero -->

<p class="eyebrow">ETML · CIN2A · P_Bulle Docker Network Toolkit</p>

# PhoneShop en conteneurs

## D'un site PHP local à une architecture réseau isolée de 5 services

<p class="lead">Ce que j'ai construit, les problèmes rencontrés sur le terrain et ce que j'ai appris.</p>

<br>

**Petro Maltsev** · Décembre 2026

---

## Le point de départ et l'objectif

<div class="two-col">
<div>

<p class="quote">Transformer un site PHP de 1re année en une infrastructure conteneurisée, isolée et reproductible.</p>

<div class="stack mt-20">
<div class="panel">
<h3>Objectif réseau</h3>
<p>Isoler les services et prouver la communication par des tests réels.</p>
</div>
<div class="panel">
<h3>Objectif pratique</h3>
<p>Déployer la stack complète sur n'importe quelle machine Linux ou Docker.</p>
</div>
</div>

</div>
<div class="stack">
<div class="panel"><p class="metric">5 conteneurs</p><p class="metric-label"><code>proxy</code> · <code>app</code> · <code>db</code> + <code>phpmyadmin</code> · <code>tools</code> (debug)</p></div>
<div class="panel"><p class="metric">2 réseaux</p><p class="metric-label"><code>frontend_network</code> et <code>backend_network</code> isolés</p></div>
<div class="panel"><p class="metric">2 Dockerfiles</p><p class="metric-label">Image PHP 8.3 + boîte à outils Alpine 3.20</p></div>
</div>
</div>

---

## L'évolution du projet en 4 étapes

<div class="flow">
<div class="step">
<span class="tag">Étape 1</span>
<b>Base Podman</b>
<p class="small">VM Ubuntu 24.04 + premiers conteneurs <code>app</code> et <code>db</code>.</p>
</div>
<span class="arrow">→</span>
<div class="step">
<span class="tag">Étape 2</span>
<b>Proxy &amp; Réseaux</b>
<p class="small">Nginx en point d'entrée, 2 réseaux isolés et <code>healthcheck</code>.</p>
</div>
<span class="arrow">→</span>
<div class="step">
<span class="tag tag-green">Étape 3</span>
<b>Sécurité</b>
<p class="small"><code>.env</code>, <code>.dockerignore</code>, PHP 8.3, CSRF et transactions SQL.</p>
</div>
<span class="arrow">→</span>
<div class="step">
<span class="tag tag-purple">Étape 4</span>
<b>Admin &amp; Tests</b>
<p class="small"><code>phpMyAdmin</code>, boîte à outils <code>tools</code>, <code>nmap</code>/<code>curl</code>, auto-restart.</p>
</div>
</div>

<div class="panel-accent mt-24">
<p><strong>Fil conducteur :</strong> chaque ajout résout un vrai besoin d'infrastructure — isoler la base, protéger les secrets, tester le réseau et survivre à un redémarrage.</p>
</div>

---

## L'architecture finale (5 conteneurs)

<div class="img-card">
<img class="arch-img" src="./images/architecture.svg" alt="Architecture réseau PhoneShop à 5 conteneurs">
</div>

<p class="caption">Seul <strong>Nginx</strong> est exposé sur <code>:80</code> · <strong>MariaDB</strong> est isolée dans <code>backend_network</code> · <code>phpmyadmin</code> et <code>tools</code> tournent en profil <code>debug</code>.</p>

---

## Pourquoi Podman (tout en restant compatible Docker) ?

<div class="three-col mt-16">
<div class="panel">
<span class="tag">Architecture</span>
<h3>Sans démon central</h3>
<p>Pas de service unique qui peut faire tomber tous les conteneurs.</p>
</div>
<div class="panel">
<span class="tag tag-green">Sécurité</span>
<h3>Rootless par défaut</h3>
<p>Les conteneurs tournent sans privilèges <code>root</code> sur la machine hôte.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Portabilité</span>
<h3>Standards OCI</h3>
<p>Mêmes <code>Dockerfile</code> et <code>docker-compose.yml</code> sous <code>docker compose</code>.</p>
</div>
</div>

<div class="panel-accent mt-24">
<h3>Ce que ça m'a apporté</h3>
<p>Le mode <em>rootless</em> m'a forcé à comprendre concrètement les permissions Linux (port <code>80</code>, <code>NET_RAW</code>, <code>systemd</code> utilisateur) au lieu de tout lancer en <code>root</code>.</p>
</div>

---

## Fiabilité et sécurité en 6 blocs

<div class="grid-3x2 mt-16">
<div class="panel">
<span class="tag">Images</span>
<h3>2 Dockerfiles dédiés</h3>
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
<h3>Zéro mot de passe Git</h3>
<p>Variables dans <code>.env</code>, exclues via <code>.gitignore</code> et <code>.dockerignore</code>.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Admin</span>
<h3>Profil <code>debug</code></h3>
<p><code>phpMyAdmin</code> limité à <code>127.0.0.1:8080</code> et <code>tools</code> lancé au besoin.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Application</span>
<h3>PHP durci &amp; Reboot</h3>
<p>CSRF, cookies <code>HttpOnly</code>, transactions SQL et <code>podman-restart</code>.</p>
</div>
</div>

---

## Boîte à outils réseau : preuve par les tests

<div class="two-col">
<div class="panel-tight">
<h3>Test HTTP (<code>curl</code>)</h3>
<img class="test-img" src="./images/test-curl.png" alt="Test curl sur proxy et app">
<p class="small">DNS interne OK · <strong>Nginx 1.25 → Apache / PHP 8.3</strong> · cookies <code>HttpOnly</code>.</p>
</div>
<div class="panel-tight">
<h3>Scan réseau (<code>nmap -sV</code>)</h3>
<img class="test-img" src="./images/test-nmap.png" alt="Scan nmap du réseau backend">
<p class="small">Détecte <strong>MariaDB (:3306)</strong> et <strong>Apache (:80)</strong> · 0 port ouvert sur <code>tools</code>.</p>
</div>
</div>

---

## Résultat concret : PhoneShop en ligne

<div class="two-col-wide">
<div class="stack">
<div class="panel">
<span class="tag">Accès unique</span>
<p class="metric-sm"><code>http://localhost</code></p>
<p class="metric-label">Routé par le reverse proxy Nginx (:80)</p>
</div>
<div class="panel">
<span class="tag tag-green">Base de données</span>
<p class="metric-sm">27 smartphones</p>
<p class="metric-label">Chargés depuis MariaDB en PDO</p>
</div>
<div class="panel">
<span class="tag tag-purple">Chaîne validée</span>
<p class="metric-sm">Bout en bout</p>
<p class="metric-label"><code>Client → Nginx → PHP → MariaDB</code></p>
</div>
</div>
<div class="img-card">
<img class="site-img" src="./images/site-web.png" alt="Boutique PhoneShop fonctionnelle">
</div>
</div>

---

## Les 4 problèmes rencontrés et résolus

<div class="grid-2x2 mt-16">
<div class="panel">
<span class="tag tag-warn">Rootless Linux</span>
<h3>1. Port 80 bloqué</h3>
<p><strong>Erreur :</strong> <code>bind: permission denied</code> (&lt; 1024).</p>
<p><strong>Solution :</strong> <code>ip_unprivileged_port_start=80</code> dans <code>sysctl.conf</code>.</p>
</div>
<div class="panel">
<span class="tag tag-warn">Alpine &amp; Nmap</span>
<h3>2. <code>nmap -sV</code> en échec</h3>
<p><strong>Erreurs :</strong> <code>nse_main.lua</code> absent + <code>Failed to open eth0</code>.</p>
<p><strong>Solution :</strong> paquet <code>nmap-scripts</code> + <code>cap_add: NET_RAW</code>.</p>
</div>
<div class="panel">
<span class="tag tag-warn">Variables &amp; CLI</span>
<h3>3. Conflits <code>${USER}</code> et <code>--profile</code></h3>
<p><strong>Blocages :</strong> conflit Linux + limite <code>podman-compose 1.0.6</code>.</p>
<p><strong>Solution :</strong> <code>${USER_BD}</code> et <code>COMPOSE_PROFILES=debug</code>.</p>
</div>
<div class="panel">
<span class="tag tag-warn">Réseau IPAM</span>
<h3>4. IP qui changent au rebuild</h3>
<p><strong>Constat :</strong> <code>10.89.1.2</code> devenu <code>10.89.1.5</code> après recréation.</p>
<p><strong>Leçon :</strong> toujours utiliser le DNS interne (<code>db</code>, <code>app</code>).</p>
</div>
</div>

---

## Ce que j'ai compris et appris

<div class="three-col mt-16">
<div class="panel">
<span class="tag">Réseau</span>
<h3>Plus une boîte noire</h3>
<p>J'ai compris concrètement les bridges, sous-réseaux, passerelles, l'IPAM dynamique et le DNS interne.</p>
</div>
<div class="panel">
<span class="tag tag-green">Sécurité</span>
<h3>Moindre privilège</h3>
<p>Isoler les réseaux, limiter les droits (<code>NET_RAW</code>, <code>:ro</code>, profil <code>debug</code>) et sortir les secrets du code.</p>
</div>
<div class="panel">
<span class="tag tag-purple">Méthode</span>
<h3>Tester &amp; IA (CRAFT)</h3>
<p>Lire les logs, valider par <code>curl</code>/<code>nmap</code>, écrire moi-même l'infra et utiliser l'IA en relecteur.</p>
</div>
</div>

<p class="quote mt-24">Ce projet m'a fait passer d'un simple « ça marche sur mon PC » à une vraie démarche d'ingénierie d'infrastructure.</p>

---

<!-- _class: hero -->

<p class="eyebrow">Merci pour votre attention</p>

# Questions ?

<p class="lead">PhoneShop · 5 conteneurs · 2 réseaux isolés · Podman &amp; Docker Compose</p>

<br>

**Petro Maltsev** · ETML · CIN2A · 2026
