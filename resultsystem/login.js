
const container = document.querySelector('.container');
const registerBtn = document.querySelector('.register-btn');
const loginBtn = document.querySelector('.login-btn');

// Show register form
registerBtn.addEventListener('click', () => {
    container.classList.add('active');
});

// Show login form
loginBtn.addEventListener('click', () => {
    container.classList.remove('active');
});

// Optional: Save registered username/password to autofill login
const registerForm = document.getElementById('registerForm');

registerForm.addEventListener('submit', function(e){
    e.preventDefault();
    const username = document.getElementById('reg-username').value;
    const password = document.getElementById('reg-password').value;

    localStorage.setItem('rms_username', username);
    localStorage.setItem('rms_password', password);

    alert('Registered successfully!');
    container.classList.remove('active');

    // Autofill login form
    document.getElementById('login-username').value = username;
    document.getElementById('login-password').value = password;
});