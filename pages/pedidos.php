<?php
require_once __DIR__ . '/../includes/protecao.php';
bsyncExigirUsuario();
require_once __DIR__ . '/../includes/conexao.php';

$usuarioId = (int) $_SESSION['usuario_id'];

function escaparPedido($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$nomesStatus = [
    'pendente' => 'Pendente',
    'em_processamento' => 'Em processamento',
    'concluido' => 'Concluído',
    'cancelado' => 'Cancelado'
];

$classesStatus = [
    'pendente' => 'status-pending',
    'em_processamento' => 'status-active',
    'concluido' => 'status-finished',
    'cancelado' => 'status-pending'
];

$pedidos = [];
$erro = '';

try {
    $sql = "
        SELECT
            p.id,
            p.status,
            p.data_pedido,
            GROUP_CONCAT(
                CONCAT(l.titulo, ' (', ip.quantidade, 'x)')
                ORDER BY l.titulo
                SEPARATOR ', '
            ) AS livros,
            COALESCE(
                SUM(ip.quantidade * ip.preco_unitario),
                0
            ) AS valor_total
        FROM pedidos p
        LEFT JOIN itens_pedido ip ON ip.pedido_id = p.id
        LEFT JOIN livros l ON l.id = ip.livro_id
        WHERE p.usuario_id = :usuario_id
        GROUP BY p.id, p.status, p.data_pedido
        ORDER BY p.data_pedido DESC
    ";

    $stmt = $conexao->prepare($sql);
    $stmt->execute([':usuario_id' => $usuarioId]);

    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Erro ao carregar pedidos: ' . $e->getMessage());
    $erro = 'Não foi possível carregar seus pedidos.';
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>B-Sync | Meus Pedidos</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/usuario.css">

</head>

<body class="user-page">

    <nav class="navbar navbar-expand-lg user-navbar">

        <div class="container">

            <a class="navbar-brand" href="../index.html">
                <img src="../assets/img/logo.png" alt="B-Sync">
            </a>

            <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#menu">

                <span class="navbar-toggler-icon"></span>

            </button>

            <div class="collapse navbar-collapse" id="menu">

                <ul class="navbar-nav ms-auto align-items-lg-center">

                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Início</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="reservas.php">Reservas</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active" href="pedidos.php">Pedidos</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="perfil.php">Perfil</a>
                    </li>

                    <li class="nav-item ms-lg-3">
                        <a class="btn btn-primary" href="logout.php">Sair</a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>

    <main class="user-content">

        <div class="container">

            <div class="user-title">
                <span>PEDIDOS</span>
                <h1>Meus pedidos</h1>
                <p>Acompanhe suas solicitações de livros.</p>
            </div>

            <?php if ($erro): ?>

                <div class="alert alert-danger">
                    <?= escaparPedido($erro) ?>
                </div>

            <?php endif; ?>

            <div class="user-table">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Pedido</th>
                                <th>Livros</th>
                                <th>Data</th>
                                <th>Valor</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($pedidos)): ?>

                                <tr>
                                    <td colspan="5" class="text-center py-5">

                                        <i class="bi bi-bag"
                                            style="font-size: 2rem; color: #5A3E85;"></i>

                                        <p class="mt-3 mb-2">
                                            Você ainda não possui pedidos.
                                        </p>

                                        <a href="catalogo.php">
                                            Explorar catálogo
                                        </a>

                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($pedidos as $pedido): ?>

                                    <?php
                                    $status = $pedido['status'];
                                    $nomeStatus = $nomesStatus[$status] ?? ucfirst($status);
                                    $classeStatus = $classesStatus[$status] ?? 'status-pending';
                                    ?>

                                    <tr>

                                        <td>
                                            #<?= (int) $pedido['id'] ?>
                                        </td>

                                        <td>
                                            <?= escaparPedido($pedido['livros'] ?: 'Nenhum livro registrado') ?>
                                        </td>

                                        <td>
                                            <?= date('d/m/Y', strtotime($pedido['data_pedido'])) ?>
                                        </td>

                                        <td>
                                            R$ <?= number_format((float) $pedido['valor_total'], 2, ',', '.') ?>
                                        </td>

                                        <td>
                                            <span class="status <?= $classeStatus ?>">
                                                <?= escaparPedido($nomeStatus) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </main>

    <footer class="user-footer">
        © 2026 B-Sync • Sistema de Gerenciamento para Livrarias
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
