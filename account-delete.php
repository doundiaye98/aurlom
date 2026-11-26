<?php
require_once __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('account.php#personal-data');
}

csrf_check();
$user = current_user();

if ($user['role'] === 'admin') {
    flash_set('error', 'Un compte administrateur ne peut pas être supprimé depuis cet espace.');
    redirect('account.php#personal-data');
}

$password = isset($_POST['delete_password']) ? $_POST['delete_password'] : '';
$confirmed = isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes';

$stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
$stmt->execute(array($user['id']));
$passwordHash = $stmt->fetchColumn();

if (!$passwordHash || !password_verify($password, $passwordHash)) {
    flash_set('error', 'Mot de passe incorrect. Le compte n’a pas été supprimé.');
    redirect('account.php#personal-data');
}

if (!$confirmed) {
    flash_set('error', 'Vous devez confirmer la suppression définitive.');
    redirect('account.php#personal-data');
}

$pdo = db();
try {
    $pdo->beginTransaction();

    $anonymize = $pdo->prepare(
        "UPDATE orders
         SET customer_name = 'Compte supprimé',
             email = CONCAT('supprime-', id, '@local.invalid'),
             phone = '',
             address = '',
             city = '',
             user_id = NULL
         WHERE user_id = ?"
    );
    $anonymize->execute(array($user['id']));

    $delete = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
    $delete->execute(array($user['id']));
    if ($delete->rowCount() !== 1) {
        throw new RuntimeException('Suppression impossible.');
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('error', 'La suppression du compte a échoué. Veuillez réessayer.');
    redirect('account.php#personal-data');
}

unset(
    $_SESSION['user_id'],
    $_SESSION['is_admin'],
    $_SESSION['cart'],
    $_SESSION['redirect_after_login'],
    $_SESSION['csrf_token']
);
session_regenerate_id(true);
flash_set('success', 'Votre compte et vos données personnelles ont été supprimés.');
redirect('index.php');
