DROP DATABASE IF EXISTS stageconnect;
CREATE DATABASE stageconnect
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stageconnect;

CREATE TABLE utilisateur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('etudiant','entreprise','admin') NOT NULL,
  cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE profil_etudiant (
  id_utilisateur INT PRIMARY KEY,
  filiere VARCHAR(100),
  niveau VARCHAR(50),
  ville VARCHAR(100),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE entreprise (
  id_utilisateur INT PRIMARY KEY,
  secteur VARCHAR(100),
  ville VARCHAR(100),
  description TEXT,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE offre (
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

CREATE TABLE candidature (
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


-- ============ DONNEES DE DEMO ============
-- Admin : admin@stageconnect.ci / MotDePasse123
-- Tous les autres comptes : mot de passe Demo1234

INSERT INTO utilisateur (id, nom, email, mot_de_passe, role) VALUES
(1, 'Administrateur', 'admin@stageconnect.ci', '$2y$10$Xhaikcw.MhKpHGkZcAIt4.afmrrRRA8hhr/oVewQ6ybrcDjKc4fjO', 'admin'),
(2, 'Ivoire Digital', 'ivoire.digital@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'entreprise'),
(3, 'AgriPlus CI', 'agriplus@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'entreprise'),
(4, 'FinanSud', 'finansud@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'entreprise'),
(5, 'Aya Kouassi', 'aya.kouassi@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'etudiant'),
(6, 'Moussa Traoré', 'moussa.traore@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'etudiant'),
(7, 'Fatou Koné', 'fatou.kone@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'etudiant'),
(8, 'Serge Yao', 'serge.yao@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'etudiant'),
(9, 'Awa Bamba', 'awa.bamba@demo.ci', '$2y$10$rh0PyM94.prKqhxD5fwOgOE3grWJpPNa7BIcjjOl/OAhKq96YDk7y', 'etudiant');

INSERT INTO entreprise (id_utilisateur, secteur, ville, description) VALUES
(2, 'Numérique', 'Abidjan', 'Studio de développement web et mobile qui accompagne les PME ivoiriennes.'),
(3, 'Agro-industrie', 'Bouaké', 'Coopérative agro-industrielle en pleine modernisation de ses outils de gestion.'),
(4, 'Finance', 'Abidjan', 'Société de microfinance présente dans plusieurs régions du pays.');

INSERT INTO profil_etudiant (id_utilisateur, filiere, niveau, ville) VALUES
(5, 'MIAGE', 'Licence 2', 'Abidjan'),
(6, 'Informatique', 'Licence 3', 'Abidjan'),
(7, 'Gestion', 'Master 1', 'Yamoussoukro'),
(8, 'MIAGE', 'Licence 2', 'Bouaké'),
(9, 'Réseaux et télécoms', 'Licence 3', 'Abidjan');

INSERT INTO offre (id, id_entreprise, titre, description, lieu, mode, duree_mois, competences, date_limite, statut, cree_le) VALUES
(1, 2, 'Stagiaire développeur web PHP', 'Participation au développement d''une application de gestion en PHP et MySQL, sous la supervision d''un développeur senior. Corrections de bugs, nouvelles fonctionnalités et tests.', 'Abidjan', 'hybride', 3, 'PHP, MySQL, Bootstrap', CURDATE() + INTERVAL 30 DAY, 'active', NOW() - INTERVAL 5 DAY),
(2, 2, 'Stage UX/UI design mobile', 'Conception de maquettes pour une application mobile de paiement : wireframes, prototypes Figma et tests utilisateurs.', 'Abidjan', 'sur_site', 4, 'Figma, UX, Prototypage', CURDATE() + INTERVAL 20 DAY, 'active', NOW() - INTERVAL 4 DAY),
(3, 2, 'Stage développeur JavaScript', 'Développement d''interfaces dynamiques et d''appels API pour un tableau de bord client.', 'Abidjan', 'distance', 6, 'JavaScript, HTML, CSS, API', CURDATE() + INTERVAL 45 DAY, 'active', NOW() - INTERVAL 3 DAY),
(4, 3, 'Assistant en gestion des stocks', 'Mise en place d''un suivi informatisé des stocks de l''entrepôt : saisie, tableaux Excel, rapports hebdomadaires.', 'Bouaké', 'sur_site', 2, 'Excel, Gestion de stock, Rigueur', CURDATE() + INTERVAL 15 DAY, 'active', NOW() - INTERVAL 2 DAY),
(5, 3, 'Stage administrateur réseau', 'Maintenance du réseau local, installation de postes et sécurisation du Wi-Fi des bureaux.', 'Bouaké', 'sur_site', 3, 'Réseau, Windows Server, Cisco', CURDATE() + INTERVAL 25 DAY, 'active', NOW() - INTERVAL 2 DAY),
(6, 4, 'Stage analyste de données', 'Nettoyage de données clients et production d''indicateurs de suivi pour la direction.', 'Abidjan', 'hybride', 5, 'SQL, Excel, Power BI', CURDATE() + INTERVAL 40 DAY, 'active', NOW() - INTERVAL 1 DAY),
(7, 4, 'Stage comptabilité (offre clôturée)', 'Aide à la saisie comptable et au rapprochement bancaire. Le poste est pourvu.', 'Abidjan', 'sur_site', 3, 'Comptabilité, Excel', CURDATE() + INTERVAL 10 DAY, 'cloturee', NOW() - INTERVAL 10 DAY),
(8, 2, 'Stage testeur logiciel (date dépassée)', 'Rédaction de scénarios de test et recette fonctionnelle. La date limite est passée : l''offre n''apparaît plus dans la liste publique.', 'Abidjan', 'sur_site', 2, 'Tests, Rigueur', CURDATE() - INTERVAL 3 DAY, 'active', NOW() - INTERVAL 20 DAY);

INSERT INTO candidature (id, id_offre, id_etudiant, cv_fichier, message, statut, cree_le) VALUES
(1, 1, 5, 'demo_cv_aya.pdf', 'Bonjour, je suis motivée par ce stage et j''ai déjà réalisé un projet PHP en cours.', 'en_cours', NOW() - INTERVAL 4 DAY),
(2, 1, 6, 'demo_cv_moussa.pdf', 'Passionné de développement web, disponible dès le mois prochain.', 'acceptee', NOW() - INTERVAL 4 DAY),
(3, 1, 8, 'demo_cv_serge.pdf', 'Je souhaite approfondir PHP et MySQL en entreprise.', 'envoyee', NOW() - INTERVAL 2 DAY),
(4, 2, 5, 'demo_cv_aya.pdf', 'Intéressée par le design d''interfaces.', 'refusee', NOW() - INTERVAL 3 DAY),
(5, 3, 6, 'demo_cv_moussa.pdf', 'Je maîtrise JavaScript et peux travailler à distance.', 'envoyee', NOW() - INTERVAL 1 DAY),
(6, 4, 7, 'demo_cv_fatou.pdf', 'Étudiante en gestion, à l''aise avec Excel.', 'en_cours', NOW() - INTERVAL 1 DAY),
(7, 5, 9, 'demo_cv_awa.pdf', 'Formation en réseaux et télécoms, je cherche un stage pratique.', 'envoyee', NOW() - INTERVAL 1 DAY),
(8, 6, 7, 'demo_cv_fatou.pdf', 'Je souhaite me spécialiser en analyse de données.', 'envoyee', NOW() - INTERVAL 12 HOUR);
