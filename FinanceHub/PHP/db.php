<?php
$host = "localhost";          // Onde está o banco (normalmente localhost)
$dbname = "finance_hub";       // Nome do banco de dados
$username = "root";           // Usuário do MySQL (XAMPP vem com "root" por padrão)
$password = "";               // Senha do MySQL (em XAMPP geralmente é vazia)

try {
    // Cria uma nova conexão PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    
    // Define que erros vão gerar exceções (ótimo para debug e segurança)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Se der erro, para tudo e mostra a mensagem
    die("Erro na conexão: " . $e->getMessage());
}