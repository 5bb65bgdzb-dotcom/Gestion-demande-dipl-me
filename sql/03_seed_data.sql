-- =====================================================================
-- Donnees de reference (indispensables au fonctionnement de l'appli)
-- + jeu de donnees de demonstration minimal.
-- A executer une seule fois, apres 02_alter_schema.sql.
-- =====================================================================

USE demandediplome_db;

-- ---------------------------------------------------------------------
-- Tables de reference
-- ---------------------------------------------------------------------
INSERT INTO sexe (LibSex) VALUES ('Masculin'), ('Feminin');

INSERT INTO qualite (LibQual) VALUES
  ('Lui-meme'), ('Pere'), ('Mere'), ('Tuteur'), ('Mandataire');

INSERT INTO fonction (LibFonct, Role) VALUES
  ('Administrateur',        'admin'),
  ('Agent Guichet',         'guichet'),
  ('Agent de Verification', 'verification'),
  ('Caissier',              'caisse'),
  ('Agent de Retrait',      'retrait');

INSERT INTO frais (LibFrais, Montant) VALUES
  ('Frais de delivrance', 25.00),
  ('Frais de duplicata',  40.00),
  ('Frais de retard',     10.00);

INSERT INTO classe (LibClas) VALUES
  ('6eme Humanites Scientifiques'),
  ('6eme Humanites Pedagogiques'),
  ('6eme Humanites Commerciales et de Gestion'),
  ('6eme Humanites Litteraires');

INSERT INTO anneescolaire (LibAnnee) VALUES
  ('2022-2023'), ('2023-2024'), ('2024-2025'), ('2025-2026');

INSERT INTO lieu (LibLieu) VALUES
  ('Kinshasa'), ('Lubumbashi'), ('Goma'), ('Kisangani');

INSERT INTO adresse (LibAdresse) VALUES
  ('Avenue Kasa-Vubu, Kinshasa'),
  ('Avenue Lumumba, Lubumbashi'),
  ('Avenue du Lac, Goma');

-- ---------------------------------------------------------------------
-- Compte administrateur (login: admin / mot de passe: admin123)
-- ---------------------------------------------------------------------
INSERT INTO personne (Nom, PostNom, Prenom, CodSex, CodLieu, IdAdresse) VALUES
  ('Mukendi', 'Tshisekedi', 'Jean', 1, 1, 1);
SET @numact_admin = LAST_INSERT_ID();

INSERT INTO agent (NumAct, CodFonct, Contact, Login, MotDePasse, Statut) VALUES
  (@numact_admin, 1, '+243800000000', 'admin',
   '$2y$10$pJkwWKrOg5V.0Cfv9ljPlembzGf79mULwHRhf9kcfTz6kp7gdhE8S', 'Actif');

-- ---------------------------------------------------------------------
-- Un agent par fonction operationnelle (mot de passe: agent123)
-- ---------------------------------------------------------------------
INSERT INTO personne (Nom, PostNom, Prenom, CodSex, CodLieu, IdAdresse) VALUES
  ('Kabila', 'Mwamba', 'Alice', 2, 1, 1),
  ('Ilunga', 'Kasongo', 'Patrick', 1, 2, 2),
  ('Mbuyi', 'Ngalula', 'Sarah', 2, 1, 1),
  ('Tshibola', 'Kalonji', 'Eric', 1, 3, 3);

INSERT INTO agent (NumAct, CodFonct, Contact, Login, MotDePasse, Statut)
SELECT NumAct, 2, '+243810000001', 'guichet1',
       '$2y$10$nfJowh2.rHxeP.moQFC6l.2/3QSjSnmOn.Qsp7O/tAKlJjXgjDGP2', 'Actif'
FROM personne WHERE Nom='Kabila' AND Prenom='Alice';

INSERT INTO agent (NumAct, CodFonct, Contact, Login, MotDePasse, Statut)
SELECT NumAct, 3, '+243810000002', 'verif1',
       '$2y$10$nfJowh2.rHxeP.moQFC6l.2/3QSjSnmOn.Qsp7O/tAKlJjXgjDGP2', 'Actif'
FROM personne WHERE Nom='Ilunga' AND Prenom='Patrick';

INSERT INTO agent (NumAct, CodFonct, Contact, Login, MotDePasse, Statut)
SELECT NumAct, 4, '+243810000003', 'caisse1',
       '$2y$10$nfJowh2.rHxeP.moQFC6l.2/3QSjSnmOn.Qsp7O/tAKlJjXgjDGP2', 'Actif'
FROM personne WHERE Nom='Mbuyi' AND Prenom='Sarah';

INSERT INTO agent (NumAct, CodFonct, Contact, Login, MotDePasse, Statut)
SELECT NumAct, 5, '+243810000004', 'retrait1',
       '$2y$10$nfJowh2.rHxeP.moQFC6l.2/3QSjSnmOn.Qsp7O/tAKlJjXgjDGP2', 'Actif'
FROM personne WHERE Nom='Tshibola' AND Prenom='Eric';

-- ---------------------------------------------------------------------
-- Jeu de donnees de demonstration : 2 demandeurs, 2 diplomes, 2 demandes
-- ---------------------------------------------------------------------
INSERT INTO personne (Nom, PostNom, Prenom, CodSex, CodLieu, IdAdresse) VALUES
  ('Lukusa', 'Mbala', 'David', 1, 1, 1),
  ('Kanku', 'Mwepu', 'Grace', 2, 2, 2);

INSERT INTO demandeur (NumAct, CodQual)
SELECT NumAct, 1 FROM personne WHERE Nom='Lukusa' AND Prenom='David';
INSERT INTO demandeur (NumAct, CodQual)
SELECT NumAct, 1 FROM personne WHERE Nom='Kanku' AND Prenom='Grace';

INSERT INTO diplome (OptionEtude, SectionEtude, Mention, AnneeObtention, EtatDiplome, CodeCandidat, CodClas, CodAnnee, NomBenef, PostNomBenef, PrenomBenef) VALUES
  ('Sciences', 'Scientifique', 'Bien', 2023, 'Disponible', 'C-0001', 1, 2, 'Lukusa', 'Mbala', 'David'),
  ('Pedagogie Generale', 'Pedagogique', 'Assez-Bien', 2023, 'Disponible', 'C-0002', 2, 2, 'Kanku', 'Mwepu', 'Grace');

INSERT INTO dateref (DateValeur) VALUES (CURDATE());
SET @iddate_demo = LAST_INSERT_ID();

INSERT INTO demande (Description, IdDate, MatriElev, NumeroDemande, TypeDemande, StatutDemande, CodFrais)
SELECT 'Demande de delivrance du diplome d Etat', @iddate_demo, d.MatriElev,
       CONCAT('DEM-', YEAR(CURDATE()), '-000001'), 'Delivrance', 'En attente', 1
FROM demandeur d JOIN personne p ON p.NumAct = d.NumAct
WHERE p.Nom='Lukusa' AND p.Prenom='David';

INSERT INTO demande (Description, IdDate, MatriElev, NumeroDemande, TypeDemande, StatutDemande, CodFrais)
SELECT 'Demande de delivrance du diplome d Etat', @iddate_demo, d.MatriElev,
       CONCAT('DEM-', YEAR(CURDATE()), '-000002'), 'Delivrance', 'En attente', 1
FROM demandeur d JOIN personne p ON p.NumAct = d.NumAct
WHERE p.Nom='Kanku' AND p.Prenom='Grace';
