<?php
namespace auth;

function findUser(\PDO $db, string $username): ?array
{
    $stmt = $db->prepare('SELECT * FROM userinfo WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
    return $row ?: null;
}

function createSession(\PDO $db, int $uid): string
{
    $sid = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO usersession (sid, uid, last_active) VALUES (?, ?, ?)')
       ->execute([$sid, $uid, date('Y-m-d H:i:s')]);
    $_SESSION['wf_sid'] = $sid;
    return $sid;
}

function loadSession(\PDO $db, string $sid): ?array
{
    if ($sid === '') {
        return null;
    }
    $stmt = $db->prepare(
        'SELECT s.sid, s.last_active, u.id AS uid, u.username
         FROM usersession s JOIN userinfo u ON u.id = s.uid WHERE s.sid = ?'
    );
    $stmt->execute([$sid]);
    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
    return $row ?: null;
}

function touchSession(\PDO $db, string $sid): void
{
    $db->prepare('UPDATE usersession SET last_active = ? WHERE sid = ?')
       ->execute([date('Y-m-d H:i:s'), $sid]);
}

function destroySession(\PDO $db, string $sid): void
{
    if ($sid !== '') {
        $db->prepare('DELETE FROM usersession WHERE sid = ?')->execute([$sid]);
    }
    unset($_SESSION['wf_sid']);
}
