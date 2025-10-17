<?php
// Simple PHP + SQLite API for XAMPP deployment
// Place this file in the same folder as index.html and admin.html

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$dbPath = __DIR__ . DIRECTORY_SEPARATOR . 'martigame.sqlite';

function getDb($dbPath) {
    $init = !file_exists($dbPath);
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON');
    // Ensure tables
    $db->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        age INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS questions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        question TEXT NOT NULL,
        answers TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS game_results (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        score INTEGER,
        correct_answers INTEGER,
        wrong_answers INTEGER,
        accuracy REAL,
        time_taken INTEGER,
        difficulty TEXT,
        played_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users (id)
    )');

    // Seed if empty
    $count = (int)$db->query('SELECT COUNT(*) FROM questions')->fetchColumn();
    if ($count === 0) {
        $defaults = [
            ['¿En qué año nació José Martí?', [
                ['text' => '1853', 'correct' => true], ['text' => '1845', 'correct' => false], ['text' => '1860', 'correct' => false], ['text' => '1830', 'correct' => false]
            ]],
            ['¿Cuál es una de las obras más conocidas de José Martí?', [
                ['text' => 'Versos Sencillos', 'correct' => true], ['text' => 'Cien años de soledad', 'correct' => false], ['text' => 'Don Quijote', 'correct' => false], ['text' => 'La Odisea', 'correct' => false]
            ]],
            ['¿En qué país murió José Martí?', [
                ['text' => 'Cuba', 'correct' => true], ['text' => 'España', 'correct' => false], ['text' => 'México', 'correct' => false], ['text' => 'Estados Unidos', 'correct' => false]
            ]],
            ['¿Qué profesión tenía José Martí además de ser escritor?', [
                ['text' => 'Abogado', 'correct' => true], ['text' => 'Médico', 'correct' => false], ['text' => 'Ingeniero', 'correct' => false], ['text' => 'Carpintero', 'correct' => false]
            ]],
            ['¿Cómo se llama el periódico fundado por José Martí?', [
                ['text' => 'Patria', 'correct' => true], ['text' => 'La Nación', 'correct' => false], ['text' => 'El Mundo', 'correct' => false], ['text' => 'La Prensa', 'correct' => false]
            ]],
            ['¿En qué ciudad nació José Martí?', [
                ['text' => 'La Habana', 'correct' => true], ['text' => 'Santiago de Cuba', 'correct' => false], ['text' => 'Camagüey', 'correct' => false], ['text' => 'Matanzas', 'correct' => false]
            ]],
            ["¿Qué poema de José Martí comienza con 'Yo soy un hombre sincero'?", [
                ['text' => 'Versos Sencillos', 'correct' => true], ['text' => 'Ismaelillo', 'correct' => false], ['text' => 'Nuestra América', 'correct' => false], ['text' => 'La Edad de Oro', 'correct' => false]
            ]],
            ['¿Qué obra de José Martí está dirigida a los niños?', [
                ['text' => 'La Edad de Oro', 'correct' => true], ['text' => 'Versos Libres', 'correct' => false], ['text' => 'Nuestra América', 'correct' => false], ['text' => 'Ismaelillo', 'correct' => false]
            ]],
            ['¿En qué batalla murió José Martí?', [
                ['text' => 'Batalla de Dos Ríos', 'correct' => true], ['text' => 'Batalla de Yara', 'correct' => false], ['text' => 'Batalla de Bayamo', 'correct' => false], ['text' => 'Batalla de Santa Clara', 'correct' => false]
            ]],
            ['¿Qué ideología política defendía José Martí?', [
                ['text' => 'Independentismo', 'correct' => true], ['text' => 'Monarquismo', 'correct' => false], ['text' => 'Comunismo', 'correct' => false], ['text' => 'Anarquismo', 'correct' => false]
            ]],
        ];
        $stmt = $db->prepare('INSERT INTO questions (question, answers) VALUES (?, ?)');
        foreach ($defaults as $d) {
            $stmt->execute([$d[0], json_encode($d[1], JSON_UNESCAPED_UNICODE)]);
        }
    }
    return $db;
}

