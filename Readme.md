# 🐾 Héros Pet

Loja virtual de produtos para animais de estimação, feita como projeto acadêmico em grupo.
O site tem cadastro e login de clientes, favoritos, carrinho de compras, confirmação de pedido e acompanhamento de entrega, tudo gravado em um banco de dados MySQL.

> Projeto de faculdade, feito em grupo.
> **Minha parte:** modelagem e criação do banco de dados (MySQL) e back-end em PHP (API em JSON) que liga o site ao banco. *(edite esta linha com o seu nome e sua função)*

## Funcionalidades

- Vitrine de produtos por categoria (Rações, Saúde, Petiscos, Acessórios, Brinquedos), carregada do banco
- Cadastro e login com e-mail **ou** CPF/CNPJ (senha protegida com hash)
- Favoritos por cliente
- Carrinho de compras salvo no banco (um carrinho aberto por cliente)
- Confirmação de compra com forma de pagamento (simulada) e total calculado no servidor
- Página de entrega com as etapas do pedido (andamento simulado pelo tempo)
- Canal de atendimento (perguntas frequentes)

## Tecnologias

| Camada | Tecnologia |
| --- | --- |
| Front-end | HTML, CSS e JavaScript (sem frameworks) |
| Back-end | PHP 8 (API que responde em JSON), PDO |
| Banco de dados | MySQL 8 |
| Servidor local | Apache (XAMPP) |

## Como rodar no seu computador

1. Instale o **XAMPP** (para o Apache e o PHP) e o **MySQL Server** com o **MySQL Workbench**.
   - Se o MySQL Server já estiver instalado, ligue **somente o Apache** no painel do XAMPP, para não dar conflito de porta.
2. Copie esta pasta para dentro do `htdocs` do XAMPP, por exemplo `C:\xampp\htdocs\heros_pet_site`.
3. Abra o arquivo `banco/heros_pet.sql` no MySQL Workbench e execute (ícone de raio). Ele cria o banco `heros_pet`, as 10 tabelas e os 19 produtos.
4. Na pasta do projeto, copie `config.exemplo.php` para `config.php` e preencha a senha do **seu** MySQL.
5. Com o Apache ligado, abra no navegador: `http://localhost/heros_pet_site/index.html`

> O arquivo `config.php` (com a senha) **não** vai para o GitHub: ele está no `.gitignore`.

## Estrutura de pastas

```
├── index.html, login.html, carrinho.html,
│   favoritos.html, entrega.html, atendimento.html   páginas do site
├── style.css, paginas.css                           estilos
├── dados.js, loja.js                                comunicação com a API e vitrine
├── imagens/                                         fotos dos produtos
├── api/
│   ├── produtos.php                                 lista os produtos
│   ├── usuario.php                                  cadastro, login, sessão e logout
│   ├── favoritos.php                                favoritos do cliente
│   ├── carrinho.php                                 carrinho do cliente
│   └── pedidos.php                                  confirmação e lista de pedidos
├── banco/heros_pet.sql                              script do banco de dados
├── conexao.php                                      conexão com o MySQL (usa o config.php)
├── config.exemplo.php                               modelo do arquivo de configuração
└── .gitignore
```

## Banco de dados

O banco `heros_pet` tem 10 tabelas:

- **Loja:** `cliente`, `endereco`, `categoria`, `produto`, `pedido`, `item_pedido`, `favorito`
- **Atendimento veterinário:** `animal`, `veterinario`, `agendamento`

Algumas decisões de projeto:

- O **carrinho é um pedido** com status `carrinho`. Ao confirmar a compra, o mesmo registro vira `pago`.
- Uma restrição no banco garante **no máximo um carrinho aberto por cliente**.
- `item_pedido` resolve a relação muitos-para-muitos entre pedido e produto e guarda o preço no momento da compra.
- Em `agendamento`, um veterinário **não pode ter duas consultas ativas no mesmo horário** (consulta cancelada libera o horário).
- Senhas são guardadas com `password_hash`, e todas as consultas usam *prepared statements* (proteção contra SQL injection).
- A confirmação da compra usa **transação**, e o total é calculado no servidor.

## Limitações conhecidas

- O pagamento e o andamento da entrega são **simulados**.
- A parte veterinária (animais e agendamentos) está **modelada no banco**, mas ainda não tem telas no site.
- O frete é um valor fixo.

## Autoria

Projeto acadêmico desenvolvido em grupo. *(adicione aqui os nomes ou perfis do GitHub de quem quiser citar)*
