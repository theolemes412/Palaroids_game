<?php
// GET  -> devolve o top 10
// POST -> {"nome":"ABC","pontos":123} grava e devolve o top 10
header('Content-Type: application/json; charset=utf-8');

$dir = __DIR__ . '/data';
$file = $dir . '/scores.json';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }

$all = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $nome = preg_replace('/[^\p{L}\p{N} _-]/u', '', (string)($in['nome'] ?? ''));
    $nome = mb_strtoupper(mb_substr(trim($nome), 0, 10)) ?: 'ANON';
    $pontos = max(0, min(10000000, (int)($in['pontos'] ?? 0)));

    $all[] = ['nome' => $nome, 'pontos' => $pontos, 'data' => date('Y-m-d')];
    usort($all, fn($a, $b) => $b['pontos'] <=> $a['pontos']);
    $all = array_slice($all, 0, 10);
    file_put_contents($file, json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

echo json_encode($all, JSON_UNESCAPED_UNICODE);
