<?php
// ---- Simple PHP + PostgreSQL Todo API ----
// Model: (id SERIAL, text VARCHAR(255), datetime TIMESTAMP)

// Environment-driven config (works in containers/K8s)
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_NAME = getenv('DB_NAME') ?: 'todos';
$DB_USER = getenv('DB_USER') ?: 'postgres';
$DB_PASSWORD = getenv('DB_PASSWORD') ?: 'postgres';
$DB_PORT = getenv('DB_PORT') ?: '5432';

header('Content-Type: application/json');

// Connect
$conn = @pg_connect("host=$DB_HOST dbname=$DB_NAME user=$DB_USER password=$DB_PASSWORD port=$DB_PORT");
if (!$conn) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// Read JSON body (for POST/PUT)
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if ($raw && $input === null && json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid JSON"]);
    exit;
}

// Parse URL path
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Helper: respond with single row or 404
function respond_row_or_404($result) {
    if (!$result) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed"]);
        return;
    }
    $row = pg_fetch_assoc($result);
    if (!$row) {
        http_response_code(404);
        echo json_encode(["error" => "Not found"]);
        return;
    }
    echo json_encode($row);
}

// ---- Migration endpoint ----
if ($path === '/migrate' && $method === 'GET') {
    $v = $_GET['v'] ?? null;
    if (!$v) {
        http_response_code(400);
        echo json_encode(["error" => "Missing version parameter"]);
        exit;
    }

    switch ($v) {
        case '1':
            $sql = "CREATE TABLE IF NOT EXISTS todos (
                        id SERIAL PRIMARY KEY,
                        text VARCHAR(255) NOT NULL,
                        datetime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    )";
            $res = pg_query($conn, $sql);
            if ($res) {
                echo json_encode(["status" => "Migration v1 applied"]);
            } else {
                http_response_code(500);
                echo json_encode(["error" => "Migration failed"]);
            }
            exit;
        default:
            http_response_code(400);
            echo json_encode(["error" => "Unknown migration version"]);
            exit;
    }
}

// ---- API endpoints ----
switch ($method) {
    // CREATE
    case 'POST':
        $text = $input['text'] ?? null;
        $datetime = $input['datetime'] ?? null;
        if (!$text || !$datetime) {
            http_response_code(400);
            echo json_encode(["error" => "Missing 'text' or 'datetime'"]);
            break;
        }
        $res = pg_query_params(
            $conn,
            "INSERT INTO todos (text, datetime) VALUES ($1, $2) RETURNING id, text, datetime",
            [$text, $datetime]
        );
        respond_row_or_404($res);
        break;

    // READ
    case 'GET':
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $res = pg_query_params($conn, "SELECT id, text, datetime FROM todos WHERE id=$1", [$id]);
            respond_row_or_404($res);
        } else {
            $res = pg_query($conn, "SELECT id, text, datetime FROM todos ORDER BY id");
            if (!$res) {
                http_response_code(500);
                echo json_encode(["error" => "Query failed"]);
                break;
            }
            $rows = pg_fetch_all($res);
            echo json_encode($rows ?: []);
        }
        break;

    // UPDATE
    case 'PUT':
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(["error" => "Missing 'id' query parameter"]);
            break;
        }
        $id = $_GET['id'];
        $text = $input['text'] ?? null;
        $datetime = $input['datetime'] ?? null;
        if (!$text || !$datetime) {
            http_response_code(400);
            echo json_encode(["error" => "Missing 'text' or 'datetime'"]);
            break;
        }
        $res = pg_query_params(
            $conn,
            "UPDATE todos SET text=$1, datetime=$2 WHERE id=$3 RETURNING id, text, datetime",
            [$text, $datetime, $id]
        );
        respond_row_or_404($res);
        break;

    // DELETE
    case 'DELETE':
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(["error" => "Missing 'id' query parameter"]);
            break;
        }
        $id = $_GET['id'];
        $res = pg_query_params(
            $conn,
            "DELETE FROM todos WHERE id=$1 RETURNING id, text, datetime",
            [$id]
        );
        respond_row_or_404($res);
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
}
