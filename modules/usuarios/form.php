
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';

// Buscar alunos cadastrados
$stmt = $pdo->prepare(
    "SELECT id, nome FROM usuarios
     WHERE tipo = 'aluno' AND status = 'ativo'
     ORDER BY nome"
);
$stmt->execute();
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar livros cadastrados
$stmt = $pdo->prepare(
    'SELECT id, titulo, quantidade_disponivel
     FROM livros
     ORDER BY titulo'
);
$stmt->execute();
$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_id = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
    $livro_id = filter_input(INPUT_POST, 'livro_id', FILTER_VALIDATE_INT);
    $data_devolucao_prevista = trim($_POST['data_devolucao_prevista'] ?? '');

    // Validar campos obrigatórios
    if (!$usuario_id || !$livro_id || empty($data_devolucao_prevista)) {
        $mensagem = 'Preencha todos os campos obrigatórios.';
    } else {

        // Validar a data de devolução
        $data = DateTime::createFromFormat('!Y-m-d', $data_devolucao_prevista);

        if (
            !$data ||
            $data->format('Y-m-d') !== $data_devolucao_prevista ||
            $data_devolucao_prevista <= date('Y-m-d')
        ) {
            $mensagem = 'Informe uma data de devolução válida e futura.';
        } else {

            try {
                // Iniciar transação
                $pdo->beginTransaction();

                // Verificar se o usuário é um aluno ativo
                $stmt = $pdo->prepare(
                    "SELECT id FROM usuarios
                     WHERE id = :id
                     AND tipo = 'aluno'
                     AND status = 'ativo'"
                );

                $stmt->execute(['id' => $usuario_id]);

                if (!$stmt->fetch()) {
                    throw new Exception('Aluno não encontrado ou inativo.');
                }

                // Verificar disponibilidade do livro
                $stmt = $pdo->prepare(
                    'SELECT quantidade_disponivel
                     FROM livros
                     WHERE id = :id
                     FOR UPDATE'
                );

                $stmt->execute(['id' => $livro_id]);
                $livro = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$livro) {
                    throw new Exception('Livro não encontrado.');
                }

                if ($livro['quantidade_disponivel'] <= 0) {
                    throw new Exception('Este livro não possui exemplares disponíveis.');
                }

                // Registrar empréstimo
                $stmt = $pdo->prepare(
                    'INSERT INTO emprestimos
                    (usuario_id, livro_id, data_retirada, data_devolucao_prevista, status)
                    VALUES
                    (:usuario_id, :livro_id, :data_retirada, :data_devolucao_prevista, :status)'
                );

                $stmt->execute([
                    'usuario_id' => $usuario_id,
                    'livro_id' => $livro_id,
                    'data_retirada' => date('Y-m-d'),
                    'data_devolucao_prevista' => $data_devolucao_prevista,
                    'status' => 'ativo'
                ]);

                // Diminuir quantidade disponível
                $stmt = $pdo->prepare(
                    'UPDATE livros
                     SET quantidade_disponivel = quantidade_disponivel - 1
                     WHERE id = :id
                     AND quantidade_disponivel > 0'
                );

                $stmt->execute(['id' => $livro_id]);

                if ($stmt->rowCount() !== 1) {
                    throw new Exception('Não foi possível atualizar a quantidade disponível.');
                }

                // Confirmar transação
                $pdo->commit();

                $mensagem = 'Empréstimo registrado com sucesso!';

            } catch (Exception $e) {

                // Desfazer operações em caso de erro
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $mensagem = $e->getMessage();
            } catch (PDOException $e) {

                // Desfazer operações em caso de erro no banco
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $mensagem = 'Erro ao registrar empréstimo no banco de dados.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo empréstimo</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1>Novo empréstimo</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <label>Selecionar aluno</label>
            <select name="usuario_id" required>
                <option value="">Selecione um aluno</option>

                <?php foreach ($usuarios as $usuario): ?>
                    <option value="<?= $usuario['id'] ?>">
                        <?= htmlspecialchars($usuario['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Selecionar livro</label>
            <select name="livro_id" required>
                <option value="">Selecione um livro</option>

                <?php foreach ($livros as $livro): ?>
                    <option
                        value="<?= $livro['id'] ?>"
                        <?= $livro['quantidade_disponivel'] <= 0 ? 'disabled' : '' ?>
                    >
                        <?= htmlspecialchars($livro['titulo']) ?>
                        (Disponíveis: <?= $livro['quantidade_disponivel'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Data prevista para devolução</label>
            <input
                type="date"
                name="data_devolucao_prevista"
                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                required
            >

            <button type="submit">Registrar empréstimo</button>

        </form>
    </div>
</main>

</body>
</html>
