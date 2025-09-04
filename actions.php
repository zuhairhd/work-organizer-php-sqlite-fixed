<?php
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/util.php';
require __DIR__ . '/lib/crypto.php';
require __DIR__ . '/lib/google.php';

use App\DB;
use App\Util;
use App\Crypto;
use App\GoogleCtx;

$pdo = DB::conn();
Util::checkCsrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }

$action = $_POST['action'] ?? '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : null;

$google = new GoogleCtx();

function save_item($pdo, $data) {
  $sql = 'INSERT INTO items (list_key,title,description,url,contact_email,contact_phone,organization,priority,status,tags,due_date,start_date,end_date,secret_note)
          VALUES (:list_key,:title,:description,:url,:contact_email,:contact_phone,:organization,:priority,:status,:tags,:due_date,:start_date,:end_date,:secret_note)';
  $stmt = $pdo->prepare($sql);
  $stmt->execute($data);
  return (int)$pdo->lastInsertId();
}

switch ($action) {
  case 'add_item':
    $list_key = $_POST['list_key'] ?? '';
    $title = trim($_POST['title'] ?? '');
    if ($title === '') { exit('Title required'); }
    $description = trim($_POST['description'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $contact_phone = trim($_POST['contact_phone'] ?? '');
    $organization = trim($_POST['organization'] ?? '');
    $priority = (int)($_POST['priority'] ?? 0);
    $status = 'open';
    $tags = '';
    $start = $_POST['start_date'] ?: null;
    $end = $_POST['end_date'] ?: null;
    $secret = null;
    if ($list_key === 'accounts' && !empty($_POST['secret_note'])) {
      $secret = Crypto::encrypt($_POST['secret_note']);
    }

    $newId = save_item($pdo, [
      ':list_key'=>$list_key, ':title'=>$title, ':description'=>$description, ':url'=>$url,
      ':contact_email'=>$contact_email, ':contact_phone'=>$contact_phone, ':organization'=>$organization,
      ':priority'=>$priority, ':status'=>$status, ':tags'=>$tags, ':due_date'=>$end, ':start_date'=>$start, ':end_date'=>$end,
      ':secret_note'=>$secret
    ]);

    // Optional Google syncs
    if ($list_key === 'events' && !empty($_POST['sync_calendar']) && $google->ready && $end) {
      $event = new \Google_Service_Calendar_Event([
        'summary' => $title,
        'description' => $description,
        'start' => ['dateTime' => $start ?: $end],
        'end'   => ['dateTime' => $end],
      ]);
      try { $google->cal->events->insert('primary', $event); } catch (\Throwable $e) {}
    }

    if ($list_key === 'contacts' && !empty($_POST['sync_contact']) && $google->ready) {
      $person = new \Google_Service_PeopleService_Person();
      if ($title) $person->setNames([new \Google_Service_PeopleService_Name(['givenName'=>$title])]);
      if ($contact_email) $person->setEmailAddresses([new \Google_Service_PeopleService_EmailAddress(['value'=>$contact_email])]);
      if ($contact_phone) $person->setPhoneNumbers([new \Google_Service_PeopleService_PhoneNumber(['value'=>$contact_phone])]);
      try { $google->people->people->createContact($person); } catch (\Throwable $e) {}
    }

    echo 'OK';
    break;

  case 'mark_done':
    $pdo->prepare('UPDATE items SET status="done", updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$id]);
    echo 'OK';
    break;

  case 'mark_open':
    $pdo->prepare('UPDATE items SET status="open", updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$id]);
    echo 'OK';
    break;

  case 'delete_item':
    $pdo->prepare('DELETE FROM items WHERE id=?')->execute([$id]);
    echo 'OK';
    break;

  default:
    http_response_code(400); echo 'Unknown action';
}
