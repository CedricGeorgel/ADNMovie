<?php
/**
 * FUNCTIONS/KOFI.PHP
 * Soutiens reçus par Ko-fi (webhook api/kofi_webhook.php) : chaque paiement est noté dans kofi_payments,
 * et s'il désigne un membre, celui-ci devient Symbiote (users.is_symbiote, voir soutenir.php).
 *
 * Le Ko-fi sert à plusieurs projets : un paiement qui ne désigne personne est seulement noté, et
 * l'admin le voit dans son widget « Soutiens Ko-fi » (on peut alors activer le membre à la main).
 *
 * Reconnaissance du membre, dans cet ordre :
 *   1. pseudo écrit dans le message (mot entier, casse ignorée, @ accepté) ; plusieurs pseudos → ambigu ;
 *   2. sinon, e-mail du paiement identique à celui du compte (Discord ou Google).
 * L'e-mail ne sert qu'à cette reconnaissance : il n'est pas conservé.
 *
 * La table est créée ici à la demande (webhook et admin seulement, appels rares) plutôt que par le
 * bootstrap, pour ne pas relancer celui-ci et le recalcul des recos qui va avec.
 */

require_once __DIR__ . '/core_db.php';

function kofi_ensure_table(): void {
    static $done = false;
    if ($done) return;
    db_execute("CREATE TABLE IF NOT EXISTS kofi_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        message_id VARCHAR(64) NOT NULL,
        kofi_type VARCHAR(30) NOT NULL DEFAULT '',
        from_name VARCHAR(255) NOT NULL DEFAULT '',
        message TEXT NULL,
        amount VARCHAR(20) NOT NULL DEFAULT '',
        currency VARCHAR(10) NOT NULL DEFAULT '',
        user_id VARCHAR(64) NULL,
        matched_by VARCHAR(10) NOT NULL DEFAULT 'aucun',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_kofi_message (message_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

/**
 * Membre désigné par un paiement : [user_id ou null, 'pseudo' | 'email' | 'ambigu' | 'aucun'].
 */
function kofi_find_member(string $message, string $email): array {
    $members = db_fetch_all("SELECT id, username, email FROM users
                              WHERE COALESCE(is_anonymized, 0) = 0 AND id <> 'IA-ORACLE-001'");
    $text = mb_strtolower($message);
    $byName = [];
    foreach ($members as $m) {
        $name = mb_strtolower(trim((string)$m['username']));
        if (mb_strlen($name) < 3) continue;
        if (preg_match('/(?<![\p{L}\p{N}_])' . preg_quote($name, '/') . '(?![\p{L}\p{N}_])/u', $text)) {
            $byName[$m['id']] = $name;
        }
    }
    // « Cédric Martin » contient aussi « Cédric » : un pseudo inclus dans un autre trouvé est écarté
    $byName = array_filter($byName, function ($name, $id) use ($byName) {
        foreach ($byName as $otherId => $other) {
            if ($otherId !== $id && $other !== $name && mb_strpos($other, $name) !== false) return false;
        }
        return true;
    }, ARRAY_FILTER_USE_BOTH);
    if (count($byName) === 1) return [array_key_first($byName), 'pseudo'];
    if (count($byName) > 1)  return [null, 'ambigu'];

    $email = mb_strtolower(trim($email));
    if ($email !== '') {
        $hits = array_values(array_filter($members, fn($m) => mb_strtolower(trim((string)$m['email'])) === $email));
        if (count($hits) === 1) return [$hits[0]['id'], 'email'];
        if (count($hits) > 1)  return [null, 'ambigu'];
    }
    return [null, 'aucun'];
}

/**
 * Traite un paiement Ko-fi déjà vérifié. Rejouer le même message_id ne fait rien.
 * Retourne ['status' => 'nouveau' | 'deja_recu', 'user_id' => ?, 'matched_by' => …].
 */
function kofi_handle_payment(array $p): array {
    kofi_ensure_table();
    $messageId = substr((string)($p['message_id'] ?? $p['kofi_transaction_id'] ?? ''), 0, 64);
    if ($messageId === '') return ['status' => 'invalide', 'user_id' => null, 'matched_by' => 'aucun'];

    $known = db_fetch_one('SELECT user_id, matched_by FROM kofi_payments WHERE message_id = ?', [$messageId]);
    if ($known) return ['status' => 'deja_recu', 'user_id' => $known['user_id'], 'matched_by' => $known['matched_by']];

    $message = (string)($p['message'] ?? '');
    // le nom Ko-fi (from_name) n'est pas un pseudo ADN Movie : un homonyme serait activé par erreur
    [$userId, $how] = kofi_find_member($message, (string)($p['email'] ?? ''));

    db_execute('INSERT IGNORE INTO kofi_payments (message_id, kofi_type, from_name, message, amount, currency, user_id, matched_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
        $messageId,
        mb_substr((string)($p['type'] ?? ''), 0, 30),
        mb_substr((string)($p['from_name'] ?? ''), 0, 255),
        mb_substr($message, 0, 2000),
        mb_substr((string)($p['amount'] ?? ''), 0, 20),
        mb_substr((string)($p['currency'] ?? ''), 0, 10),
        $userId,
        $how,
    ]);

    if ($userId !== null) {
        $was = (int)(db_fetch_one('SELECT is_symbiote FROM users WHERE id = ?', [$userId])['is_symbiote'] ?? 0);
        if (!$was) {
            db_execute('UPDATE users SET is_symbiote = 1 WHERE id = ?', [$userId]);
            kofi_thank($userId, $messageId);
        }
    }
    return ['status' => 'nouveau', 'user_id' => $userId, 'matched_by' => $how];
}

/** Notification (et push) au nouveau Symbiote. Sans échec : le statut est déjà donné. */
function kofi_thank(string $userId, string $messageId): void {
    $title = 'Merci pour ton soutien ! Tu es maintenant Symbiote.';
    try {
        db_execute("INSERT IGNORE INTO notifications (user_id, type, source_id, title, link, is_read, created_at)
                    VALUES (?, 'mention', ?, ?, 'soutenir.php', 0, NOW())", [$userId, 'kofi-' . $messageId, $title]);
        require_once __DIR__ . '/push_logic.php';
        send_push_to_user($userId, 'ADN Movie', $title, 'soutenir.php');
    } catch (Throwable $e) {
        error_log('kofi_thank : ' . $e->getMessage());
    }
}

/** Derniers paiements reçus, pour l'admin (avec le pseudo du membre reconnu). */
function kofi_recent(int $limit = 15): array {
    try {
        kofi_ensure_table();
        return db_fetch_all('SELECT k.created_at, k.kofi_type, k.from_name, k.message, k.amount, k.currency,
                                    k.matched_by, k.user_id, u.username
                               FROM kofi_payments k LEFT JOIN users u ON u.id = k.user_id
                              ORDER BY k.id DESC LIMIT ' . max(1, min(100, $limit)));
    } catch (Throwable $e) {
        return [];
    }
}
