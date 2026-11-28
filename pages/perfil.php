<?php
require_once __DIR__ . '/../includes/protecao.php';
bsyncExigirUsuario();

require_once __DIR__ . '/../includes/conexao.php';

$usuarioId = (int) $_SESSION['usuario_id'];

$mensagem = '';
$erro = '';

function escaparPerfil($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!bsyncValidarCSRF($_POST['csrf_token'] ?? '')) {
        $erro = 'Solicitação inválida. Atualize a página.';
    } else {

        $nome = trim($_POST['nome'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));

        if ($nome === '' || $email === '') {
            $erro = 'Preencha todos os campos.';
        } elseif (mb_strlen($nome) > 100) {
            $erro = 'O nome deve ter até 100 caracteres.';
        } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Informe um e-mail válido.';
        } else {

            try {
                $verificar = $conexao->prepare(
                    'SELECT id FROM usuarios
                     WHERE email = :email AND id != :id'
                );

                $verificar->execute([
                    ':email' => $email,
                    ':id' => $usuarioId
                ]);

                if ($verificar->fetch()) {
                    $erro = 'Este e-mail já está sendo utilizado.';
                } else {

                    $atualizar = $conexao->prepare(
                        'UPDATE usuarios
                         SET nome = :nome, email = :email
                         WHERE id = :id'
                    );

                    $atualizar->execute([
                        ':nome' => $nome,
                        ':email' => $email,
                        ':id' => $usuarioId
                    ]);

                    $_SESSION['usuario_nome'] = $nome;
                    $_SESSION['usuario_email'] = $email;

                    $mensagem = 'Seus dados foram atualizados com sucesso.';
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $erro = 'Não foi possível atualizar seus dados.';
            }
        }
    }
}

try {
    $consulta = $conexao->prepare(
        'SELECT id, nome, email, criado_em
         FROM usuarios
         WHERE id = :id'
    );

    $consulta->execute([':id' => $usuarioId]);
    $usuario = $consulta->fetch();

    if (!$usuario) {
        session_destroy();
        header('Location: login.php');
        exit;
    }

    $contagem = $conexao->prepare(
        "SELECT
            (SELECT COUNT(*) FROM reservas WHERE usuario_id = :id1) AS reservas,
            (SELECT COUNT(*) FROM pedidos WHERE usuario_id = :id2) AS pedidos,
            (SELECT COUNT(*) FROM reservas
             WHERE usuario_id = :id3 AND status = 'concluida')
            +
            (SELECT COUNT(*) FROM pedidos
             WHERE usuario_id = :id4 AND status = 'concluido')
            AS concluidos"
    );

    $contagem->execute([
        ':id1' => $usuarioId,
        ':id2' => $usuarioId,
        ':id3' => $usuarioId,
        ':id4' => $usuarioId
    ]);

    $atividade = $contagem->fetch();

} catch (PDOException $e) {
    error_log($e->getMessage());
    $erro = 'Não foi possível carregar as informações do perfil.';
    $usuario = [
        'nome' => $_SESSION['usuario_nome'] ?? '',
        'email' => $_SESSION['usuario_email'] ?? '',
        'criado_em' => null
    ];

    $atividade = [
        'reservas' => 0,
        'pedidos' => 0,
        'concluidos' => 0
    ];
}

$tokenCSRF = bsyncTokenCSRF();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>B-Sync | Meu Perfil</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../assets/css/style.css">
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
                        <a class="nav-link" href="pedidos.php">Pedidos</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active" href="perfil.php">Perfil</a>
                    </li>

                    <li class="nav-item ms-lg-3">
                        <a href="logout.php" class="btn btn-primary">Sair</a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>

    <main class="user-content">

        <div class="container">

            <div class="user-title">
                <span>MEU PERFIL</span>
                <h1>Minhas informações</h1>
                <p>Gerencie seus dados e acompanhe sua atividade no B-Sync.</p>
            </div>

            <?php if ($mensagem): ?>
                <div class="alert alert-success">
                    <?= escaparPerfil($mensagem) ?>
                </div>
            <?php endif; ?>

            <?php if ($erro): ?>
                <div class="alert alert-danger">
                    <?= escaparPerfil($erro) ?>
                </div>
            <?php endif; ?>

            <div class="profile-container">

                <div class="profile-header">

                    <div class="profile-avatar">
                        <i class="bi bi-person"></i>
                    </div>

                    <div>
                        <h2><?= escaparPerfil($usuario['nome']) ?></h2>
                        <p><?= escaparPerfil($usuario['email']) ?></p>

                        <span class="status status-active">
                            Usuário ativo
                        </span>
                    </div>

                </div>

                <div class="profile-section">

                    <h3>Informações pessoais</h3>

                    <form method="POST" action="perfil.php">

                        <input type="hidden" name="csrf_token"
                            value="<?= escaparPerfil($tokenCSRF) ?>">

                        <div class="row g-4">

                            <div class="col-md-6">

                                <div class="profile-field">

                                    <label for="nome">Nome</label>

                                    <input
                                        type="text"
                                        id="nome"
                                        name="nome"
                                        maxlength="100"
                                        value="<?= escaparPerfil($usuario['nome']) ?>"
                                        required>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="profile-field">

                                    <label for="email">E-mail</label>

                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        maxlength="150"
                                        value="<?= escaparPerfil($usuario['email']) ?>"
                                        required>

                                </div>

                            </div>

                        </div>

                        <div class="profile-actions mt-4">

                            <button type="submit" class="btn btn-primary">
                                Salvar alterações
                            </button>

                            <a href="dashboard.php" class="btn btn-outline-primary">
                                Voltar
                            </a>

                        </div>

                    </form>

                </div>

                <div class="profile-section">

                    <h3>Minha atividade</h3>

                    <div class="row g-3">

                        <div class="col-md-4">
                            <div class="activity-card">
                                <i class="bi bi-bookmark"></i>
                                <strong><?= (int) $atividade['reservas'] ?></strong>
                                <span>Reservas</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="activity-card">
                                <i class="bi bi-bag"></i>
                                <strong><?= (int) $atividade['pedidos'] ?></strong>
                                <span>Pedidos</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="activity-card">
                                <i class="bi bi-check-circle"></i>
                                <strong><?= (int) $atividade['concluidos'] ?></strong>
                                <span>Concluídos</span>
                            </div>
                        </div>

                    </div>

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
