<?php

class UserPreferenceModel
{
    public const LANGUAGES = ['fr', 'en'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getForUser(int $userId): array
    {
        $defaults = ['language' => 'fr', 'notifications' => true];
        if ($userId <= 0) {
            return $defaults;
        }

        $stmt = $this->db->prepare(
            'SELECT language, notifications FROM user_preferences WHERE user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $defaults;
        }

        return [
            'language' => in_array($row['language'], self::LANGUAGES, true) ? $row['language'] : 'fr',
            'notifications' => (bool) $row['notifications'],
        ];
    }

    public function save(int $userId, string $language, bool $notifications): bool
    {
        if ($userId <= 0 || !in_array($language, self::LANGUAGES, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO user_preferences (user_id, language, notifications, updated_at)
             VALUES (:user_id, :language, :notifications, datetime("now"))
             ON CONFLICT(user_id) DO UPDATE SET
                 language = excluded.language,
                 notifications = excluded.notifications,
                 updated_at = datetime("now")'
        );

        return $stmt->execute([
            'user_id' => $userId,
            'language' => $language,
            'notifications' => $notifications ? 1 : 0,
        ]);
    }
}
