<?php
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
session_start();
$_SESSION['jeton'] ??= bin2hex(random_bytes(32));
define('BASE_URL',rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/'));
require_once __DIR__.'/../app/core/Http.php';
require_once __DIR__.'/../app/core/Database.php';
foreach(['Province','Ville','Utilisateur','CompteClient'] as $model) require_once __DIR__.'/../app/models/'.$model.'.php';
foreach(['AccountController','ApiController'] as $controller) require_once __DIR__.'/../app/controllers/'.$controller.'.php';
if(is_file(__DIR__.'/../vendor/autoload.php')) require_once __DIR__.'/../vendor/autoload.php';
$uri=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/';
$path=rtrim(substr($uri,strlen(BASE_URL)),'/') ?: '/';
if($path==='/index.php') $path='/';
$method=$_SERVER['REQUEST_METHOD'];
try {
    if($path==='/') redirect(isset($_SESSION['user_id'])?'/account':'/register');
    $routes=['/register'=>[['GET','POST'],'account','register'],'/login'=>[['GET','POST'],'account','login'],'/account'=>[['GET'],'account','profile'],'/account/edit'=>[['GET','POST'],'account','edit'],'/logout'=>[['POST'],'account','logout'],'/api/cities'=>[['POST'],'api','cities'],'/api/account/password/validate'=>[['POST'],'api','password']];
    if(!isset($routes[$path])) { http_response_code(404); exit('Page introuvable.'); }
    [$methods,$type,$action]=$routes[$path];
    if(!in_array($method,$methods,true)){ header('Allow: '.implode(', ',$methods)); if($type==='api') jsonResponse(['erreur'=>'Méthode non autorisée.'],405); http_response_code(405); exit('Méthode non autorisée.'); }
    $db=Database::connect();
    $controller=$type==='api'?new ApiController($db):new AccountController($db);
    $controller->$action();
} catch(DomainException $e) { if(str_starts_with($path,'/api/')) jsonResponse(['erreur'=>$e->getMessage()],400); http_response_code(400); exit(e($e->getMessage())); }
catch(Throwable $e) { error_log($e->getMessage()); if(str_starts_with($path,'/api/')) jsonResponse(['erreur'=>'Erreur serveur.'],500); http_response_code(500); exit('Erreur serveur. Vérifie la configuration et les journaux PHP.'); }
