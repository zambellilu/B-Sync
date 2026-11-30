# B-Sync

Sistema web de gerenciamento de livraria desenvolvido como Projeto Integrador do curso Técnico em Informática Integrado ao Ensino Médio do IFRS – Campus Rolante.

O B-Sync reúne recursos para consulta do catálogo, gerenciamento de pedidos e reservas, além de uma área administrativa para acompanhar as movimentações da livraria.

## Funcionalidades

### Área do usuário
- Cadastro e autenticação de usuários.
- Consulta ao catálogo de livros e detalhes dos títulos.
- Realização e acompanhamento de pedidos.
- Solicitação e acompanhamento de reservas.
- Área pessoal para consultar informações da conta.
- Opção "Lembrar de mim" no login.

### Área administrativa
- Dashboard com indicadores de livros, pedidos, reservas e usuários.
- Cadastro e gerenciamento de livros.
- Acompanhamento e atualização de pedidos.
- Gerenciamento de reservas.
- Visualização e gerenciamento de usuários.
- Relatórios e informações sobre a movimentação do sistema.

## Tecnologias utilizadas

- **PHP 8.3** — lógica do sistema e integração com o banco de dados.
- **MariaDB 11.4** — armazenamento das informações.
- **PDO** — comunicação com o banco de dados.
- **HTML5 e CSS3** — estrutura e estilos das páginas.
- **JavaScript** — interações da interface.
- **Bootstrap 5.3.7** — componentes e responsividade.
- **Bootstrap Icons 1.13.1** — ícones.
- **Docker e Docker Compose** — ambiente de execução.

## Como executar o projeto

### Pré-requisitos
- Docker Desktop instalado e em execução.
- Git (opcional, para clonar o repositório).

### 1. Clone o repositório

```bash
git clone https://github.com/zambellilu/B-Sync.git
cd B-Sync
```

### 2. Configure as variáveis de ambiente

No Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

No Linux ou macOS:

```bash
cp .env.example .env
```

Abra o arquivo `.env` e configure as senhas do banco de dados com valores próprios.

### 3. Inicie os containers

```bash
docker compose up -d --build
```

### 4. Acesse o sistema

Abra o navegador e acesse:

http://localhost:8082

O banco de dados é inicializado com a estrutura definida em `database/schema.sql` na primeira criação do volume.

### Encerrar os containers

```bash
docker compose down
```

Para apagar também os dados persistidos do banco:

```bash
docker compose down -v
```

**Atenção:** esse último comando remove os dados armazenados no volume do banco.

## Estrutura do projeto

```text
B-Sync/
├── admin/              # Área administrativa
├── assets/
│   ├── css/            # Folhas de estilo
│   ├── img/            # Imagens e identidade visual
│   └── js/             # Scripts JavaScript
├── database/
│   └── schema.sql      # Estrutura do banco de dados
├── includes/           # Conexão e proteção de acesso
├── pages/              # Páginas do usuário e autenticação
├── .env.example        # Exemplo de configuração
├── Dockerfile
└── docker-compose.yml
```

## Banco de dados

O banco utilizado é o `bsync`, com as seguintes tabelas principais:

- `usuarios`
- `livros`
- `pedidos`
- `itens_pedido`
- `reservas`
- `lembrar_login`

As senhas dos usuários são armazenadas com hash. As credenciais de conexão são configuradas por meio de variáveis de ambiente.

## Observações

- O arquivo `.env` contém configurações locais e não deve ser enviado ao repositório.
- O projeto foi desenvolvido para fins educacionais e demonstração de funcionalidades de gerenciamento de uma livraria.
- Para acessar a área administrativa, é necessário utilizar uma conta cadastrada com perfil de administrador.

## Autoria

Projeto desenvolvido por **Luiza Zambelli Alves** como parte do curso Técnico em Informática Integrado ao Ensino Médio — **IFRS, Campus Rolante**.

**Repositório:** https://github.com/zambellilu/B-Sync
