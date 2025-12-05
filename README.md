# 🚚 Shiply - Plateforme de Livraison Express

Shiply est une plateforme web moderne qui connecte clients et livreurs pour des livraisons express. Développée avec PHP, MySQL et Bootstrap 5, elle offre une expérience utilisateur fluide et professionnelle.

## ✨ Fonctionnalités

### 👤 Pour les Clients
- **Inscription/Connexion** sécurisée
- **Publication de livraisons** avec détails complets
- **Réception d'offres** de la part des livreurs
- **Sélection du livreur** selon les critères
- **Suivi en temps réel** des livraisons
- **Système d'évaluation** des livreurs

### 🛵 Pour les Livreurs
- **Consultation des demandes** de livraison
- **Proposition d'offres** avec prix personnalisés
- **Gestion des missions** acceptées
- **Mise à jour du statut** (en cours/livrée)
- **Suivi des revenus** et statistiques

### 🧑‍💼 Pour les Administrateurs
- **Gestion des utilisateurs** (activation/désactivation)
- **Surveillance des livraisons**
- **Tableau de bord** avec statistiques complètes
- **Gestion des notifications**

## 🛠️ Technologies Utilisées

- **Backend**: PHP 7.4+
- **Base de données**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript ES6
- **Framework CSS**: Bootstrap 5.3
- **Icônes**: Font Awesome 6.4
- **Police**: Poppins (Google Fonts)
- **Serveur**: Apache (XAMPP)

## 📁 Structure du Projet

```
/Shiply
│
├── index.php                 # Page d'accueil
├── login.php                 # Connexion
├── register.php              # Inscription
├── logout.php                # Déconnexion
├── dashboard_client.php      # Tableau de bord client
├── dashboard_livreur.php     # Tableau de bord livreur
├── admin_dashboard.php       # Administration
├── add_livraison.php         # Nouvelle livraison
├── offres.php                # Gestion des offres
├── details_livraison.php     # Détails d'une livraison
├── mes_livraisons.php        # Liste des livraisons
├── evaluation.php            # Évaluation des livreurs
├── notifications.php         # Notifications
├── profile.php               # Profil utilisateur
│
├── /includes
│   ├── header.php            # En-tête commun
│   ├── footer.php            # Pied de page
│   └── navbar.php            # Navigation
│
├── /assets
│   ├── /css
│   │   └── style.css         # Styles personnalisés
│   ├── /js
│   │   └── main.js           # JavaScript principal
│   └── /img                  # Images (à ajouter)
│
├── /database
│   ├── config.php            # Configuration BDD
│   └── schema.sql            # Schéma de la base
│
└── /api
    ├── make_offer.php        # API création d'offre
    ├── accept_offer.php      # API acceptation d'offre
    ├── update_status.php     # API mise à jour statut
    └── toggle_user_status.php # API gestion utilisateurs
```

## 🚀 Installation

### Prérequis
- XAMPP (Apache + MySQL + PHP)
- Navigateur web moderne
- Compte administrateur MySQL

### Étapes d'installation

1. **Cloner le projet**
   ```bash
   git clone [url-du-repo]
   cd shiply
   ```

2. **Configurer XAMPP**
   - Démarrer Apache et MySQL
   - Placer le dossier dans `C:\xampp\htdocs\`

3. **Créer la base de données**
   - Ouvrir phpMyAdmin (http://localhost/phpmyadmin)
   - Exécuter le script `database/schema.sql`
   - Vérifier que la base `shiply` est créée

4. **Configurer la connexion**
   - Modifier `database/config.php` si nécessaire
   - Adapter les paramètres de connexion

5. **Accéder à l'application**
   - Ouvrir http://localhost/shiply
   - Créer un compte ou utiliser l'admin par défaut

### Compte administrateur par défaut
- **Email**: admin@shiply.com
- **Mot de passe**: password

## 🎨 Design et Interface

### Palette de couleurs
- **Primaire**: Bleu (#007bff)
- **Secondaire**: Gris (#6c757d)
- **Succès**: Vert (#28a745)
- **Attention**: Jaune (#ffc107)
- **Danger**: Rouge (#dc3545)
- **Info**: Cyan (#17a2b8)

### Caractéristiques
- **Responsive Design** (mobile-first)
- **Animations CSS** fluides
- **Interface moderne** avec Bootstrap 5
- **Typographie** Poppins
- **Icônes** Font Awesome
- **Cartes** et composants élégants

## 📊 Base de Données

### Tables principales
- **users**: Utilisateurs (clients, livreurs, admins)
- **livraisons**: Demandes de livraison
- **offres**: Propositions des livreurs
- **evaluations**: Notes et commentaires
- **notifications**: Messages système

### Relations
- Un client peut avoir plusieurs livraisons
- Un livreur peut faire plusieurs offres
- Une livraison peut avoir plusieurs offres
- Une évaluation par livraison terminée

## 🔐 Sécurité

- **Hachage des mots de passe** (password_hash)
- **Validation des données** (sanitizeInput)
- **Protection CSRF** (tokens)
- **Sessions sécurisées**
- **Requêtes préparées** (PDO)

## 🚀 Fonctionnalités Avancées

### Notifications en temps réel
- Nouvelle offre reçue
- Offre acceptée/refusée
- Livraison en cours/terminée
- Changement de statut

### Système d'évaluation
- Notation de 1 à 5 étoiles
- Commentaires optionnels
- Calcul de la note moyenne
- Historique des évaluations

### Tableaux de bord dynamiques
- Statistiques en temps réel
- Graphiques interactifs
- Filtres et recherche
- Actions rapides

## 📱 Responsive Design

L'application s'adapte parfaitement à tous les écrans :
- **Mobile** (< 768px)
- **Tablette** (768px - 1024px)
- **Desktop** (> 1024px)

## 🧪 Tests et Débogage

### Vérifications recommandées
1. **Connexion** des différents rôles
2. **Création** de livraisons
3. **Système d'offres** complet
4. **Notifications** en temps réel
5. **Évaluations** et statistiques

### Logs d'erreur
- Vérifier les logs Apache
- Contrôler les erreurs PHP
- Tester la connexion MySQL

## 🔧 Maintenance

### Sauvegarde
- Exporter régulièrement la base de données
- Sauvegarder les fichiers de configuration
- Documenter les modifications

### Mises à jour
- Surveiller les mises à jour de sécurité
- Tester les nouvelles fonctionnalités
- Maintenir la compatibilité

## 📈 Améliorations Futures

- **API REST** complète
- **Application mobile** native
- **Paiements en ligne** intégrés
- **Géolocalisation** en temps réel
- **Chat** client-livreur
- **Système de parrainage**

## 👥 Support

Pour toute question ou problème :
- Consulter la documentation
- Vérifier les logs d'erreur
- Tester en environnement local
- Contacter l'équipe de développement

## 📄 Licence

Ce projet est développé dans le cadre d'un projet académique. Tous droits réservés.

---

**Shiply** - Livraison Express Made Simple 🚚✨
pwd
