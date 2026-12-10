<?php
require __DIR__ . '/../src/db.php';
$db = getDb();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM drinks WHERE id = ?');
$stmt->execute([$id]);
$drink = $stmt->fetch();
?>

<?php include 'partials/header.php'; ?>

<div class="container my-4">
    <?php if ($drink): ?>
    <div class="row">
        <div class="col-md-6">
            <div class="bg-secondary-subtle text-center py-5">Picture goes here</div>
        </div>
        <div class="col-md-6">
            <h1><?= htmlspecialchars($drink['name']) ?></h1>
            <p><?= htmlspecialchars($drink['description']) ?></p>
            <p class="fw-bold">&pound;<?= number_format($drink['price'], 2) ?></p>
            <?php if ($drink['stock'] == 0): ?>
                            <span class="badge text-bg-secondary mb-2">Sold out</span>
                            <?php endif; ?>
            <a href="menu.php" class="btn btn-secondary">Back to menu</a>
</div>
</div>
<?php else: ?>
    <div class="alert alert-warning">Sorry, we could not find that drink.</div>
<?php endif; ?>
</div>

<?php include 'partials/footer.php'; ?>
