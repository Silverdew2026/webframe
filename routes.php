<?php
/**
 * Declarative route table: cmd => module definition.
 *
 *   module  file under modules/ to include for this command
 *   auth    true  = login required (default)
 *           false = public, no session needed
 *   guest   true  = only for visitors without a session (login/register)
 *
 * To add a page: create modules/<name>.php and register it here. No core edits.
 */
return [
    'login'      => ['module' => 'login.php',      'auth' => false, 'guest' => true],
    'register'   => ['module' => 'register.php',   'auth' => false, 'guest' => true],
    'about'      => ['module' => 'about.php',      'auth' => false],

    'home'       => ['module' => 'home.php'],
    'profile'    => ['module' => 'profile.php'],
    'changepass' => ['module' => 'changepass.php'],
    'logout'     => ['module' => 'logout.php'],
    'notes'      => ['module' => 'notes.php'],
];
