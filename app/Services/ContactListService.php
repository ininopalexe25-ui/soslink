<?php
declare(strict_types=1);

namespace App\Services;

use App\DataStructures\LinkedList;
use App\Models\EmergencyContact;

final class ContactListService
{
    /** Menggabungkan kontak global + pribadi memakai Linked List. */
    public static function merged(int $userId): array
    {
        $list = new LinkedList();
        foreach (EmergencyContact::globalContacts() as $contact) {
            $contact['source'] = 'global';
            $list->append($contact);
        }
        foreach (EmergencyContact::byUser($userId) as $contact) {
            $contact['source'] = 'personal';
            $list->append($contact);
        }
        return $list->toArray();
    }

    public static function removePersonal(int $userId, int $contactId): bool
    {
        $list = new LinkedList();
        foreach (EmergencyContact::byUser($userId) as $contact) {
            $list->append($contact);
        }
        $found = $list->removeWhere(static fn(array $contact): bool => (int) $contact['id'] === $contactId);
        if (!$found) {
            return false;
        }
        return EmergencyContact::delete($contactId, $userId);
    }
}
