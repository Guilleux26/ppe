<?php
declare(strict_types=1);

use ClasseMetier\Forum;
use ClasseMetier\ForumReponse;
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

$reponse = new ForumReponse();
$resultat = $reponse->add($columns);

if ($resultat === true) {
    ReponseJson::envoyerMessage("Votre réponse a été publiée.");
}

ReponseJson::envoyerLesErreurs($reponse->getErrors());
