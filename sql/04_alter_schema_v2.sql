-- =====================================================================
-- Migration additive n2 : champs requis par les nouveaux etats de sortie
--   - Etat n4 "Liste des demandeurs par qualite" (colonne Telephone)
--   - Etat n5 "Formulaire de demande d'un diplome" (date de naissance,
--     adresse detaillee : avenue, quartier, commune, numero de parcelle)
-- Migration non destructive, executee sur le schema existant.
-- =====================================================================

USE demandediplome_db;

ALTER TABLE personne
  ADD COLUMN Telephone VARCHAR(30) DEFAULT NULL,
  ADD COLUMN DateNaissance DATE DEFAULT NULL;

ALTER TABLE adresse
  ADD COLUMN Avenue VARCHAR(150) DEFAULT NULL,
  ADD COLUMN NumeroParcelle VARCHAR(50) DEFAULT NULL,
  ADD COLUMN Quartier VARCHAR(100) DEFAULT NULL,
  ADD COLUMN Commune VARCHAR(100) DEFAULT NULL;
