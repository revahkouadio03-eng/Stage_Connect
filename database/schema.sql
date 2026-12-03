CREATE DATABASE IF NOT EXISTS stageconnect
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stageconnect;

CREATE TABLE IF NOT EXISTS utilisateur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('etudiant','entreprise','admin') NOT NULL,
  cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS profil_etudiant (
  id_utilisateur INT PRIMARY KEY,
  filiere VARCHAR(100),
  niveau VARCHAR(50),
  ville VARCHAR(100),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS entreprise (
  id_utilisateur INT PRIMARY KEY,
  secteur VARCHAR(100),
  ville VARCHAR(100),
  description TEXT,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS offre (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_entreprise INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  lieu VARCHAR(100) NOT NULL,
  mode ENUM('sur_site','hybride','distance') NOT NULL DEFAULT 'sur_site',
  duree_mois TINYINT NOT NULL,
  competences VARCHAR(255) DEFAULT '',
  date_limite DATE NOT NULL,
  statut ENUM('active','cloturee') NOT NULL DEFAULT 'active',
  cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_entreprise) REFERENCES entreprise(id_utilisateur) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS candidature (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_offre INT NOT NULL,
  id_etudiant INT NOT NULL,
  cv_fichier VARCHAR(255) NOT NULL,
  message TEXT,
  statut ENUM('envoyee','en_cours','acceptee','refusee') NOT NULL DEFAULT 'envoyee',
  cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (id_offre, id_etudiant),
  FOREIGN KEY (id_offre) REFERENCES offre(id) ON DELETE CASCADE,
  FOREIGN KEY (id_etudiant) REFERENCES profil_etudiant(id_utilisateur) ON DELETE CASCADE
);
