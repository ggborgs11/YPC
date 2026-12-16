<?php
declare(strict_types=1);

/*
 * Import only manually verified account mappings. This script never reads,
 * changes, or deletes records in either application database.
 *
 * CSV columns:
 * full_name,username,email,carpass_user_id,mis_user_id,verified
 *
 * Run: php tools/import_verified_accounts.php /secure/path/verified_accounts.csv
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$configFile=dirname(__DIR__).'/config.php';
if (!is_file($configFile)) { fwrite(STDERR,"Missing config.php.\n"); exit(1); }
$config=require $configFile;
require_once dirname(__DIR__).'/includes/identity.php';
$csvPath=$argv[1]??'';
if ($csvPath==='' || !is_file($csvPath) || !is_readable($csvPath)) {
    fwrite(STDERR,"Usage: php tools/import_verified_accounts.php /secure/path/verified_accounts.csv\n"); exit(1);
}
$fh=fopen($csvPath,'rb');
$headers=fgetcsv($fh);
$required=['full_name','username','email','carpass_user_id','mis_user_id','verified'];
if (!$headers || array_diff($required,$headers)) { fwrite(STDERR,"CSV header must include: ".implode(',',$required)."\n"); exit(1); }
$map=array_flip($headers);
$pdo=ypc_db($config);
$line=1; $created=0; $linked=0; $skipped=0; $errors=[];
while (($row=fgetcsv($fh))!==false) {
    $line++;
    if (count($row)!==count($headers)) { $errors[]="Line {$line}: column count mismatch"; continue; }
    $v=[]; foreach($required as $key) $v[$key]=trim((string)($row[$map[$key]]??''));
    if (strtoupper($v['verified'])!=='YES') { $skipped++; continue; }
    if ($v['full_name']==='' || !preg_match('/^[A-Za-z0-9._-]{3,80}$/D',$v['username'])) { $errors[]="Line {$line}: invalid full_name or username"; continue; }
    $car=$v['carpass_user_id']===''?null:filter_var($v['carpass_user_id'],FILTER_VALIDATE_INT);
    $mis=$v['mis_user_id']===''?null:filter_var($v['mis_user_id'],FILTER_VALIDATE_INT);
    if (($v['carpass_user_id']!=='' && (!$car || $car<1)) || ($v['mis_user_id']!=='' && (!$mis || $mis<1)) || (!$car && !$mis)) { $errors[]="Line {$line}: supply valid existing app user IDs for at least one application"; continue; }
    $email=$v['email']===''?null:$v['email'];
    if ($email!==null && !filter_var($email,FILTER_VALIDATE_EMAIL)) { $errors[]="Line {$line}: invalid email"; continue; }
    try {
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT id FROM ypc_users WHERE username=? FOR UPDATE'); $q->execute([$v['username']]); $uid=$q->fetchColumn();
        if (!$uid) {
            $placeholder=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
            $ins=$pdo->prepare('INSERT INTO ypc_users(full_name,username,email,password_hash,is_active,must_change_password) VALUES(?,?,?,?,1,1)');
            $ins->execute([$v['full_name'],$v['username'],$email,$placeholder]); $uid=(int)$pdo->lastInsertId(); $created++;
        } else { $uid=(int)$uid; }
        foreach (['carpass'=>$car,'mis'=>$mis] as $app=>$appId) {
            if (!$appId) continue;
            $check=$pdo->prepare('SELECT ypc_user_id FROM ypc_account_links WHERE application_key=? AND application_user_id=? FOR UPDATE');
            $check->execute([$app,$appId]); $owner=$check->fetchColumn();
            if ($owner && (int)$owner!==$uid) throw new RuntimeException("App user ID {$appId} is already linked to another YPC account");
            $check2=$pdo->prepare('SELECT application_user_id FROM ypc_account_links WHERE ypc_user_id=? AND application_key=? FOR UPDATE');
            $check2->execute([$uid,$app]); $existing=$check2->fetchColumn();
            if ($existing && (int)$existing!==(int)$appId) throw new RuntimeException("YPC username {$v['username']} already has a different {$app} link");
            if (!$existing) {
                $pdo->prepare('INSERT INTO ypc_account_links(ypc_user_id,application_key,application_user_id) VALUES(?,?,?)')->execute([$uid,$app,$appId]);
                $linked++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[]="Line {$line}: ".$e->getMessage();
    }
}
fclose($fh);
echo "Created YPC users: {$created}\nNew application links: {$linked}\nSkipped unverified rows: {$skipped}\n";
if ($errors) { fwrite(STDERR,"Errors:\n- ".implode("\n- ",$errors)."\n"); exit(2); }
echo "Import complete. Generate each employee's one-time setup link only when ready to send it.".PHP_EOL;
