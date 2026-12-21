<?php
session_start();
require_once 'conexion.php';

$error = '';
$mensaje_exito = '';
$error_db = '';
$tab_activa = $_GET['tab'] ?? 'citas';

if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    if (isset($_COOKIE['cookie_admin_logged']) && $_COOKIE['cookie_admin_logged'] === 'true') {
        $_SESSION['admin_logged'] = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password']) && !isset($_POST['accion'])) {
    $password_ingresada = trim($_POST['password'] ?? '');
    $password_correcta = '4321Mary';

    if ($password_ingresada === $password_correcta) {
        $_SESSION['admin_logged'] = true;
        setcookie('cookie_admin_logged', 'true', time() + (86400 * 30), "/");
        header("Location: admin.php");
        exit();
    } else {
        $error = 'Contraseña incorrecta. Intenta nuevamente.';
    }
}

if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true):
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Administradora - Mariana Nails Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
</head>
<body class="login-body">
    <div class="login-card-luxury">
        <div class="logo-container">
            <img src="Logo.png" alt="Mariana Nails Studio" class="brand-logo">
        </div>
        <p class="login-subtitle">Acceso Exclusivo - Administración</p>
        <?php if (!empty($error)): ?>
            <div style="background-color: #fdf2f2; border: 1px solid #f8d7da; color: #a94442; padding: 10px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 15px; text-align: center;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form action="admin.php" method="POST">
            <div class="form-group-luxury">
                <label for="password">Contraseña</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required>
                </div>
            </div>
            <button type="submit" class="btn-luxury">Ingresar al Panel</button>
        </form>
        <div style="text-align: center; margin-top: 20px;">
            <a href="index.php" style="color: var(--luxury-muted); text-decoration: none; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 5px;">
                <i class="fa-solid fa-arrow-left"></i> Volver al inicio
            </a>
        </div>
    </div>
</body>
</html>
<?php
exit();
endif;

