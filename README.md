# CHANAS ASSURANCE - Guide d'installation

## Prérequis
- PHP 7.4+ ou 8.x
- MySQL 5.7+ ou MariaDB
- Apache / XAMPP / WAMP / LAMP

---

## Installation en 4 étapes

### 1. Copier les fichiers
Déposez le dossier `chanas_assurance` dans votre répertoire web :
- **XAMPP** : `C:/xampp/htdocs/chanas_assurance`
- **WAMP**  : `C:/wamp64/www/chanas_assurance`
- **Linux** : `/var/www/html/chanas_assurance`

### 2. Créer la base de données
1. Ouvrez **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Cliquez sur **Importer**
3. Sélectionnez le fichier : `config/database.sql`
4. Cliquez **Exécuter**

### 3. Configurer la connexion
Ouvrez `config/database.php` et ajustez si nécessaire :
```php
define('DB_HOST', 'localhost');   // Hôte MySQL
define('DB_USER', 'root');        // Utilisateur MySQL
define('DB_PASS', '');            // Mot de passe MySQL (vide pour XAMPP)
define('DB_NAME', 'chanasassurance_db');
```

### 4. Accéder à l'application
Ouvrez votre navigateur : `http://localhost/chanas_assurance/`

**Identifiants par défaut :**
| Utilisateur | Mot de passe | Rôle  |
|-------------|-------------|-------|
| admin       | admin123    | Admin |
| agent1      | agent123    | Agent |

---

## Fonctionnalités

| Module           | Description                                  |
|------------------|----------------------------------------------|
| 🏠 Dashboard      | Vue globale : stats, graphiques, accès rapide |
| 👥 Clients        | CRUD complet, filtres, codes automatiques    |
| 📄 Contrats       | Création, suivi, alertes expiration          |
| ⚠ Sinistres       | Déclaration et suivi du statut               |
| 💳 Paiements      | Enregistrement multi-mode                    |
| 🤖 Assistant IA   | Amanda, IA vocale + Claude API intégré       |
| 📊 Rapports       | Bilan financier, stats par type et ville     |

---

## Structure des fichiers

```
chanas_assurance/
├── index.php              ← Page de connexion
├── config/
│   ├── database.php       ← Configuration BD
│   └── database.sql       ← Script SQL complet
├── css/
│   └── style.css          ← Design system complet
├── js/
│   └── script.js          ← JavaScript global
├── images/
│   └── amanda.jpeg        ← Photo assistante Amanda
├── includes/
│   ├── header.php         ← En-tête + sidebar
│   └── footer.php         ← Pied de page
└── pages/
    ├── dashboard.php      ← Tableau de bord
    ├── clients.php        ← Gestion clients
    ├── contrats.php       ← Gestion contrats
    ├── sinistres.php      ← Sinistres
    ├── paiements.php      ← Paiements
    ├── assistant.php      ← Assistant IA Amanda
    ├── rapports.php       ← Rapports & stats
    └── logout.php         ← Déconnexion
```

---

## Note sur l'Assistant IA Amanda
L'assistant utilise l'API Claude d'Anthropic pour les réponses intelligentes.
Pour les déploiements en production, configurez votre clé API via un proxy backend sécurisé.
