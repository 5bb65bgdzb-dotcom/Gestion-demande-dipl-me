# Diagramme de navigation

## Plan du site

```mermaid
flowchart TD
    Login[/auth/login.php/] -->|session ouverte| Dash[/dashboard/index.php/]
    Login -.->|deconnexion| Login

    Dash --> Demandeurs[/demandeurs/liste.php/]
    Dash --> Demandes[/demandes/liste.php/]
    Dash --> Diplomes[/diplomes/liste.php/]
    Dash --> Paiements[/paiements/liste.php/]
    Dash --> Retraits[/retraits/liste.php/]
    Dash --> Agents[/agents/liste.php/]
    Dash --> Referentiels[/referentiels/index.php/]
    Dash --> Rapports[/rapports/index.php/]

    Demandeurs --> DemandeurAjouter[ajouter.php]
    Demandeurs --> DemandeurModifier[modifier.php]
    Demandeurs --> DemandeurFiche[fiche.php]

    Demandes --> DemandeAjouter[ajouter.php]
    Demandes --> DemandeFiche[fiche.php - etat d'avancement]
    DemandeFiche --> Pieces[pieces/ajouter.php, modifier.php, telecharger.php]
    DemandeFiche --> VerifDiplome[verifier_diplome.php]
    DemandeFiche --> Valider[valider.php]
    DemandeFiche --> Rejeter[rejeter.php]
    DemandeFiche --> PaiementAjouter[paiements/ajouter.php]
    DemandeFiche --> RetraitAjouter[retraits/ajouter.php]
    VerifDiplome --> DiplomeFiche[diplomes/fiche.php]

    Diplomes --> DiplomeAjouter[ajouter.php]
    Diplomes --> DiplomeFiche

    Paiements --> PaiementAjouter
    Paiements --> Recu[recu_pdf.php]

    Retraits --> RetraitAjouter

    Rapports --> R1[historique_demandes.php + pdf]
    Rapports --> R2[statistique_retraits.php + pdf]
    Rapports --> R3[historique_paiements.php + pdf]
    Rapports --> R4[liste_demandeurs_qualite.php + pdf]
    Rapports --> R5[formulaire_demande.php + pdf]
    DemandeFiche -.->|Imprimer le formulaire| R5
```

## Matrice d'acces par role (RBAC)

| Module / page                         | admin | guichet | verification | caisse | retrait |
|----------------------------------------|:-----:|:-------:|:-------------:|:------:|:-------:|
| Tableau de bord                       | X | X | X | X | X |
| Demandeurs (CRUD)                     | X | X |   |   |   |
| Demandes - creation/modif/annulation  | X | X |   |   |   |
| Demandes - verif. diplome / validation| X |   | X |   |   |
| Pieces justificatives                 | X | X |   |   |   |
| Diplomes (CRUD, etat, disponibilite)  | X |   | X |   |   |
| Paiements (CRUD, recu)                | X |   |   | X |   |
| Retraits                              | X |   |   |   | X |
| Agents                                | X |   |   |   |   |
| Referentiels                          | X |   |   |   |   |
| Etats de sortie (consultation)        | X | X | X | X | X |

Le role `admin` outrepasse toutes les restrictions (voir `hasRole()` / `requireRole()` dans
`includes/auth.php`). Le menu lateral (`includes/sidebar.php`) n'affiche que les entrees
autorisees pour l'agent connecte.

## Cycle de vie d'une demande (processus metier)

```mermaid
flowchart LR
    A[1. Enregistrer le demandeur] --> B[2. Enregistrer la demande - En attente]
    B --> C[3. Ajouter les pieces justificatives]
    C --> D[4. Verifier l'existence du diplome]
    D --> E[5. Associer la demande au diplome - concerner1]
    E --> F[6. Encaisser le paiement des frais]
    F --> G[7. Valider ou rejeter la demande]
    G -->|Validee + payee| H[8. Retirer le diplome]
    H --> I[Diplome marque Retire + retrait historise]
    G -->|Rejetee| Fin1[Demande cloturee]
    B -->|Annulation| Fin2[Demande Annulee]
```
