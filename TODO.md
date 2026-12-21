# TODO — Event Pages for The Events Calendar

Feuille de route de l'extension. Les choix ci-dessous ont été validés ; la
maquette de référence est sur le canevas « Fiche événement CLAIR – maquette
colonne latérale ».

## V1 — Colonne d'informations avec les blocs de TEC — faite en 1.1.0

Réglable par filtres (`eptec_sidebar_*`) en attendant la page de réglages.

- Après le hero, mise en page en deux colonnes : contenu en blocs + colonne
  d'informations pratiques (`<aside>`), placée juste après le hero dans le HTML.
- La colonne affiche les blocs existants de TEC, rendus côté serveur avec des
  attributs choisis : date et heure, lieu (carte Google désactivée), prix,
  site web, organisateur, liens « Ajouter au calendrier ».
- Les mêmes blocs TEC présents dans le contenu sont masqués quand leur section
  est affichée dans la colonne.
- Registre de sections : identifiant stable, libellé, rendu (bloc TEC +
  attributs, ou rendu maison), masquage automatique sans données, filtres pour
  ajouter, retirer et réordonner des sections.
- Carte OpenStreetMap : pas de code maison en V1. MapSwap for The Events
  Calendar se branche sur `tribe_get_embedded_map()`, utilisé par le bloc Lieu,
  et devrait donc fonctionner dans la colonne (à vérifier sur CLAIR).

## Réglages globaux (fait en 1.2.0)

Page « Fiche événement » dans le menu Événements (pas dans les onglets de
réglages de TEC, trop liés à sa version), une seule option versionnée, valeurs
assainies à l'enregistrement.

- Activer ou non le hero et la colonne. Les deux désactivés : le template de
  TEC n'est plus remplacé.
- Colonne à gauche ou à droite ; sur mobile, avant ou après le contenu (avant
  par défaut).
- Éléments du hero et sections de la colonne : visibilité par appareil
  (ordinateur, tablette, mobile ; cases à cocher), ordre des sections par
  glisser-déposer et boutons monter/descendre.
- Doublons hero / colonne (ex. « Gratuit » en badge et dans la case Prix) :
  réglés par cette même visibilité, pas de règle automatique.
- Points de rupture repris du thème, modifiables par filtre.
- Garde-fous : Annulé/Reporté toujours visible quelque part ; avertissement si
  la date ou le lieu n'est visible nulle part sur un appareil.
- Zone libre en bas de colonne : une composition synchronisée choisie dans les
  réglages.

## Réglages par événement

Panneau dans l'éditeur de l'événement : pour chaque section, « Comme le réglage
général / Afficher / Masquer ». Seules les exceptions sont enregistrées. Pas de
visibilité par appareil ni d'ordre par événement.

## Plus tard (V2)

- Carte date stylisée (jour en grand).
- Carte OpenStreetMap maison chargée au clic (RGPD), coordonnées géocodées à
  l'enregistrement du lieu et corrigeables ; passage de relais à MapSwap s'il
  est actif.
- Pages de lieu, d'organisateur et de catégorie.
- Organisateur, mention « récurrent », image mise en avant en fond (option).

Écarté : partage sur les réseaux sociaux (d'autres extensions le font, la zone
libre permet de l'ajouter), blocs Gutenberg pour composer la colonne.
