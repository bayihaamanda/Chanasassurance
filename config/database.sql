-- ============================================
-- BASE DE DONNÉES - CHANAS ASSURANCE
-- Version améliorée et complète
-- ============================================

CREATE DATABASE IF NOT EXISTS chanasassurance_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE chanasassurance_db;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'agent', 'superviseur') DEFAULT 'agent',
    email VARCHAR(100),
    actif TINYINT(1) DEFAULT 1,
    derniere_connexion DATETIME,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO utilisateurs (nom, username, password, role, email) VALUES
('Administrateur', 'admin', MD5('admin123'), 'admin', 'admin@chanasassurance.com'),
('Agent Commercial', 'agent1', MD5('agent123'), 'agent', 'agent@chanasassurance.com');

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),
    email VARCHAR(100),
    telephone VARCHAR(20),
    age INT,
    date_naissance DATE,
    sexe ENUM('M', 'F') DEFAULT 'M',
    adresse TEXT,
    ville VARCHAR(100),
    profession VARCHAR(100),
    numero_cni VARCHAR(50),
    statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT
);

INSERT INTO clients (nom, prenom, email, telephone, age, sexe, ville, profession, statut) VALUES
('Dupont', 'Jean', 'jean.dupont@email.com', '+237 690 123 456', 35, 'M', 'Douala', 'Ingénieur', 'actif'),
('Mbeki', 'Amina', 'amina.mbeki@email.com', '+237 677 234 567', 28, 'F', 'Yaoundé', 'Enseignante', 'actif'),
('Bello', 'Ibrahim', 'ibrahim.bello@email.com', '+237 655 345 678', 45, 'M', 'Douala', 'Commerçant', 'actif'),
('Fofana', 'Marie', 'marie.fofana@email.com', '+237 699 456 789', 32, 'F', 'Bafoussam', 'Médecin', 'actif'),
('Nkomo', 'Paul', 'paul.nkomo@email.com', '+237 677 567 890', 52, 'M', 'Ngaoundéré', 'Agriculteur', 'inactif');

CREATE TABLE IF NOT EXISTS types_assurance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle VARCHAR(100) NOT NULL,
    description TEXT,
    prime_min DECIMAL(10,2),
    prime_max DECIMAL(10,2),
    actif TINYINT(1) DEFAULT 1
);

INSERT INTO types_assurance (code, libelle, description, prime_min, prime_max) VALUES
('AUTO', 'Assurance Automobile', 'Couverture tous risques pour véhicules', 50000, 500000),
('VIE', 'Assurance Vie', 'Protection financière en cas de décès ou invalidité', 20000, 1000000),
('SANTE', 'Assurance Santé', 'Remboursement frais médicaux et hospitalisation', 30000, 300000),
('HABITATION', 'Assurance Habitation', 'Protection de votre logement contre les risques', 15000, 200000),
('VOYAGE', 'Assurance Voyage', 'Protection lors de vos déplacements', 5000, 50000),
('AGRICOLE', 'Assurance Agricole', 'Protection des récoltes et cheptel', 25000, 400000);

CREATE TABLE IF NOT EXISTS contrats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_contrat VARCHAR(30) NOT NULL UNIQUE,
    client_id INT NOT NULL,
    type_assurance_id INT NOT NULL,
    montant_prime DECIMAL(10,2) NOT NULL,
    montant_couverture DECIMAL(12,2),
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    date_contrat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'expiré', 'résilié', 'en_attente') DEFAULT 'en_attente',
    mode_paiement ENUM('mensuel', 'trimestriel', 'semestriel', 'annuel') DEFAULT 'annuel',
    agent_id INT,
    notes TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (type_assurance_id) REFERENCES types_assurance(id)
);

INSERT INTO contrats (numero_contrat, client_id, type_assurance_id, montant_prime, montant_couverture, date_debut, date_fin, statut, mode_paiement) VALUES
('CHA-2024-0001', 1, 1, 150000, 5000000, '2024-01-01', '2024-12-31', 'actif', 'annuel'),
('CHA-2024-0002', 2, 3, 75000, 2000000, '2024-02-01', '2025-01-31', 'actif', 'mensuel'),
('CHA-2024-0003', 3, 2, 200000, 10000000, '2024-03-15', '2025-03-14', 'actif', 'trimestriel'),
('CHA-2024-0004', 4, 4, 45000, 1500000, '2024-01-15', '2025-01-14', 'actif', 'semestriel'),
('CHA-2023-0010', 5, 1, 120000, 3000000, '2023-06-01', '2024-05-31', 'expiré', 'annuel');

CREATE TABLE IF NOT EXISTS sinistres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_sinistre VARCHAR(30) NOT NULL UNIQUE,
    contrat_id INT NOT NULL,
    client_id INT NOT NULL,
    date_sinistre DATE NOT NULL,
    date_declaration TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    type_sinistre VARCHAR(100),
    description TEXT,
    montant_reclame DECIMAL(10,2),
    montant_indemnise DECIMAL(10,2),
    statut ENUM('déclaré', 'en_cours', 'accepté', 'rejeté', 'clôturé') DEFAULT 'déclaré',
    notes TEXT,
    FOREIGN KEY (contrat_id) REFERENCES contrats(id),
    FOREIGN KEY (client_id) REFERENCES clients(id)
);

INSERT INTO sinistres (numero_sinistre, contrat_id, client_id, date_sinistre, type_sinistre, description, montant_reclame, statut) VALUES
('SIN-2024-001', 1, 1, '2024-03-10', 'Accident auto', 'Collision au carrefour central de Douala', 800000, 'en_cours'),
('SIN-2024-002', 2, 2, '2024-04-22', 'Hospitalisation', 'Appendicite aiguë, hospitalisation 5 jours', 350000, 'accepté');

CREATE TABLE IF NOT EXISTS paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contrat_id INT NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    date_paiement DATE NOT NULL,
    mode_paiement ENUM('espèces', 'virement', 'mobile_money', 'chèque') DEFAULT 'espèces',
    reference VARCHAR(100),
    statut ENUM('payé', 'en_attente', 'rejeté') DEFAULT 'payé',
    notes TEXT,
    FOREIGN KEY (contrat_id) REFERENCES contrats(id)
);

INSERT INTO paiements (contrat_id, montant, date_paiement, mode_paiement, reference, statut) VALUES
(1, 150000, '2024-01-05', 'virement', 'VIR-2024-001', 'payé'),
(2, 6250, '2024-02-01', 'mobile_money', 'MM-2024-001', 'payé'),
(3, 50000, '2024-03-15', 'espèces', 'ESP-2024-001', 'payé'),
(4, 22500, '2024-01-15', 'chèque', 'CHQ-2024-001', 'payé');

CREATE TABLE CarteVirtuelle (
    idCarte INT AUTO_INCREMENT PRIMARY KEY,
    numeroCarte VARCHAR(50),
    dateCreation DATE,
    dateExpiration DATE,
    statut VARCHAR(20),
    qrCode VARCHAR(255),
    idClient INT,
    idContrat INT
    FOREIGN KEY (contrat_id) REFERENCES contrats(id),
    FOREIGN KEY (client_id) REFERENCES clients(id)
);