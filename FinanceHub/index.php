<?php
require_once "PHP/db.php"; 
session_start();

$error = "";
$success = "";

// =========================
// Funções auxiliares
// =========================

// Valida CPF
function validateCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) return false;
    }
    return true;
}

// Valida CNPJ
function validateCNPJ($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    if (strlen($cnpj) != 14 || preg_match('/(\d)\1{13}/', $cnpj)) return false;
    $tamanho = [12, 13];
    $multiplicador = [
        [5,4,3,2,9,8,7,6,5,4,3,2],
        [6,5,4,3,2,9,8,7,6,5,4,3,2]
    ];
    for ($i = 0; $i < 2; $i++) {
        $soma = 0;
        for ($j = 0; $j < count($multiplicador[$i]); $j++) {
            $soma += $cnpj[$j] * $multiplicador[$i][$j];
        }
        $digito = $soma % 11;
        $digito = ($digito < 2) ? 0 : 11 - $digito;
        if ($cnpj[$tamanho[$i]] != $digito) return false;
    }
    return true;
}

// =========================
// Processamento do formulário
// =========================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $operationType = $_POST["operationType"]; // 2 = cadastro, 1 = login
    $personType = $_POST["personType"];       // PF ou PJ

    // =======================
    // CADASTRO (operationType = 2)
    // =======================
    if ($operationType == "2") {
        if ($personType === "PF") {
            $name = trim($_POST["name"]);
            $cpf = preg_replace('/[^0-9]/', '', $_POST["cpfCnpj"]);
            $birth = $_POST["birth_date"];
            $email = trim($_POST["email"]);
            $phone = trim($_POST["phone"]);
            $password = $_POST["password"];
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Verificações
            if (strlen($name) < 3) {
                $error = "Nome muito curto.";
            } elseif (!validateCPF($cpf)) {
                $error = "CPF inválido.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "E-mail inválido.";
            } else {
                // Verifica duplicidade
                $stmt = $pdo->prepare("SELECT id FROM users_pf WHERE cpf = ? OR email = ?");
                $stmt->execute([$cpf, $email]);
                if ($stmt->rowCount() > 0) {
                    $error = "Usuário PF já cadastrado.";
                } else {
                    $insert = $pdo->prepare("INSERT INTO users_pf (name, cpf, birth_date, email, phone, password_hash, is_pro) 
                        VALUES (?, ?, ?, ?, ?, ?, 0)");
                    if ($insert->execute([$name, $cpf, $birth, $email, $phone, $hash])) {
                        $success = "Cadastro PF realizado com sucesso! Agora faça login.";
                    } else {
                        $error = "Erro ao cadastrar usuário PF.";
                    }
                }
            }
        } elseif ($personType === "PJ") {
            $companyName = trim($_POST["name"]);
            $cnpj = preg_replace('/[^0-9]/', '', $_POST["cpfCnpj"]);
            $email = trim($_POST["email"]);
            $phone = trim($_POST["phone"]);
            $password = $_POST["password"];
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Verificações
            if (strlen($companyName) < 3) {
                $error = "Nome da empresa muito curto.";
            } elseif (!validateCNPJ($cnpj)) {
                $error = "CNPJ inválido.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "E-mail inválido.";
            } else {
                // Verifica duplicidade
                $stmt = $pdo->prepare("SELECT id FROM users_pj WHERE cnpj = ? OR email = ?");
                $stmt->execute([$cnpj, $email]);
                if ($stmt->rowCount() > 0) {
                    $error = "Empresa já cadastrada.";
                } else {
                    $insert = $pdo->prepare("INSERT INTO users_pj (company_name, cnpj, email, phone, password_hash, is_pro) 
                        VALUES (?, ?, ?, ?, ?, 0)");
                    if ($insert->execute([$companyName, $cnpj, $email, $phone, $hash])) {
                        $success = "Cadastro PJ realizado com sucesso! Agora faça login.";
                    } else {
                        $error = "Erro ao cadastrar empresa PJ.";
                    }
                }
            }
        }
    }

    // =======================
    // LOGIN (operationType = 1)
    // =======================
    elseif ($operationType == "1") {
        $cpf_cnpj = preg_replace('/[^0-9]/', '', $_POST["cpfCnpj"]);
        $password = $_POST["password"];

        // Login PF
        $stmt = $pdo->prepare("SELECT * FROM users_pf WHERE cpf = ? OR email = ?");
        $stmt->execute([$cpf_cnpj, $_POST["cpfCnpj"]]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password_hash"])) {
            setcookie("user_id", $user["id"], time() + 3600, "/");
            setcookie("user_type", $personType, time() + 3600, "/");
            setcookie("user_pro", $user["is_pro"], time() + 3600, "/");
            header("Location: pages/homepage.php");
            exit;
        }

        // Login PJ
        $stmt = $pdo->prepare("SELECT * FROM users_pj WHERE cnpj = ? OR email = ?");
        $stmt->execute([$cpf_cnpj, $_POST["cpfCnpj"]]);
        $company = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($company && password_verify($password, $company["password_hash"])) {
            setcookie("user_id", $company["id"], time() + 3600, "/");
            setcookie("user_type", "PJ", time() + 3600, "/");
            setcookie("user_pro", $company["is_pro"], time() + 3600, "/");
            header("Location: pages/homepage.php");
            exit;
        }

        $error = "CPF/CNPJ ou senha inválidos.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FinanceHub - Login / Cadastro</title>
  <link rel="stylesheet/less" href="less/form.less">
  <link rel="stylesheet/less" href="less/page.less">
</head>
<body>
  <div class="auth-container">
    <!-- Alternância Login/Cadastro -->
    <div class="toggle-buttons">
      <button type="button" id="btn-select-login" class="active">Login</button>
      <button type="button" id="btn-select-signup">Cadastro</button>
    </div>

    <!-- Alternância PF/PJ -->
    <div class="toggle-person">
      <button type="button" id="btn-select-PF" class="active">Pessoa Física</button>
      <button type="button" id="btn-select-PJ">Pessoa Jurídica</button>
    </div>

    <!-- Formulário -->
    <form id="authForm" method="post" novalidate>
      <input type="hidden" name="operationType" id="operationType" value="1"> <!-- 1=Login, 2=Cadastro -->
      <input type="hidden" name="personType" id="personType" value="PF"> <!-- PF ou PJ -->

      <!-- Campos extras (Cadastro) -->
      <div id="dynamicFields"></div>

      <!-- CPF/CNPJ -->
      <div class="form-group">
        <label id="cpfCnpjLabel">CPF</label>
        <input type="text" name="cpfCnpj" id="cpfCnpj" placeholder="Digite seu CPF" required>
      </div>

      <!-- Senha -->
      <div class="form-group">
        <label>Senha</label>
        <input type="password" id="password" name="password" required>
        <div class="password-strength">
          <div id="strength-bar"></div>
        </div>
        <small id="password-feedback" class="feedback-text"></small>
    </div>

      <!-- Confirmar senha (Cadastro) -->
      <div id="confirmPasswordContainer" class="form-group" style="display:none;">
        <label>Confirmar Senha</label>
        <input type="password" name="confirmPassword" id="confirmPassword" placeholder="Confirme sua senha" minlength="6">
      </div>

      <button type="submit" class="btn-submit">Continuar</button>
    </form>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <?php if (!empty($success)) echo "<p class='success'>$success</p>"; ?>
  </div>

  <!-- JS -->
  <script src="js/login-signup.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/less" ></script>
</body>
</html>
