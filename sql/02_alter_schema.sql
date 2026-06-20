-- =====================================================================
-- Migration additive de la base demandediplome_db
-- Objectif : completer le schema Merise existant (18 tables, 0 perte
-- de donnees, aucun DROP) avec les colonnes necessaires a :
--   - l'authentification et au controle d'acces par role (agent/fonction)
--   - au workflow de statut des demandes (en attente/validee/rejetee/annulee)
--   - au stockage des fichiers des pieces justificatives
--   - a la tracabilite des agents sur paiement/retrait/verification
--   - aux informations du beneficiaire et classe/annee du diplome
-- A executer une seule fois sur la base existante.
-- =====================================================================

USE demandediplome_db;

-- ---------------------------------------------------------------------
-- FONCTION : role applicatif pilotant le controle d'acces (RBAC)
-- ---------------------------------------------------------------------
ALTER TABLE fonction
  ADD COLUMN Role VARCHAR(20) NOT NULL DEFAULT 'guichet'
    COMMENT 'admin | guichet | verification | caisse | retrait';

-- ---------------------------------------------------------------------
-- AGENT : identifiants de connexion
-- ---------------------------------------------------------------------
ALTER TABLE agent
  ADD COLUMN Login VARCHAR(50) DEFAULT NULL,
  ADD COLUMN MotDePasse VARCHAR(255) DEFAULT NULL,
  ADD COLUMN Statut VARCHAR(20) NOT NULL DEFAULT 'Actif' COMMENT 'Actif | Inactif',
  ADD UNIQUE KEY uq_agent_login (Login);

-- ---------------------------------------------------------------------
-- DEMANDE : numero metier, type, statut, validation, frais attendu
-- ---------------------------------------------------------------------
ALTER TABLE demande
  ADD COLUMN NumeroDemande VARCHAR(20) DEFAULT NULL,
  ADD COLUMN TypeDemande VARCHAR(50) NOT NULL DEFAULT 'Delivrance' COMMENT 'Delivrance | Duplicata',
  ADD COLUMN StatutDemande VARCHAR(20) NOT NULL DEFAULT 'En attente' COMMENT 'En attente | Validee | Rejetee | Annulee',
  ADD COLUMN MotifRejet TEXT DEFAULT NULL,
  ADD COLUMN CodFrais INT DEFAULT NULL COMMENT 'frais attendu pour cette demande',
  ADD COLUMN MatriAgValidation INT DEFAULT NULL COMMENT 'agent ayant valide/rejete la demande',
  ADD COLUMN DateValidation DATETIME DEFAULT NULL,
  ADD COLUMN DateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD UNIQUE KEY uq_demande_numero (NumeroDemande),
  ADD CONSTRAINT fk_demande_frais FOREIGN KEY (CodFrais) REFERENCES frais (CodFrais),
  ADD CONSTRAINT fk_demande_agentvalid FOREIGN KEY (MatriAgValidation) REFERENCES agent (MatriAg);

-- ---------------------------------------------------------------------
-- PIECEJUSTIFICATIVE : stockage physique du fichier televerse
-- ---------------------------------------------------------------------
ALTER TABLE piecejustificative
  ADD COLUMN NomFichier VARCHAR(255) DEFAULT NULL,
  ADD COLUMN CheminFichier VARCHAR(255) DEFAULT NULL,
  ADD COLUMN DateDepot TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- DIPLOME : classe/annee propres au diplome + identite du beneficiaire
-- ---------------------------------------------------------------------
ALTER TABLE diplome
  ADD COLUMN CodClas INT DEFAULT NULL,
  ADD COLUMN CodAnnee INT DEFAULT NULL,
  ADD COLUMN NomBenef VARCHAR(100) DEFAULT NULL,
  ADD COLUMN PostNomBenef VARCHAR(100) DEFAULT NULL,
  ADD COLUMN PrenomBenef VARCHAR(100) DEFAULT NULL,
  MODIFY COLUMN EtatDiplome VARCHAR(30) NOT NULL DEFAULT 'Disponible' COMMENT 'Disponible | Retire | Indisponible',
  ADD CONSTRAINT fk_diplome_classe FOREIGN KEY (CodClas) REFERENCES classe (CodClas),
  ADD CONSTRAINT fk_diplome_annee FOREIGN KEY (CodAnnee) REFERENCES anneescolaire (CodAnnee);

-- ---------------------------------------------------------------------
-- CONCERNER1 : tracage de la verification d'existence / association
-- ---------------------------------------------------------------------
ALTER TABLE concerner1
  ADD COLUMN DateVerification DATE DEFAULT NULL,
  ADD COLUMN StatutVerification VARCHAR(30) NOT NULL DEFAULT 'Disponible' COMMENT 'Disponible | Non trouve',
  ADD COLUMN Observation TEXT DEFAULT NULL;

-- ---------------------------------------------------------------------
-- HISTORIQUEPAIEMENT : agent caissier, mode de paiement, unicite du recu
-- ---------------------------------------------------------------------
ALTER TABLE historiquepaiement
  ADD COLUMN MatriAg INT DEFAULT NULL COMMENT 'agent caissier',
  ADD COLUMN ModePaiement VARCHAR(30) NOT NULL DEFAULT 'Especes' COMMENT 'Especes | Mobile Money | Banque',
  ADD COLUMN DateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD UNIQUE KEY uq_paiement_recu (NumRecu),
  ADD CONSTRAINT fk_paiement_agent FOREIGN KEY (MatriAg) REFERENCES agent (MatriAg);

-- ---------------------------------------------------------------------
-- RETRAIT : agent remetteur, identite du retirant, horodatage
-- ---------------------------------------------------------------------
ALTER TABLE retrait
  ADD COLUMN MatriAg INT DEFAULT NULL COMMENT 'agent ayant remis le diplome',
  ADD COLUMN NomRetirant VARCHAR(150) DEFAULT NULL,
  ADD COLUMN PieceIdentiteRetirant VARCHAR(50) DEFAULT NULL,
  ADD COLUMN DateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD CONSTRAINT fk_retrait_agent FOREIGN KEY (MatriAg) REFERENCES agent (MatriAg);
