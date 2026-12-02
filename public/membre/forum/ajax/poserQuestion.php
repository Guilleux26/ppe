<?php
declare(strict_types=1);

use ClasseMetier\Forum;
use ClasseMetier\ForumQuestion;
use ClasseTechnique\ReponseJson;
use ClasseTechnique\Requete;

/** @noinspection PhpIncludeInspection */
require $_SERVER['DOCUMENT_ROOT'] . "/../bootstrap/bootstrap.php";

Requete::exigerPost();

if (Requete::postString('action') !== 'ajouter') {
    ReponseJson::envoyerErreur("L'action demandée n'est pas reconnue.");
}

$columns = Requete::postArray('columns');
$idMembre = (int) $_SESSION['membre']['id'];
Forum::verifierMembre($idMembre);
$columns['idMembre'] = $idMembre;

$question = new ForumQuestion;
$resultat = $question->add($columns);

if ($resultat === true) {
    ReponseJson::envoyerMessage("Votre question a été publiée.");
}

ReponseJson::envoyerLesErreurs($question->getErrors());
