<?php
declare(strict_types=1);

namespace ClasseMetier;

use ClasseTechnique\ColumnInt;
use ClasseTechnique\ColumnText;
use ClasseTechnique\ColumnTextarea;
use ClasseTechnique\Table;

/**
 * Gestion des ajouts de questions du forum.
 */
final class ForumQuestion extends Table
{
    protected function configure(): void
    {
        $this->table = 'forum_question';
        $this->primaryKey = 'id';

        $this->addColumn('idMembre', new ColumnInt(
            required: true,
            insertable: true,
            updatable: false,
            min: 1
        ));
        $this->addColumn('titre', new ColumnText(
            required: true,
            insertable: true,
            updatable: false,
            minLength: 5,
            maxLength: 150
        ));
        $this->addColumn('contenu', new ColumnTextarea(
            required: true,
            insertable: true,
            updatable: false
        ));
    }

    protected function beforeInsert(): bool
    {
        $contenu = trim((string) $this->getValue('contenu'));
        $longueur = mb_strlen($contenu, 'UTF-8');
        if ($longueur < 5 || $longueur > 5000) {
            $this->addError('contenu', 'La question doit contenir entre 5 et 5 000 caractères.');
            return false;
        }
        $this->setValue('contenu', $contenu);

        if (Membre::getById((int) $this->getValue('idMembre')) === null) {
            $this->addError('idMembre', "Ce membre n'existe plus.");
            return false;
        }

        return true;
    }
}
