<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/ai.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/recuperacion.php';
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$pdo = new PDO('mysql:host=' . env('DB_HOST', 'localhost') . ';dbname=' . env('DB_NAME', 'atelier_nutricion') . ';charset=utf8mb4',
    env('DB_USER', 'root'), env('DB_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
// Autorreparación del esquema: si la base se creó con una versión vieja de schema.sql, agrega lo que falta
// (columna debe_cambiar_clave y tabla tokens_recuperacion). Corre una sola vez por sesión.
function asegurar_esquema($pdo) {
    if (!empty($_SESSION['esquema_v2'])) return;
    try {
        $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='debe_cambiar_clave'");
        $q->execute();
        if (!(int)$q->fetchColumn()) $pdo->exec('ALTER TABLE usuarios ADD COLUMN debe_cambiar_clave TINYINT(1) NOT NULL DEFAULT 0');
        $pdo->exec('CREATE TABLE IF NOT EXISTS tokens_recuperacion(id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NOT NULL, token_hash CHAR(64) NOT NULL, expira_en DATETIME NOT NULL, usado TINYINT(1) NOT NULL DEFAULT 0, INDEX(token_hash), FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE)');
        // Lineamientos de la IA por paciente (antes eran uno solo para todos): se copian los existentes una única vez
        $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pacientes' AND COLUMN_NAME='lineamientos'");
        $q->execute();
        if (!(int)$q->fetchColumn()) {
            $pdo->exec('ALTER TABLE pacientes ADD COLUMN lineamientos TEXT NULL');
            $pdo->exec('UPDATE pacientes p JOIN lineamientos l ON l.nutricionista_id=p.nutricionista_id SET p.lineamientos=l.texto');
        }
        $_SESSION['esquema_v2'] = true;
    } catch (Throwable $e) {
        @file_put_contents(__DIR__ . '/../storage/errores.log', date('c') . ' ESQUEMA: ' . $e->getMessage() . "\n", FILE_APPEND);
    }
}
asegurar_esquema($pdo);
function fuentes() { return '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">'; }
function cabecera($t, $rol = null) { ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($t) ?> · ATELIER IN</title><?= fuentes() ?>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script></head><body>
<header class="top"><span class="brand">Atelier In</span>
<?php if ($rol): $base = BASE . ($rol === 'nutricionista' ? '/nutricionista' : '/paciente'); ?>
<nav><?php if ($rol === 'nutricionista'): ?><a href="<?= $base ?>/dashboard.php">Pacientes</a><a href="<?= $base ?>/configuracion.php">Configuración</a>
<?php else: ?><a href="<?= $base ?>/mi_plan.php">Mi plan</a><a href="<?= $base ?>/historial.php">Historial</a><a href="<?= $base ?>/evolucion.php">Mi evolución</a><?php endif; ?>
<a href="<?= BASE ?>/logout.php">Salir</a></nav><?php endif; ?></header><main><h1><?= h($t) ?></h1><?= flash() ?>
<?php }
function plan_cards($data, $editable) {
    $hoy = DIAS[(int)date('N') - 1];
    $grad = [['#3aa596', '#1c5e56'], ['#2f7068', '#143a35'], ['#b88a3e', '#2f7068'], ['#44a99a', '#235f58'], ['#2d8f82', '#1f4f49'], ['#c79a4b', '#1f4f49'], ['#1f6f65', '#3aa596']];
    $chev = ['<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>',
             '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>'];
    echo '<div class="carousel" data-start="' . ($editable ? 0 : (int)date('N') - 1) . '"><div class="stage">';
    foreach (DIAS as $n => $d) {
        $es = !$editable && $d === $hoy;
        echo '<section class="day' . ($es ? ' today' : '') . '" style="--c1:' . $grad[$n][0] . ';--c2:' . $grad[$n][1] . ';--i:' . $n . '"><span class="mark-n">' . ($n + 1) . '</span>'
           . '<header><h3>' . h($d) . '</h3><span class="dash"></span></header><div class="meals">';
        foreach (COMIDAS as $c) {
            $v = $data['dias'][$d][$c] ?? '';
            echo '<div class="meal"><span class="mlabel">' . h(ucfirst($c)) . ' · ' . HORARIOS[$c] . ' h</span>'
               . ($editable ? '<textarea rows="2" name="m[' . h($d) . '][' . $c . ']">' . h($v) . '</textarea>' : '<p>' . h($v) . '</p>') . '</div>';
        }
        $k = $data['dias'][$d]['kcal'] ?? null; $foot = '';
        if ($editable) $foot .= '<label class="kcal">Total estimado (kcal)<input type="number" min="0" name="m[' . h($d) . '][kcal]" value="' . h($k) . '"></label>';
        elseif ($k) $foot .= '<div class="kcal"><b>≈ ' . number_format((int)$k, 0, ',', '.') . '</b> kcal en el día</div>';
        if ($es) $foot .= '<span class="hoy">Hoy</span>';
        echo '</div>' . ($foot ? '<footer>' . $foot . '</footer>' : '') . '</section>';
    }
    echo '</div><div class="controls"><button type="button" class="car-btn prev" aria-label="Día anterior">' . $chev[0] . '</button><div class="dots"></div>'
       . '<button type="button" class="car-btn next" aria-label="Día siguiente">' . $chev[1] . '</button></div></div>';
    static $js = false; if ($js) return; $js = true; ?>
<script>
document.querySelectorAll('.carousel').forEach(function(c){
 var k=[].slice.call(c.querySelectorAll('.day')),n=k.length,a=+c.dataset.start,dt=c.querySelector('.dots');
 k.forEach(function(el,i){var d=document.createElement('i');d.onclick=function(){go(i)};dt.appendChild(d);
  el.addEventListener('click',function(){if(!el.classList.contains('act'))go(i)})});
 function go(i){a=((i%n)+n)%n;render()}
 function render(first){
  k.forEach(function(el,i){var x=(((i-a)%n)+n)%n,o=((x+3)%n)-3,p=el.dataset.o,jump=first||(p!==undefined&&Math.abs(o-(+p))>3);
   if(jump)el.style.transition='none';
   el.dataset.o=o;el.classList.toggle('act',o===0);
   [].forEach.call(el.querySelectorAll('textarea'),function(t){t.tabIndex=o===0?0:-1});
   if(jump){void el.offsetWidth;el.style.transition=''}});
  [].forEach.call(dt.children,function(d,i){d.classList.toggle('on',i===a)})}
 c.querySelector('.prev').onclick=function(){go(a-1)};c.querySelector('.next').onclick=function(){go(a+1)};
 var sx=null;c.querySelector('.stage').addEventListener('touchstart',function(e){sx=e.touches[0].clientX},{passive:true});
 c.querySelector('.stage').addEventListener('touchend',function(e){if(sx===null)return;var dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>45)go(a+(dx<0?1:-1));sx=null});
 document.addEventListener('keydown',function(e){if(/INPUT|TEXTAREA/.test(document.activeElement.tagName))return;
  if(e.key==='ArrowLeft')go(a-1);if(e.key==='ArrowRight')go(a+1)});
 var st=c.querySelector('.stage');
 function fit(){st.style.height=(Math.max.apply(null,k.map(function(el){return el.offsetHeight}))+50)+'px'}
 c.addEventListener('input',fit);window.addEventListener('resize',fit);
 render(true);fit();
});
</script>
<?php }
function pie() { echo '</main></body></html>'; }
function grafico($consultas, $altura) { ?>
<canvas id="g" height="90"></canvas><script>
new Chart(document.getElementById('g'),{type:'line',data:{labels:<?= json_encode(array_column($consultas,'fecha')) ?>,
datasets:[{label:'Peso (kg)',data:<?= json_encode(array_map(fn($c)=>(float)$c['peso_kg'],$consultas)) ?>,borderColor:'#2a9d8f'},
{label:'IMC',data:<?= json_encode(array_map(fn($c)=>imc($c['peso_kg'],$altura),$consultas)) ?>,borderColor:'#c9a66b'}]}});
</script><?php }
