<?php
require __DIR__ . '/lib/db.php';
use App\DB;

$pdo = DB::conn();

/* lists */
$pdo->exec('CREATE TABLE IF NOT EXISTS lists (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  "key" TEXT UNIQUE NOT NULL,
  name TEXT NOT NULL
);');

/* items */
$pdo->exec('CREATE TABLE IF NOT EXISTS items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  list_key TEXT NOT NULL,
  title TEXT NOT NULL,
  description TEXT,
  url TEXT,
  contact_email TEXT,
  contact_phone TEXT,
  organization TEXT,
  priority INTEGER DEFAULT 0,
  status TEXT DEFAULT "open",
  tags TEXT,
  due_date TEXT,
  start_date TEXT,
  end_date TEXT,
  secret_note TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);');

/* auto-update updated_at */
$pdo->exec('CREATE TRIGGER IF NOT EXISTS trg_items_touch_updated_at
AFTER UPDATE ON items
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE items SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;');

/* seed the 12 lists */
$lists = [
  "projects"=>"Projects","monthly"=>"Monthly tasks","todos"=>"To-dos",
  "events"=>"Important events/dates","accounts"=>"Accounts & (secure) notes",
  "links"=>"Important links","contacts"=>"Important people & contacts",
  "goals"=>"Goals","learn"=>"Training & learnings","holidays"=>"Holidays & vacations",
  "quotes"=>"Motivation quotes","ideas"=>"Ideas"
];
$stmt = $pdo->prepare('INSERT OR IGNORE INTO lists("key", name) VALUES(?, ?)');
foreach ($lists as $k=>$v) { $stmt->execute([$k,$v]); }

echo "Database ready\n";
