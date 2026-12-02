<?php
require __DIR__ . "/../conexao.php";

header("Content-Type: application/json; charset=utf-8");

$sql = "SELECT p.slug AS id, p.nome, p.preco, p.preco_assinante AS assin,
               p.imagem_url AS img, c.nome AS categoria
        FROM produto p
        JOIN categoria c ON c.id_categoria = p.id_categoria
        ORDER BY p.id_produto";

$produtos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

foreach ($produtos as $i => $p) {
    $produtos[$i]["preco"] = (float) $p["preco"];
    $produtos[$i]["assin"] = (float) $p["assin"];
}

echo json_encode($produtos, JSON_UNESCAPED_UNICODE);