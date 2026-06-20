# Arborescence du projet

Emplacement sous XAMPP : `C:\xampp\htdocs\DemandeDiplomes\`
URL locale : `http://localhost/DemandeDiplomes/`

```
DemandeDiplomes/
├── index.php                     Routeur d'entree -> login ou dashboard
│
├── config/                       Configuration (acces refuse en HTTP direct)
│   ├── database.php              Connexion PDO unique (MySQL/MariaDB, requetes preparees)
│   └── constants.php              BASE_URL, roles, statuts, parametres upload
│
├── includes/                     Briques communes incluses par toutes les pages
│   ├── auth.php                   Session, authentification, RBAC, CSRF
│   ├── functions.php               Helpers (dates, montants, numerotation, pagination...)
│   ├── header.php / sidebar.php / footer.php   Gabarit HTML commun
│
├── assets/
│   ├── css/style.css               Feuille de style principale (sidebar, cartes, tableaux, formulaires)
│   ├── css/print.css               Mise en forme dediee a l'impression / export visuel
│   └── js/app.js                   Menu mobile, confirmations, validation cote client, recherche instantanee
│
├── lib/fpdf/                      Librairie FPDF (vendorisee, sans dependance Composer)
│   ├── fpdf.php
│   └── font/*.json                 Metriques de la police Helvetica/Arial
│
├── uploads/pieces/                Fichiers des pieces justificatives (acces direct interdit, .htaccess)
│
├── sql/                           Scripts SQL (acces direct interdit, .htaccess)
│   ├── 02_alter_schema.sql         Migration additive du schema Merise existant
│   ├── 03_seed_data.sql            Donnees de reference + jeu de demonstration
│   ├── 04_alter_schema_v2.sql      Migration additive n2 (telephone, date de naissance,
│   │                                adresse detaillee : avenue/quartier/commune/parcelle)
│   └── demandediplome_db.sql       Dump complet (schema + donnees) pret a l'import
│
├── auth/                          MODULE AUTHENTIFICATION
│   ├── login.php / logout.php
│
├── dashboard/                     TABLEAU DE BORD (9 indicateurs)
│   └── index.php
│
├── demandeurs/                    MODULE DEMANDEURS
│   ├── liste.php (recherche integree) / ajouter.php / modifier.php / supprimer.php / fiche.php
│
├── demandes/                      MODULE DEMANDES
│   ├── liste.php / ajouter.php / modifier.php / annuler.php / fiche.php (etat d'avancement)
│   ├── verifier_diplome.php        Verification d'existence + association demande/diplome
│   └── valider.php / rejeter.php   Validation par les agents habilites
│
├── pieces/                        MODULE PIECES JUSTIFICATIVES
│   ├── ajouter.php / modifier.php / supprimer.php / telecharger.php
│
├── diplomes/                      MODULE DIPLOMES
│   ├── liste.php / ajouter.php / modifier.php / fiche.php (etat + disponibilite)
│
├── paiements/                     MODULE PAIEMENTS
│   ├── liste.php (historique) / ajouter.php / modifier.php / recu_pdf.php
│
├── retraits/                      MODULE RETRAITS
│   ├── liste.php (historique) / ajouter.php (verifications integrees)
│
├── agents/                        MODULE AGENTS
│   ├── liste.php / ajouter.php / modifier.php / supprimer.php
│
├── referentiels/                  Administration des tables de reference (sexe, lieu, adresse,
│   └── index.php                  qualite, fonction, frais, classe, annee scolaire) - reserve admin
│
├── rapports/                      ETATS DE SORTIE
│   ├── index.php                   Sommaire des 5 etats
│   ├── historique_demandes.php / pdf_historique_demandes.php
│   ├── statistique_retraits.php / pdf_statistique_retraits.php
│   ├── historique_paiements.php / pdf_historique_paiements.php
│   ├── liste_demandeurs_qualite.php / pdf_liste_demandeurs_qualite.php   (n4)
│   └── formulaire_demande.php / pdf_formulaire_demande.php                (n5)
│
└── docs/                          Documentation du projet
    ├── arborescence.md            Ce fichier
    └── diagramme_navigation.md    Plan du site et flux de navigation
```

## Principes transversaux

- **Securite** : toutes les requetes SQL passent par PDO en requetes preparees (`config/database.php`),
  mots de passe haches (`password_hash`/`password_verify`), jeton CSRF sur chaque formulaire,
  controle d'acces par role avant tout traitement sensible (`requireRole()`), upload de fichiers
  restreint en extension/taille avec stockage hors de la portee web directe.
- **RBAC** : chaque agent appartient a une `fonction` qui porte un `Role` (`admin`, `guichet`,
  `verification`, `caisse`, `retrait`). Le role `admin` a acces a tous les modules.
- **Reutilisation** : `includes/functions.php` centralise la numerotation des demandes/recus, le
  calcul du solde paye/attendu, la pagination et les listes deroulantes de reference.
- **Champs ajoutes pour les etats de sortie n4 et n5** : `personne.Telephone`, `personne.DateNaissance`
  et `adresse.Avenue/NumeroParcelle/Quartier/Commune` (migration `sql/04_alter_schema_v2.sql`).
  Le champ `adresse.LibAdresse` reste renseigne automatiquement (concatenation des 4 champs
  structures) pour ne casser aucun affichage existant.
