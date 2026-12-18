<?php
session_start();
require __DIR__ . '/../conexion.php';
date_default_timezone_set('America/Guayaquil');
$_SESSION['token'] ??= bin2hex(random_bytes(24));

function texto($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$tablas = [
    'Destinos' => 'destino_id',
    'Turistas' => 'turista_id',
    'Reservas' => 'reserva_id'
];
$tabla = $_GET['tabla'] ?? 'Destinos';
if (!isset($tablas[$tabla])) {
    exit('Sección inválida');
}
$clave = $tablas[$tabla];
$id = (int)($_GET['editar'] ?? 0);
$datos = [];
$error = '';

if ($id) {
    $consulta = $db->prepare("SELECT * FROM $tabla WHERE $clave = ?");
    $consulta->execute([$id]);
    $datos = $consulta->fetch();
    if (!$datos) {
        exit('Registro inexistente');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        exit('Solicitud inválida');
    }
    try {
        if (isset($_POST['eliminar'])) {
            $consulta = $db->prepare("DELETE FROM $tabla WHERE $clave = ?");
            $consulta->execute([(int)$_POST['eliminar']]);
        } else {
            $datos = array_map('trim', $_POST);
            $nombre = $datos['nombre'] ?? '';
            if ($tabla === 'Destinos') {
                $costo = $datos['costo'] ?? '';
                if (!preg_match('/^[0-9]{1,9}([.][0-9]{1,2})?$/D', $costo)) {
                    throw new Exception('Ingrese un costo válido con hasta dos decimales.');
                }
                $valores = [$nombre, $datos['pais'] ?? '', $datos['descripcion'] ?? '', $costo];
                $sql = $id
                    ? "UPDATE Destinos SET nombre=?, pais=?, descripcion=?, costo=? WHERE destino_id=?"
                    : "INSERT INTO Destinos(nombre,pais,descripcion,costo) VALUES(?,?,?,?)";
            } elseif ($tabla === 'Turistas') {
                $email = $datos['email'] ?? '';
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Revise el correo electrónico.');
                }
                $valores = [$nombre, $datos['apellido'] ?? '', $email, $datos['telefono'] ?? ''];
                $sql = $id
                    ? "UPDATE Turistas SET nombre=?, apellido=?, email=?, telefono=? WHERE turista_id=?"
                    : "INSERT INTO Turistas(nombre,apellido,email,telefono) VALUES(?,?,?,?)";
            } else {
                $fecha = $datos['fecha_viaje'] ?? '';
                $dia = DateTime::createFromFormat('Y-m-d', $fecha);
                if (!$dia || $dia->format('Y-m-d') !== $fecha || $fecha < date('Y-m-d')) {
                    throw new Exception('Elija una fecha válida desde hoy.');
                }
                $valores = [$datos['destino_id'] ?? '', $datos['turista_id'] ?? '', $fecha];
                $sql = $id
                    ? "UPDATE Reservas SET destino_id=?, turista_id=?, fecha_viaje=? WHERE reserva_id=?"
                    : "INSERT INTO Reservas(destino_id,turista_id,fecha_viaje) VALUES(?,?,?)";
            }
            if (in_array('', $valores, true)) {
                throw new Exception('Complete todos los campos.');
            }
            if ($id) {
                $valores[] = $id;
            }
            $consulta = $db->prepare($sql);
            $consulta->execute($valores);
        }
        header("Location: ?tabla=$tabla");
        exit;
    } catch (PDOException $e) {
        if (isset($_POST['eliminar'])) {
            $error = 'No se puede eliminar un registro con reservas asociadas.';
        } elseif ($tabla === 'Turistas') {
            $error = 'El correo ya está registrado.';
        } else {
            $error = 'Revise los datos y compruebe que la reserva no esté repetida.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$campos = [
    'Destinos' => ['nombre'=>'Nombre', 'pais'=>'País', 'descripcion'=>'Descripción', 'costo'=>'Costo (USD)'],
    'Turistas' => ['nombre'=>'Nombre', 'apellido'=>'Apellido', 'email'=>'Correo', 'telefono'=>'Teléfono'],
    'Reservas' => ['destino'=>'Destino', 'turista'=>'Turista', 'fecha_viaje'=>'Fecha de viaje', 'costo'=>'Costo (USD)']
];
$sql = "SELECT * FROM $tabla ORDER BY $clave DESC";
if ($tabla === 'Reservas') {
    $destinos = $db->query("SELECT * FROM Destinos ORDER BY nombre")->fetchAll();
    $turistas = $db->query("SELECT * FROM Turistas ORDER BY apellido")->fetchAll();
    $sql = "SELECT r.reserva_id, CONCAT(d.nombre, ', ', d.pais) AS destino,
            CONCAT(t.nombre, ' ', t.apellido) AS turista, r.fecha_viaje, d.costo
            FROM Reservas r
            JOIN Destinos d ON d.destino_id = r.destino_id
            JOIN Turistas t ON t.turista_id = r.turista_id
            ORDER BY r.fecha_viaje";
}
$filas = $db->query($sql)->fetchAll();
$tipos = ['email'=>'email', 'telefono'=>'tel', 'costo'=>'number'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tabla ?> | Gestión de viajes</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <h1>Gestión de viajes</h1>
    <nav>
        <?php foreach ($tablas as $nombreTabla => $campoId): ?>
            <a href="?tabla=<?= $nombreTabla ?>" class="<?= $tabla === $nombreTabla ? 'activo' : '' ?>"><?= $nombreTabla ?></a>
        <?php endforeach ?>
    </nav>
</header>
<main>
    <h2><?= $tabla ?></h2>
    <?php if ($error): ?><p role="alert"><?= texto($error) ?></p><?php endif ?>
    <?php if ($tabla === 'Reservas' && (!$destinos || !$turistas)): ?>
        <p>Para reservar se necesita al menos un destino y un turista.</p>
    <?php else: ?>
    <form method="post" class="registro">
        <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
        <?php if ($tabla === 'Reservas'): ?>
            <label>Destino
                <select name="destino_id" required>
                    <option value="">Elegir destino</option>
                    <?php foreach ($destinos as $d): ?>
                        <option value="<?= $d['destino_id'] ?>" <?= ($datos['destino_id'] ?? '') == $d['destino_id'] ? 'selected' : '' ?>>
                            <?= texto($d['nombre'] . ', ' . $d['pais']) ?> · $<?= number_format($d['costo'], 2) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Turista
                <select name="turista_id" required>
                    <option value="">Elegir turista</option>
                    <?php foreach ($turistas as $t): ?>
                        <option value="<?= $t['turista_id'] ?>" <?= ($datos['turista_id'] ?? '') == $t['turista_id'] ? 'selected' : '' ?>>
                            <?= texto($t['nombre'] . ' ' . $t['apellido'] . ' · ' . $t['email']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Fecha de viaje
                <input type="date" name="fecha_viaje" min="<?= date('Y-m-d') ?>" value="<?= texto($datos['fecha_viaje'] ?? '') ?>" required>
            </label>
        <?php else: ?>
            <?php foreach ($campos[$tabla] as $campo => $titulo): ?>
                <label><?= $titulo ?>
                    <input type="<?= $tipos[$campo] ?? 'text' ?>" name="<?= $campo ?>"
                        value="<?= texto($datos[$campo] ?? '') ?>"
                        <?= $campo === 'costo' ? 'min="0" step="0.01"' : '' ?> required>
                </label>
            <?php endforeach ?>
        <?php endif ?>
        <button><?= $id ? 'Actualizar' : 'Guardar' ?></button>
        <?php if ($id): ?><a href="?tabla=<?= $tabla ?>">Cancelar</a><?php endif ?>
    </form>
    <?php endif ?>
    <section>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <?php foreach ($campos[$tabla] as $titulo): ?><th><?= $titulo ?></th><?php endforeach ?>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($filas as $fila): ?>
                <tr>
                    <td><?= $fila[$clave] ?></td>
                    <?php foreach ($campos[$tabla] as $campo => $titulo): ?>
                        <td><?= $campo === 'costo' ? number_format($fila[$campo], 2) : texto($fila[$campo]) ?></td>
                    <?php endforeach ?>
                    <td>
                        <form method="post" action="?tabla=<?= $tabla ?>" onsubmit="return confirm('¿Eliminar este registro?')">
                            <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
                            <a href="?tabla=<?= $tabla ?>&amp;editar=<?= $fila[$clave] ?>">Editar</a>
                            <button name="eliminar" value="<?= $fila[$clave] ?>">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$filas): ?><tr><td colspan="6">Sin registros</td></tr><?php endif ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
