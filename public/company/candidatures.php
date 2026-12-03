<?php

require __DIR__ . '/../../src/bootstrap.php';

$user = require_login('entreprise');
$idOffre = (int) ($_GET['offre'] ?? 0);

$stmt = db()->prepare('SELECT * FROM offre WHERE id = ? AND id_entreprise = ?');
$stmt->execute([$idOffre, $user['id']]);
$offre = $stmt->fetch();
if (!$offre) {
    http_response_code(404);
    exit('Offre introuvable.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $statut = $_POST['statut'] ?? '';
    $enAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $valide = in_array($statut, ['envoyee', 'en_cours', 'acceptee', 'refusee'], true);

    if ($valide) {
        db()->prepare('UPDATE candidature SET statut = ? WHERE id = ? AND id_offre = ?')
            ->execute([$statut, (int) ($_POST['id_candidature'] ?? 0), $idOffre]);
    }
    // Modification sans rechargement de page (voir app.js) : réponse JSON, pas de message mémorisé en session
    if ($enAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($valide ? 200 : 422);
        echo json_encode(['message' => $valide ? 'Statut mis à jour : ' . statut_label($statut)[0] : 'Statut invalide.']);
        exit;
    }
    if ($valide) {
        flash('Statut mis à jour.');
    }
    redirect('/company/candidatures.php?offre=' . $idOffre);
}

$stmt = db()->prepare(
    'SELECT c.*, u.nom, u.email, p.filiere, p.niveau
     FROM candidature c
     JOIN utilisateur u ON u.id = c.id_etudiant
     JOIN profil_etudiant p ON p.id_utilisateur = c.id_etudiant
     WHERE c.id_offre = ? ORDER BY c.cree_le DESC'
);
$stmt->execute([$idOffre]);
$candidatures = $stmt->fetchAll();

$title = 'Candidatures';
require __DIR__ . '/../../src/layout/header.php';
?>
<a class="crumb" href="/company/dashboard.php"><?= icon('arrow', 16) ?> Mes offres</a>
<div class="page-head">
    <div>
        <h1>Candidatures</h1>
        <p><?= e($offre['titre']) ?> · <?= count($candidatures) ?> reçue<?= count($candidatures) > 1 ? 's' : '' ?></p>
    </div>
    <?php if ($candidatures) : ?>
        <div class="table-search">
            <?= icon('search', 16) ?>
            <input class="form-control" type="search" placeholder="Filtrer par nom ou filière…" aria-label="Filtrer les candidatures"
                   data-table-filter="#table-candidats" data-table-empty="#aucun-resultat">
        </div>
    <?php endif; ?>
</div>

<?php if (!$candidatures) : ?>
    <div class="empty">
        <div class="empty-icon"><?= icon('inbox', 28) ?></div>
        <h2>Pas encore de candidature</h2>
        <p>Dès qu'un étudiant postule à cette offre, tu retrouves ici son CV et son message.</p>
        <a class="btn btn-outline-ink" href="/company/dashboard.php">Retour à mes offres</a>
    </div>
<?php else : ?>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table sc-table align-middle" id="table-candidats">
                <thead><tr><th>Candidat</th><th>Filière</th><th>Message</th><th>CV</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($candidatures as $c) : ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?= avatar($c['nom'], 'avatar-sm') ?>
                                <div><div class="cell-title"><?= e($c['nom']) ?></div><div class="cell-sub"><?= e($c['email']) ?></div></div>
                            </div>
                        </td>
                        <td><?= e($c['filiere']) ?><div class="cell-sub"><?= e($c['niveau']) ?></div></td>
                        <td class="message-cell"><?= $c['message'] !== null && $c['message'] !== '' ? e($c['message']) : '<span class="text-muted">Aucun message</span>' ?></td>
                        <td><a class="link-cv" href="/cv.php?id=<?= (int) $c['id'] ?>" target="_blank" rel="noopener"><?= icon('file', 16) ?> Voir</a></td>
                        <td>
                            <form method="post" class="d-flex gap-2" data-autosave>
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_candidature" value="<?= (int) $c['id'] ?>">
                                <select name="statut" class="form-select form-select-sm statut-select" data-statut="<?= e($c['statut']) ?>"
                                        aria-label="Statut de la candidature de <?= e($c['nom']) ?>">
                                    <?php foreach (['envoyee', 'en_cours', 'acceptee', 'refusee'] as $st) : ?>
                                        <option value="<?= $st ?>" <?= $c['statut'] === $st ? 'selected' : '' ?>><?= e(statut_label($st)[0]) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-primary" type="submit">OK</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="empty border-0 d-none" id="aucun-resultat"><p class="mb-0">Aucun candidat ne correspond à ce filtre.</p></div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