function jsonBody() {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function respondJson($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$db = getDb($dbPath);

try {
    switch ($action) {
        case 'users_create': {
            $b = jsonBody();
            if (!isset($b['name']) || !isset($b['age'])) { respondJson(['error' => 'name and age required'], 400); break; }
            $stmt = $db->prepare('INSERT INTO users (name, age) VALUES (?, ?)');
            $stmt->execute([$b['name'], (int)$b['age']]);
            respondJson(['id' => (int)$db->lastInsertId(), 'name' => $b['name'], 'age' => (int)$b['age']]);
            break;
        }
        case 'questions_list': {
            $rows = $db->query('SELECT id, question, answers FROM questions ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) { $r['answers'] = json_decode($r['answers'], true); }
            respondJson($rows);
            break;
        }
        case 'questions_create': {
            $b = jsonBody();
            if (!isset($b['question']) || !isset($b['answers']) || !is_array($b['answers'])) { respondJson(['error' => 'invalid payload'], 400); break; }
            $stmt = $db->prepare('INSERT INTO questions (question, answers) VALUES (?, ?)');
            $stmt->execute([$b['question'], json_encode($b['answers'], JSON_UNESCAPED_UNICODE)]);
            respondJson(['id' => (int)$db->lastInsertId()]);
            break;
        }
        case 'questions_update': {
            $b = jsonBody();
            if (!isset($b['id']) || !isset($b['question']) || !isset($b['answers'])) { respondJson(['error' => 'invalid payload'], 400); break; }
            $stmt = $db->prepare('UPDATE questions SET question = ?, answers = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->execute([$b['question'], json_encode($b['answers'], JSON_UNESCAPED_UNICODE), (int)$b['id']]);
            respondJson(['updated' => (int)$stmt->rowCount()]);
            break;
        }
        case 'questions_delete': {
            $b = jsonBody();
            if (!isset($b['id'])) { respondJson(['error' => 'invalid payload'], 400); break; }
            $stmt = $db->prepare('DELETE FROM questions WHERE id = ?');
            $stmt->execute([(int)$b['id']]);
            respondJson(['deleted' => (int)$stmt->rowCount()]);
            break;
        }
        case 'results_create': {
            $b = jsonBody();
            if (!isset($b['user_id'])) { respondJson(['error' => 'user_id required'], 400); break; }
            $stmt = $db->prepare('INSERT INTO game_results (user_id, score, correct_answers, wrong_answers, accuracy, time_taken, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (int)$b['user_id'], (int)($b['score'] ?? 0), (int)($b['correct_answers'] ?? 0), (int)($b['wrong_answers'] ?? 0), (float)($b['accuracy'] ?? 0), (int)($b['time_taken'] ?? 0), (string)($b['difficulty'] ?? 'easy')
            ]);
            respondJson(['id' => (int)$db->lastInsertId()]);
            break;
        }
        case 'leaderboard': {
            $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 100) : 50;
            $stmt = $db->prepare('SELECT u.name, u.age, gr.score, gr.accuracy, gr.time_taken, gr.played_at FROM game_results gr JOIN users u ON gr.user_id = u.id ORDER BY gr.score DESC, gr.accuracy DESC, gr.time_taken ASC LIMIT ?');
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) { $r['accuracy'] = round((float)$r['accuracy']); }
            respondJson($rows);
            break;
        }
        case 'stats': {
            $out = [];
            $out['totalGames'] = (int)$db->query('SELECT COUNT(*) FROM game_results')->fetchColumn();
            $out['totalUsers'] = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $out['totalQuestions'] = (int)$db->query('SELECT COUNT(*) FROM questions')->fetchColumn();
            $out['bestScore'] = (int)($db->query('SELECT MAX(score) FROM game_results')->fetchColumn() ?: 0);
            $avg = $db->query('SELECT AVG(score) FROM game_results')->fetchColumn();
            $out['averageScore'] = $avg ? round(((float)$avg) * 10) / 10 : 0;
            respondJson($out);
            break;
        }
        case 'export': {
            if (!file_exists($dbPath)) { http_response_code(404); echo 'DB not found'; break; }
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="martigame.sqlite"');
            readfile($dbPath);
            break;
        }
        case 'import': {
            $b = jsonBody();
            if (!isset($b['base64'])) { respondJson(['error' => 'base64 required'], 400); break; }
            $data = base64_decode($b['base64']);
            if ($data === false) { respondJson(['error' => 'invalid base64'], 400); break; }
            file_put_contents($dbPath, $data);
            respondJson(['ok' => true]);
            break;
        }
        case 'reset': {
            if (file_exists($dbPath)) { unlink($dbPath); }
            // Recreate
            getDb($dbPath);
            respondJson(['ok' => true]);
            break;
        }
        default:
            respondJson(['error' => 'unknown action'], 404);
    }
} catch (Throwable $e) {
    respondJson(['error' => 'server error'], 500);
}


