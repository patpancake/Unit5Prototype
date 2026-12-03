<?php
// Database editor for you while you build. Use it to look at your tables, and to add,
// change or delete rows by hand (for example, to make an edge case and see your page react).
//
// Changes go straight into your database file. Running seed.php again rebuilds the database
// from your script, so your hand edits are lost. That is fine: seed.php is your source of truth.
//
// DELETE THIS FILE before you hand in. It is a helper, not part of your prototype.

session_start();
if (empty($_SESSION['dbedit_token'])) {
    $_SESSION['dbedit_token'] = bin2hex(random_bytes(16));
}
$token = $_SESSION['dbedit_token'];

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function q(string $id): string { return '"' . str_replace('"', '""', $id) . '"'; }

$dir = __DIR__ . '/../database';
$files = [];
foreach (glob($dir . '/*') ?: [] as $f) {
    if (is_file($f) && preg_match('/\.(sqlite|sqlite3|db)$/i', $f)) {
        $files[] = basename($f);
    }
}
sort($files);

$file = $_REQUEST['db'] ?? ($files[0] ?? '');
if (!in_array($file, $files, true)) {
    $file = $files[0] ?? '';
}

$error = '';
$formError = '';
$tables = [];
$db = null;
if ($file !== '') {
    try {
        $db = new PDO('sqlite:' . $dir . '/' . $file);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        $tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$table = $_REQUEST['table'] ?? '';
if (!in_array($table, $tables, true)) {
    $table = '';
}
$cols = [];
if ($db && $table !== '') {
    $cols = $db->query('PRAGMA table_info(' . q($table) . ')')->fetchAll();
}

function base_url(string $file, string $table, array $extra = []): string {
    $p = ['db' => $file];
    if ($table !== '') { $p['table'] = $table; }
    return '?' . http_build_query($p + $extra);
}

// Collect the values a form sent, as column => value (null where the NULL box was ticked).
function posted_values(array $cols): array {
    $vals = [];
    foreach ($cols as $c) {
        $name = $c['name'];
        if (!empty($_POST['n'][$name])) { $vals[$name] = null; continue; }
        $v = $_POST['f'][$name] ?? '';
        $isNum = preg_match('/INT|REAL|FLOA|DOUB|DEC|NUM/i', (string)$c['type']);
        if ($isNum && trim($v) === '') { $vals[$name] = null; continue; }
        $vals[$name] = $v;
    }
    return $vals;
}

$action = $_POST['action'] ?? '';
$editId = $_REQUEST['edit'] ?? '';
$adding = isset($_GET['add']) || $action === 'insert';

if ($db && $table !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string)($_POST['token'] ?? ''))) {
        $formError = 'That form has expired. Refresh the page and try again.';
    } else {
        try {
            if ($action === 'delete') {
                $st = $db->prepare('DELETE FROM ' . q($table) . ' WHERE rowid = ?');
                $st->execute([(int)$_POST['rowid']]);
                header('Location: ' . base_url($file, $table, ['msg' => 'deleted']));
                exit;
            }
            if ($action === 'save') {
                $vals = posted_values($cols);
                $sets = [];
                $params = [];
                foreach ($cols as $c) {
                    $name = $c['name'];
                    if ($c['pk'] && stripos((string)$c['type'], 'INT') !== false) { continue; } // an ID number is never changed here
                    $sets[] = q($name) . ' = ?';
                    $params[] = $vals[$name];
                }
                $params[] = (int)$_POST['rowid'];
                $st = $db->prepare('UPDATE ' . q($table) . ' SET ' . implode(', ', $sets) . ' WHERE rowid = ?');
                $st->execute($params);
                header('Location: ' . base_url($file, $table, ['msg' => 'saved']));
                exit;
            }
            if ($action === 'insert') {
                $vals = posted_values($cols);
                $names = [];
                $params = [];
                foreach ($cols as $c) {
                    $name = $c['name'];
                    $auto = $c['pk'] && stripos((string)$c['type'], 'INT') !== false;
                    if ($auto && $vals[$name] === null) { continue; } // let the database number it
                    $names[] = q($name);
                    $params[] = $vals[$name];
                }
                if ($names) {
                    $st = $db->prepare('INSERT INTO ' . q($table) . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')');
                    $st->execute($params);
                } else {
                    $db->exec('INSERT INTO ' . q($table) . ' DEFAULT VALUES');
                }
                header('Location: ' . base_url($file, $table, ['msg' => 'added']));
                exit;
            }
        } catch (Throwable $e) {
            $formError = $e->getMessage();
        }
    }
}

// The row being edited (if any)
$editRow = null;
if ($db && $table !== '' && $editId !== '' && !$adding) {
    try {
        $st = $db->prepare('SELECT rowid AS "__rowid", * FROM ' . q($table) . ' WHERE rowid = ?');
        $st->execute([(int)$editId]);
        $editRow = $st->fetch() ?: null;
    } catch (Throwable $e) {
        $formError = 'This table cannot be edited here: ' . $e->getMessage();
    }
}

$msgs = ['saved' => 'Row saved.', 'added' => 'Row added.', 'deleted' => 'Row deleted.'];
$flash = $msgs[$_GET['msg'] ?? ''] ?? '';

