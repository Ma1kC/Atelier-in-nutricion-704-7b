<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('paciente');
// Solo el plan APROBADO más reciente del propio paciente; nunca borradores
$s = $pdo->prepare("SELECT p.altura_cm, p.objetivo, uu.nombre, n.nombre nutri,
  (SELECT peso_kg FROM consultas c WHERE c.paciente_id=p.id ORDER BY fecha DESC LIMIT 1) peso, pl.contenido, pl.aprobado_en
  FROM pacientes p JOIN usuarios uu ON uu.id=p.usuario_id JOIN usuarios n ON n.id=p.nutricionista_id
  LEFT JOIN planes pl ON pl.paciente_id=p.id AND pl.estado='aprobado' AND pl.id=IF(? > 0, ?, (SELECT MAX(id) FROM planes WHERE paciente_id=p.id AND estado='aprobado'))
  WHERE p.usuario_id=?");
$pid = (int)($_GET['id'] ?? 0); $s->execute([$pid, $pid, $u['id']]); $r = $s->fetch();
cabecera('Mi plan semanal', 'paciente');
if (!$r || !$r['contenido']) echo '<p class="muted">Todavía no tenés un plan habilitado.</p>'; else {
    $d = json_decode($r['contenido'], true);
    $ks = array_filter(array_map(fn($x) => $d['dias'][$x]['kcal'] ?? null, DIAS));
    $info = ['nombre' => $r['nombre'], 'nutri' => $r['nutri'], 'objetivo' => $r['objetivo'], 'altura' => (int)$r['altura_cm'],
        'peso' => $r['peso'] ? (float)$r['peso'] : null, 'imc' => $r['peso'] ? imc($r['peso'], $r['altura_cm']) : null,
        'kcal' => $ks ? (int)round(array_sum($ks) / count($ks)) : null, 'aprobado' => date('d/m/Y', strtotime($r['aprobado_en'])),
        'dias' => DIAS, 'comidas' => COMIDAS, 'horarios' => HORARIOS, 'plan' => $d['dias']]; ?>
<p class="muted">Plan aprobado el <?= h(date('d/m/Y', strtotime($r['aprobado_en']))) ?> por <?= h($r['nutri']) ?></p>
<?php plan_cards($d, false); ?>
<div class="actions"><button type="button" class="btn-ghost" id="imprimir">Imprimir</button><button type="button" id="pdf">Guardar como PDF</button></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script>
var I=<?= json_encode($info, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
function cap(t){return t.charAt(0).toUpperCase()+t.slice(1)}
function armarPdf(){
 var J=window.jspdf.jsPDF,doc=new J({orientation:'landscape',unit:'mm',format:'a4'}),G=[31,90,74],P=[220,235,227],C=[245,242,228],W=doc.internal.pageSize.getWidth();
 doc.setFillColor.apply(doc,G);doc.rect(0,0,W,26,'F');
 doc.setTextColor(255);doc.setFont('times','bold');doc.setFontSize(22);doc.text('PLAN DE COMIDAS',12,13);
 doc.setFont('times','normal');doc.setFontSize(12);doc.text('Plan semanal personalizado',12,20);
 doc.setFont('times','bold');doc.setFontSize(13);doc.text('ATELIER IN',W-12,13,{align:'right'});
 doc.setFont('times','normal');doc.setFontSize(10);doc.text('Nutrición',W-12,20,{align:'right'});
 var base={theme:'plain',styles:{fontSize:9.5,textColor:G,cellPadding:2.4,lineColor:[200,214,205],lineWidth:.2}};
 doc.autoTable(Object.assign({},base,{startY:26,margin:{left:0,right:0},body:[[
  'Paciente: '+I.nombre,'Objetivo: '+(I.objetivo||'—'),'Peso: '+(I.peso?I.peso+' kg':'—'),'Altura: '+(I.altura/100).toFixed(2)+' m']],
  styles:Object.assign({},base.styles,{fillColor:C})}));
 doc.autoTable(Object.assign({},base,{startY:doc.lastAutoTable.finalY,margin:{left:0,right:0},body:[[
  'Kcal diarias (promedio): '+(I.kcal?I.kcal+' kcal':'—'),'IMC: '+(I.imc||'—'),'Aprobado el: '+I.aprobado,'Nutricionista: '+I.nutri]],
  styles:Object.assign({},base.styles,{fillColor:P})}));
 var head=[['COMIDA'].concat(I.dias.map(function(d){return d.toUpperCase()}))];
 var body=I.comidas.map(function(c){return [cap(c).toUpperCase()+'\n'+I.horarios[c]+' h'].concat(I.dias.map(function(d){return I.plan[d][c]||''}))});
 if(I.kcal)body.push(['TOTAL ESTIMADO'].concat(I.dias.map(function(d){var k=I.plan[d].kcal;return k?k+' kcal':'—'})));
 var last=body.length-1;
 doc.autoTable({startY:doc.lastAutoTable.finalY+4,margin:{left:10,right:10},head:head,body:body,theme:'grid',
  styles:{fontSize:8.8,cellPadding:3,textColor:[40,60,55],lineColor:[200,214,205],lineWidth:.25,valign:'middle',halign:'center'},
  headStyles:{fillColor:G,textColor:255,fontStyle:'bold',halign:'center'},
  columnStyles:{0:{cellWidth:27,fillColor:P,fontStyle:'bold',textColor:G}},
  didParseCell:function(h){if(I.kcal&&h.section==='body'&&h.row.index===last){h.cell.styles.fontStyle='bold';h.cell.styles.fillColor=C;h.cell.styles.textColor=G}}});
 var y=doc.internal.pageSize.getHeight()-9;doc.setFontSize(8);doc.setTextColor(110,125,120);
 doc.text('Plan elaborado con asistencia de IA y aprobado por el profesional el '+I.aprobado+'. No reemplaza la consulta con tu nutricionista.',10,y);
 return doc}
document.getElementById('pdf').onclick=function(){armarPdf().save('Plan-de-comidas-'+I.nombre.replace(/\s+/g,'-')+'.pdf')};
document.getElementById('imprimir').onclick=function(){var d=armarPdf();d.autoPrint();window.open(d.output('bloburl'),'_blank')};
</script>
<?php }
pie();