if (isset($_GET['cambiar_estado']) && isset($_GET['id_cita'])) {
    $id_cita = intval($_GET['id_cita']);
    $accion = $_GET['cambiar_estado'];
    try {
        if ($accion === 'confirmar') {
            $stmtEstado = $pdo->prepare("UPDATE citas SET estado = 'Confirmada' WHERE id = :id_cita");
            $stmtEstado->execute(['id_cita' => $id_cita]);
        } elseif ($accion === 'rechazar') {
            $stmtRechazar = $pdo->prepare("UPDATE citas SET estado = 'Rechazada', rechazada_en = NOW() WHERE id = :id_cita");
            $stmtRechazar->execute(['id_cita' => $id_cita]);
        }
        header("Location: admin.php");
        exit();
    } catch (PDOException $e) {
        $error_db = "Error al procesar la cita: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'agendar_cita_manual') {
    $tab_activa = 'citas';
    $clienta_id_cita = intval($_POST['clienta_id'] ?? 0);
    $nombre_clienta_manual = trim($_POST['nombre_clienta_manual'] ?? '');
    $telefono_clienta_manual = trim($_POST['telefono_clienta_manual'] ?? '');
    $fnac_clienta_manual = trim($_POST['fnac_clienta_manual'] ?? '');
    $servicio_manual = trim($_POST['servicio_manual'] ?? '');
    $precio_manual = floatval($_POST['precio_manual'] ?? 0);
    $fecha_manual = trim($_POST['fecha_cita'] ?? date('Y-m-d'));
    $hora_manual = trim($_POST['hora_cita'] ?? '09:00');
    if ($hora_manual === '') {
        $hora_manual = '09:00';
    }
    if (strlen($hora_manual) === 5) {
        $hora_manual .= ':00';
    }

    if (($clienta_id_cita > 0 || $nombre_clienta_manual !== '') && $servicio_manual !== '' && $fecha_manual !== '') {
        try {
            $pdo->beginTransaction();

            $telClienta = 'No registrado';
            $nombreClientaConfirmado = $nombre_clienta_manual;

            if ($clienta_id_cita > 0) {
                $stmtClienta = $pdo->prepare("SELECT nombre, telefono FROM usuarios WHERE id = :id AND rol = 'clienta'");
                $stmtClienta->execute(['id' => $clienta_id_cita]);
                $filaClienta = $stmtClienta->fetch(PDO::FETCH_ASSOC);

                if ($filaClienta) {
                    $nombreClientaConfirmado = $filaClienta['nombre'];
                    $telClienta = !empty($filaClienta['telefono']) ? $filaClienta['telefono'] : 'No registrado';
                } else {
                    $clienta_id_cita = 0;
                }
            }

            if ($clienta_id_cita <= 0) {
                $stmtBuscar = $pdo->prepare("SELECT id, telefono FROM usuarios WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre)) AND rol = 'clienta' LIMIT 1");
                $stmtBuscar->execute(['nombre' => $nombre_clienta_manual]);
                $existente = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

                if ($existente) {
                    $clienta_id_cita = intval($existente['id']);
                    $telClienta = !empty($existente['telefono']) ? $existente['telefono'] : 'No registrado';
                } else {
                    $telClienta = $telefono_clienta_manual !== '' ? $telefono_clienta_manual : 'No registrado';
                    $fnacFinal = $fnac_clienta_manual !== '' ? $fnac_clienta_manual : '2000-01-01';

                    $stmtNueva = $pdo->prepare("
                        INSERT INTO usuarios (nombre, telefono, fnacimiento, rol)
                        VALUES (:nombre, :telefono, :fnac, 'clienta')
                        RETURNING id
                    ");
                    $stmtNueva->execute([
                        'nombre'   => $nombre_clienta_manual,
                        'telefono' => $telClienta,
                        'fnac'     => $fnacFinal
                    ]);
                    $clienta_id_cita = intval($stmtNueva->fetchColumn());
                }
            }

            $stmtCitaManual = $pdo->prepare("
                INSERT INTO citas (clienta_id, servicio, adicional, telefono, fecha_cita, hora, estado)
                VALUES (:clienta_id, :servicio, :adicional, :telefono, :fecha_cita, :hora, 'Confirmada')
            ");
            $stmtCitaManual->execute([
                'clienta_id' => $clienta_id_cita,
                'servicio'   => $servicio_manual,
                'adicional'  => $precio_manual,
                'telefono'   => $telClienta,
                'fecha_cita' => $fecha_manual,
                'hora'       => $hora_manual
            ]);

            $pdo->commit();
            $mensaje_exito = "¡Cita manual agendada para " . htmlspecialchars($nombreClientaConfirmado) . " — \"" . htmlspecialchars($servicio_manual) . "\" ($" . number_format($precio_manual, 2) . ")!";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_db = "Error al agendar la cita manual: " . $e->getMessage();
        }
    } else {
        $error_db = "Selecciona o escribe el nombre de la clienta, el servicio y la fecha.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_adicional') {
    $id_cita = intval($_POST['id_cita'] ?? 0);
    $adicional = floatval($_POST['adicional'] ?? 0);
    if ($id_cita > 0) {
        try {
            $stmtAdicional = $pdo->prepare("UPDATE citas SET adicional = :adicional WHERE id = :id_cita");
            $stmtAdicional->execute(['adicional' => $adicional, 'id_cita' => $id_cita]);
            $mensaje_exito = "¡Valor adicional actualizado correctamente!";
        } catch (PDOException $e) {
            $error_db = "Error al guardar el adicional: " . $e->getMessage();
        }
    }
}

// Eliminar individual
if (isset($_GET['eliminar_clienta'])) {
    $id_clienta = intval($_GET['eliminar_clienta']);
    try {
        $stmtDelCitas = $pdo->prepare("DELETE FROM citas WHERE clienta_id = :id_clienta");
        $stmtDelCitas->execute(['id_clienta' => $id_clienta]);
        $stmtDelClienta = $pdo->prepare("DELETE FROM usuarios WHERE id = :id_clienta AND rol = 'clienta'");
        $stmtDelClienta->execute(['id_clienta' => $id_clienta]);
        header("Location: admin.php?tab=clientas");
        exit();
    } catch (PDOException $e) {
        $error_db = "Error al eliminar la clienta: " . $e->getMessage();
    }
}

// Eliminar selección múltiple de clientas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_seleccionadas') {
    $ids_a_eliminar = $_POST['clientas_ids'] ?? [];
    $tab_activa = 'clientas';
    if (!empty($ids_a_eliminar) && is_array($ids_a_eliminar)) {
        try {
            $ids_a_eliminar = array_map('intval', $ids_a_eliminar);
            $placeholders = implode(',', array_fill(0, count($ids_a_eliminar), '?'));

            $stmtDelCitas = $pdo->prepare("DELETE FROM citas WHERE clienta_id IN ($placeholders)");
            $stmtDelCitas->execute($ids_a_eliminar);

            $stmtDelClientas = $pdo->prepare("DELETE FROM usuarios WHERE id IN ($placeholders) AND rol = 'clienta'");
            $stmtDelClientas->execute($ids_a_eliminar);

            header("Location: admin.php?tab=clientas");
            exit();
        } catch (PDOException $e) {
            $error_db = "Error al eliminar las clientas seleccionadas: " . $e->getMessage();
        }
    } else {
        $error_db = "Por favor selecciona al menos una clienta para eliminar.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear_clienta') {
    $tab_activa = 'clientas';
    $nuevo_nombre = trim($_POST['nuevo_nombre'] ?? '');
    $nuevo_telefono = trim($_POST['nuevo_telefono'] ?? '');
    $nueva_fnac = trim($_POST['nueva_fnac'] ?? '');
    $nuevo_servicio = trim($_POST['nuevo_servicio'] ?? '');
    $nuevo_precio_raw = trim($_POST['nuevo_precio'] ?? '');
    $nuevo_precio = ($nuevo_precio_raw !== '') ? floatval($nuevo_precio_raw) : 0.0;
    $nueva_fecha_cita = trim($_POST['nueva_fecha_cita'] ?? date('Y-m-d'));

    if (!empty($nuevo_nombre) && !empty($nueva_fnac)) {
        try {
            $pdo->beginTransaction();

            $stmtInsert = $pdo->prepare("
                INSERT INTO usuarios (nombre, telefono, fnacimiento, rol)
                VALUES (:nombre, :telefono, :fnac, 'clienta')
                RETURNING id
            ");
            $stmtInsert->execute([
                'nombre' => $nuevo_nombre,
                'telefono' => $nuevo_telefono !== '' ? $nuevo_telefono : 'No registrado',
                'fnac' => $nueva_fnac
            ]);
            $clienta_creada = $stmtInsert->fetch(PDO::FETCH_ASSOC);
            $nuevo_clienta_id = intval($clienta_creada['id']);

            if ($nuevo_servicio !== '') {
                $stmtCita = $pdo->prepare("
                    INSERT INTO citas (clienta_id, servicio, adicional, telefono, fecha_cita, hora, estado)
                    VALUES (:clienta_id, :servicio, :adicional, :telefono, :fecha_cita, :hora, 'Confirmada')
                ");
                $stmtCita->execute([
                    'clienta_id' => $nuevo_clienta_id,
                    'servicio' => $nuevo_servicio,
                    'adicional' => $nuevo_precio,
                    'telefono' => $nuevo_telefono !== '' ? $nuevo_telefono : 'No registrado',
                    'fecha_cita' => $nueva_fecha_cita !== '' ? $nueva_fecha_cita : date('Y-m-d'),
                    'hora' => '00:00:00'
                ]);
                $mensaje_exito = "¡Clienta registrada con su servicio \"" . htmlspecialchars($nuevo_servicio) . "\" ($" . number_format($nuevo_precio, 2) . ")!";
            } else {
                $mensaje_exito = "¡Clienta registrada exitosamente!";
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_db = "Error al registrar la clienta: " . $e->getMessage();
        }
    } else {
        $error_db = "Por favor completa nombre y fecha de nacimiento.";
    }
}

try {
    $stmtClientas = $pdo->query("SELECT * FROM usuarios WHERE rol = 'clienta' ORDER BY id DESC");
    $clientas = $stmtClientas->fetchAll(PDO::FETCH_ASSOC);

    $stmtCitas = $pdo->query("
        SELECT c.*, u.nombre as nombre_clienta, u.telefono as telefono_clienta, s.nombre as nombre_servicio, s.precio as precio_servicio 
        FROM citas c 
        JOIN usuarios u ON c.clienta_id = u.id 
        LEFT JOIN servicios s ON c.servicio_id = s.id 
        WHERE c.estado != 'Rechazada'
        ORDER BY c.fecha_cita DESC
    ");
    $citas = $stmtCitas->fetchAll(PDO::FETCH_ASSOC);

    $stmtPreciosFijos = $pdo->query("SELECT nombre, precio FROM servicios");
    $precios_catalogo = [];
    while ($row = $stmtPreciosFijos->fetch(PDO::FETCH_ASSOC)) {
        $precios_catalogo[strtolower(trim($row['nombre']))] = floatval($row['precio']);
    }
} catch (PDOException $e) {
    $error_db = "Error al cargar la base de datos: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda & Panel - Mariana Nails Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <style>
        .btn-accion-aceptar { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; padding: 5px 10px; border-radius: 4px; font-size: 0.75rem; text-decoration: none; font-weight: 600; display: inline-block; margin-right: 4px; }
        .btn-accion-aceptar:hover { background-color: #badbcc; }
        .btn-accion-rechazar { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; padding: 5px 10px; border-radius: 4px; font-size: 0.75rem; text-decoration: none; font-weight: 600; display: inline-block; }
        .btn-accion-rechazar:hover { background-color: #f5c2c7; }
        .badge-estado { padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; display: inline-block; }
        .estado-pendiente { background-color: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
        .estado-confirmada { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
    </style>
</head>
<body class="login-body agenda-body-align">
    <div class="agenda-container" style="max-width: 1100px; width: 100%;">
        <div class="agenda-header">
            <div>
                <h2 class="agenda-title">Agenda & Directorio 👑</h2>
                <p class="agenda-subtitle-text">Mariana Nails Studio - Panel de Control Exclusivo</p>
            </div>
            <a href="logout.php" class="logout-link" style="padding: 8px 14px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; color: #ef4444; text-decoration: none; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 5px;">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> Salir
            </a>
        </div>

        <div class="nav-admin-menu">
            <a href="admin.php" class="nav-btn active"><i class="fa-solid fa-calendar-days"></i> Agenda y Clientas</a>
            <a href="Admin_servicios.php" class="nav-btn"><i class="fa-solid fa-sliders"></i> Gestionar Servicios</a>
            <a href="finanzas.php" class="nav-btn"><i class="fa-solid fa-wallet"></i> Control Financiero</a>
        </div>

        <?php if (!empty($error_db)): ?>
            <div style="background-color: #fdf2f2; border: 1px solid #f8d7da; color: #a94442; padding: 10px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 15px;"><?php echo htmlspecialchars($error_db); ?></div>
        <?php endif; ?>

        <?php if (!empty($mensaje_exito)): ?>
            <div style="background-color: #e2fef0; border: 1px solid #b7ebcc; color: #0f5132; padding: 10px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 15px;"><?php echo htmlspecialchars($mensaje_exito); ?></div>
        <?php endif; ?>

        <div class="agenda-tabs">
            <button id="btn-tab-citas" class="tab-btn <?php echo $tab_activa !== 'clientas' ? 'active' : ''; ?>" onclick="switchTab(event, 'citas-section')"><i class="fa-solid fa-calendar-days"></i> Agenda de Citas</button>
            <button id="btn-tab-clientas" class="tab-btn <?php echo $tab_activa === 'clientas' ? 'active' : ''; ?>" onclick="switchTab(event, 'clientas-section')"><i class="fa-solid fa-users"></i> Directorio de Clientas</button>
        </div>

        <div id="citas-section" class="tab-content <?php echo $tab_activa !== 'clientas' ? 'active' : ''; ?>">
            <div class="section-flex-header">
                <h3 class="section-title">Próximos Turnos Agendados</h3>
                <span class="section-hint">Agenda manual (clienta existente o nueva), estados y valores adicionales</span>
            </div>

            <!-- Formulario para Agendar Cita Manual (con opción de clienta nueva) -->
            <div style="background: #faf7f2; padding: 15px 20px; border-radius: 8px; border: 1px solid var(--luxury-border); margin-bottom: 20px;">
                <form action="admin.php" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; align-items: end;">
                    <input type="hidden" name="accion" value="agendar_cita_manual">
                    <input type="hidden" id="clienta_id_hidden" name="clienta_id" value="">

                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Clienta (selecciona o escribe nueva) *</label>
                        <input type="text" id="nombre_clienta_manual" name="nombre_clienta_manual" list="lista_clientas" placeholder="Ej. Camila Gómez o elige de la lista" required oninput="syncClientaId(this.value)" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                        <datalist id="lista_clientas">
                            <?php foreach ($clientas as $c): ?>
                                <option data-id="<?php echo $c['id']; ?>" value="<?php echo htmlspecialchars($c['nombre']); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Teléfono (si es nueva)</label>
                        <input type="tel" name="telefono_clienta_manual" placeholder="Ej. 3001234567" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Cumpleaños (opcional)</label>
                        <input type="date" name="fnac_clienta_manual" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Servicio *</label>
                        <input type="text" name="servicio_manual" placeholder="Ej. Press on / Semi" required style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Precio ($)</label>
                        <input type="number" step="0.01" min="0" name="precio_manual" placeholder="0.00" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Fecha *</label>
                        <input type="date" name="fecha_cita" value="<?php echo date('Y-m-d'); ?>" required style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Hora</label>
                        <input type="time" name="hora_cita" value="09:00" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; background: #fff; box-sizing: border-box;">
                    </div>

                    <div>
                        <button type="submit" class="btn-luxury" style="width: 100%; padding: 9px 14px; font-size: 0.85rem;">
                            <i class="fa-solid fa-calendar-plus"></i> Agendar
                        </button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="luxury-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Clienta</th>
                            <th>Teléfono</th>
                            <th>Servicio Solicitado</th>
                            <th>Precio Servicio</th>
                            <th>Adicional ($)</th>
                            <th>Total ($)</th>
                            <th>Fecha y Hora</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($citas)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center; color: var(--luxury-muted); padding: 20px;">No hay citas agendadas todavía.</td>
                            </tr>
                        <?php else: ?>
                            <?php
                                $i = 1;
                                foreach ($citas as $cita):
                                    $estadoActual = $cita['estado'] ?? 'Pendiente';
                                    $claseEstado = (strtolower($estadoActual) === 'confirmada') ? 'estado-confirmada' : 'estado-pendiente';

                                    $nombreServicioMostrar = $cita['nombre_servicio'] ?? ($cita['servicio'] ?? 'Servicio');

                                    $precioBase = floatval($cita['precio_servicio'] ?? 0);
                                    if ($precioBase <= 0) {
                                        $nombreKey = strtolower(trim($nombreServicioMostrar));
                                        if (isset($precios_catalogo[$nombreKey])) {
                                            $precioBase = $precios_catalogo[$nombreKey];
                                        }
                                    }

                                    $adicionalVal = floatval($cita['adicional'] ?? 0);
                                    $totalCita = $precioBase + $adicionalVal;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($cita['nombre_clienta']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cita['telefono_clienta'] ?? 'No registrado'); ?></td>
                                    <td><?php echo htmlspecialchars($nombreServicioMostrar); ?></td>
                                    <td>$<?php echo number_format($precioBase, 2); ?></td>
                                    <td>
                                        <form action="admin.php" method="POST" style="display: flex; gap: 4px; align-items: center;">
                                            <input type="hidden" name="accion" value="guardar_adicional">
                                            <input type="hidden" name="id_cita" value="<?php echo $cita['id']; ?>">
                                            <input type="number" step="0.01" name="adicional" value="<?php echo htmlspecialchars($cita['adicional'] ?? 0); ?>" placeholder="0.00" style="width: 80px; padding: 4px; border: 1px solid var(--luxury-border); border-radius: 4px; font-size: 0.8rem;">
                                            <button type="submit" style="background: var(--luxury-gold, #c5a059); color: white; border: none; padding: 5px 8px; border-radius: 4px; cursor: pointer; font-size: 0.75rem;" title="Guardar adicional"><i class="fa-solid fa-floppy-disk"></i></button>
                                        </form>
                                    </td>
                                    <td><strong>$<?php echo number_format($totalCita, 2); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cita['fecha_cita'] . (!empty($cita['hora']) ? ' ' . substr($cita['hora'], 0, 5) : '')); ?></td>
                                    <td>
                                        <span class="badge-estado <?php echo $claseEstado; ?>">
                                            <?php echo htmlspecialchars($estadoActual); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                            <a href="admin.php?cambiar_estado=confirmar&id_cita=<?php echo $cita['id']; ?>" class="btn-accion-aceptar" title="Aceptar cita">
                                                <i class="fa-solid fa-check"></i>
                                            </a>
                                            <a href="admin.php?cambiar_estado=rechazar&id_cita=<?php echo $cita['id']; ?>" class="btn-accion-rechazar" title="Rechazar cita" onclick="return confirm('¿Estás segura de rechazar este turno?');">
                                                <i class="fa-solid fa-xmark"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="clientas-section" class="tab-content <?php echo $tab_activa === 'clientas' ? 'active' : ''; ?>">
            <div class="section-flex-header">
                <h3 class="section-title">Registro de Clientas</h3>
                <span class="section-hint">Datos de acceso, servicio manual y precio</span>
            </div>

            <div style="background: #faf7f2; padding: 15px 20px; border-radius: 8px; border: 1px solid var(--luxury-border); margin-bottom: 20px;">
                <form action="admin.php?tab=clientas" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; align-items: end;">
                    <input type="hidden" name="accion" value="crear_clienta">
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Nombre Completo *</label>
                        <input type="text" name="nuevo_nombre" placeholder="Ej. Andrea Pérez" required style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Teléfono</label>
                        <input type="tel" name="nuevo_telefono" placeholder="Ej. 3001234567" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Fecha de Nacimiento *</label>
                        <input type="date" name="nueva_fnac" required style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Servicio (opcional)</label>
                        <input type="text" name="nuevo_servicio" placeholder="Ej. Semi-permanente" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Precio ($)</label>
                        <input type="number" step="0.01" min="0" name="nuevo_precio" placeholder="0.00" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; color: var(--luxury-muted); margin-bottom: 5px;">Fecha Cita</label>
                        <input type="date" name="nueva_fecha_cita" value="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 8px; border: 1px solid var(--luxury-border); border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                    <div style="grid-column: 1 / -1; display: flex; justify-content: flex-end; margin-top: 4px;">
                        <button type="submit" class="btn-luxury" style="padding: 9px 18px; font-size: 0.85rem;"><i class="fa-solid fa-user-plus"></i> Guardar Clienta</button>
                    </div>
                </form>
            </div>

            <!-- Formulario de eliminación múltiple -->
            <form action="admin.php?tab=clientas" method="POST" onsubmit="return confirm('¿Estás segura de eliminar las clientas seleccionadas?');">
                <input type="hidden" name="accion" value="eliminar_seleccionadas">

                <div style="margin-bottom: 15px; display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn-accion-rechazar" style="padding: 8px 12px; cursor: pointer; font-size: 0.85rem;">
                        <i class="fa-solid fa-trash-can"></i> Eliminar seleccionadas
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="luxury-table">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">
                                    <input type="checkbox" id="seleccionar-todas" onclick="toggleSelectAll(this)" style="cursor: pointer;">
                                </th>
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Teléfono</th>
                                <th>Fecha de Nacimiento</th>
                                <th>Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clientas)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--luxury-muted); padding: 20px;">No hay clientas registradas todavía.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clientas as $c): ?>
                                    <tr>
                                        <td style="text-align: center;">
                                            <input type="checkbox" name="clientas_ids[]" value="<?php echo $c['id']; ?>" class="checkbox-clienta" style="cursor: pointer;">
                                        </td>
                                        <td><?php echo htmlspecialchars($c['id']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($c['nombre']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($c['telefono'] ?? 'No registrado'); ?></td>
                                        <td><?php echo htmlspecialchars($c['fnacimiento']); ?></td>
                                        <td><?php echo htmlspecialchars($c['creado_en'] ?? $c['creado_at'] ?? 'Sin fecha'); ?></td>
                                        <td>
                                            <a href="admin.php?eliminar_clienta=<?php echo $c['id']; ?>" class="btn-accion-rechazar" title="Eliminar clienta" onclick="return confirm('¿Estás segura de eliminar a esta clienta?');">
                                                <i class="fa-solid fa-trash"></i> Eliminar
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(evt, sectionId) {
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.classList.remove('active'));
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');
            evt.currentTarget.classList.add('active');
        }

        function toggleSelectAll(source) {
            const checkboxes = document.querySelectorAll('.checkbox-clienta');
            checkboxes.forEach(cb => cb.checked = source.checked);
        }

        function syncClientaId(valor) {
            const hiddenInput = document.getElementById('clienta_id_hidden');
            const options = document.querySelectorAll('#lista_clientas option');
            const normalizado = valor.trim().toLowerCase();
            let matchId = '';

            options.forEach(opt => {
                if (opt.value.trim().toLowerCase() === normalizado) {
                    matchId = opt.getAttribute('data-id') || '';
                }
            });

            hiddenInput.value = matchId;
        }
    </script>
</body>
</html>
