<?php
function url(string $path): string { return BASE_URL . $path; }
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function post(string $name): string { return is_string($_POST[$name] ?? null) ? $_POST[$name] : ''; }
function positiveId(string $value): int { return (int)filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); }
function length(string $text): int { return function_exists('mb_strlen') ? mb_strlen($text,'UTF-8') : (preg_match_all('/./us',$text) ?: strlen($text)); }
function csrf(): void { if (!hash_equals($_SESSION['jeton'],post('jeton'))) throw new DomainException('Recharge la page et réessaie.'); }
function redirect(string $path): never { header('Location: '.url($path),true,303); exit; }
function flash(string $message): void { $_SESSION['message']=$message; }
function requireClient(): int { if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') { flash('Connecte-toi avec un compte client.'); redirect('/login'); } return (int)$_SESSION['user_id']; }
function jsonResponse(array $data,int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function render(string $name,array $data=[]): void {
    $data += ['base'=>BASE_URL,'jeton'=>$_SESSION['jeton'],'connected'=>isset($_SESSION['user_id']),'message'=>$_SESSION['message']??'','error'=>'','values'=>[],'provinces'=>[],'cities'=>[]];
    $data['role'] = $_SESSION['role'] ?? '';
    unset($_SESSION['message']);
    if (class_exists('Twig\\Environment')) {
        $twig=new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname(__DIR__).'/templates'),['autoescape'=>'html']);
        echo $twig->render($name.'.html.twig',$data);
    } else {
        extract($data,EXTR_SKIP);
        require dirname(__DIR__).'/views/header.php';
        require dirname(__DIR__).'/views/'.$name.'.php';
        require dirname(__DIR__).'/views/footer.php';
    }
}
