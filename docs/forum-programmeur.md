# Documentation développeur — Forum

## Vue d'ensemble

Le forum sépare l'interface, les points d'entrée HTTP, les règles métier et la persistance :

1. Les pages PHP chargent l'application et préparent les données.
2. `ClasseMetier\Forum` applique les règles et interagit avec la base de données.
3. Les scripts AJAX contrôlent les requêtes et délèguent les opérations au métier.
4. Les scripts JavaScript construisent les cartes, gèrent les événements, les messages et les filtres.

## Fichiers concernés

| Fichier | Rôle |
|---|---|
| `src/ClasseMetier/Forum.php` | Lecture et opérations métier du forum |
| `public/membre/forum/index.php` | Prépare les données et le jeton de la page membre |
| `public/membre/forum/index.html` | Structure HTML et libellés de la page membre |
| `public/membre/forum/index.js` | Affichage, publication, réponses, clôture, filtres et messages |
| `public/membre/forum/index.css` | Mise en forme responsive et styles des cartes |
| `public/membre/forum/ajax/poserQuestion.php` | Point d'entrée AJAX de publication |
| `public/membre/forum/ajax/repondre.php` | Point d'entrée AJAX de réponse |
| `public/membre/forum/ajax/marquerSatisfaite.php` | Point d'entrée AJAX de clôture |
| `public/administration/forum/index.php` | Contrôle d'accès et préparation de la page d'administration |
| `public/administration/forum/index.html` | Structure HTML et libellés d'administration |
| `public/administration/forum/index.js` | Recherche, filtres, modération et messages |
| `public/administration/forum/ajax/archiver.php` | Point d'entrée AJAX d'archivage/restauration |
| `public/administration/forum/ajax/supprimer.php` | Point d'entrée AJAX de suppression |
| `sql/forum/create.sql` | Tables, relations, index et droits SQL |

## Classes métier

### `ClasseMetier\Forum`

Cette classe utilise `ClasseTechnique\Database` pour les requêtes préparées, `ClasseTechnique\UserException` pour les erreurs métier et `PDO` pour parcourir les résultats.

| Méthode | Responsabilité |
|---|---|
| `getLesDiscussions(bool $inclureArchivees = false, bool $inclureSatisfaites = false): array` | Retourne les discussions triées par date décroissante avec leurs réponses regroupées, les noms/photos d'auteurs, les dates et les états. `inclureArchivees=true` donne toutes les discussions (administration). Sinon, `inclureSatisfaites=true` inclut les discussions ouvertes et celles archivées comme satisfaites. Avec les deux paramètres à `false`, seules les discussions ouvertes sont retournées. |
| `poserQuestion(int $idMembre, string $titre, string $contenu): void` | Vérifie le membre, retire les espaces extérieurs, valide le titre (5–150 caractères) et le message (5–5 000), puis insère la question. |
| `repondre(int $idMembre, int $idQuestion, string $contenu): void` | Vérifie le membre et la longueur de la réponse (2–5 000), puis ajoute la réponse seulement si la discussion existe et n'est pas archivée. |
| `marquerSatisfaite(int $idMembre, int $idQuestion): void` | Archive comme satisfaite la discussion de son auteur, uniquement si elle est ouverte et possède au moins une réponse. |
| `definirArchivage(int $idQuestion, int $idAdministrateur, bool $archive): void` | Archive ou restaure une discussion. L'archivage de modération enregistre l'administrateur et remet `satisfaite` à faux. |
| `supprimerDiscussion(int $idQuestion): void` | Supprime la discussion ; les réponses sont supprimées par la contrainte de clé étrangère en cascade. |
| `verifierMembre(int $idMembre): void` *(privée)* | Vérifie que le compte existe encore ; sinon, ferme la session et lève une `UserException` HTTP 401. |

Le contrôle de droit pour `definirArchivage()` et `supprimerDiscussion()` se fait dans les points d'entrée d'administration. Il est donc essentiel de maintenir cette vérification dans chaque page/action appelante.

### Autres classes

- `ClasseMetier\Administrateur::peutAdministrer($id, 'forum')` vérifie le droit de modérer le forum. La page membre utilise ce droit pour afficher les actions et charger les archives ; la page d'administration et les deux actions d'administration le vérifient également.
- `ClasseMetier\Membre::getById(int $id): ?array` vérifie l'existence du membre.
- `ClasseMetier\Membre::deconnexion(): void` ferme sa session en cas de compte supprimé.
- `ClasseTechnique\Page` prépare et rend les pages avec `setTitre()`, `setDonnee()`, `avecJeton()` et `afficher()`.
- `ClasseTechnique\Requete::exigerPost()` impose une requête AJAX POST avec jeton CSRF valide ; `postString()` et `postInt()` extraient les champs typés.
- `ClasseTechnique\ReponseJson::envoyerMessage()` fournit les confirmations JSON des points d'entrée.
- `ClasseTechnique\Erreur::installerGestionnaire()` (installée par `bootstrap/bootstrap.php`) transforme les exceptions non interceptées en réponses adaptées.

## Parcours AJAX

