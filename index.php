<?php
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/util.php';
require __DIR__ . '/lib/crypto.php';
require __DIR__ . '/lib/google.php';

use App\DB;
use App\Util;
use App\GoogleCtx;

$pdo = DB::conn();

/* Self-heal schema if lists table missing */
$hasLists = $pdo->query("SELECT name FROM sqlite_schema WHERE type='table' AND name='lists'")
                ->fetchColumn();
if (!$hasLists) {
  require __DIR__ . '/init_db.php';
}

/* Data */
$lists = $pdo->query('SELECT "key", name FROM lists ORDER BY id')->fetchAll();
$grouped = [];
foreach ($lists as $ls) {
  $key = $ls['key'];
  $stmt = $pdo->prepare('SELECT * FROM items WHERE list_key = ? ORDER BY created_at DESC');
  $stmt->execute([$key]);
  $grouped[$key] = $stmt->fetchAll();
}

$google = new GoogleCtx();
if (isset($_GET['disconnect_google'])) {
  @unlink(__DIR__ . '/data/google_token.json');
  if (session_status() === PHP_SESSION_NONE) session_start();
  unset($_SESSION['google_access']);
  header('Location: index.php');
  exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Work Organizer — 12 Lists</title>
  <link rel="stylesheet" href="assets/styles.css">
  <noscript><style>.section{display:block!important}</style></noscript>
</head>
<body>
<div class="container">
  <div class="header">
    <div class="brand">
      <span class="badge">12 Lists</span>
      <h1>Work Organizer</h1>
    </div>
    <div class="flex right">
      <?php if ($google->ready): ?>
        <span class="badge">Google Connected</span>
        <a class="btn" href="?disconnect_google=1">Disconnect</a>
      <?php elseif ($google->authUrl()): ?>
        <a class="btn primary" href="<?= Util::h($google->authUrl()) ?>">Connect Google</a>
      <?php else: ?>
        <span class="small">Google features unavailable</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="tabbar">
      <?php foreach ($lists as $i=>$ls): ?>
        <button data-target="<?= Util::h($ls['key']) ?>" class="<?= $i===0 ? 'active' : '' ?>">
          <?= Util::h($ls['name']) ?>
        </button>
      <?php endforeach; ?>
      <button data-target="dashboard" class="">Dashboard</button>
      <button data-target="settings">Settings</button>
    </div>

    <?php foreach ($lists as $i=>$ls):
      $key=$ls['key']; $name=$ls['name'];
      $activeClass = ($i===0) ? 'active' : '';
    ?>
      <section class="section <?= $activeClass ?>" id="<?= Util::h($key) ?>">
        <div class="grid cols-2">
          <div class="card">
            <h3><?= Util::h($name) ?></h3>
            <form data-ajax method="post" action="actions.php">
              <input type="hidden" name="action" value="add_item">
              <input type="hidden" name="list_key" value="<?= Util::h($key) ?>">
              <input type="hidden" name="csrf" value="<?= Util::csrfToken() ?>">

              <label>Title</label>
              <input name="title" required>
              <label>Description</label>
              <textarea name="description" rows="3"></textarea>

              <?php if (in_array($key,['events','projects','monthly','todos','goals','learn','holidays'])): ?>
              <div class="grid cols-3">
                <div><label>Start</label><input type="datetime-local" name="start_date"></div>
                <div><label>End/Due</label><input type="datetime-local" name="end_date"></div>
                <div><label>Priority</label>
                  <select name="priority">
                    <option value="0">Normal</option>
                    <option value="1">High</option>
                    <option value="2">Critical</option>
                  </select>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($key==='links'): ?>
                <label>URL</label><input name="url" placeholder="https://...">
              <?php endif; ?>

              <?php if ($key==='contacts'): ?>
              <div class="grid cols-3">
                <div><label>Email</label><input type="email" name="contact_email"></div>
                <div><label>Phone</label><input name="contact_phone"></div>
                <div><label>Organization</label><input name="organization"></div>
              </div>
              <?php endif; ?>

              <?php if ($key==='accounts'): ?>
                <label>Secure note (encrypted if SECRET_KEY is set)</label>
                <textarea name="secret_note" rows="3" placeholder="e.g., username hints, not raw passwords"></textarea>
              <?php endif; ?>

              <?php if ($key==='events' && $google->ready): ?>
                <div class="flex"><label><input type="checkbox" name="sync_calendar" value="1"> Add to Google Calendar</label></div>
              <?php endif; ?>
              <?php if ($key==='contacts' && $google->ready): ?>
                <div class="flex"><label><input type="checkbox" name="sync_contact" value="1"> Create in Google Contacts</label></div>
              <?php endif; ?>

              <div class="controls"><button class="btn ok" type="submit">Add</button></div>
            </form>
          </div>

          <div class="card">
            <div class="list">
              <?php foreach ($grouped[$key] ?? [] as $it): ?>
                <div class="item">
                  <div style="flex:1">
                    <h4><?= Util::h($it['title']) ?></h4>
                    <?php if ($it['description']): ?><div class="small"><?= nl2br(Util::h($it['description'])) ?></div><?php endif; ?>
                    <div class="small">
                      <?php if ($it['start_date']): ?>Start: <?= Util::h($it['start_date']) ?> · <?php endif; ?>
                      <?php if ($it['end_date']): ?>Due: <?= Util::h($it['end_date']) ?> · <?php endif; ?>
                      <?php if ($it['url']): ?><a href="<?= Util::h($it['url']) ?>" target="_blank">link</a> · <?php endif; ?>
                      <?php if ($it['contact_email']): ?><?= Util::h($it['contact_email']) ?> · <?php endif; ?>
                      <?php if ($it['organization']): ?><?= Util::h($it['organization']) ?> · <?php endif; ?>
                      Priority <?= (int)$it['priority'] ?> · Status <?= Util::h($it['status']) ?>
                    </div>
                  </div>
                  <form data-ajax class="controls" method="post" action="actions.php">
                    <input type="hidden" name="csrf" value="<?= Util::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                    <button class="btn" name="action" value="mark_done">Done</button>
                    <button class="btn warn" name="action" value="mark_open">Open</button>
                    <button class="btn bad" name="action" value="delete_item">Delete</button>
                  </form>
                </div>
              <?php endforeach; if (empty($grouped[$key])): ?>
                <div class="small">No items yet.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
    <?php endforeach; ?>

    <section class="section" id="dashboard">
      <div class="grid cols-3">
        <div class="card">
          <h3>Today / Upcoming</h3>
          <div class="list">
          <?php
            $up = $pdo->query("SELECT * FROM items
              WHERE end_date IS NOT NULL
                AND datetime(end_date) >= datetime('now')
                AND datetime(end_date) <= datetime('now','+7 days')
              ORDER BY end_date LIMIT 20")->fetchAll();
            foreach ($up as $it): ?>
              <div class="item">
                <div style="flex:1">
                  <h4><?= Util::h($it['title']) ?></h4>
                  <div class="small">Due <?= Util::h($it['end_date']) ?> · <?= Util::h($it['list_key']) ?></div>
                </div>
                <form data-ajax method="post" action="actions.php">
                  <input type="hidden" name="csrf" value="<?= Util::csrfToken() ?>">
                  <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                  <button class="btn" name="action" value="mark_done">Done</button>
                </form>
              </div>
          <?php endforeach; if (!$up) echo '<div class="small">Nothing due in the next 7 days.</div>'; ?>
          </div>
        </div>

        <div class="card">
          <h3>Quick Add To-do</h3>
          <form data-ajax method="post" action="actions.php">
            <input type="hidden" name="action" value="add_item">
            <input type="hidden" name="list_key" value="todos">
            <input type="hidden" name="csrf" value="<?= Util::csrfToken() ?>">
            <input name="title" placeholder="e.g., Reply to Ahmed…" required>
            <div class="grid cols-2">
              <div><label>Due</label><input type="datetime-local" name="end_date"></div>
              <div><label>Priority</label><select name="priority"><option value="0">Normal</option><option value="1">High</option></select></div>
            </div>
            <button class="btn ok" type="submit">Add</button>
          </form>
          <hr/>
          <h3>Links</h3>
          <div class="list">
            <?php $ln=$pdo->query("SELECT * FROM items WHERE list_key='links' ORDER BY created_at DESC LIMIT 10")->fetchAll();
            foreach ($ln as $it): ?>
              <div class="item"><div style="flex:1"><a href="<?= Util::h($it['url'] ?: '#') ?>" target="_blank"><?= Util::h($it['title']) ?></a><div class="small"><?= Util::h($it['description']) ?></div></div></div>
            <?php endforeach; if (!$ln) echo '<div class="small">No links yet.</div>'; ?>
          </div>
        </div>

        <div class="card">
          <h3>Motivation</h3>
          <div class="list">
            <?php $q=$pdo->query("SELECT * FROM items WHERE list_key='quotes' ORDER BY RANDOM() LIMIT 6")->fetchAll();
            foreach ($q as $it): ?>
              <div class="item"><div style="flex:1"><strong>“<?= Util::h($it['title']) ?>”</strong><div class="small"><?= Util::h($it['description']) ?></div></div></div>
            <?php endforeach; if (!$q) echo '<div class="small">Add a few quotes to see them here.</div>'; ?>
          </div>
        </div>
      </div>
    </section>

    <section class="section" id="settings">
      <h3>Settings</h3>
      <p class="small">DB: <?= App\DB::env('DB_PATH', 'data/app.db') ?></p>
      <p class="small">For Google Calendar/Contacts: install Composer deps and place <span class="kbd">google_credentials.json</span> in project root; then click “Connect Google”.</p>
    </section>
  </div>
  <footer>Made with PHP + SQLite. Keep it simple. ✨</footer>
</div>
<script src="assets/app.js"></script>
</body>
</html>
