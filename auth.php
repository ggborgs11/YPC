<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) { http_response_code(500); exit('Missing config.php. Copy config.example.php and configure it first.'); }
$config = require $configFile;
require_once __DIR__ . '/includes/identity.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Manila');
ypc_require_https($config);
ypc_start_session($config);
$pdo = ypc_db($config);
$action = $_GET['action'] ?? 'login';

function ypc_redirect(string $url): never { header('Location: '.$url); exit; }
function ypc_csrf_field(): string { return '<input type="hidden" name="csrf" value="'.ypc_h(ypc_csrf()).'">'; }
function ypc_page(string $title, string $body): never {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title>'.ypc_h($title).' · YPC Portal</title><style>body{margin:0;background:#f3f8fd;color:#17324d;font:16px Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px;box-sizing:border-box}.card{width:min(100%,430px);background:#fff;padding:30px;border:1px solid #dce8f2;border-radius:18px;box-shadow:0 14px 40px #17324d12}h1{margin-top:0}label{display:block;font-size:14px;font-weight:700;margin:16px 0 6px}input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd9e5;border-radius:8px;font-size:16px}button,.button{display:inline-block;margin-top:20px;background:#24699f;color:#fff;border:0;border-radius:8px;padding:12px 18px;font-weight:700;text-decoration:none;cursor:pointer}.error{background:#fff0f0;color:#9c2525;padding:10px;border-radius:8px}.muted{color:#66788a;font-size:13px}</style></head><body><main class="card"><p class="muted">YUMEX PHILIPPINES CORPORATION</p>'.$body.'</main></body></html>';
    exit;
}

if ($action === 'logout') {
    if (!empty($_SESSION['ypc_user'])) ypc_audit($pdo, (int)$_SESSION['ypc_user']['id'], (string)$_SESSION['ypc_user']['username'], 'logout');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'] ?? '', (bool)$p['secure'], (bool)$p['httponly']); }
    session_destroy();
    ypc_redirect('index.php');
}

if ($action === 'setup') {
    $token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        ypc_verify_csrf();
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($password) < 12) $error = 'Use a password with at least 12 characters.';
        elseif (!hash_equals($password, $confirm)) $error = 'The passwords do not match.';
        else {
            $pdo->beginTransaction();
            try {
                $q=$pdo->prepare('SELECT t.id,t.ypc_user_id,u.username FROM ypc_password_setup_tokens t JOIN ypc_users u ON u.id=t.ypc_user_id WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at>NOW() FOR UPDATE');
                $q->execute([hash('sha256',$token)]); $row=$q->fetch();
                if (!$row) throw new RuntimeException('This setup link is invalid, expired, or already used.');
                $u=$pdo->prepare('UPDATE ypc_users SET password_hash=?,must_change_password=0 WHERE id=? AND is_active=1');
                $u->execute([password_hash($password,PASSWORD_DEFAULT),(int)$row['ypc_user_id']]);
                if (!$u->rowCount()) throw new RuntimeException('The account is inactive or could not be updated.');
                $pdo->prepare('UPDATE ypc_password_setup_tokens SET used_at=NOW() WHERE id=?')->execute([(int)$row['id']]);
                ypc_audit($pdo,(int)$row['ypc_user_id'],(string)$row['username'],'password_setup');
                $pdo->commit();
                ypc_page('Password created','<h1>Password created</h1><p>Your YPC password is ready. You can now sign in to the YPC Portal and open either system.</p><a class="button" href="auth.php?action=login">Sign in</a>');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to complete password setup. Contact IT.';
            }
        }
    }
    ypc_page('Set your YPC password','<h1>Set your YPC password</h1>'.($error?'<p class="error">'.ypc_h($error).'</p>':'').'<p class="muted">This one-time link expires automatically. Create your own password; do not share it.</p><form method="post">'.ypc_csrf_field().'<input type="hidden" name="token" value="'.ypc_h($token).'"><label>New password</label><input type="password" name="password" minlength="12" autocomplete="new-password" required><label>Confirm password</label><input type="password" name="confirm_password" minlength="12" autocomplete="new-password" required><button type="submit">Set password</button></form>');
}

if ($action === 'launch') {
    if (empty($_SESSION['ypc_user'])) ypc_redirect('auth.php?action=login&next='.rawurlencode((string)($_GET['app'] ?? '')));
    $app = (string)($_GET['app'] ?? '');
    if (!in_array($app,['carpass','mis'],true)) { http_response_code(400); exit('Unknown application.'); }
    $link=$pdo->prepare('SELECT application_user_id FROM ypc_account_links WHERE ypc_user_id=? AND application_key=?');
    $link->execute([(int)$_SESSION['ypc_user']['id'],$app]); $appUserId=$link->fetchColumn();
    if (!$appUserId) { http_response_code(403); exit('Your YPC account is not yet linked to this application. Contact IT.'); }
    $code=bin2hex(random_bytes(32));
    $seconds=max(30,min(120,(int)($config['sso_code_seconds']??60)));
    $q=$pdo->prepare("INSERT INTO ypc_sso_codes(code_hash,ypc_user_id,audience,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL {$seconds} SECOND))");
    $q->execute([hash('sha256',$code),(int)$_SESSION['ypc_user']['id'],$app]);
    ypc_audit($pdo,(int)$_SESSION['ypc_user']['id'],(string)$_SESSION['ypc_user']['username'],'sso_issued');
    $target=$config['apps'][$app]??'';
    if (!is_string($target) || !preg_match('~^https://~i',$target)) { http_response_code(500); exit('The application HTTPS URL is not configured.'); }
    ypc_redirect(rtrim($target,'/').'/ypc_sso.php?code='.rawurlencode($code));
}

$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    ypc_verify_csrf();
    $username=trim((string)($_POST['username']??''));
    $password=(string)($_POST['password']??'');
    $q=$pdo->prepare('SELECT id,full_name,username,password_hash,is_active,must_change_password FROM ypc_users WHERE username=? OR email=? LIMIT 1');
    $q->execute([$username,$username]); $u=$q->fetch();
    if ($u && (int)$u['is_active']===1 && (int)$u['must_change_password']===0 && password_verify($password,$u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['ypc_user']=['id'=>(int)$u['id'],'full_name'=>$u['full_name'],'username'=>$u['username']];
        ypc_audit($pdo,(int)$u['id'],$username,'login_success');
        $next=(string)($_POST['next']??'');
        if (in_array($next,['carpass','mis'],true)) ypc_redirect('auth.php?action=launch&app='.$next);
        ypc_redirect('index.php');
    }
    ypc_audit($pdo,null,$username,'login_failed');
    $error='Invalid username or password, or the account is inactive.';
}
$next=(string)($_GET['next']??'');
if (!in_array($next,['carpass','mis'],true)) $next='';
ypc_page('YPC Sign in','<h1>Sign in to YPC</h1><p class="muted">One account for Carpass and MIS Ticketing. Each system keeps its own permissions and workflow.</p>'.($error?'<p class="error">'.ypc_h($error).'</p>':'').'<form method="post">'.ypc_csrf_field().'<input type="hidden" name="next" value="'.ypc_h($next).'"><label>Username or email</label><input name="username" autocomplete="username" required><label>Password</label><input type="password" name="password" autocomplete="current-password" required><button type="submit">Sign in</button></form>');
