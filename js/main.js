const menuBtn = document.getElementById("menu-btn");
const navLinks = document.getElementById("nav-links");
const menuBtnIcon = menuBtn.querySelector("i");

menuBtn.addEventListener("click", (e) => {
  navLinks.classList.toggle("open");

  const isOpen = navLinks.classList.contains("open");
  menuBtnIcon.setAttribute("class", isOpen ? "ri-close-line" : "ri-menu-line");
});

navLinks.addEventListener("click", (e) => {
  navLinks.classList.remove("open");
  menuBtnIcon.setAttribute("class", "ri-menu-line");
});

const scrollRevealOption = {
  distance: "50px",
  origin: "bottom",
  duration: 1000,
};

// header container
if (typeof ScrollReveal !== 'undefined') {
  ScrollReveal().reveal(".header__container h1", {
    ...scrollRevealOption,
  });

  ScrollReveal().reveal(".header__container p", {
    ...scrollRevealOption,
    delay: 500,
  });

  ScrollReveal().reveal(".header__container form", {
    ...scrollRevealOption,
    delay: 1000,
  });

  ScrollReveal().reveal(".header__container a", {
    ...scrollRevealOption,
    delay: 1500,
  });
}

// Swiper (apenas se existir)
if (typeof Swiper !== 'undefined' && document.querySelector('.swiper')) {
  const swiper = new Swiper(".swiper", {
    loop: true,
    pagination: {
      el: ".swiper-pagination",
    },
  });
}

// Modal de autenticação
const authModal = document.getElementById("auth-modal");
const closeModal = document.getElementById("close-modal");
const loginBtn = document.querySelector(".login-btn");

// Verificar se elementos existem antes de adicionar event listeners
if (loginBtn) {
  loginBtn.addEventListener("click", () => {
    authModal.style.display = "flex";
  });
}

if (closeModal) {
  closeModal.addEventListener("click", () => {
    authModal.style.display = "none";
  });
}

// Fechar modal clicando fora
window.addEventListener("click", (e) => {
  if (e.target === authModal) {
    authModal.style.display = "none";
  }
});

// Alternar entre Login e Cadastro
document.querySelectorAll(".tab-btn").forEach(btn => {
  btn.addEventListener("click", () => {
    document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove("active"));
    document.querySelectorAll(".modal-tab-content").forEach(tab => tab.classList.remove("active"));

    btn.classList.add("active");
    document.getElementById(btn.dataset.tab).classList.add("active");
  });
});

// Função para mostrar mensagem
function showMessage(elementId, message, isError = false) {
  const messageElement = document.getElementById(elementId);
  messageElement.textContent = message;
  messageElement.className = isError ? 'message error' : 'message success';
  messageElement.style.display = 'block';
  
  // Esconder mensagem após 5 segundos
  setTimeout(() => {
    messageElement.style.display = 'none';
  }, 5000);
}

// Login
const loginForm = document.getElementById("login-form");
if (loginForm) {
  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    
    const formData = new FormData(loginForm);
    formData.append('action', 'login');
    
    try {
      const response = await fetch('auth.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        showMessage('login-message', data.message);
        setTimeout(() => {
          window.location.href = data.redirect || 'index.php';
        }, 1500);
      } else {
        showMessage('login-message', data.message, true);
      }
    } catch (error) {
      showMessage('login-message', 'Erro ao fazer login. Tente novamente.', true);
    }
  });
}

// Cadastro
const registerForm = document.getElementById("register-form");
if (registerForm) {
  registerForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    
    const formData = new FormData(registerForm);
    formData.append('action', 'register');
    
    try {
      const response = await fetch('auth.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        showMessage('register-message', data.message);
        
        // Se foi solicitado para mudar para login
        if (data.action === 'switch_to_login') {
          setTimeout(() => {
            // Limpar formulário
            registerForm.reset();
            
            // Mudar para aba de login
            document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove("active"));
            document.querySelectorAll(".modal-tab-content").forEach(tab => tab.classList.remove("active"));
            
            document.querySelector('[data-tab="login"]').classList.add("active");
            document.getElementById("login").classList.add("active");
          }, 1500);
        }
      } else {
        showMessage('register-message', data.message, true);
      }
    } catch (error) {
      showMessage('register-message', 'Erro ao fazer cadastro. Tente novamente.', true);
    }
  });
}

// Botões de compra (para página de produtos)
document.querySelectorAll('.btn-comprar').forEach(btn => {
  btn.addEventListener('click', function() {
    const produtoId = this.dataset.produto;
    
    // Verificar se usuário está logado
    if (!document.querySelector('.user-menu')) {
      alert('Você precisa estar logado para comprar produtos!');
      authModal.style.display = "flex";
      return;
    }
    
    // Aqui você pode implementar a lógica de compra
    alert(`Produto ${produtoId} adicionado ao carrinho!`);
  });
});

// Animação suave para links âncora
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      target.scrollIntoView({
        behavior: 'smooth'
      });
    }
  });
});

// Atualizar contador do carrinho
function updateCartCount(count) {
  const cartCount = document.getElementById('cart-count');
  cartCount.textContent = count;
  
  if (count > 0) {
    cartCount.classList.remove('hidden');
  } else {
    cartCount.classList.add('hidden');
  }
  
  // Animação de pulso
  document.querySelector('.cart-icon').classList.add('pulse');
  setTimeout(() => {
    document.querySelector('.cart-icon').classList.remove('pulse');
  }, 600);
}