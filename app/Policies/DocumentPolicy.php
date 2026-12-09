<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\SystemSetting;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Determine whether the user can browse shared documents.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view or download a document.
     */
    public function view(User $user, Document $document): bool
    {
        return $document->isAccessibleBy($user);
    }

    /**
     * Determine whether the user can upload documents.
     */
    public function create(User $user): bool
    {
        if ($user->isManagerOrAdmin()) {
            return true;
        }

        return SystemSetting::isEnabled('allow_employee_document_uploads', true);
    }

    /**
     * Determine whether the user can edit or delete the document.
     */
    public function update(User $user, Document $document): bool
    {
        if ($user->isAdmin() || $document->user_id === $user->id) {
            return true;
        }

        return $user->isDepartmentHead()
            && $document->visibility === 'department'
            && $user->managesDepartment($document->department_id);
    }

    /**
     * Determine whether the user can approve or reject the document.
     */
    public function approve(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isDepartmentHead()
            && $document->visibility === 'department'
            && $user->managesDepartment($document->department_id);
    }

    /**
     * Determine whether the user can delete the document.
     */
    public function delete(User $user, Document $document): bool
    {
        return $this->update($user, $document);
    }
}
