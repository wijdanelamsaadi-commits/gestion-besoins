-- Base de données: gestion_besoins
-- Chemin: database.sql (à la racine)

CREATE DATABASE IF NOT EXISTS gestion_besoins CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_besoins;

-- Table utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('demandeur', 'validateur', 'admin') DEFAULT 'demandeur',
    chef_id INT NULL,
    service VARCHAR(100),
    statut ENUM('actif', 'inactif') DEFAULT 'actif',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chef_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Table types de besoins
CREATE TABLE types_besoins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    libelle VARCHAR(100) NOT NULL,
    description TEXT,
    actif TINYINT(1) DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table demandes
CREATE TABLE demandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demandeur_id INT NOT NULL,
    type_besoin_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    urgence ENUM('faible', 'moyenne', 'urgente') DEFAULT 'moyenne',
    statut ENUM('en_attente', 'en_validation', 'validee', 'rejetee', 'en_traitement', 'traitee') DEFAULT 'en_attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (demandeur_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (type_besoin_id) REFERENCES types_besoins(id)
);

-- Table validations
CREATE TABLE validations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id INT NOT NULL,
    validateur_id INT NOT NULL,
    decision ENUM('en_attente', 'validee', 'rejetee') DEFAULT 'en_attente',
    commentaire TEXT,
    date_validation TIMESTAMP NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE,
    FOREIGN KEY (validateur_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table pièces jointes
CREATE TABLE pieces_jointes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id INT NOT NULL,
    nom_fichier VARCHAR(255) NOT NULL,
    chemin_fichier VARCHAR(500) NOT NULL,
    taille INT,
    type_mime VARCHAR(100),
    date_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE
);

-- Table notifications
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    demande_id INT,
    message TEXT NOT NULL,
    type VARCHAR(50),
    lue TINYINT(1) DEFAULT 0,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE
);

-- Table historique
CREATE TABLE historique (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    date_action TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insertion des types de besoins par défaut
INSERT INTO types_besoins (libelle, description) VALUES
('Matériel', 'Demande de matériel informatique ou de bureau'),
('Logiciel', 'Demande de licence ou installation logicielle'),
('Service', 'Demande de service (maintenance, support, etc.)'),
('Formation', 'Demande de formation professionnelle'),
('Autre', 'Autres types de besoins');

-- Insertion d'un administrateur par défaut
-- Mot de passe: admin123 (hashé)
INSERT INTO users (nom, prenom, email, mot_de_passe, role, service) VALUES
('Admin', 'Système', 'admin@entreprise.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Direction');

-- Insertion de quelques utilisateurs de test
INSERT INTO users (nom, prenom, email, mot_de_passe, role, service, chef_id) VALUES
('Dupont', 'Jean', 'jean.dupont@entreprise.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'validateur', 'RH', 1),
('Martin', 'Marie', 'marie.martin@entreprise.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'demandeur', 'RH', 2),
('Bernard', 'Pierre', 'pierre.bernard@entreprise.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'demandeur', 'IT', 2);