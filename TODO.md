# TODO — Alex TEC Components

Ce fichier conserve les évolutions envisagées pour les composants TEC. Elles
doivent rester indépendantes du thème actif et préserver les comportements de
la version 3.0.0 par défaut.

## Décisions en attente

- Une seule extension ou deux (Upcoming Events / Event Hero) pour
  WordPress.org. Le nom définitif, le slug, le text domain et le préfixe
  (`alex_tec_*`, `alex-tec-*`) seront renommés en une fois après ce choix.

## Enrichir le hero avec des badges — fait en 3.0.0

Taxonomies configurables (`alex_tec_event_hero_taxonomies`, catégories TEC par
défaut), liens vers les archives (`alex_tec_event_hero_link_terms`), limite par
taxonomie avec badge « +N » (`alex_tec_event_hero_max_terms`), listes
accessibles avec `aria-label`, vue surchargeable par le thème. Reste à exposer
ces choix dans la page de réglages ci-dessous.

## Autres idées pour le hero

- Organisateur, mention « récurrent », statut passé ou annulé.
- Lien « Ajouter au calendrier ».
- Image mise en avant en fond (option).

## Configurer globalement le hero

Créer une page de réglages limitée au module `single-event-hero`, par exemple
sous **Réglages → Alex TEC Components** ou dans les réglages de TEC.

Options envisagées :

- afficher ou masquer les catégories ;
- afficher ou masquer les étiquettes ;
- afficher ou masquer le lieu ;
- afficher ou masquer l'adresse ;
- afficher ou masquer le prix ;
- afficher ou masquer la date et les heures ;
- choisir l'ordre des groupes d'informations ;
- éventuellement limiter le nombre de badges affichés.

### Principes de conception

- Fournir des valeurs par défaut compatibles avec le rendu actuel afin qu'une
  mise à jour ne modifie pas silencieusement les pages existantes.
- Stocker les réglages dans une seule option versionnée et assainir toutes les
  valeurs à l'enregistrement.
- Continuer à exposer le filtre `alex_tec_event_hero_data` pour les adaptations
  avancées.
- Garder la collecte des données indépendante de la vue.
- Ne charger l'interface de réglages et ses assets que dans l'administration.

## Permettre un override par événement

Ajouter un panneau dans l'éditeur d'un événement pour remplacer les réglages
globaux sur cette seule fiche.

### Modèle envisagé

Pour chaque option, utiliser trois états :

1. hériter du réglage global ;
2. afficher ;
3. masquer.

Cette approche évite de recopier tous les réglages globaux dans les métadonnées
de chaque événement et permet à une modification globale de continuer à
s'appliquer aux événements qui n'ont pas d'exception.

### Points à vérifier

- Choisir entre une metabox classique et un panneau compatible avec l'éditeur
  de blocs utilisé par TEC.
- Enregistrer les valeurs avec nonce, contrôle de capacité et assainissement.
- Ne stocker que les exceptions explicites.
- Définir et documenter la priorité :
  `valeur par événement → valeur globale → valeur par défaut du plugin`.
- Prévoir la suppression propre des métadonnées lorsqu'une option revient à
  « hériter ».
- Vérifier le comportement avec les événements récurrents et leurs occurrences.

## Avant implémentation

- Confirmer les réglages réellement utiles sur plusieurs sites.
- Produire une petite maquette de l'écran d'administration.
- Définir les noms stables des options, métadonnées, filtres et classes CSS.
- Ajouter des tests couvrant la résolution global/événement et les différentes
  combinaisons d'affichage.
