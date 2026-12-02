<?php
session_start();
require __DIR__ . "/../conexao.php";

header("Content-Type: application/json; charset=utf-8");

function resposta($dados) {
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// favorito é de quem está logado: sem login, nada feito
if (empty($_SESSION["id_cliente"])) {
    resposta(["erro" => "Entre na sua conta."]);
}
$cliente = (int) $_SESSION["id_cliente"];

// devolve a lista de produtos favoritos do cliente (pelos "slugs")
function listar($pdo, $cliente) {
    $q = $pdo->prepare("SELECT p.slug
                        FROM favorito f
                        JOIN produto p ON p.id_produto = f.id_produto
                        WHERE f.id_cliente = ?
                        ORDER BY f.data_favoritado");
    $q->execute([$cliente]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

$dados = json_decode(file_get_contents("php://input"), true) ?? [];
$acao  = $dados["acao"] ?? "";

if ($acao === "listar") {
    resposta(["favoritos" => listar($pdo, $cliente)]);
}

// "alternar": se já era favorito, remove; se não era, adiciona
if ($acao === "alternar") {
    $busca = $pdo->prepare("SELECT id_produto FROM produto WHERE slug = ?");
    $busca->execute([$dados["id"] ?? ""]);
    $id_produto = $busca->fetchColumn();
    if (!$id_produto) {
        resposta(["erro" => "Produto não encontrado."]);
    }

    $existe = $pdo->prepare("SELECT 1 FROM favorito WHERE id_cliente = ? AND id_produto = ?");
    $existe->execute([$cliente, $id_produto]);

    if ($existe->fetch()) {
        $pdo->prepare("DELETE FROM favorito WHERE id_cliente = ? AND id_produto = ?")
            ->execute([$cliente, $id_produto]);
    } else {
        $pdo->prepare("INSERT INTO favorito (id_cliente, id_produto) VALUES (?, ?)")
            ->execute([$cliente, $id_produto]);
    }
    resposta(["favoritos" => listar($pdo, $cliente)]);
}

resposta(["erro" => "Ação inválida."]);