| Action d'interface | Requête | Méthode métier |
|---|---|---|
| Publier une question | `POST /membre/forum/ajax/poserQuestion.php` | `Forum::poserQuestion()` |
| Répondre | `POST /membre/forum/ajax/repondre.php` | `Forum::repondre()` |
| Marquer la réponse satisfaisante | `POST /membre/forum/ajax/marquerSatisfaite.php` | `Forum::marquerSatisfaite()` |
| Archiver ou restaurer | `POST /administration/forum/ajax/archiver.php` | `Forum::definirArchivage()` |
| Supprimer | `POST /administration/forum/ajax/supprimer.php` | `Forum::supprimerDiscussion()` |

Les actions d'administration vérifient `Administrateur::peutAdministrer($id, 'forum')` avant de traiter la requête. Le point d'entrée d'archivage n'accepte que `"1"` (archiver) ou `"0"` (restaurer). Les actions réussies renvoient un JSON contenant un message ; les exceptions sont traitées par le gestionnaire global.

`public/composant/fonction/ajax.js` fournit `appelAjax()`. Il envoie le jeton CSRF automatiquement, traite les erreurs HTTP/JSON et affiche les erreurs via `messageBox()`. Les scripts du forum ne doivent pas afficher une seconde erreur pour le même échec.

## JavaScript et interface

Les scripts `index.js` de l'espace membre et de l'administration suivent la structure :

1. imports ;
2. variables globales et éléments DOM ;
3. procédures événementielles ;
4. fonctions de traitement ;
5. initialisation de la page.

Fonctions locales du script membre :

- `traiterPublicationQuestion()` et `traiterPublicationReponse()` envoient les formulaires au serveur ;
- `traiterActionDiscussion()` route les actions de clôture et de modération ;
- `element()` crée les éléments en renseignant leur texte avec `textContent` ;
- `bouton()` crée les boutons d'action et associe l'identifiant de la question ;
- `afficherDiscussion()` construit une carte avec auteur, texte, réponses et actions autorisées ;
- `afficherLesDiscussions()` applique le filtre de la liste ;
- `initialiserForum()` masque les actions indisponibles et branche les événements.

Dans l'administration, `traiterActionDiscussion()` gère archivage/restauration et suppression, `afficherDiscussion()` construit les cartes, et `afficherLesDiscussions()` combine le filtre d'état avec la recherche dans le nom, le titre et le contenu de la question.

Les deux scripts utilisent `getData()` de `/composant/fonction/page.js` pour lire les données JSON injectées par le serveur et `appelAjax()` pour communiquer avec les points d'entrée. `confirmer()` demande confirmation avant la clôture ou la suppression. Les opérations réussies affichent `messageBox()` avec le texte renvoyé par le serveur ; l'archivage est de type `warning`, la restauration de type `info`, et les publications, clôtures et suppressions de type `success`. Un `MutationObserver` attend la fermeture du message avant de recharger la page.

Les questions longues sont tronquées à 180 caractères. Le bouton **« ▸ Afficher plus »** remplace l'aperçu par le message complet puis devient **« ▾ Afficher moins »**. Cette logique est présente dans les deux vues. Le CSS de cette commande est défini dans `public/membre/forum/index.css`, partagé par la page d'administration.

Les captures peuvent être déposées dans `docs/captures/`. Pour les afficher, décommentez la ligne Markdown correspondant au fichier ajouté.

<!-- Capture à ajouter : docs/captures/forum-membre.png -->
<!-- ![Interface membre du forum](captures/forum-membre.png) -->

<!-- Capture à ajouter : docs/captures/forum-administration.png -->
<!-- ![Interface d'administration du forum](captures/forum-administration.png) -->

## Modèle de données

`sql/forum/create.sql` crée deux tables InnoDB :

- `forum_question` : auteur, titre, contenu, date, indicateurs `archive` et `satisfaite`, et métadonnées d'archivage ;
- `forum_reponse` : identifiants de question et d'auteur, contenu et date.

Les deux tables référencent `membre`. Les réponses sont supprimées en cascade avec leur question. Les états sont limités à `0` ou `1`. Les index portent sur l'état/date des questions et sur l'identifiant/date des réponses.

## Exemple : publier une question

Le point d'entrée extrait les paramètres, utilise l'identifiant de session comme auteur, délègue la validation et l'insertion au métier, puis retourne le message JSON :

```php
Requete::exigerPost();
Forum::poserQuestion(
    (int) $_SESSION['membre']['id'],
    Requete::postString('titre'),
    Requete::postString('contenu')
);
ReponseJson::envoyerMessage("Votre question a été publiée.");
```

La validation métier reste nécessaire même si le formulaire HTML indique `required`, `minlength` et `maxlength`, car les contrôles du navigateur peuvent être contournés.

## Vérification manuelle

Dans un environnement de développement avec la base initialisée :

1. Connectez-vous comme membre A et publiez une question valide.
2. Connectez-vous comme membre B et publiez une réponse.
3. Vérifiez que les deux membres voient la discussion et sa réponse dans **« Toutes les questions »**.
4. Avec le membre A, clôturez la question et confirmez qu'elle est encore visible comme satisfaite, mais n'accepte plus de réponse.
5. Vérifiez qu'un membre sans droit `forum` ne voit pas le lien d'administration et ne peut pas ouvrir la page admin.
6. Avec un administrateur autorisé, recherchez la discussion, archivez-la, restaurez-la, puis supprimez une discussion de test et vérifiez que ses réponses disparaissent aussi.
7. Testez les messages longs, les filtres, la recherche, la confirmation des actions et le rendu sur un petit écran.
