# Decharge & Stock SNTP - Version PHP finale

Cette version corrige le bug qui empechait la generation du PDF et ajoute
la gestion complete de l'historique des decharges (annulation / restauration).

## 1. Correction du bug de generation PDF (cause reelle)

Le PDF ne se generait pas parce que le navigateur **bloquait la soumission
du formulaire** : quand une designation etait en mode "Depuis le stock", le
bloc "Manuel" restait cache mais ses champs (notamment les numeros de serie
generes automatiquement) etaient toujours marques `required` et vides. Le
navigateur refusait alors silencieusement d'envoyer le formulaire (message
Chrome : *"An invalid form control ... is not focusable"*).

**Corrige** : les champs d'un bloc masque (Manuel ou Stock, selon le choix)
sont maintenant **desactives** (`disabled`) automatiquement en JavaScript,
ce qui les exclut a la fois de la validation ET de l'envoi du formulaire.
Le PDF se genere desormais normalement.

## 2. Articles archives : selection multiple

Dans `stock.php?tab=archives`, chaque article dispose maintenant d'une case
a cocher (+ "Tout selectionner"). Deux actions groupees sont disponibles :
- **Restaurer la selection** : remet les articles coches en statut "disponible".
- **Supprimer la selection** : suppression definitive des articles coches.

Ces actions traitent plusieurs articles en une seule validation, au lieu
d'un clic par article.

## 3. Nouvelle page : Historique des Decharges (`decharges.php`)

Vos decharges generees **etaient deja enregistrees en base** (table
`decharges` + `mouvements_sortie`), mais il n'y avait aucune page pour les
consulter ou les corriger. C'est maintenant fait :

- **Liste de toutes les decharges** generees (date, lieu, entite, statut,
  lien de telechargement du PDF si le fichier existe encore sur le serveur).
- **"Annuler la decharge"** : annule TOUTE la decharge en un clic. Chaque
  article qui provenait du stock repasse automatiquement en statut
  "disponible" (visible et re-choisissable dans le module Stock et dans le
  formulaire de decharge). Les lignes saisies manuellement sont marquees
  "restaurees" dans l'historique (elles n'etaient pas liees a un article de
  stock, donc rien a restaurer cote stock, mais la tracabilite est conservee).
- **Detail d'une decharge** (bouton "Voir le detail") : liste article par
  article, avec un bouton **"Restaurer cet article"** pour annuler la sortie
  d'un seul article sans toucher au reste de la decharge — exactement le cas
  exceptionnel que vous decriviez (erreur ou annulation d'envoi pour un seul
  materiel).

Cela couvre le scenario decrit : decharge generee par erreur ou envoi
finalement annule -> vous ouvrez l'historique, vous annulez la decharge (ou
juste l'article concerne), et le materiel redevient immediatement
disponible dans la base de gestion de stock pour etre re-choisi plus tard.

## Arborescence a placer dans `C:\xampp\htdocs\decharge-sntp-php\`

```
decharge-sntp-php/
|-- config.php
|-- db.php
|-- assets_inline.php       # CSS + JS integres (dont le correctif du bug de validation)
|-- DechargePDF.php          # Generateur PDF natif PHP (aucune dependance)
|-- index.php                # Page d'accueil (3 modules)
|-- decharge_form.php        # Formulaire de creation de decharge
|-- api_stock.php            # Endpoints AJAX (stock <-> formulaire decharge)
|-- generate_decharge.php    # Validation + enregistrement + telechargement PDF
|-- stock.php                # Gestion du stock (ajout, details, archives multi-select)
|-- decharges.php            # NOUVEAU : historique, annulation, restauration
|-- download_decharge.php    # NOUVEAU : re-telechargement d'un PDF deja genere
|-- export.php               # Export CSV
|-- README.md
|-- assets/                  # (optionnel) sntp_logo.jpg et ISO.jpg
|-- stock_sntp.db            # cree automatiquement
`-- decharges_pdf/           # cree automatiquement, copie de chaque PDF genere
```

## Installation (XAMPP / Windows)

1. Remplacez tous les fichiers dans `C:\xampp\htdocs\decharge-sntp-php\` par
   ceux de ce zip (conservez votre `stock_sntp.db` existant si vous en avez
   deja un, ne le supprimez pas).
2. (Optionnel) `assets/sntp_logo.jpg` et `assets/ISO.jpg`.
3. Redemarrez Apache si necessaire, ouvrez
   `http://localhost/decharge-sntp-php/index.php`.
4. Videz le cache navigateur (Ctrl+F5) pour etre certain de charger le
   nouveau JavaScript corrige.

## Rappel des fonctionnalites deja en place (inchangees)

- Generation de decharge PDF (designations manuelles ou depuis le stock).
- Gestion du stock : ajout avec quantite -> generation automatique des
  champs numero de serie, resume par designation, renommage, export CSV.
- Toutes les regles de validation d'origine (quantite positive,
  correspondance exacte quantite/numeros de serie, verification du stock
  disponible).
