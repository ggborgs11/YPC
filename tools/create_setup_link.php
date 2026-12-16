<?php
declare(strict_types=1);

/*
 * CLI-only helper. Run from the YPC project directory:
 * php tools/create_setup_link.php 123
 * The account and its verified application links must already exist.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) { fwrite(STDERR, "Missing config.php.\n"); exit(1); }
$config = require $configFile;
require_once dirname(__DIR__) . '/includes/identity.php';
$uid = isset($argv[1]) ? (int)$argv[1] : 0;
if ($uid < 1) { fwrite(STDERR, "Usage: php tools/create_setup_link.php <ypc_user_id>\n"); exit(1); }
$pdo = ypc_db($config);
$q=$pdo->prepare('SELECT id,username,is_active FROM ypc_users WHERE id=?');
$q->execute([$uid]); $user=$q->fetch();
if (!$user || (int)$user['is_active'] !== 1) { fwrite(STDERR, "Active YPC user not found.\n"); exit(1); }
$base=rtrim((string)($config['app_url']??''),'/');
if (!preg_match('~^https://~i',$base)) { fwrite(STDERR, "Set app_url to the real HTTPS portal URL first.\\n"); exit(1); }
$token=bin2hex(random_bytes(32));
$minutes=max(5,min(60,(int)($config['setup_link_minutes']??30)));
$pdo->beginTransaction();
try {
    $pdo->prepare('UPDATE ypc_password_setup_tokens SET used_at=NOW() WHERE ypc_user_id=? AND used_at IS NULL')->execute([$uid]);
    $pdo->prepare('INSERT INTO ypc_password_setup_tokens(ypc_user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL ? MINUTE))')
        ->execute([$uid,hash('sha256',$token),$minutes]);
    $pdo->prepare('UPDATE ypc_users SET must_change_password=1 WHERE id=?')->execute([$uid]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Could not create setup link.\n"); exit(1);
}
$base=rtrim((string)($config['app_url']??''),'/');
if (!preg_match('~^https://~i',$base)) { fwrite(STDERR, "Set app_url to the real HTTPS portal URL first.\n"); exit(1); }
echo $base.'/auth.php?action=setup&token='.$token.PHP_EOL;
echo 'Expires in '.$minutes.' minutes. Send privately to the verified employee; do not publish or commit this URL.'.PHP_EOL;
