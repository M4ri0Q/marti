const express = require('express');
const path = require('path');
const fs = require('fs');
const sqlite3 = require('sqlite3').verbose();
const bodyParser = require('body-parser');
const app = express();

const PORT = process.env.PORT || 3000;
const DB_PATH = path.join(__dirname, 'martigame.sqlite');

app.use(bodyParser.json({ limit: '1mb' }));
app.use(express.static(__dirname));

function ensureDatabase() {
  const exists = fs.existsSync(DB_PATH);
  const db = new sqlite3.Database(DB_PATH);
  db.serialize(() => {
    db.run(`CREATE TABLE IF NOT EXISTS users (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      name TEXT NOT NULL,
      age INTEGER NOT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )`);
    db.run(`CREATE TABLE IF NOT EXISTS questions (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      question TEXT NOT NULL,
      answers TEXT NOT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )`);
    db.run(`CREATE TABLE IF NOT EXISTS game_results (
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
    )`);
  });
  return { db, exists };
}

function seedIfEmpty(db) {
  db.get('SELECT COUNT(*) AS c FROM questions', (err, row) => {
    if (err) return;
    if (row && row.c === 0) {
      const stmt = db.prepare('INSERT INTO questions (question, answers) VALUES (?, ?)');
      const defaults = [
        { q: '¿En qué año nació José Martí?', a: [
          { text: '1853', correct: true }, { text: '1845', correct: false }, { text: '1860', correct: false }, { text: '1830', correct: false }
        ]},
        { q: '¿Cuál es una de las obras más conocidas de José Martí?', a: [
          { text: 'Versos Sencillos', correct: true }, { text: 'Cien años de soledad', correct: false }, { text: 'Don Quijote', correct: false }, { text: 'La Odisea', correct: false }
        ]},
        { q: '¿En qué país murió José Martí?', a: [
          { text: 'Cuba', correct: true }, { text: 'España', correct: false }, { text: 'México', correct: false }, { text: 'Estados Unidos', correct: false }
        ]},
        { q: '¿Qué profesión tenía José Martí además de ser escritor?', a: [
          { text: 'Abogado', correct: true }, { text: 'Médico', correct: false }, { text: 'Ingeniero', correct: false }, { text: 'Carpintero', correct: false }
        ]},
        { q: '¿Cómo se llama el periódico fundado por José Martí?', a: [
          { text: 'Patria', correct: true }, { text: 'La Nación', correct: false }, { text: 'El Mundo', correct: false }, { text: 'La Prensa', correct: false }
        ]},
        { q: '¿En qué ciudad nació José Martí?', a: [
          { text: 'La Habana', correct: true }, { text: 'Santiago de Cuba', correct: false }, { text: 'Camagüey', correct: false }, { text: 'Matanzas', correct: false }
        ]},
        { q: "¿Qué poema de José Martí comienza con 'Yo soy un hombre sincero'?", a: [
          { text: 'Versos Sencillos', correct: true }, { text: 'Ismaelillo', correct: false }, { text: 'Nuestra América', correct: false }, { text: 'La Edad de Oro', correct: false }
        ]},
        { q: '¿Qué obra de José Martí está dirigida a los niños?', a: [
          { text: 'La Edad de Oro', correct: true }, { text: 'Versos Libres', correct: false }, { text: 'Nuestra América', correct: false }, { text: 'Ismaelillo', correct: false }
        ]},
        { q: '¿En qué batalla murió José Martí?', a: [
          { text: 'Batalla de Dos Ríos', correct: true }, { text: 'Batalla de Yara', correct: false }, { text: 'Batalla de Bayamo', correct: false }, { text: 'Batalla de Santa Clara', correct: false }
        ]},
        { q: '¿Qué ideología política defendía José Martí?', a: [
          { text: 'Independentismo', correct: true }, { text: 'Monarquismo', correct: false }, { text: 'Comunismo', correct: false }, { text: 'Anarquismo', correct: false }
        ]},
      ];
      defaults.forEach(d => stmt.run(d.q, JSON.stringify(d.a)));
      stmt.finalize();
    }
  });
}

const { db } = ensureDatabase();
seedIfEmpty(db);

// Users
app.post('/api/users', (req, res) => {
  const { name, age } = req.body || {};
  if (!name || !Number.isInteger(age)) return res.status(400).json({ error: 'name and age required' });
  const stmt = db.prepare('INSERT INTO users (name, age) VALUES (?, ?)');
  stmt.run(name, age, function(err) {
    if (err) return res.status(500).json({ error: 'db error' });
    res.json({ id: this.lastID, name, age });
  });
});

// Questions
app.get('/api/questions', (req, res) => {
  db.all('SELECT id, question, answers FROM questions ORDER BY id', (err, rows) => {
    if (err) return res.status(500).json({ error: 'db error' });
    const mapped = rows.map(r => ({ id: r.id, question: r.question, answers: JSON.parse(r.answers) }));
    res.json(mapped);
  });
});

