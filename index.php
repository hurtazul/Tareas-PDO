<?php
    require_once 'src/Tarea.php';
    require_once 'src/TareaUrgente.php';
    require_once 'src/TareaConFecha.php';
    require_once 'src/Almacen.php';
    require_once 'src/AlmacenJson.php';
    require_once 'src/AlmacenCsv.php';
    require_once 'src/AlmacenPdo.php';

    // Mejora 3: para cambiar el almacen basta con cambiar esta linea
    // $almacen = new AlmacenJson('tareas.json');
    // $almacen = new AlmacenCsv('tareas.csv');
    $almacen = new AlmacenPdo('localhost:8889', 'tareas', 'root', 'root');
    $tareas = $almacen->cargar();
    $mensaje = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        $fecha = $_POST['fecha'] ?? '';
       
        if ($accion === 'nueva') {
            $texto = trim($_POST['texto'] ?? '');
            if ($texto === '') {
                $mensaje = "Escribe el texto de la tarea";
            } else {
                $nuevoId = 1;
                foreach ($tareas as $tarea) {
                    if($tarea->getId() >= $nuevoId){
                        $nuevoId = $tarea->getId() + 1;
                    }
                }
                if (isset($_POST['urgente'])) {
                    $tareas [] = new TareaUrgente($nuevoId, $texto);
                // Mejora 2: Definimos la Tarea Urgente
                } elseif ($fecha !== ''){
                    $tareas[] = new TareaConFecha($nuevoId, $texto, $fecha);
                } else {
                    $tareas [] = new Tarea($nuevoId, $texto);
                }
                $almacen->guardar($tareas);
                $mensaje = "Tarea añadida";
            }
        }

        if ($accion === 'completar'){
            $id = (int) $_POST['id'];
            foreach ($tareas as $tarea){
                if ($tarea->getId() === $id) {
                    $tarea->marcarHecha();
                }
            }
            $almacen->guardar($tareas);
            $mensaje = 'Tarea completada';
        }

        if ($accion === 'borrar'){
            $id = (int) $_POST['id'];
            $restantes = [];
            foreach ($tareas as $tarea) {
                if ($tarea->getId() !== $id) {
                    $restantes [] = $tarea;
                }
            }
            $tareas = $restantes;
            $almacen->guardar($tareas);
            $mensaje = 'Tarea borrada';
        }
    }

    // Mejora 1: contadores y filtro
    $pendientes = 0;
    $hechas = 0;
    foreach ($tareas as $tarea) {
        if ($tarea->estaHecha()) {
            $hechas++;
        } else {
            $pendientes++;
        }
    }

    $filtro = $_GET['filtro'] ?? 'todas';
    $visibles = [];
    foreach ($tareas as $tarea) {
        if ($filtro === 'pendientes' && $tarea->estaHecha()) {
            continue;
        }
        if ($filtro === 'hechas' && !$tarea->estaHecha()) {
            continue;
        }
        $visibles [] = $tarea;
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 2rem auto; }
        li { margin: .5rem 0; }
        .hecha { text-decoration: line-through; color: gray; }
        .urgente { color: #b00; font-weight: bold; }
        form.inline { display: inline; }
    </style>
    <title>Lista de Tareas</title>
</head>
<body>
    <h1>Lista de Tareas</h1>

    <?php if ($mensaje !== ''): ?>
        <p><?= htmlspecialchars($mensaje) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="accion" value="nueva">
        <input type="text" name="texto" placeholder="Nueva tarea">
        <label><input type="checkbox" name="urgente">Urgente</label>
        <input type="date" name="fecha">
        <button type="submit">Añadir</button>
    </form>
    <p>
        <a href="?filtro=todas">Todas (<?= count($tareas) ?>)</a>
        <a href="?filtro=pendientes">Pendientes (<?= $pendientes ?>)</a>
        <a href="?filtro=hechas">Hechas (<?= $hechas ?>)</a>
    </p>
    <ul>
        <?php foreach ($visibles as $tarea):?>
            <li>
                <span class="<?= $tarea->estaHecha() ? 'hecha' : ''?> 
                    <?= $tarea->getTipo()  === 'urgente' ? 'urgente': ''?>">
                    <?= htmlspecialchars ($tarea->getEtiqueta()) ?>
                </span>
                <?php if (!$tarea->estaHecha()): ?>
                    <form method="post" class="inline">
                        <input type="hidden" name="accion" value="completar">
                        <input type="hidden" name="id" value="<?= $tarea->getId() ?>">
                        <button type="submit">Hecha</button>
                    </form>
                <?php endif; ?>
                <form method="post" class="inline">
                    <input type="hidden" name="accion" value="borrar">
                    <input type="hidden" name="id" value="<?= $tarea->getId() ?>">
                    <button type="submit">Borrar</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>