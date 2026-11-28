<?php
require_once __DIR__ . '/../includes/protecao.php';
require_once __DIR__ . '/../includes/conexao.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: catalogo.php');
    exit;
}

$mensagem = '';
$erro = '';

function escaparLivro($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bsyncExigirUsuario();

    if (!bsyncValidarCSRF($_POST['csrf_token'] ?? '')) {
        $erro = 'Solicitação inválida. Atualize a página e tente novamente.';
    } else {
        try {
            $usuarioId = (int) $_SESSION['usuario_id'];

            $conexao->beginTransaction();

            $consulta = $conexao->prepare(
                "SELECT id, disponibilidade
                 FROM livros
                 WHERE id = :id
                 FOR UPDATE"
            );

            $consulta->execute([':id' => $id]);
            $livroReserva = $consulta->fetch();

            if (!$livroReserva) {
                throw new RuntimeException('Livro não encontrado.');
            }

            if ($livroReserva['disponibilidade'] !== 'disponivel') {
                throw new RuntimeException('Este livro não está disponível para reserva.');
            }

            $verificar = $conexao->prepare(
                "SELECT id
                 FROM reservas
                 WHERE usuario_id = :usuario_id
                 AND livro_id = :livro_id
                 AND status IN ('pendente', 'confirmada')
                 LIMIT 1"
            );

            $verificar->execute([
                ':usuario_id' => $usuarioId,
                ':livro_id' => $id
            ]);

            if ($verificar->fetch()) {
                throw new RuntimeException('Você já possui uma reserva ativa deste livro.');
            }

            $inserir = $conexao->prepare(
                "INSERT INTO reservas (usuario_id, livro_id, status)
                 VALUES (:usuario_id, :livro_id, 'pendente')"
            );

            $inserir->execute([
                ':usuario_id' => $usuarioId,
                ':livro_id' => $id
            ]);

            $conexao->commit();

            header('Location: reservas.php?resultado=criada');
            exit;

        } catch (RuntimeException $e) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }

            $erro = $e->getMessage();

        } catch (PDOException $e) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }

            error_log($e->getMessage());
            $erro = 'Não foi possível realizar a reserva. Tente novamente.';
        }
    }
}

$stmt = $conexao->prepare(
    'SELECT id, titulo, autor, categoria, preco, disponibilidade
     FROM livros
     WHERE id = :id'
);

$stmt->execute([':id' => $id]);
$livro = $stmt->fetch();

if (!$livro) {
    http_response_code(404);
}

$disponivel = $livro &&
    $livro['disponibilidade'] === 'disponivel';

$preco = $livro
    ? number_format((float) $livro['preco'], 2, ',', '.')
    : '0,00';

$tokenCSRF = bsyncTokenCSRF();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $livro ? escaparLivro($livro['titulo']) . ' | B-Sync' : 'Livro não encontrado | B-Sync' ?>
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/detalhes_livro.css">
</head>

<body class="detalhes-page">

    <nav class="navbar">
        <div class="container">

            <a class="navbar-brand" href="../index.html">
                <img src="../assets/img/logo.png" alt="B-Sync">
            </a>

            <div class="page-breadcrumb">
                <a href="../index.html">Início</a>
                <i class="bi bi-chevron-right"></i>
                <a href="catalogo.php">Catálogo</a>
                <i class="bi bi-chevron-right"></i>
                <span>Detalhes do livro</span>
            </div>

        </div>
    </nav>

    <main class="detalhes-content">

        <div class="container">

            <?php if (!$livro): ?>

                <section class="not-found">

                    <div class="not-found-icon">
                        <i class="bi bi-book"></i>
                    </div>

                    <span class="details-label">CATÁLOGO B-SYNC</span>

                    <h1>Livro não encontrado</h1>

                    <p>
                        Este livro pode ter sido removido ou não está mais disponível no catálogo.
                    </p>

                    <a href="catalogo.php" class="reserve-btn">
                        Voltar ao catálogo
                    </a>

                </section>

            <?php else: ?>

                <section class="details-heading">

                    <span class="details-label">CATÁLOGO B-SYNC</span>

                    <h1>Conheça esta obra</h1>

                    <p>
                        Confira as informações e a disponibilidade deste livro.
                    </p>

                </section>

                <section class="book-panel">

                    <div class="book-cover-area">

                        <div class="book-cover">
                            <div class="cover-decoration">
                                <i class="bi bi-book-half"></i>
                            </div>

                            <span>B-SYNC</span>
                        </div>

                        <span class="cover-caption">
                            Explore novas histórias
                        </span>

                    </div>

                    <div class="book-details">

                        <div class="book-category">
                            <i class="bi bi-bookmark"></i>
                            <?= escaparLivro($livro['categoria']) ?>
                        </div>

                        <h2><?= escaparLivro($livro['titulo']) ?></h2>

                        <p class="book-author">
                            por <?= escaparLivro($livro['autor']) ?>
                        </p>

                        <div class="book-description">
                            <p>
                                Confira as informações desta obra e sua disponibilidade no catálogo da B-Sync.
                            </p>
                        </div>

                        <div class="details-divider"></div>

                        <div class="book-data">

                            <div class="data-item">
                                <span>Categoria</span>
                                <strong><?= escaparLivro($livro['categoria']) ?></strong>
                            </div>

                            <div class="data-item">
                                <span>Disponibilidade</span>

                                <strong class="status <?= $disponivel ? 'available' : 'unavailable' ?>">
                                    <i class="bi bi-circle-fill"></i>
                                    <?= $disponivel ? 'Disponível' : 'Indisponível' ?>
                                </strong>
                            </div>

                            <div class="data-item">
                                <span>Preço</span>
                                <strong>R$ <?= $preco ?></strong>
                            </div>

                        </div>

                        <?php if ($erro): ?>
                            <div class="alert alert-danger mt-3">
                                <?= escaparLivro($erro) ?>
                            </div>
                        <?php endif; ?>

                        <div class="book-actions">

                            <?php if ($disponivel): ?>

                                <?php if (!empty($_SESSION['usuario_id']) && ($_SESSION['usuario_tipo'] ?? '') === 'usuario'): ?>

                                    <form method="POST" action="detalhes-livro.php?id=<?= (int) $livro['id'] ?>">

                                        <input type="hidden" name="csrf_token"
                                            value="<?= escaparLivro($tokenCSRF) ?>">

                                        <button class="reserve-btn" type="submit">
                                            <i class="bi bi-bookmark-check"></i>
                                            Reservar livro
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <a href="login.php" class="reserve-btn">
                                        <i class="bi bi-box-arrow-in-right"></i>
                                        Entrar para reservar
                                    </a>

                                <?php endif; ?>

                            <?php else: ?>

                                <button class="reserve-btn" type="button" disabled>
                                    Livro indisponível
                                </button>

                            <?php endif; ?>

                            <a href="catalogo.php" class="catalog-link">
                                Continuar explorando
                            </a>

                        </div>

                    </div>

                </section>

            <?php endif; ?>

        </div>

    </main>

    <footer class="detalhes-footer">
        <div class="container">
            <p>
                © 2026 B-Sync • Sistema de Gerenciamento para Livrarias
            </p>
        </div>
    </footer>

</body>
</html>
