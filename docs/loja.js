/* loja.js - monta os produtos da página inicial com os dados do banco
   e liga cada um aos favoritos e ao carrinho */
const estilo = document.createElement("style");
estilo.textContent = ".fav{cursor:pointer}.add-carrinho{margin-top:6px;border:0;border-radius:8px;background:var(--azul);color:#fff;padding:5px 8px;cursor:pointer;font-family:'Lilita One',Arial;font-size:13px}";
document.head.appendChild(estilo);

// espera os produtos chegarem da API (api/produtos.php) antes de montar a página
Promise.all([produtosPronto, favoritosPronto]).then(() => {

  // 1) cria o cartão de cada produto dentro do grupo da sua categoria (Rações, Saúde...)
  document.querySelectorAll(".produtos[data-categoria]").forEach(caixa => {
    PRODUTOS.filter(p => p.categoria === caixa.dataset.categoria).forEach(p => {
      const el = document.createElement("article");
      el.className = "produto";
      el.dataset.id = p.id;

      const estrela = document.createElement("span");
      estrela.className = "fav";
      estrela.textContent = "☆";

      const img = document.createElement("img");
      img.src = p.img;
      img.alt = p.nome;

      const nome = document.createElement("p");
      nome.textContent = p.nome;

      el.append(estrela, img, nome);
      caixa.appendChild(el);
    });
  });

  // 2) liga a estrela (favoritos) e o botão Adicionar (carrinho) em cada produto
  document.querySelectorAll(".produto").forEach(el => {
    const id = el.dataset.id;
    const estrela = el.querySelector(".fav");
    const pintar = () => estrela.textContent = getFavoritos().includes(id) ? "★" : "☆";
    pintar();
    estrela.onclick = () => { toggleFavorito(id); pintar(); };
    const b = document.createElement("button");
    b.className = "add-carrinho"; b.textContent = "🛒 Adicionar";
    b.onclick = () => { addCarrinho(id); b.textContent = "✔ No carrinho"; setTimeout(() => b.textContent = "🛒 Adicionar", 1200); };
    el.appendChild(b);
  });
});