// ==============================================
// JavaScript COMPLETO sem fetch (envio via POST)
// ==============================================

// Botões e inputs
const btnLogin = document.getElementById("btn-select-login");
const btnSignup = document.getElementById("btn-select-signup");
const btnPF = document.getElementById("btn-select-PF");
const btnPJ = document.getElementById("btn-select-PJ");

const operationType = document.getElementById("operationType");
const personType = document.getElementById("personType");

const dynamicFields = document.getElementById("dynamicFields");
const cpfCnpjLabel = document.getElementById("cpfCnpjLabel");
const cpfCnpjInput = document.getElementById("cpfCnpj");
const confirmPasswordContainer = document.getElementById("confirmPasswordContainer");

const passwordInput = document.getElementById("password");
const strengthBar = document.getElementById("strength-bar");
const passwordFeedback = document.getElementById("password-feedback");

// Atualiza o formulário com base nas opções selecionadas
function updateForm() {
  const opType = operationType.value;
  const pType = personType.value;

  // CPF ou CNPJ
  cpfCnpjLabel.textContent = (pType === "PF") ? "CPF" : "CNPJ";
  cpfCnpjInput.placeholder = (pType === "PF") ? "Digite seu CPF" : "Digite seu CNPJ";
  cpfCnpjInput.value = "";

  // Campos extras para cadastro
  dynamicFields.innerHTML = "";

  if (opType === "2") {
    const nameLabel = (pType === "PF") ? "Nome Completo" : "Nome da Empresa";
    const birth_date = (pType === "PF") ? `<div class="form-group"><label>Data de Nascimento</label><input type="date" name="birth_date" id="birth_date" required></div>` : "";
    dynamicFields.innerHTML = `
      <div class="form-group">
        <label>${nameLabel}</label>
        <input type="text" name="name" id="name" placeholder="${nameLabel}" required>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" id="email" placeholder="Digite seu email" required>
      </div>
      <div class="form-group">
        <label>Telefone</label>
        <input type="tel" name="phone" id="phone" placeholder="(00) 00000-0000" required>
      </div>
      ${birth_date}
    `;
    confirmPasswordContainer.style.display = "block";
    document.querySelector(".password-strength").style.display = "block";
  } else {
    confirmPasswordContainer.style.display = "none";
    document.querySelector(".password-strength").style.display = "none";
  }
}

// Botões de tipo de operação
btnLogin.onclick = () => {
  operationType.value = "1";
  toggleActive([btnLogin, btnSignup], btnLogin);
  updateForm();
};

btnSignup.onclick = () => {
  operationType.value = "2";
  toggleActive([btnLogin, btnSignup], btnSignup);
  updateForm();
};

btnPF.onclick = () => {
  personType.value = "PF";
  toggleActive([btnPF, btnPJ], btnPF);
  updateForm();
};

btnPJ.onclick = () => {
  personType.value = "PJ";
  toggleActive([btnPF, btnPJ], btnPJ);
  updateForm();
};

// Aplica classe active
function toggleActive(buttons, activeBtn) {
  buttons.forEach(btn => btn.classList.remove("active"));
  activeBtn.classList.add("active");
}

// Máscara de CPF/CNPJ
cpfCnpjInput.addEventListener("input", () => {
  let val = cpfCnpjInput.value.replace(/\D/g, '');
  if (personType.value === "PF") {
    val = val.replace(/(\d{3})(\d)/, "$1.$2");
    val = val.replace(/(\d{3})(\d)/, "$1.$2");
    val = val.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
  } else {
    val = val.replace(/^(\d{2})(\d)/, "$1.$2");
    val = val.replace(/^(\d{2})\.(\d{3})(\d)/, "$1.$2.$3");
    val = val.replace(/\.(\d{3})(\d)/, ".$1/$2");
    val = val.replace(/(\d{4})(\d)/, "$1-$2");
  }
  cpfCnpjInput.value = val;
});

// Máscara para telefone
addEventListener("input", (e) => {
  if (e.target.id === "phone") {
    let val = e.target.value.replace(/\D/g, '');
    val = val.replace(/^(\d{2})(\d)/g, "($1) $2");
    val = val.replace(/(\d{5})(\d)/, "$1-$2");
    e.target.value = val;
  }
});

// Força da senha
passwordInput.addEventListener("input", () => {
  const opType = operationType.value;
  if (opType !== "2") return;
  updatePasswordStrength(passwordInput.value);
});

function updatePasswordStrength(password) {
  const bar = document.getElementById("strength-bar");
  const feedback = document.getElementById("password-feedback");

  let strength = 0;
  let msg = [];

  if (password.length >= 8) strength += 25;
  else msg.push("8 caracteres");

  if (/[A-Z]/.test(password)) strength += 25;
  else msg.push("1 maiúscula");

  if (/\d/.test(password)) strength += 25;
  else msg.push("1 número");

  if (/[!@#$%^&*]/.test(password)) strength += 25;
  else msg.push("1 símbolo");

  bar.style.width = strength + "%";
  if (strength <= 25) bar.style.background = "#e63946";
  else if (strength <= 50) bar.style.background = "#f4a261";
  else if (strength <= 75) bar.style.background = "#e9c46a";
  else bar.style.background = "#2a9d8f";

  feedback.textContent = msg.length === 0 ? "Senha forte ✅" : "Falta: " + msg.join(", ");
}

// Atualiza ao carregar
updateForm();
