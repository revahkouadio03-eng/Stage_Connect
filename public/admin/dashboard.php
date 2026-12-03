<?php

require __DIR__ . '/../../src/bootstrap.php';

require_login('admin');
$title = 'Administration';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $idOffre = (int) ($_POST['id_offre'] ?? 0);
    $cvs = db()->prepare('SELECT cv_fichier FROM candidature WHERE id_offre = ?');
    $cvs->execute([$idOffre]);
    $fichiers = $cvs->fetchAll(PDO::FETCH_COLUMN);
    db()->prepare('DELETE FROM offre WHERE id = ?')->execute([$idOffre]);
    foreach ($fichiers as $fichier) {
        $chemin = __DIR__ . '/../../uploads/cv/' . basename($fichier);
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
    flash('Offre supprimée.');
    redirect('/admin/dashboard.php');
}

$pdo = db();
$stats = [
    'Étudiants' => $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'etudiant'")->fetchColumn(),
    'Entreprises' => $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'entreprise'")->fetchColumn(),
    'Offres' => $pdo->query('SELECT COUNT(*) FROM offre')->fetchColumn(),
    'Candidatures' => $pdo->query('SELECT COUNT(*) FROM candidature')->fetchColumn(),
];
$offres = $pdo->query(
    'SELECT o.*, u.nom AS entreprise FROM offre o
     JOIN utilisateur u ON u.id = o.id_entreprise ORDER BY o.cree_le DESC'
)->fetchAll();

require __DIR__ . '/../../src/layout/header.php';
?>
<div class="page-head">
    <div>
        <h1>Administration</h1>
        <p>Vue d'ensemble de la plateforme et modération des offres.</p>
    </div>
</div>

<div class="stats">
    <?php foreach ($stats as $label => $value) : ?>
        <div class="stat">
            <span class="stat-value" data-count-up="<?= (int) $value ?>"><?= (int) $value ?></span>
            <span class="stat-label"><?= e($label) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="table-card">
    <div class="table-tools">
        <h2>Toutes les offres <span class="text-muted fw-normal">(<?= count($offres) ?>)</span></h2>
        <?php if ($offres) : ?>
            <div class="table-search">
                <?= icon('search', 16) ?>
                <input class="form-control" type="search" placeholder="Filtrer par titre ou entreprise…" aria-label="Filtrer les offres"
                       data-table-filter="#table-offres" data-table-empty="#aucun-resultat">
            </div>
        <?php endif; ?>
    </div>
    <?php if (!$offres) : ?>
        <div class="empty border-0">
            <div class="empty-icon"><?= icon('inbox', 28) ?></div>
            <h3>Aucune offre pour le moment</h3>
            <p>Les offres publiées par les entreprises apparaîtront ici.</p>
        </div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table sc-table align-middle" id="table-offres">
                <thead><tr><th>Offre</th><th>Entreprise</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($offres as $o) : ?>
                    <tr>
                        <td>
                            <a class="cell-title text-decoration-none" href="/offre.php?id=<?= (int) $o['id'] ?>"><?= e($o['titre']) ?></a>
                            <div class="cell-sub"><?= e($o['lieu']) ?> · limite le <?= date('d/m/Y', strtotime($o['date_limite'])) ?></div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2"><?= avatar($o['entreprise'], 'avatar-sm') ?><?= e($o['entreprise']) ?></div>
                        </td>
                        <td>
                            <?php if ($o['statut'] === 'active' && $o['date_limite'] >= date('Y-m-d')) : ?>
                                <span class="statut statut-active">Active</span>
                            <?php else : ?>
                                <span class="statut statut-cloturee"><?= $o['statut'] === 'active' ? 'Expirée' : 'Clôturée' ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <form method="post"
                                      data-confirm="L'offre « <?= e($o['titre']) ?> », ses candidatures et leurs CV seront supprimés définitivement."
                                      data-confirm-title="Supprimer cette offre ?" data-confirm-ok="Supprimer">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_offre" value="<?= (int) $o['id'] ?>">
                                    <button class="btn btn-sm btn-soft-danger btn-icon" type="submit"><?= icon('trash', 15) ?> Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="empty border-0 d-none" id="aucun-resultat"><p class="mb-0">Aucune offre ne correspond à ce filtre.</p></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
