<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$user = current_user();
$passwordErrors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    csrf_check();
    $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    $hashStmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $hashStmt->execute(array($user['id']));
    $currentHash = $hashStmt->fetchColumn();

    if (!$currentHash || !password_verify($currentPassword, $currentHash)) {
        $passwordErrors[] = 'Le mot de passe actuel est incorrect.';
    }
    $passwordErrors = array_merge($passwordErrors, password_policy_errors($newPassword));
    if ($newPassword !== $confirmPassword) {
        $passwordErrors[] = 'Les nouveaux mots de passe ne correspondent pas.';
    }
    if ($currentHash && password_verify($newPassword, $currentHash)) {
        $passwordErrors[] = 'Le nouveau mot de passe doit être différent de l’ancien.';
    }

    if (!$passwordErrors) {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute(array($newHash, $user['id']));
        session_regenerate_id(true);
        flash_set('success', 'Votre mot de passe a été modifié.');
        redirect('account.php');
    }
}

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute(array($user['id']));
$orders = $stmt->fetchAll();

$pageTitle = 'Mon compte';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <p class="eyebrow">Tableau de bord client</p>
    <h1 class="section-title mb-2">Mon espace personnel</h1>
    <p class="text-muted mb-4">
        <?php echo e($user['name']); ?> · <?php echo e($user['email']); ?>
        · Rôle : <strong><?php echo $user['role'] === 'admin' ? 'administrateur' : 'utilisateur'; ?></strong>
    </p>

    <div class="card-panel mb-4">
        <h2 class="h5 mb-2">Sécurité du compte</h2>
        <p class="text-muted">Utilisez au moins 12 caractères avec majuscule, minuscule, chiffre et caractère spécial.</p>
        <?php if ($passwordErrors): ?>
            <div class="alert alert-danger">
                <?php foreach ($passwordErrors as $passwordError): ?>
                    <div><?php echo e($passwordError); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" class="row g-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="change_password">
            <div class="col-12 col-md-4">
                <label class="form-label" for="current_password">Mot de passe actuel</label>
                <input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="new_password">Nouveau mot de passe</label>
                <input class="form-control" type="password" id="new_password" name="new_password" required minlength="12" maxlength="72" autocomplete="new-password">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="confirm_password">Confirmation</label>
                <input class="form-control" type="password" id="confirm_password" name="confirm_password" required minlength="12" maxlength="72" autocomplete="new-password">
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Modifier mon mot de passe</button>
            </div>
        </form>
    </div>

    <section id="personal-data" class="mb-5">
        <div class="section-head mb-3">
            <div>
                <h2 class="h4 mb-1">Mes données personnelles</h2>
                <p class="text-muted mb-0">Téléchargez vos informations ou gérez la suppression de votre compte.</p>
            </div>
        </div>
        <div class="privacy-actions <?php echo $user['role'] === 'admin' ? 'privacy-actions-single' : ''; ?>">
            <article class="privacy-card">
                <span class="privacy-card-icon"><i class="bi bi-filetype-json"></i></span>
                <div>
                    <h3>Exporter mes données</h3>
                    <p>Téléchargez au format JSON votre profil, vos commandes et vos avis.</p>
                    <a class="btn btn-outline-primary" href="<?php echo e(url('account-export.php')); ?>">
                        <i class="bi bi-download"></i> Télécharger mon export JSON
                    </a>
                </div>
            </article>

            <?php if ($user['role'] !== 'admin'): ?>
                <article class="privacy-card privacy-card-danger">
                    <span class="privacy-card-icon"><i class="bi bi-person-x"></i></span>
                    <div>
                        <h3>Supprimer mon compte</h3>
                        <p>Cette action supprime le compte et les avis. Les anciennes commandes sont conservées sans vos coordonnées.</p>
                        <details class="delete-account-panel">
                            <summary>Demander la suppression</summary>
                            <form method="post" action="<?php echo e(url('account-delete.php')); ?>" class="mt-3">
                                <?php echo csrf_field(); ?>
                                <div class="mb-3">
                                    <label class="form-label" for="delete_password">Mot de passe actuel</label>
                                    <input class="form-control" type="password" id="delete_password" name="delete_password" required autocomplete="current-password">
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="yes" id="confirm_delete" name="confirm_delete" required>
                                    <label class="form-check-label" for="confirm_delete">
                                        Je comprends que cette suppression est définitive.
                                    </label>
                                </div>
                                <button class="btn btn-danger" type="submit" onclick="return confirm('Supprimer définitivement votre compte ?');">
                                    Supprimer définitivement
                                </button>
                            </form>
                        </details>
                    </div>
                </article>
            <?php endif; ?>
        </div>
    </section>

    <h2 class="h5 mb-3">Mes commandes</h2>
    <?php if (!$orders): ?>
        <div class="empty-state">
            <p>Aucune commande pour le moment.</p>
            <a class="btn btn-primary" href="<?php echo e(url('index.php')); ?>">Voir la boutique</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $itemStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
            $itemStmt->execute(array($order['id']));
            $items = $itemStmt->fetchAll();
            ?>
            <div class="card-panel mb-3">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                    <strong>Commande n°<?php echo (int) $order['id']; ?></strong>
                    <span class="badge text-bg-light"><?php echo e($order['status']); ?></span>
                </div>
                <ul class="small mb-2">
                    <?php foreach ($items as $item): ?>
                        <li>
                            <?php echo e($item['product_name']); ?> × <?php echo (int) $item['quantity']; ?>
                            <?php if (!empty($item['product_id'])): ?>
                                · <a href="<?php echo e(url('product.php?id=' . (int) $item['product_id'])); ?>">Noter</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <span class="text-muted"><?php echo e($order['created_at']); ?></span>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <strong><?php echo e(format_price($order['total'])); ?></strong>
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('invoice.php?id=' . (int) $order['id'])); ?>">
                            <i class="bi bi-file-earmark-pdf"></i> Facture PDF
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