app.post('/api/questions', (req, res) => {
  const { question, answers } = req.body || {};
  if (!question || !Array.isArray(answers) || answers.length < 2) return res.status(400).json({ error: 'invalid payload' });
  const stmt = db.prepare('INSERT INTO questions (question, answers) VALUES (?, ?)');
  stmt.run(question, JSON.stringify(answers), function(err) {
    if (err) return res.status(500).json({ error: 'db error' });
    res.json({ id: this.lastID });
  });
});

app.put('/api/questions/:id', (req, res) => {
  const id = parseInt(req.params.id, 10);
  const { question, answers } = req.body || {};
  if (!id || !question || !Array.isArray(answers)) return res.status(400).json({ error: 'invalid payload' });
  const stmt = db.prepare('UPDATE questions SET question = ?, answers = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
  stmt.run(question, JSON.stringify(answers), id, function(err) {
    if (err) return res.status(500).json({ error: 'db error' });
    res.json({ updated: this.changes });
  });
});

app.delete('/api/questions/:id', (req, res) => {
  const id = parseInt(req.params.id, 10);
  if (!id) return res.status(400).json({ error: 'invalid id' });
  const stmt = db.prepare('DELETE FROM questions WHERE id = ?');
  stmt.run(id, function(err) {
    if (err) return res.status(500).json({ error: 'db error' });
    res.json({ deleted: this.changes });
  });
});

// Results
app.post('/api/results', (req, res) => {
  const { user_id, score, correct_answers, wrong_answers, accuracy, time_taken, difficulty } = req.body || {};
  if (!user_id) return res.status(400).json({ error: 'user_id required' });
  const stmt = db.prepare(`INSERT INTO game_results (user_id, score, correct_answers, wrong_answers, accuracy, time_taken, difficulty)
    VALUES (?, ?, ?, ?, ?, ?, ?)`);
  stmt.run(user_id, score || 0, correct_answers || 0, wrong_answers || 0, accuracy || 0, time_taken || 0, difficulty || 'easy', function(err) {
    if (err) return res.status(500).json({ error: 'db error' });
    res.json({ id: this.lastID });
  });
});

// Leaderboard
app.get('/api/leaderboard', (req, res) => {
  const limit = Math.min(parseInt(req.query.limit || '50', 10), 100);
  const sql = `SELECT u.name, u.age, gr.score, gr.accuracy, gr.time_taken, gr.played_at
               FROM game_results gr JOIN users u ON gr.user_id = u.id
               ORDER BY gr.score DESC, gr.accuracy DESC, gr.time_taken ASC
               LIMIT ?`;
  db.all(sql, [limit], (err, rows) => {
    if (err) return res.status(500).json({ error: 'db error' });
    res.json(rows.map(r => ({ ...r, accuracy: Math.round(r.accuracy) })));
  });
});

// Stats
app.get('/api/stats', (req, res) => {
  const out = {};
  db.get('SELECT COUNT(*) AS c FROM game_results', (e1, r1) => {
    out.totalGames = r1 ? r1.c : 0;
    db.get('SELECT COUNT(*) AS c FROM users', (e2, r2) => {
      out.totalUsers = r2 ? r2.c : 0;
      db.get('SELECT COUNT(*) AS c FROM questions', (e3, r3) => {
        out.totalQuestions = r3 ? r3.c : 0;
        db.get('SELECT MAX(score) AS m FROM game_results', (e4, r4) => {
          out.bestScore = (r4 && r4.m) || 0;
          db.get('SELECT AVG(score) AS a FROM game_results', (e5, r5) => {
            out.averageScore = r5 && r5.a ? Math.round(r5.a * 10) / 10 : 0;
            res.json(out);
          });
        });
      });
    });
  });
});

// Export DB
app.get('/api/export', (req, res) => {
  fs.readFile(DB_PATH, (err, data) => {
    if (err) return res.status(500).json({ error: 'cannot read db' });
    res.setHeader('Content-Type', 'application/octet-stream');
    res.setHeader('Content-Disposition', 'attachment; filename="martigame.sqlite"');
    res.send(data);
  });
});

// Import DB
app.post('/api/import', (req, res) => {
  const { base64 } = req.body || {};
  if (!base64) return res.status(400).json({ error: 'base64 required' });
  try {
    const buffer = Buffer.from(base64, 'base64');
    fs.writeFileSync(DB_PATH, buffer);
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ error: 'failed to write db' });
  }
});

// Reset
app.post('/api/reset', (req, res) => {
  try {
    if (fs.existsSync(DB_PATH)) fs.unlinkSync(DB_PATH);
    const { db: newDb } = ensureDatabase();
    seedIfEmpty(newDb);
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ error: 'failed to reset' });
  }
});

app.listen(PORT, () => {
  console.log(`Server running on http://localhost:${PORT}`);
});


