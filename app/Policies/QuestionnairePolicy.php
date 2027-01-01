<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\QuestionnaireStatus;
use App\Models\Questionnaire;
use App\Models\User;

class QuestionnairePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ManageQuestionnaires);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageQuestionnaires);
    }

    public function view(User $user, Questionnaire $questionnaire): bool
    {
        return $user->hasPermission(Permission::ManageQuestionnaires) && $questionnaire->isManagedBy($user);
    }

    public function update(User $user, Questionnaire $questionnaire): bool
    {
        return $this->view($user, $questionnaire) && $questionnaire->status !== QuestionnaireStatus::Archived;
    }

    public function changeStatus(User $user, Questionnaire $questionnaire): bool
    {
        return $this->view($user, $questionnaire);
    }

    public function manageTeam(User $user, Questionnaire $questionnaire): bool
    {
        return $user->hasPermission(Permission::ManageQuestionnaires)
            && ($user->isAdmin() || $questionnaire->owner_id === $user->id);
    }

    public function delete(User $user, Questionnaire $questionnaire): bool
    {
        return $this->manageTeam($user, $questionnaire) && ! $questionnaire->hasSubmissions();
    }

    public function viewRespondents(User $user, Questionnaire $questionnaire): bool
    {
        return $user->hasPermission(Permission::ViewRespondents)
            && ($user->hasPermission(Permission::ViewAllData) || $questionnaire->isManagedBy($user));
    }

    /**
     * Seeing everyone's data never includes the identity of someone else's respondents.
     */
    public function viewIdentity(User $user, Questionnaire $questionnaire): bool
    {
        return $user->hasPermission(Permission::ViewRespondents) && $questionnaire->isManagedBy($user);
    }

    /**
     * Let a respondent fill in the questionnaire again.
     */
    public function reopenResponses(User $user, Questionnaire $questionnaire): bool
    {
        return $this->viewIdentity($user, $questionnaire) && $this->update($user, $questionnaire);
    }

    public function viewReport(User $user, Questionnaire $questionnaire): bool
    {
        return $this->view($user, $questionnaire) || $this->viewRespondents($user, $questionnaire);
    }
}
