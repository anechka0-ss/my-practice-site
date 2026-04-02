document.addEventListener('DOMContentLoaded', function() {
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (navToggle) {
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            
            // Анимация кнопки
            const spans = this.querySelectorAll('span');
            if (navMenu.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        });
    }
   
    initSlider();
    
    initFormValidation();
    
    initScrollAnimation();
    
    initToastMessages();
});

function initSlider() {
    const slides = document.querySelectorAll('.slide');
    const prevBtn = document.querySelector('.prev');
    const nextBtn = document.querySelector('.next');
    const dotsContainer = document.querySelector('.slider-dots');
    
    if (!slides.length) return;
    
    let currentSlide = 0;
    let slideInterval;
    
    if (dotsContainer) {
        slides.forEach((_, index) => {
            const dot = document.createElement('div');
            dot.classList.add('dot');
            if (index === 0) dot.classList.add('active');
            dot.addEventListener('click', () => goToSlide(index));
            dotsContainer.appendChild(dot);
        });
    }
    
    const dots = document.querySelectorAll('.dot');
    
    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        if (dots.length) dots.forEach(dot => dot.classList.remove('active'));
        
        slides[index].classList.add('active');
        if (dots.length) dots[index].classList.add('active');
        currentSlide = index;
    }
    
    function nextSlide() {
        let newIndex = currentSlide + 1;
        if (newIndex >= slides.length) newIndex = 0;
        showSlide(newIndex);
    }
    
    function prevSlide() {
        let newIndex = currentSlide - 1;
        if (newIndex < 0) newIndex = slides.length - 1;
        showSlide(newIndex);
    }
    
    function goToSlide(index) {
        showSlide(index);
        resetInterval();
    }
    
    function startInterval() {
        slideInterval = setInterval(nextSlide, 3000);
    }
    
    function resetInterval() {
        clearInterval(slideInterval);
        startInterval();
    }
    
    if (prevBtn) prevBtn.addEventListener('click', () => { prevSlide(); resetInterval(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { nextSlide(); resetInterval(); });
    
    startInterval();
}

function initFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const inputs = this.querySelectorAll('input[required], select[required], textarea[required]');
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    showError(input, 'Поле обязательно для заполнения');
                    isValid = false;
                } else {
                    removeError(input);
                }
                
                if (input.type === 'email' && input.value) {
                    const emailPattern = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
                    if (!emailPattern.test(input.value)) {
                        showError(input, 'Введите корректный email');
                        isValid = false;
                    }
                }
                
                if (input.type === 'tel' && input.value && input.pattern) {
                    const phonePattern = new RegExp(input.pattern);
                    if (!phonePattern.test(input.value)) {
                        showError(input, 'Формат: 8(XXX)XXX-XX-XX');
                        isValid = false;
                    }
                }
                
                if (input.name === 'username' && input.value) {
    const usernamePattern = /^[a-zA-Z0-9]{5,}$/;
    if (!usernamePattern.test(input.value)) {
        showError(input, 'Логин: латиница и цифры, не менее 5 символов');
        isValid = false;
    }
}
                
                if (input.name === 'full_name' && input.value) {
                    const namePattern = /^[а-яА-ЯёЁ\s]+$/;
                    if (!namePattern.test(input.value)) {
                        showError(input, 'ФИО: только буквы кириллицы и пробелы');
                        isValid = false;
                    }
                }
                
                if (input.name === 'password' && input.value && input.value.length < 8) {
                    showError(input, 'Пароль должен быть не менее 8 символов');
                    isValid = false;
                }
                
                if (input.name === 'confirm_password' && input.value) {
                    const password = form.querySelector('input[name="password"]');
                    if (password && input.value !== password.value) {
                        showError(input, 'Пароли не совпадают');
                        isValid = false;
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showToast('Пожалуйста, исправьте ошибки в форме', 'error');
            }
        });
        
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                removeError(this);
            });
        });
    });
}

function showError(input, message) {
    input.classList.add('error');
    let errorDiv = input.parentNode.querySelector('.error-message');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.style.color = '#dc3545';
        errorDiv.style.fontSize = '0.85rem';
        errorDiv.style.marginTop = '0.25rem';
        input.parentNode.appendChild(errorDiv);
    }
    errorDiv.textContent = message;
}

function removeError(input) {
    input.classList.remove('error');
    const errorDiv = input.parentNode.querySelector('.error-message');
    if (errorDiv) errorDiv.remove();
}

function initScrollAnimation() {
    const elements = document.querySelectorAll('.service-card, .master-card, .feature-card');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    
    elements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'all 0.6s ease';
        observer.observe(el);
    });
}

function initToastMessages() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.animation = 'slideOut 0.5s ease forwards';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert ${type}`;
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.zIndex = '9999';
    toast.style.maxWidth = '300px';
    toast.style.animation = 'slideIn 0.5s ease';
    toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i> ${message}`;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.5s ease forwards';
        setTimeout(() => toast.remove(), 500);
    }, 3000);
}

function confirmAction(message) {
    return confirm(message);
}

function filterTable() {
    const statusFilter = document.getElementById('statusFilter');
    const dateFilter = document.getElementById('dateFilter');
    
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            window.location.href = updateQueryString('status', this.value);
        });
    }
    
    if (dateFilter) {
        dateFilter.addEventListener('change', function() {
            window.location.href = updateQueryString('date', this.value);
        });
    }
}

function updateQueryString(key, value) {
    const url = new URL(window.location.href);
    if (value && value !== 'all') {
        url.searchParams.set(key, value);
    } else {
        url.searchParams.delete(key);
    }
    return url.toString();
}

function initPhoneMask() {
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            
            if (value.length > 0) {
                let formatted = '8';
                if (value.length > 1) formatted += '(' + value.slice(1, 4);
                if (value.length > 4) formatted += ')' + value.slice(4, 7);
                if (value.length > 7) formatted += '-' + value.slice(7, 9);
                if (value.length > 9) formatted += '-' + value.slice(9, 11);
                this.value = formatted;
            }
        });
    });
}

initPhoneMask();

function animateStatusChange(element, newStatus) {
    if (element) {
        element.style.animation = 'pulse 0.5s ease';
        setTimeout(() => {
            element.style.animation = '';
        }, 500);
    }
}
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);