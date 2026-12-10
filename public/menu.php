<?php include 'partials/header.php'; ?>
<?php
    require __DIR__ . '/../src/db.php';
    $db = getDb();
    $drinks = $db->query('SELECT * FROM drinks ORDER BY name')->fetchAll();
?>
    <div class="container-xl my-5">
        <h1>Today's menu</h1>
        <p>Fresh coffee and tea, made to order</p>

        <div class="row">
            <?php foreach ($drinks as $drink): ?>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($drink['name']) ?></h5>
                        <p class="card-text"><?= htmlspecialchars($drink['description']) ?></p>
                        <p class="fw-bold">&pound;<?= number_format($drink['price'], 2) ?></p>
                        <?php if ($drink['stock'] == 0): ?>
                            <span class="badge text-bg-secondary mb-2">Sold out</span>
                            <?php endif; ?>
                        <a href="drink.php?id=<?= $drink['id'] ?>" class="btn btn-primary">View</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>