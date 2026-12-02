<?php
session_start();
require __DIR__ . "/../conexao.php";

header("Content-Type: application/json; charset=utf-8");

function resposta($dados) {
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// descobre se o que foi digitado é e-mail ou CPF/CNPJ
function identificar($texto) {
    $texto = strtolower(trim($texto));
    if (str_contains($texto, "@")) {
        return filter_var($texto, FILTER_VALIDATE_EMAIL) ? ["email", $texto] : null;
    }
    $numeros = preg_replace('/\D/', '', $texto);   // fica só com os números
    return in_array(strlen($numeros), [11, 14]) ? ["cpf_cnpj", $numeros] : null;
}

// guarda quem entrou na "sessão" do PHP
function entrar_na_sessao($id_cliente, $nome, $login) {
    session_regenerate_id(true);
    $_SESSION["id_cliente"] = $id_cliente;
    $_SESSION["nome"]  = $nome;
    $_SESSION["login"] = $login;
    resposta(["usuario" => ["id" => $login, "nome" => $nome]]);
}

$dados = json_decode(file_get_contents("php://input"), true) ?? [];
$acao  = $dados["acao"] ?? "";

// ---- já tem alguém logado? ----
if ($acao === "sessao") {
    if (empty($_SESSION["id_cliente"])) resposta(["usuario" => null]);
    resposta(["usuario" => ["id" => $_SESSION["login"], "nome" => $_SESSION["nome"]]]);
}

// ---- criar conta ----
if ($acao === "cadastrar") {
    $nome  = trim($dados["nome"] ?? "");
    $senha = $dados["senha"] ?? "";
    $ident = identificar($dados["id"] ?? "");

    if ($nome === "" || strlen($senha) < 4) {
        resposta(["erro" => "Preencha o nome e uma senha de pelo menos 4 caracteres."]);
    }
    if (!$ident) {
        resposta(["erro" => "Digite um e-mail válido ou um CPF/CNPJ válido (11 ou 14 números)."]);
    }
    [$campo, $valor] = $ident;

    $busca = $pdo->prepare("SELECT 1 FROM cliente WHERE $campo = ?");
    $busca->execute([$valor]);
    if ($busca->fetch()) {
        resposta(["erro" => "Esse usuário já está cadastrado."]);
    }

    $grava = $pdo->prepare("INSERT INTO cliente (nome, $campo, senha) VALUES (?, ?, ?)");
    $grava->execute([$nome, $valor, password_hash($senha, PASSWORD_DEFAULT)]);

    entrar_na_sessao((int) $pdo->lastInsertId(), $nome, $valor);
}

// ---- entrar ----
if ($acao === "entrar") {
    $senha = $dados["senha"] ?? "";
    $ident = identificar($dados["id"] ?? "");
    $erro  = "Usuário ou senha incorretos.";
    if (!$ident) resposta(["erro" => $erro]);
    [$campo, $valor] = $ident;

    $busca = $pdo->prepare("SELECT id_cliente, nome, senha FROM cliente WHERE $campo = ?");
    $busca->execute([$valor]);
    $cliente = $busca->fetch(PDO::FETCH_ASSOC);

    if (!$cliente || !password_verify($senha, $cliente["senha"])) {
        resposta(["erro" => $erro]);
    }
    entrar_na_sessao((int) $cliente["id_cliente"], $cliente["nome"], $valor);
}

// ---- sair ----
if ($acao === "sair") {
    $_SESSION = [];
    session_destroy();
    resposta(["ok" => true]);
}

resposta(["erro" => "Ação inválida."]);