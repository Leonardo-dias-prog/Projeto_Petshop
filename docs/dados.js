/* dados.js - ÚNICO arquivo que mexe com armazenamento.
   Produtos, usuários, favoritos, carrinho e pedidos vêm do MySQL (pela API em PHP).
   O localStorage só guarda detalhes de conveniência do navegador. */
const FRETE = 12;

// Produtos vêm do MySQL, pela API em PHP (api/produtos.php)
let PRODUTOS = [];
const produtosPronto = fetch("api/produtos.php").then(r => r.json()).then(l => { PRODUTOS = l; }).catch(e => console.error("Erro ao buscar produtos:", e));
const prod = id => PRODUTOS.find(p => p.id === id);
const moeda = v => v.toLocaleString("pt-BR", { style: "currency", currency: "BRL" });

const ler = (k, padrao) => { try { return JSON.parse(localStorage.getItem("hp:" + k)) ?? padrao; } catch (e) { return padrao; } };
const salvar = (k, v) => localStorage.setItem("hp:" + k, JSON.stringify(v));

// Usuários: ficam no MySQL (api/usuario.php). A senha é protegida no servidor (PHP).
let USUARIO = null;
async function chamarUsuario(dados) {
  const r = await fetch("api/usuario.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(dados)
  });
  return r.json();
}
// pergunta ao servidor se já existe alguém logado (a sessão fica no PHP)
const usuarioPronto = chamarUsuario({ acao: "sessao" }).then(r => { USUARIO = r.usuario; }).catch(e => console.error("Erro ao ver a sessão:", e));
const usuarioAtual = () => USUARIO;
async function cadastrar(nome, id, senha) {
  try {
    const r = await chamarUsuario({ acao: "cadastrar", nome, id, senha });
    if (r.erro) return r.erro;
    USUARIO = r.usuario; await carregarDoUsuario(); return true;
  } catch (e) { return "Não foi possível falar com o servidor."; }
}
async function entrar(id, senha) {
  try {
    const r = await chamarUsuario({ acao: "entrar", id, senha });
    if (r.erro) return r.erro;
    USUARIO = r.usuario; await carregarDoUsuario(); return true;
  } catch (e) { return "Não foi possível falar com o servidor."; }
}
function sair() { USUARIO = null; FAVORITOS = []; CARRINHO = []; NUM_PEDIDO = null; PEDIDOS = []; chamarUsuario({ acao: "sair" }); }
// depois de entrar, busca no banco tudo o que é desse cliente
async function carregarDoUsuario() { await carregarFavoritos(); await carregarCarrinho(); await carregarPedidos(); }

// Favoritos: ficam no MySQL (api/favoritos.php), um conjunto para cada cliente
let FAVORITOS = [];
async function chamarFavoritos(dados) {
  const r = await fetch("api/favoritos.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(dados)
  });
  return r.json();
}
async function carregarFavoritos() {
  FAVORITOS = [];
  if (!usuarioAtual()) return;
  try { const r = await chamarFavoritos({ acao: "listar" }); FAVORITOS = r.favoritos || []; }
  catch (e) { console.error("Erro ao buscar favoritos:", e); }
}
// espera saber quem está logado e depois busca os favoritos dele
const favoritosPronto = usuarioPronto.then(carregarFavoritos);
const getFavoritos = () => FAVORITOS;
function toggleFavorito(id) {
  if (!usuarioAtual()) { alert("Entre na sua conta para favoritar produtos."); location.href = "login.html"; return; }
  const i = FAVORITOS.indexOf(id);
  i < 0 ? FAVORITOS.push(id) : FAVORITOS.splice(i, 1);     // atualiza a tela na hora
  chamarFavoritos({ acao: "alternar", id }).catch(e => console.error("Erro ao salvar favorito:", e));   // e grava no banco
}

// Carrinho: fica no MySQL (api/carrinho.php). O carrinho é um pedido com status "carrinho".
let CARRINHO = [];                      // lista de { id, qtd }
let NUM_PEDIDO = null;                  // número do pedido (carrinho) aberto
async function chamarCarrinho(dados) {
  const r = await fetch("api/carrinho.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(dados)
  });
  return r.json();
}
async function carregarCarrinho() {
  CARRINHO = []; NUM_PEDIDO = null;
  if (!usuarioAtual()) return;
  try { const r = await chamarCarrinho({ acao: "listar" }); CARRINHO = r.itens || []; NUM_PEDIDO = r.numero || null; }
  catch (e) { console.error("Erro ao buscar o carrinho:", e); }
}
const carrinhoPronto = usuarioPronto.then(carregarCarrinho);
const getCarrinho = () => CARRINHO;
const erroCarrinho = e => console.error("Erro ao salvar o carrinho:", e);
function addCarrinho(id, qtd = 1) {
  if (!usuarioAtual()) { alert("Entre na sua conta para usar o carrinho."); location.href = "login.html"; return; }
  const i = CARRINHO.find(x => x.id === id);
  i ? i.qtd += qtd : CARRINHO.push({ id, qtd });          // atualiza a tela na hora
  chamarCarrinho({ acao: "adicionar", id, qtd }).then(r => { if (r.numero) NUM_PEDIDO = r.numero; }).catch(erroCarrinho);   // e grava no banco
}
function setQtd(id, qtd) {
  const i = CARRINHO.find(x => x.id === id);
  if (i && qtd >= 1) { i.qtd = qtd; chamarCarrinho({ acao: "definir", id, qtd }).catch(erroCarrinho); }
}
function removerCarrinho(id) {
  CARRINHO = CARRINHO.filter(x => x.id !== id);
  chamarCarrinho({ acao: "remover", id }).catch(erroCarrinho);
}
// Pedidos: ficam no MySQL (api/pedidos.php). O carrinho confirmado vira um pedido "pago".
let PEDIDOS = [];                       // pedidos já confirmados, do mais antigo ao mais novo
async function chamarPedidos(dados) {
  const r = await fetch("api/pedidos.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(dados)
  });
  return r.json();
}
async function carregarPedidos() {
  PEDIDOS = [];
  if (!usuarioAtual()) return;
  try { const r = await chamarPedidos({ acao: "listar" }); PEDIDOS = r.pedidos || []; }
  catch (e) { console.error("Erro ao buscar pedidos:", e); }
}
const pedidosPronto = usuarioPronto.then(carregarPedidos);
const getPedidos = () => PEDIDOS;
// confirma a compra no servidor; devolve { numero, total } ou { erro }
async function criarPedido(pagamento) {
  if (!usuarioAtual()) return { erro: "Entre na sua conta para finalizar." };
  try {
    const r = await chamarPedidos({ acao: "confirmar", pagamento });
    if (r.erro) return { erro: r.erro };
    CARRINHO = []; NUM_PEDIDO = null;       // o carrinho virou pedido
    await carregarPedidos();
    return r.pedido;
  } catch (e) { return { erro: "Não foi possível falar com o servidor." }; }
}
// Rastreio simulado: o pedido avança uma etapa a cada minuto (etapa 1 = pagamento já feito)
const etapaDoPedido = p => Math.min(5, 1 + Math.floor((Date.now() - p.criadoEm) / 60000));