<?php
session_start();
require __DIR__ . "/../conexao.php";

header("Content-Type: application/json; charset=utf-8");

const FRETE = 12.00;   // o mesmo valor que o site mostra no carrinho

function resposta($dados) {
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION["id_cliente"])) {
    resposta(["erro" => "Entre na sua conta."]);
}
$cliente = (int) $_SESSION["id_cliente"];

$dados = json_decode(file_get_contents("php://input"), true) ?? [];
$acao  = $dados["acao"] ?? "";

// ---- lista os pedidos já confirmados do cliente ----
if ($acao === "listar") {
    $q = $pdo->prepare("SELECT id_pedido AS numero, valor_total AS total, status,
                               forma_pagamento AS pagamento,
                               UNIX_TIMESTAMP(data_pedido) * 1000 AS criadoEm
                        FROM pedido
                        WHERE id_cliente = ? AND status <> 'carrinho'
                        ORDER BY id_pedido");
    $q->execute([$cliente]);
    $pedidos = $q->fetchAll(PDO::FETCH_ASSOC);
    foreach ($pedidos as $k => $p) {
        $pedidos[$k]["numero"]   = (int) $p["numero"];
        $pedidos[$k]["total"]    = (float) $p["total"];
        $pedidos[$k]["criadoEm"] = (int) $p["criadoEm"];
    }
    resposta(["pedidos" => $pedidos]);
}

// ---- confirma a compra: o carrinho vira pedido ----
if ($acao === "confirmar") {
    // converte o texto do botão do site para o valor usado no banco
    $formas = ["PIX" => "pix", "BOLETO" => "boleto", "DÉBITO" => "debito", "CRÉDITO" => "credito"];
    $forma  = $formas[trim($dados["pagamento"] ?? "")] ?? null;
    if (!$forma) {
        resposta(["erro" => "Escolha uma forma de pagamento."]);
    }

    $q = $pdo->prepare("SELECT id_pedido FROM pedido WHERE id_cliente = ? AND status = 'carrinho'");
    $q->execute([$cliente]);
    $id_pedido = $q->fetchColumn();
    if (!$id_pedido) {
        resposta(["erro" => "Seu carrinho está vazio."]);
    }

    try {
        $pdo->beginTransaction();

        // atualiza os preços dos itens para o valor de hoje
        $pdo->prepare("UPDATE item_pedido i
                       JOIN produto p ON p.id_produto = i.id_produto
                       SET i.preco_unitario = p.preco
                       WHERE i.id_pedido = ?")->execute([$id_pedido]);

        $q = $pdo->prepare("SELECT COALESCE(SUM(quantidade * preco_unitario), 0)
                            FROM item_pedido WHERE id_pedido = ?");
        $q->execute([$id_pedido]);
        $subtotal = (float) $q->fetchColumn();

        if ($subtotal <= 0) {
            $pdo->rollBack();
            resposta(["erro" => "Seu carrinho está vazio."]);
        }

        $total = $subtotal + FRETE;
        $pdo->prepare("UPDATE pedido
                       SET status = 'pago', forma_pagamento = ?, valor_frete = ?, valor_total = ?,
                           data_pedido = NOW(),
                           data_entrega_prevista = DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                       WHERE id_pedido = ?")
            ->execute([$forma, FRETE, $total, $id_pedido]);

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        resposta(["erro" => "Não foi possível confirmar a compra."]);
    }

    resposta(["pedido" => ["numero" => (int) $id_pedido, "total" => $total]]);
}

resposta(["erro" => "Ação inválida."]);