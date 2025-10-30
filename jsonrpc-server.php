<?php
require_once 'Database.php';

function listarClientes($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->query("SELECT * FROM clientes ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function crearCliente($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $sql = "INSERT INTO clientes (nombre, correo) VALUES (:nombre, :correo) RETURNING *";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['nombre' => $params['nombre'], 'correo' => $params['correo']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function actualizarCliente($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $sql = "UPDATE clientes SET nombre = :nombre, correo = :correo WHERE id = :id RETURNING *";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'id' => $params['id'],
        'nombre' => $params['nombre'],
        'correo' => $params['correo']
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function eliminarCliente($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $sql = "DELETE FROM clientes WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $params['id']]);
    return "Cliente con ID " . $params['id'] . " eliminado";
}

header('Content-Type: application/json');

$raw_body = file_get_contents('php://input');
$request = json_decode($raw_body, true);

if (!$request || !isset($request['method']) || !isset($request['id']) || $request['jsonrpc'] !== '2.0') {
    echo json_encode([
        'jsonrpc' => '2.0',
        'error' => ['code' => -32600, 'message' => 'Invalid Request'],
        'id' => null
    ]);
    exit;
}

$method = $request['method'];
$params = $request['params'] ?? [];
$request_id = $request['id'];

$callable_methods = [
    'listarClientes' => 'listarClientes',
    'crearCliente' => 'crearCliente',
    'actualizarCliente' => 'actualizarCliente',
    'eliminarCliente' => 'eliminarCliente'
];

if (is_callable($callable_methods[$method])) {
    try {
        $result = $callable_methods[$method]($params);
        
        echo json_encode([
            'jsonrpc' => '2.0',
            'result' => $result,
            'id' => $request_id
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'jsonrpc' => '2.0',
            'error' => ['code' => -32000, 'message' => $e->getMessage()],
            'id' => $request_id
        ]);
    }
} else {
    echo json_encode([
        'jsonrpc' => '2.0',
        'error' => ['code' => -32601, 'message' => 'Method not found'],
        'id' => $request_id
    ]);
}
?>

