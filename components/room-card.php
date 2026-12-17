<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * ROOM-CARD.PHP
 * @param array $room Données de la session
 */
function renderRoomCard($room) {
    // Si 'members' est un tableau, on compte. 
    // Sinon, on cherche la clé 'member_count' (que nous allons ajouter dans la requête SQL)
    if (isset($room['members']) && is_array($room['members'])) {
        $memberCount = count($room['members']);
    } else {
        $memberCount = $room['member_count'] ?? 0;
    }
    ?>
    <a href="session.php?id=<?= h($room['id']) ?>" class="room-card">
        <div class="room-info">
            <h3 class="room-name"><?= h($room['name']) ?></h3>
            <p class="room-meta">
                <?= __('seances.heberge_par', ['strong' => ('<strong style="color:' . (!empty($room['is_public']) ? 'var(--pastel-blue)' : 'var(--text-dim)') . ';">'), 'room' => !empty($room['is_public']) ? __('seances.public') : __('seances.prive'), '/strong' => '</strong>']) ?> <span><?= h($room['host_name'] ?? __('commun.inconnu')) ?></span>
            </p>
        </div>
        <div class="room-stats">
            <div class="member-badge">
                <i>👥</i> <?= (int)$memberCount ?>
            </div>
            <div class="arrow-icon">→</div>
        </div>
    </a>
    <?php
}