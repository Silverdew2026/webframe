<?php
function url(string $cmd, array $params = []): string
{
    global $encode, $sid;
    if ($sid !== '' && !isset($params['sid'])) {
        $params['sid'] = $sid;
    }
    $query = http_build_query(array_merge(['cmd' => $cmd], $params));
    return '?cmd=' . $encode->encode($query);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit();
}

function flash(?string $msg = null): string
{
    if ($msg !== null) {
        $_SESSION['flash_msg'] = $msg;
        return '';
    }
    $out = $_SESSION['flash_msg'] ?? '';
    unset($_SESSION['flash_msg']);
    return $out;
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function page_title(string $title): void
{
    $GLOBALS['pageTitle'] = $title;
}
