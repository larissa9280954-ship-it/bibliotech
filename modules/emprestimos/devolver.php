
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: index.php');
    exit;
}

$mensagem = '';

try {
    // Iniciar transação
    $pdo->beginTransaction();

    // Buscar empréstimo
    $stmt = $pdo->prepare(
        'SELECT id, livro_id, status
         FROM emprestimos
         WHERE id = :id
         FOR UPDATE'
    );

    $stmt->execute(['id' => $id]);

    $emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar se o empréstimo existe
    if (!$emprestimo) {
        throw new Exception('Empréstimo não encontrado.');
    }

    // Verificar se o empréstimo ainda está ativo
    if ($emprestimo['status'] !== 'ativo') {
        throw new Exception('Este empréstimo já foi devolvido ou não está ativo.');
    }

    // Registrar data real e alterar status
    $stmt = $pdo->prepare(
        "UPDATE emprestimos
         SET data_devolucao_real = :data_devolucao_real,
             status = 'devolvido'
         WHERE id = :id
         AND status = 'ativo'"
    );

    $stmt->execute([
        'data_devolucao_real' => date('Y-m-d'),
        'id' => $id
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new Exception('Não foi possível registrar a devolução.');
    }

    // Aumentar quantidade disponível do livro
    $stmt = $pdo->prepare(
        'UPDATE livros
         SET quantidade_disponivel = quantidade_disponivel + 1
         WHERE id = :id
         AND quantidade_disponivel < quantidade_total'
    );

    $stmt->execute([
        'id' => $emprestimo['livro_id']
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new Exception('Não foi possível atualizar a quantidade disponível do livro.');
    }

    // Confirmar transação
    $pdo->commit();

    $mensagem = 'Livro devolvido com sucesso!';

} catch (Exception $e) {

    // Desfazer alterações em caso de erro
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $mensagem = $e->getMessage();

} catch (PDOException $e) {

    // Desfazer alterações em caso de erro no banco
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $mensagem = 'Erro ao registrar a devolução no banco de dados.';
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devolução</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1>Registrar devolução</h1>

        <div class="alert">
            <?= htmlspecialchars($mensagem) ?>
        </div>

        <a class="button" href="index.php">Voltar</a>
    </div>
</main>

</body>
</html>
