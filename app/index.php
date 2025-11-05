<?php
// ====================================================================
// 1. Lógica de Conexão com o Banco de Dados (PDO)
// ====================================================================
$host = 'db'; // O nome do serviço no docker-compose é o hostname!
$db   = 'cadastro_db';
$user = 'user_app';
$pass = 'user_password';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
     
     die("Erro de conexão com o banco de dados: " . $e->getMessage());
}

$mensagem = '';

// ====================================================================
// 2. Lógica de Inserção (Manipulação do Formulário)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($nome) || empty($email)) {
        $mensagem = '<div class="alerta erro">Por favor, preencha todos os campos.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = '<div class="alerta erro">O e-mail fornecido é inválido.</div>';
    } else {
        try {
            // Prepared Statement: essencial para segurança (previne SQL Injection)
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email) VALUES (?, ?)");
            $stmt->execute([$nome, $email]);
            $mensagem = '<div class="alerta sucesso">Usuário **' . htmlspecialchars($nome) . '** cadastrado com sucesso!</div>';
        } catch (\PDOException $e) {
            // Código 23000 é geralmente violação de chave única (e-mail já existe)
            if ($e->getCode() == '23000') {
                $mensagem = '<div class="alerta erro">Este e-mail já está cadastrado.</div>';
            } else {
                $mensagem = '<div class="alerta erro">Erro ao cadastrar: ' . $e->getMessage() . '</div>';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro PHP + MySQL + Docker</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background-color: #f4f4f9; }
        .container { max-width: 600px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        input[type="text"], input[type="email"] { width: calc(100% - 22px); padding: 10px; margin: 8px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #5cb85c; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background-color: #4cae4c; }
        .alerta { padding: 15px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
        .alerta.sucesso { background-color: #dff0d8; color: #3c763d; border: 1px solid #d6e9c6; }
        .alerta.erro { background-color: #f2dede; color: #a94442; border: 1px solid #ebccd1; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Demonstração: PHP, PDO e Docker</h1>
        <p>Preencha os dados abaixo. O PHP se conectará ao MySQL (container "db") para armazená-los.</p>

        <?php echo $mensagem; // Exibe a mensagem de sucesso ou erro ?>

        <form method="POST">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

            <button type="submit">Cadastrar Usuário</button>
        </form>

        <h2>Usuários Cadastrados</h2>
        <?php
        $stmt = $pdo->query("SELECT id, nome, email, data_cadastro FROM usuarios ORDER BY data_cadastro DESC");
        $usuarios = $stmt->fetchAll();
        
        if ($usuarios) {
            echo '<table><thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Data</th></tr></thead><tbody>';
            foreach ($usuarios as $usuario) {
                echo '<tr>';
                echo '<td>' . $usuario['id'] . '</td>';
                echo '<td>' . htmlspecialchars($usuario['nome']) . '</td>';
                echo '<td>' . htmlspecialchars($usuario['email']) . '</td>';
                echo '<td>' . $usuario['data_cadastro'] . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>Nenhum usuário cadastrado ainda.</p>';
        }
        ?>
    </div>
</body>
</html>