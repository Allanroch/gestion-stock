-- 1. Table des utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_creation DATETIME NOT NULL
);

-- 2. Table des produits
CREATE TABLE produits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reference VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    quantite INT NOT NULL DEFAULT 0,
    prix_achat DECIMAL(10,2) NOT NULL,
    date_ajout DATETIME NOT NULL
);

-- 3. Table des mouvements
CREATE TABLE mouvements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    produit_id INT NOT NULL,
    type_mouvement ENUM('entree', 'sortie') NOT NULL,
    quantite INT NOT NULL,
    date_mouvement DATETIME NOT NULL,
    utilisateur_id INT NOT NULL,
    commentaire TEXT,
    FOREIGN KEY (produit_id) REFERENCES produits(id),
    FOREIGN KEY (utilisateur_id) REFERENCES users(id)
);

-- 4. Table des secrétaires
CREATE TABLE secretaires (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'inactif') DEFAULT 'actif'
);

-- 5. Table des comptes rendus
CREATE TABLE comptes_rendus (
    id INT PRIMARY KEY AUTO_INCREMENT,
    secretaire_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    contenu TEXT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    date_creation DATETIME NOT NULL,
    FOREIGN KEY (secretaire_id) REFERENCES secretaires(id)
); 