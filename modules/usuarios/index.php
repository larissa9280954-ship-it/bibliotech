
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

// Buscar livros cadastrados
$stmt = $pdo->prepare(
    'SELECT id, titulo, autor, ano_publicacao, quantidade_total, quantidade_disponivel
     FROM livros
     ORDER BY titulo'
);

$stmt->execute();

$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livros — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="page-title">
        <h1>Livros</h1>

        <a class="button" href="form.php">Novo livro</a>
    </div>

    <div class="card">

        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Autor</th>
                    <th>Ano de publicação</th>
                    <th>Quantidade total</th>
                    <th>Quantidade disponível</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($livros as $livro): ?>
                <tr>
                    <td><?= htmlspecialchars($livro['titulo']) ?></td>

                    <td><?= htmlspecialchars($livro['autor']) ?></td>

                    <td><?= htmlspecialchars((string) $livro['ano_publicacao']) ?></td>

                    <td><?= htmlspecialchars((string) $livro['quantidade_total']) ?></td>

                    <td><?= htmlspecialchars((string) $livro['quantidade_disponivel']) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($livros)): ?>
                <tr>
                    <td colspan="5">Nenhum livro cadastrado.</td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>

