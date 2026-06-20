-- =====================================================================
-- Script d'installation complet de la base demandediplome_db
-- (schema final + donnees de reference + jeu de demonstration)
-- A importer dans phpMyAdmin / mysql sur une base vierge :
--   mysql -u root < demandediplome_db.sql
-- Equivalent a l'execution successive de 02_alter_schema.sql,
-- 04_alter_schema_v2.sql puis 03_seed_data.sql sur le schema Merise
-- d'origine.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS demandediplome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE demandediplome_db;

-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: demandediplome_db
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `adresse`
--

DROP TABLE IF EXISTS `adresse`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `adresse` (
  `IdAdresse` int(11) NOT NULL AUTO_INCREMENT,
  `LibAdresse` varchar(255) NOT NULL,
  `Avenue` varchar(150) DEFAULT NULL,
  `NumeroParcelle` varchar(50) DEFAULT NULL,
  `Quartier` varchar(100) DEFAULT NULL,
  `Commune` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`IdAdresse`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `agent`
--

DROP TABLE IF EXISTS `agent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `agent` (
  `MatriAg` int(11) NOT NULL AUTO_INCREMENT,
  `NumAct` int(11) DEFAULT NULL,
  `CodFonct` int(11) DEFAULT NULL,
  `Contact` varchar(20) DEFAULT NULL,
  `Login` varchar(50) DEFAULT NULL,
  `MotDePasse` varchar(255) DEFAULT NULL,
  `Statut` varchar(20) NOT NULL DEFAULT 'Actif' COMMENT 'Actif | Inactif',
  PRIMARY KEY (`MatriAg`),
  UNIQUE KEY `uq_agent_login` (`Login`),
  KEY `NumAct` (`NumAct`),
  KEY `CodFonct` (`CodFonct`),
  CONSTRAINT `agent_ibfk_1` FOREIGN KEY (`NumAct`) REFERENCES `personne` (`NumAct`),
  CONSTRAINT `agent_ibfk_2` FOREIGN KEY (`CodFonct`) REFERENCES `fonction` (`CodFonct`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `anneescolaire`
--

DROP TABLE IF EXISTS `anneescolaire`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `anneescolaire` (
  `CodAnnee` int(11) NOT NULL AUTO_INCREMENT,
  `LibAnnee` varchar(20) NOT NULL,
  PRIMARY KEY (`CodAnnee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `classe`
--

DROP TABLE IF EXISTS `classe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `classe` (
  `CodClas` int(11) NOT NULL AUTO_INCREMENT,
  `LibClas` varchar(100) NOT NULL,
  PRIMARY KEY (`CodClas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `concerner1`
--

DROP TABLE IF EXISTS `concerner1`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `concerner1` (
  `IdConcerner` int(11) NOT NULL AUTO_INCREMENT,
  `NumDemande` int(11) DEFAULT NULL,
  `NumDiplome` int(11) DEFAULT NULL,
  `CodClas` int(11) DEFAULT NULL,
  `CodAnnee` int(11) DEFAULT NULL,
  `DateVerification` date DEFAULT NULL,
  `StatutVerification` varchar(30) NOT NULL DEFAULT 'Disponible' COMMENT 'Disponible | Non trouve',
  `Observation` text DEFAULT NULL,
  PRIMARY KEY (`IdConcerner`),
  KEY `NumDemande` (`NumDemande`),
  KEY `NumDiplome` (`NumDiplome`),
  KEY `CodClas` (`CodClas`),
  KEY `CodAnnee` (`CodAnnee`),
  CONSTRAINT `concerner1_ibfk_1` FOREIGN KEY (`NumDemande`) REFERENCES `demande` (`NumDemande`),
  CONSTRAINT `concerner1_ibfk_2` FOREIGN KEY (`NumDiplome`) REFERENCES `diplome` (`NumDiplome`),
  CONSTRAINT `concerner1_ibfk_3` FOREIGN KEY (`CodClas`) REFERENCES `classe` (`CodClas`),
  CONSTRAINT `concerner1_ibfk_4` FOREIGN KEY (`CodAnnee`) REFERENCES `anneescolaire` (`CodAnnee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dateref`
--

DROP TABLE IF EXISTS `dateref`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dateref` (
  `IdDate` int(11) NOT NULL AUTO_INCREMENT,
  `DateValeur` date NOT NULL,
  PRIMARY KEY (`IdDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `demande`
--

DROP TABLE IF EXISTS `demande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `demande` (
  `NumDemande` int(11) NOT NULL AUTO_INCREMENT,
  `Description` text DEFAULT NULL,
  `IdDate` int(11) DEFAULT NULL,
  `MatriElev` int(11) DEFAULT NULL,
  `NumeroDemande` varchar(20) DEFAULT NULL,
  `TypeDemande` varchar(50) NOT NULL DEFAULT 'Delivrance' COMMENT 'Delivrance | Duplicata',
  `StatutDemande` varchar(20) NOT NULL DEFAULT 'En attente' COMMENT 'En attente | Validee | Rejetee | Annulee',
  `MotifRejet` text DEFAULT NULL,
  `CodFrais` int(11) DEFAULT NULL COMMENT 'frais attendu pour cette demande',
  `MatriAgValidation` int(11) DEFAULT NULL COMMENT 'agent ayant valide/rejete la demande',
  `DateValidation` datetime DEFAULT NULL,
  `DateCreation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`NumDemande`),
  UNIQUE KEY `uq_demande_numero` (`NumeroDemande`),
  KEY `IdDate` (`IdDate`),
  KEY `MatriElev` (`MatriElev`),
  KEY `fk_demande_frais` (`CodFrais`),
  KEY `fk_demande_agentvalid` (`MatriAgValidation`),
  CONSTRAINT `demande_ibfk_1` FOREIGN KEY (`IdDate`) REFERENCES `dateref` (`IdDate`),
  CONSTRAINT `demande_ibfk_2` FOREIGN KEY (`MatriElev`) REFERENCES `demandeur` (`MatriElev`),
  CONSTRAINT `fk_demande_agentvalid` FOREIGN KEY (`MatriAgValidation`) REFERENCES `agent` (`MatriAg`),
  CONSTRAINT `fk_demande_frais` FOREIGN KEY (`CodFrais`) REFERENCES `frais` (`CodFrais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `demandeur`
--

DROP TABLE IF EXISTS `demandeur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `demandeur` (
  `MatriElev` int(11) NOT NULL AUTO_INCREMENT,
  `NumAct` int(11) DEFAULT NULL,
  `CodQual` int(11) DEFAULT NULL,
  PRIMARY KEY (`MatriElev`),
  KEY `NumAct` (`NumAct`),
  KEY `CodQual` (`CodQual`),
  CONSTRAINT `demandeur_ibfk_1` FOREIGN KEY (`NumAct`) REFERENCES `personne` (`NumAct`),
  CONSTRAINT `demandeur_ibfk_2` FOREIGN KEY (`CodQual`) REFERENCES `qualite` (`CodQual`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `diplome`
--

DROP TABLE IF EXISTS `diplome`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `diplome` (
  `NumDiplome` int(11) NOT NULL AUTO_INCREMENT,
  `OptionEtude` varchar(100) DEFAULT NULL,
  `SectionEtude` varchar(100) DEFAULT NULL,
  `Mention` varchar(50) DEFAULT NULL,
  `AnneeObtention` year(4) DEFAULT NULL,
  `EtatDiplome` varchar(30) NOT NULL DEFAULT 'Disponible' COMMENT 'Disponible | Retire | Indisponible',
  `CodeCandidat` varchar(50) DEFAULT NULL,
  `CodClas` int(11) DEFAULT NULL,
  `CodAnnee` int(11) DEFAULT NULL,
  `NomBenef` varchar(100) DEFAULT NULL,
  `PostNomBenef` varchar(100) DEFAULT NULL,
  `PrenomBenef` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`NumDiplome`),
  KEY `fk_diplome_classe` (`CodClas`),
  KEY `fk_diplome_annee` (`CodAnnee`),
  CONSTRAINT `fk_diplome_annee` FOREIGN KEY (`CodAnnee`) REFERENCES `anneescolaire` (`CodAnnee`),
  CONSTRAINT `fk_diplome_classe` FOREIGN KEY (`CodClas`) REFERENCES `classe` (`CodClas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `fonction`
--

DROP TABLE IF EXISTS `fonction`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fonction` (
  `CodFonct` int(11) NOT NULL AUTO_INCREMENT,
  `LibFonct` varchar(100) NOT NULL,
  `Role` varchar(20) NOT NULL DEFAULT 'guichet' COMMENT 'admin | guichet | verification | caisse | retrait',
  PRIMARY KEY (`CodFonct`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `frais`
--

DROP TABLE IF EXISTS `frais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `frais` (
  `CodFrais` int(11) NOT NULL AUTO_INCREMENT,
  `LibFrais` varchar(100) DEFAULT NULL,
  `Montant` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`CodFrais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `historiquepaiement`
--

DROP TABLE IF EXISTS `historiquepaiement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historiquepaiement` (
  `NumPaiement` int(11) NOT NULL AUTO_INCREMENT,
  `MontantPaye` decimal(10,2) DEFAULT NULL,
  `NumRecu` varchar(50) DEFAULT NULL,
  `NumDemande` int(11) DEFAULT NULL,
  `CodFrais` int(11) DEFAULT NULL,
  `IdDate` int(11) DEFAULT NULL,
  `MatriAg` int(11) DEFAULT NULL COMMENT 'agent caissier',
  `ModePaiement` varchar(30) NOT NULL DEFAULT 'Especes' COMMENT 'Especes | Mobile Money | Banque',
  `DateCreation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`NumPaiement`),
  UNIQUE KEY `uq_paiement_recu` (`NumRecu`),
  KEY `NumDemande` (`NumDemande`),
  KEY `CodFrais` (`CodFrais`),
  KEY `IdDate` (`IdDate`),
  KEY `fk_paiement_agent` (`MatriAg`),
  CONSTRAINT `fk_paiement_agent` FOREIGN KEY (`MatriAg`) REFERENCES `agent` (`MatriAg`),
  CONSTRAINT `historiquepaiement_ibfk_1` FOREIGN KEY (`NumDemande`) REFERENCES `demande` (`NumDemande`),
  CONSTRAINT `historiquepaiement_ibfk_2` FOREIGN KEY (`CodFrais`) REFERENCES `frais` (`CodFrais`),
  CONSTRAINT `historiquepaiement_ibfk_3` FOREIGN KEY (`IdDate`) REFERENCES `dateref` (`IdDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lieu`
--

DROP TABLE IF EXISTS `lieu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lieu` (
  `CodLieu` int(11) NOT NULL AUTO_INCREMENT,
  `LibLieu` varchar(100) NOT NULL,
  PRIMARY KEY (`CodLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `personne`
--

DROP TABLE IF EXISTS `personne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personne` (
  `NumAct` int(11) NOT NULL AUTO_INCREMENT,
  `Nom` varchar(100) NOT NULL,
  `PostNom` varchar(100) DEFAULT NULL,
  `Prenom` varchar(100) DEFAULT NULL,
  `CodSex` int(11) DEFAULT NULL,
  `CodLieu` int(11) DEFAULT NULL,
  `IdAdresse` int(11) DEFAULT NULL,
  `Telephone` varchar(30) DEFAULT NULL,
  `DateNaissance` date DEFAULT NULL,
  PRIMARY KEY (`NumAct`),
  KEY `CodSex` (`CodSex`),
  KEY `CodLieu` (`CodLieu`),
  KEY `IdAdresse` (`IdAdresse`),
  CONSTRAINT `personne_ibfk_1` FOREIGN KEY (`CodSex`) REFERENCES `sexe` (`CodSex`),
  CONSTRAINT `personne_ibfk_2` FOREIGN KEY (`CodLieu`) REFERENCES `lieu` (`CodLieu`),
  CONSTRAINT `personne_ibfk_3` FOREIGN KEY (`IdAdresse`) REFERENCES `adresse` (`IdAdresse`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `piecejustificative`
--

DROP TABLE IF EXISTS `piecejustificative`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `piecejustificative` (
  `NumPiece` int(11) NOT NULL AUTO_INCREMENT,
  `TypePiece` varchar(100) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `NumDemande` int(11) DEFAULT NULL,
  `NomFichier` varchar(255) DEFAULT NULL,
  `CheminFichier` varchar(255) DEFAULT NULL,
  `DateDepot` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`NumPiece`),
  KEY `NumDemande` (`NumDemande`),
  CONSTRAINT `piecejustificative_ibfk_1` FOREIGN KEY (`NumDemande`) REFERENCES `demande` (`NumDemande`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `qualite`
--

DROP TABLE IF EXISTS `qualite`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `qualite` (
  `CodQual` int(11) NOT NULL AUTO_INCREMENT,
  `LibQual` varchar(50) NOT NULL,
  PRIMARY KEY (`CodQual`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `retrait`
--

DROP TABLE IF EXISTS `retrait`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `retrait` (
  `NumRetrait` int(11) NOT NULL AUTO_INCREMENT,
  `ModeRetrait` varchar(50) DEFAULT NULL,
  `IdDate` int(11) DEFAULT NULL,
  `NumDemande` int(11) DEFAULT NULL,
  `MatriAg` int(11) DEFAULT NULL COMMENT 'agent ayant remis le diplome',
  `NomRetirant` varchar(150) DEFAULT NULL,
  `PieceIdentiteRetirant` varchar(50) DEFAULT NULL,
  `DateCreation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`NumRetrait`),
  KEY `IdDate` (`IdDate`),
  KEY `NumDemande` (`NumDemande`),
  KEY `fk_retrait_agent` (`MatriAg`),
  CONSTRAINT `fk_retrait_agent` FOREIGN KEY (`MatriAg`) REFERENCES `agent` (`MatriAg`),
  CONSTRAINT `retrait_ibfk_1` FOREIGN KEY (`IdDate`) REFERENCES `dateref` (`IdDate`),
  CONSTRAINT `retrait_ibfk_2` FOREIGN KEY (`NumDemande`) REFERENCES `demande` (`NumDemande`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sexe`
--

DROP TABLE IF EXISTS `sexe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sexe` (
  `CodSex` int(11) NOT NULL AUTO_INCREMENT,
  `LibSex` varchar(20) NOT NULL,
  PRIMARY KEY (`CodSex`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping routines for database 'demandediplome_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-20  0:54:59

-- =====================================================================
-- Donnees de reference et jeu de demonstration (voir 03_seed_data.sql)
-- =====================================================================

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
