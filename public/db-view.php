<?php
// Read-only database viewer for you while you build. It shows your tables and rows,
// and lets you run a SELECT query. It can NOT change your data.
// To add, change or delete rows, use db-edit.php.
// DELETE THIS FILE (and db-edit.php) before you hand in. It is a helper, not part of your prototype.

$dir = __DIR__ . '/../database';
$files = [];
foreach (glob($dir . '/*') ?: [] as $f) {
    if (is_file($f) && preg_match('/\.(sqlite|sqlite3|db)$/i', $f)) {
        $files[] = basename($f);
    }
}
sort($files);

$file = $_GET['db'] ?? ($files[0] ?? '');
if (!in_array($file, $files, true)) {
    $file = $files[0] ?? '';
}

$error = '';
$tables = [];
$db = null;
if ($file !== '') {
    try {
        $db = new PDO('sqlite:' . $dir . '/' . $file);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA query_only = ON'); // nothing can be changed from this page
        $tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$table = $_GET['table'] ?? '';
if (!in_array($table, $tables, true)) {
    $table = '';
}
$q = trim($_POST['sql'] ?? '');
$ran = false;
$result = [];
$qerror = '';
if ($db && $q !== '') {
    $ran = true;
    $single = rtrim($q, "; \t\r\n");
    if (strpos($single, ';') !== false) {
        $qerror = 'Run one statement at a time (no semicolons in the middle).';
    } elseif (!preg_match('/^\s*(select|with)\b/i', $single)) {
        $qerror = 'This page only runs SELECT queries. It cannot change your data.';
    } else {
        try {
            $result = $db->query($single)->fetchAll();
        } catch (Throwable $e) {
            $qerror = $e->getMessage();
        }
    }
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function grid(array $rows): void {
    if (!$rows) { echo '<p class="text-muted">No rows.</p>'; return; }
    echo '<div class="table-responsive"><table class="table table-sm table-striped table-bordered"><thead><tr>';
    foreach (array_keys($rows[0]) as $col) { echo '<th>' . h($col) . '</th>'; }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $v) { echo '<td>' . ($v === null ? '<em class="text-muted">NULL</em>' : h($v)) . '</td>'; }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Database viewer</title>
  <link href="assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container my-4">
  <h1>Database viewer</h1>
  <p class="text-muted">Read-only helper for you. To add, change or delete rows, open the <a href="db-edit.php<?= $file !== '' ? '?db=' . urlencode($file) . ($table !== '' ? '&table=' . urlencode($table) : '') : '' ?>">database editor</a>. <strong>Delete <code>public/db-view.php</code> and <code>public/db-edit.php</code> before you hand in.</strong></p>

  <?php if ($file === ''): ?>
    <div class="alert alert-warning">There is no database file in the <code>database</code> folder yet. Build it first (run <code>seed.php</code>), then refresh this page.</div>
  <?php elseif ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
  <?php else: ?>
    <form method="get" class="mb-3 d-flex gap-2 align-items-center">
      <label for="db" class="form-label mb-0">Database file:</label>
      <select name="db" id="db" class="form-select w-auto" onchange="this.form.submit()">
        <?php foreach ($files as $f): ?>
          <option value="<?= h($f) ?>" <?= $f === $file ? 'selected' : '' ?>><?= h($f) ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-secondary">Open</button></noscript>
    </form>

    <?php if (!$tables): ?>
      <div class="alert alert-info">This database has no tables yet.</div>
    <?php else: ?>
      <ul class="nav nav-pills mb-3">
        <?php foreach ($tables as $t): $n = $db->query('SELECT COUNT(*) FROM "' . str_replace('"', '""', $t) . '"')->fetchColumn(); ?>
          <li class="nav-item"><a class="nav-link <?= $t === $table ? 'active' : '' ?>" href="?db=<?= urlencode($file) ?>&table=<?= urlencode($t) ?>"><?= h($t) ?> <span class="badge text-bg-secondary"><?= (int)$n ?></span></a></li>
        <?php endforeach; ?>
      </ul>

      <?php if ($table !== ''): $qt = '"' . str_replace('"', '""', $table) . '"'; ?>
        <h2 class="h4"><?= h($table) ?></h2>
        <h3 class="h6">Columns</h3>
        <?php
          $cols = $db->query("PRAGMA table_info($qt)")->fetchAll();
          $rows = [];
          foreach ($cols as $c) { $rows[] = ['column' => $c['name'], 'type' => $c['type'], 'not null' => $c['notnull'] ? 'yes' : '', 'primary key' => $c['pk'] ? 'yes' : '']; }
          grid($rows);
          $fks = $db->query("PRAGMA foreign_key_list($qt)")->fetchAll();
          if ($fks) {
              echo '<h3 class="h6">Foreign keys</h3>';
              $r = [];
              foreach ($fks as $f) { $r[] = ['column' => $f['from'], 'points to' => $f['table'] . '.' . $f['to']]; }
              grid($r);
          }
        ?>
        <h3 class="h6">Rows (first 100)</h3>
        <?php grid($db->query("SELECT * FROM $qt LIMIT 100")->fetchAll()); ?>
      <?php else: ?>
        <p>Click a table above to see its columns and rows. The number is how many rows it holds.</p>
      <?php endif; ?>

      <h2 class="h4 mt-4">Run a SELECT query</h2>
      <form method="post" action="?db=<?= urlencode($file) ?><?= $table !== '' ? '&table=' . urlencode($table) : '' ?>">
        <textarea name="sql" class="form-control font-monospace mb-2" rows="3" placeholder="SELECT * FROM <?= h($table !== '' ? $table : 'your_table') ?> WHERE ..."><?= h($q) ?></textarea>
        <button class="btn btn-primary">Run</button>
      </form>
      <?php if ($ran): ?>
        <div class="mt-3">
          <?php if ($qerror): ?>
            <div class="alert alert-danger"><?= h($qerror) ?></div>
          <?php else: ?>
            <p><?= count($result) ?> row(s)</p>
            <?php grid($result); ?>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
