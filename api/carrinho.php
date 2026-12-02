<?php
session_start();
require __DIR__ . "/../conexao.php";

header("Content-Type: application/json; charset=utf-8");

function resposta($dados) {
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// o carrinho é de quem está logado
if (empty($_SESSION["id_cliente"])) {
    resposta(["erro" => "Entre na sua conta."]);
}
$cliente = (int) $_SESSION["id_cliente"];

// o carrinho é o pedido do cliente que está com status 'carrinho'
function id_do_carrinho($pdo, $cliente) {
    $q = $pdo->prepare("SELECT id_pedido FROM pedido WHERE id_cliente = ? AND status = 'carrinho'");
    $q->execute([$cliente]);
    $id = $q->fetchColumn();
    return $id ? (int) $id : null;
}

// cria um pedido novo (o status começa como 'carrinho' por padrão)
function criar_carrinho($pdo, $cliente) {
    $pdo->prepare("INSERT INTO pedido (id_cliente) VALUES (?)")->execute([$cliente]);
    return (int) $pdo->lastInsertId();
}

// devolve o carrinho atual para o site
function mostrar_carrinho($pdo, $cliente) {
    $id_pedido = id_do_carrinho($pdo, $cliente);
    $itens = [];
    if ($id_pedido) {
        $q = $pdo->prepare("SELECT p.slug AS id, i.quantidade AS qtd
                            FROM item_pedido i
                            JOIN produto p ON p.id_produto = i.id_produto
                            WHERE i.id_pedido = ?
                            ORDER BY i.id_item");
        $q->execute([$id_pedido]);
        $itens = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($itens as $k => $item) {
            $itens[$k]["qtd"] = (int) $item["qtd"];
        }
    }
    resposta(["numero" => $id_pedido, "itens" => $itens]);
}

$dados = json_decode(file_get_contents("php://input"), true) ?? [];
$acao  = $dados["acao"] ?? "";

if ($acao === "listar") {
    mostrar_carrinho($pdo, $cliente);
}

// esvazia o carrinho (usado depois de confirmar a compra)
if ($acao === "limpar") {
    $id_pedido = id_do_carrinho($pdo, $cliente);
    if ($id_pedido) {
        $pdo->prepare("DELETE FROM item_pedido WHERE id_pedido = ?")->execute([$id_pedido]);
    }
    mostrar_carrinho($pdo, $cliente);
}

// as ações abaixo mexem em um produto específico
if (!in_array($acao, ["adicionar", "definir", "remover"])) {
    resposta(["erro" => "Ação inválida."]);
}

$busca = $pdo->prepare("SELECT id_produto, preco FROM produto WHERE slug = ?");
$busca->execute([$dados["id"] ?? ""]);
$produto = $busca->fetch(PDO::FETCH_ASSOC);
if (!$produto) {
    resposta(["erro" => "Produto não encontrado."]);
}
$id_produto = (int) $produto["id_produto"];
$qtd = max(1, (int) ($dados["qtd"] ?? 1));

if ($acao === "adicionar") {
    $id_pedido = id_do_carrinho($pdo, $cliente) ?? criar_carrinho($pdo, $cliente);

    $existe = $pdo->prepare("SELECT 1 FROM item_pedido WHERE id_pedido = ? AND id_produto = ?");
    $existe->execute([$id_pedido, $id_produto]);

    if ($existe->fetch()) {
        $pdo->prepare("UPDATE item_pedido SET quantidade = quantidade + ?
                       WHERE id_pedido = ? AND id_produto = ?")
            ->execute([$qtd, $id_pedido, $id_produto]);
    } else {
        $pdo->prepare("INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario)
                       VALUES (?, ?, ?, ?)")
            ->execute([$id_pedido, $id_produto, $qtd, $produto["preco"]]);
    }
    mostrar_carrinho($pdo, $cliente);
}

// definir e remover só fazem sentido se já existe carrinho
$id_pedido = id_do_carrinho($pdo, $cliente);
if (!$id_pedido) {
    mostrar_carrinho($pdo, $cliente);
}

if ($acao === "definir") {
    $pdo->prepare("UPDATE item_pedido SET quantidade = ? WHERE id_pedido = ? AND id_produto = ?")
        ->execute([$qtd, $id_pedido, $id_produto]);
}
if ($acao === "remover") {
    $pdo->prepare("DELETE FROM item_pedido WHERE id_pedido = ? AND id_produto = ?")
        ->execute([$id_pedido, $id_produto]);
}
mostrar_carrinho($pdo, $cliente);