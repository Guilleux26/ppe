<?php
declare(strict_types=1);

namespace ClasseMetier;

use ClasseTechnique\ColumnInt;
use ClasseTechnique\ColumnTextarea;
use ClasseTechnique\Database;
use ClasseTechnique\Select;
use ClasseTechnique\Table;
use Throwable;

/**
 * Gestion des ajouts de réponses du forum.
 */
final class ForumReponse extends Table
{
    protected function configure(): void
    {
        $this->table = 'forum_reponse';
        $this->primaryKey = 'id';

        $this->addColumn('idQuestion', new ColumnInt(
            required: true,
            insertable: true,
            updatable: false,
            min: 1
        ));
        $this->addColumn('idMembre', new ColumnInt(
            required: true,
            insertable: true,
            updatable: false,
            min: 1
        ));
        $this->addColumn('contenu', new ColumnTextarea(
            required: true,
            insertable: true,
            updatable: false
        ));
    }

    public function add(array $data): bool
    {
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $resultat = parent::add($data);
            if (!$resultat) {
                $db->rollBack();
                return false;
            }

            $db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    protected function beforeInsert(): bool
    {
        $contenu = trim((string) $this->getValue('contenu'));
        $longueur = mb_strlen($contenu, 'UTF-8');
        if ($longueur < 2 || $longueur > 5000) {
            $this->addError('contenu', 'La réponse doit contenir entre 2 et 5 000 caractères.');
            return false;
        }
        $this->setValue('contenu', $contenu);

        if (Membre::getById((int) $this->getValue('idMembre')) === null) {
            $this->addError('idMembre', "Ce membre n'existe plus.");
            return false;
        }

        $select = new Select();
        $questionOuverte = $select->getValue(
            'select id from forum_question where id = :idQuestion and archive = 0 for update',
            ['idQuestion' => $this->getValue('idQuestion')]
        );
        if ($questionOuverte === false) {
            $this->addError('idQuestion', "Cette discussion n'existe pas ou est archivée.");
            return false;
        }

        return true;
    }
}
