<?php

require __DIR__ . '/../../src/bootstrap.php';

$user = require_login('entreprise');
$title = 'Mes offres';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    db()->prepare("UPDATE offre SET statut = 'cloturee' WHERE id = ? AND id_entreprise = ?")
        ->execute([(int) ($_POST['id_offre'] ?? 0), $user['id']]);
    flash('Offre clôturée.');
    redirect('/company/dashboard.php');
}

$stmt = db()->prepare(
    'SELECT o.*, (SELECT COUNT(*) FROM candidature c WHERE c.id_offre = o.id) AS nb_candidatures
     FROM offre o WHERE o.id_entreprise = ? ORDER BY o.cree_le DESC'
);
$stmt->execute([$user['id']]);
$offres = $stmt->fetchAll();

$aujourdhui = date('Y-m-d');
$estOuverte = static fn(array $o): bool => $o['statut'] === 'active' && $o['date_limite'] >= $aujourdhui;
$actives = count(array_filter($offres, $estOuverte));
$totalCandidatures = array_sum(array_column($offres, 'nb_candidatures'));

require __DIR__ . '/../../src/layout/header.php';
?>
<div class="page-head">
    <div>
        <h1>Mes offres</h1>
        <p>Publie, modifie et suis les candidatures reçues.</p>
    </div>
    <a class="btn btn-accent btn-icon" href="/company/offre_form.php"><?= icon('plus', 16) ?> Publier une offre</a>
</div>

<?php if (!$offres) : ?>
    <div class="empty">
        <div class="empty-icon"><?= icon('briefcase', 28) ?></div>
        <h2>Publie ta première offre</h2>
        <p>Décris le stage en quelques lignes : les étudiants pourront postuler dès aujourd'hui.</p>
        <a class="btn btn-accent" href="/company/offre_form.php">Publier une offre</a>
    </div>
<?php else : ?>
    <div class="stats">
        <div class="stat"><span class="stat-value" data-count-up="<?= (int) $actives ?>"><?= (int) $actives ?></span><span class="stat-label">Offres actives</span></div>
        <div class="stat"><span class="stat-value" data-count-up="<?= (int) $totalCandidatures ?>"><?= (int) $totalCandidatures ?></span><span class="stat-label">Candidatures reçues</span></div>
        <div class="stat"><span class="stat-value" data-count-up="<?= count($offres) - $actives ?>"><?= count($offres) - $actives ?></span><span class="stat-label">Clôturées ou expirées</span></div>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table sc-table align-middle">
                <thead>
                    <tr><th>Offre</th><th>Date limite</th><th>Statut</th><th class="text-center">Candidatures</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($offres as $o) : ?>
                    <?php [, $delaiTexte, $urgent] = delai($o['date_limite']); ?>
                    <tr>
                        <td>
                            <div class="cell-title"><?= e($o['titre']) ?></div>
                            <div class="cell-sub"><?= e($o['lieu']) ?> · <?= e(MODES[$o['mode']]) ?> · <?= (int) $o['duree_mois'] ?> mois</div>
                        </td>
                        <td>
                            <?= date('d/m/Y', strtotime($o['date_limite'])) ?>
                            <?php if ($estOuverte($o)) : ?>
                                <div class="cell-sub<?= $urgent ? ' text-warning-emphasis fw-semibold' : '' ?>"><?= e($delaiTexte) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($estOuverte($o)) : ?>
                                <span class="statut statut-active">Active</span>
                            <?php elseif ($o['statut'] === 'active') : ?>
                                <span class="statut statut-cloturee">Expirée</span>
                            <?php else : ?>
                                <span class="statut statut-cloturee">Clôturée</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center fw-bold"><?= (int) $o['nb_candidatures'] ?></td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm btn-primary btn-icon" href="/company/candidatures.php?offre=<?= (int) $o['id'] ?>"><?= icon('users', 15) ?> Candidatures</a>
                                <a class="btn btn-sm btn-outline-ink btn-icon" href="/company/offre_form.php?id=<?= (int) $o['id'] ?>"><?= icon('edit', 15) ?> Modifier</a>
                                <?php if ($estOuverte($o)) : ?>
                                    <form method="post" class="d-inline"
                                          data-confirm="Les étudiants ne pourront plus postuler. Les candidatures déjà reçues restent consultables."
                                          data-confirm-title="Clôturer cette offre ?" data-confirm-ok="Clôturer">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_offre" value="<?= (int) $o['id'] ?>">
                                        <button class="btn btn-sm btn-outline-ink" type="submit">Clôturer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