function field_input(array $c, $value, bool $isNew): void {
    $name = $c['name'];
    $type = (string)$c['type'];
    $auto = $c['pk'] && stripos($type, 'INT') !== false;
    $isInt = preg_match('/INT/i', $type);
    $isNum = preg_match('/INT|REAL|FLOA|DOUB|DEC|NUM/i', $type);
    $label = h($name) . ' <small class="text-muted">' . h($type) . ($c['pk'] ? ', primary key' : '') . ($c['notnull'] ? ', required' : '') . '</small>';
    echo '<div class="mb-3"><label class="form-label" for="f_' . h($name) . '">' . $label . '</label>';
    $ph = ($auto && $isNew) ? ' placeholder="leave blank: numbered automatically"' : '';
    $val = $value === null ? '' : (string)$value;
    if ($auto && !$isNew) {
        echo '<input class="form-control" type="text" id="f_' . h($name) . '" value="' . h($val) . '" readonly>';
    } elseif ($isNum) {
        echo '<input class="form-control" type="number" step="' . ($isInt ? '1' : 'any') . '" id="f_' . h($name) . '" name="f[' . h($name) . ']" value="' . h($val) . '"' . $ph . '>';
    } elseif (strlen($val) > 80 || strpos($val, "\n") !== false) {
        echo '<textarea class="form-control" rows="3" id="f_' . h($name) . '" name="f[' . h($name) . ']">' . h($val) . '</textarea>';
    } else {
        echo '<input class="form-control" type="text" id="f_' . h($name) . '" name="f[' . h($name) . ']" value="' . h($val) . '">';
    }
    if (!$c['notnull'] && !$c['pk']) {
        echo '<div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="n_' . h($name) . '" name="n[' . h($name) . ']" value="1"' . ($value === null && !$isNew ? ' checked' : '') . '><label class="form-check-label" for="n_' . h($name) . '">NULL (no value)</label></div>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Database editor</title>
  <link href="assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container my-4">
  <h1>Database editor</h1>
  <p class="text-muted mb-2">A helper for you while you build. <strong>Delete <code>public/db-edit.php</code> (and <code>db-view.php</code>) before you hand in.</strong></p>
  <div class="alert alert-info py-2">
    Your edits go straight into the database file. Running <code>seed.php</code> again rebuilds the database, so hand edits are lost. <a href="db-view.php<?= $file !== '' ? '?db=' . urlencode($file) . ($table !== '' ? '&table=' . urlencode($table) : '') : '' ?>">Open the read-only viewer</a> if you only want to look.
  </div>

  <?php if ($flash): ?><div class="alert alert-success"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($formError): ?><div class="alert alert-danger"><strong>Not saved.</strong> <?= h($formError) ?></div><?php endif; ?>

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
        <?php foreach ($tables as $t): $n = $db->query('SELECT COUNT(*) FROM ' . q($t))->fetchColumn(); ?>
          <li class="nav-item"><a class="nav-link <?= $t === $table ? 'active' : '' ?>" href="<?= h(base_url($file, $t)) ?>"><?= h($t) ?> <span class="badge text-bg-secondary"><?= (int)$n ?></span></a></li>
        <?php endforeach; ?>
      </ul>

      <?php if ($table === ''): ?>
        <p>Click a table above to see its rows and change them.</p>

      <?php elseif ($adding): ?>
        <h2 class="h4">Add a row to <?= h($table) ?></h2>
        <form method="post" action="<?= h(base_url($file, $table, ['add' => 1])) ?>">
          <input type="hidden" name="token" value="<?= h($token) ?>">
          <input type="hidden" name="action" value="insert">
          <?php foreach ($cols as $c) { field_input($c, $_POST['f'][$c['name']] ?? null, true); } ?>
          <button class="btn btn-primary">Add row</button>
          <a class="btn btn-outline-secondary" href="<?= h(base_url($file, $table)) ?>">Cancel</a>
        </form>

      <?php elseif ($editRow): ?>
        <h2 class="h4">Edit a row in <?= h($table) ?></h2>
        <form method="post" action="<?= h(base_url($file, $table, ['edit' => $editRow['__rowid']])) ?>">
          <input type="hidden" name="token" value="<?= h($token) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="rowid" value="<?= (int)$editRow['__rowid'] ?>">
          <?php foreach ($cols as $c) { field_input($c, $editRow[$c['name']], false); } ?>
          <button class="btn btn-primary">Save changes</button>
          <a class="btn btn-outline-secondary" href="<?= h(base_url($file, $table)) ?>">Cancel</a>
        </form>

      <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="h4 mb-0"><?= h($table) ?></h2>
          <a class="btn btn-success btn-sm" href="<?= h(base_url($file, $table, ['add' => 1])) ?>">+ Add a row</a>
        </div>
        <?php
          try {
              $rows = $db->query('SELECT rowid AS "__rowid", * FROM ' . q($table) . ' LIMIT 200')->fetchAll();
          } catch (Throwable $e) {
              $rows = [];
              echo '<div class="alert alert-warning">This table cannot be edited here: ' . h($e->getMessage()) . '</div>';
          }
        ?>
        <?php if (!$rows): ?>
          <p class="text-muted">No rows.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm table-striped table-bordered align-middle">
              <thead><tr><th></th><?php foreach ($cols as $c): ?><th><?= h($c['name']) ?></th><?php endforeach; ?></tr></thead>
              <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="text-nowrap">
                    <a class="btn btn-outline-primary btn-sm" href="<?= h(base_url($file, $table, ['edit' => $r['__rowid']])) ?>">Edit</a>
                    <form method="post" action="<?= h(base_url($file, $table)) ?>" class="d-inline" onsubmit="return confirm('Delete this row?');">
                      <input type="hidden" name="token" value="<?= h($token) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="rowid" value="<?= (int)$r['__rowid'] ?>">
                      <button class="btn btn-outline-danger btn-sm">Delete</button>
                    </form>
                  </td>
                  <?php foreach ($cols as $c): $v = $r[$c['name']]; ?>
                    <td><?= $v === null ? '<em class="text-muted">NULL</em>' : h(mb_strimwidth((string)$v, 0, 60, '…')) ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="text-muted small">Showing up to 200 rows. Long values are shortened here; open Edit to see the whole value.</p>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
