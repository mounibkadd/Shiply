-- Base de données Shiply
CREATE DATABASE IF NOT EXISTS shiply CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shiply;

-- Table des utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('client', 'livreur', 'admin') NOT NULL,
    ville VARCHAR(100) NOT NULL,
    statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    telephone VARCHAR(20),
    adresse TEXT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion TIMESTAMP NULL
);

-- Table des livraisons
CREATE TABLE livraisons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_client INT NOT NULL,
    id_livreur INT NULL,
    depart VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    prix_client DECIMAL(10,2) NOT NULL,
    prix_final DECIMAL(10,2) NULL,
    statut ENUM('en_attente', 'en_cours', 'livree', 'annulee') DEFAULT 'en_attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_livraison TIMESTAMP NULL,
    poids DECIMAL(5,2),
    dimensions VARCHAR(50),
    instructions_speciales TEXT,
    FOREIGN KEY (id_client) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_livreur) REFERENCES users(id) ON DELETE SET NULL
);

-- Table des offres
CREATE TABLE offres (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_livraison INT NOT NULL,
    id_livreur INT NOT NULL,
    prix_propose DECIMAL(10,2) NOT NULL,
    message TEXT,
    statut ENUM('en_attente', 'acceptee', 'refusee') DEFAULT 'en_attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_livraison) REFERENCES livraisons(id) ON DELETE CASCADE,
    FOREIGN KEY (id_livreur) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_offre (id_livraison, id_livreur)
);

-- Table des évaluations
CREATE TABLE evaluations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_client INT NOT NULL,
    id_livreur INT NOT NULL,
    id_livraison INT NOT NULL,
    note INT NOT NULL CHECK (note >= 1 AND note <= 5),
    commentaire TEXT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_client) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_livreur) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_livraison) REFERENCES livraisons(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evaluation (id_client, id_livreur, id_livraison)
);

-- Table des notifications
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    lu BOOLEAN DEFAULT FALSE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
);

-- Insertion d'un administrateur par défaut
INSERT INTO users (nom, email, mot_de_passe, role, ville, statut) VALUES 
('Administrateur', 'admin@shiply.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Paris', 'actif');

-- Index pour améliorer les performances
CREATE INDEX idx_livraisons_client ON livraisons(id_client);
CREATE INDEX idx_livraisons_livreur ON livraisons(id_livreur);
CREATE INDEX idx_livraisons_statut ON livraisons(statut);
CREATE INDEX idx_offres_livraison ON offres(id_livraison);
CREATE INDEX idx_offres_livreur ON offres(id_livreur);
CREATE INDEX idx_evaluations_client ON evaluations(id_client);
CREATE INDEX idx_evaluations_livreur ON evaluations(id_livreur);
CREATE INDEX idx_notifications_user ON notifications(id_user);
