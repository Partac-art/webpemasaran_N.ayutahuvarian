// =========================================
// ANIMASI DAN SLIDESHOW FUNCTIONS
// =========================================

// Slideshow functionality
let currentSlide = 0;
let slideInterval;
const slides = document.querySelectorAll('.slide');
const dots = document.querySelectorAll('.dot');

function initSlideshow() {
    if (slides.length === 0) return;
    
    // Set interval untuk auto slide
    slideInterval = setInterval(nextSlide, 5000);
    
    // Event listeners untuk dots
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            goToSlide(index);
        });
    });
    
    // Pause slideshow on hover
    const slideshow = document.querySelector('.hero-slideshow');
    if (slideshow) {
        slideshow.addEventListener('mouseenter', () => {
            clearInterval(slideInterval);
        });
        
        slideshow.addEventListener('mouseleave', () => {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 5000);
        });
        
        // Untuk mobile: pause on touch
        slideshow.addEventListener('touchstart', () => {
            clearInterval(slideInterval);
        });
        
        slideshow.addEventListener('touchend', () => {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 5000);
        });
    }
}

function nextSlide() {
    const next = (currentSlide + 1) % slides.length;
    goToSlide(next);
}

function goToSlide(index) {
    // Remove active class from current slide and dot
    slides[currentSlide].classList.remove('active');
    dots[currentSlide].classList.remove('active');
    
    // Add active class to new slide and dot
    currentSlide = index;
    slides[currentSlide].classList.add('active');
    dots[currentSlide].classList.add('active');
}

// Scroll animation dengan Intersection Observer
function initScrollAnimations() {
    const elements = document.querySelectorAll('.scroll-animate');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Tambahkan delay berdasarkan posisi element
                const delay = entry.target.getAttribute('data-delay') || 0;
                setTimeout(() => {
                    entry.target.classList.add('visible');
                }, delay);
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    elements.forEach(element => {
        observer.observe(element);
    });
}

// Animation on load
function initLoadAnimations() {
    // Add scroll-animate class to elements
    const aboutContent = document.querySelector('.about-content');
    const footerContent = document.querySelector('.footer-content');
    const productCards = document.querySelectorAll('.product-card');
    
    if (aboutContent) aboutContent.classList.add('scroll-animate');
    if (footerContent) footerContent.classList.add('scroll-animate');
    
    productCards.forEach((card, index) => {
        card.classList.add('scroll-animate');
        card.setAttribute('data-delay', (index * 100) + 200);
    });
    
    // Tambahkan delay untuk section titles
    const sectionTitles = document.querySelectorAll('.section-title, .section-subtitle');
    sectionTitles.forEach((title, index) => {
        title.classList.add('scroll-animate');
        title.setAttribute('data-delay', index * 100);
    });
}

// Hamburger menu animation
function enhanceHamburgerAnimation() {
    const hamburger = document.getElementById('hamburger');
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            this.classList.toggle('active');
            // Tambahkan efek animasi pada garis hamburger
            const spans = this.querySelectorAll('span');
            spans.forEach(span => {
                span.style.transition = 'all 0.3s ease';
            });
        });
    }
}

// Smooth scroll enhancement
function enhanceSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#' || href === '#home') return;
            
            const targetElement = document.querySelector(href);
            if (targetElement) {
                e.preventDefault();
                
                // Close mobile menu
                navMenu.classList.remove('active');
                hamburger.classList.remove('active');
                
                // Smooth scroll dengan offset
                const headerOffset = 80;
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
                
                // Tambahkan efek aktif pada nav link
                document.querySelectorAll('.nav-link').forEach(link => {
                    link.classList.remove('active');
                });
                this.classList.add('active');
            }
        });
    });
}

// Cart icon animation
function enhanceCartAnimations() {
    const cartButtons = document.querySelectorAll('.cart-icon-container, #mobileCartIcon');
    
    cartButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Tambahkan efek bounce
            this.style.transform = 'scale(0.9)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
        });
    });
}

// Initialize all animations
function initAnimations() {
    initSlideshow();
    initLoadAnimations();
    setTimeout(() => {
        initScrollAnimations();
    }, 1000); // Tunggu animasi load selesai
    enhanceHamburgerAnimation();
    enhanceSmoothScroll();
    enhanceCartAnimations();
}

// =========================================
// UPDATE DOMContentLoaded EVENT LISTENER
// =========================================

// Di dalam event listener DOMContentLoaded yang sudah ada, tambahkan:
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Aplikasi dimulai...');
    
    // Panggil fungsi animasi
    initAnimations();
    
    // ... kode yang sudah ada tetap dipertahankan ...
    
    // Di bagian akhir, setelah semua event listener
    setTimeout(() => {
        console.log('✨ Animasi diinisialisasi');
    }, 100);
});

// =========================================
// HANDLE WINDOW RESIZE UNTUK RESPONSIVENESS
// =========================================

let resizeTimeout;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(function() {
        // Reset slideshow untuk menghindari bug pada mobile
        if (window.innerWidth <= 768) {
            // Reinitialize slideshow dengan interval lebih lambat untuk mobile
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 7000);
        } else {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 5000);
        }
    }, 250);
});

// =========================================
// ADD VISUAL FEEDBACK UNTUK INTERAKSI
// =========================================

// Tambahkan efek visual untuk tombol-tombol
document.addEventListener('click', function(e) {
    // Efek ripple untuk tombol utama
    if (e.target.matches('.btn-primary, .btn-secondary, .btn-whatsapp, .btn-facebook, .add-to-cart')) {
        const button = e.target;
        const ripple = document.createElement('span');
        const rect = button.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;
        
        ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.7);
            transform: scale(0);
            animation: ripple 0.6s linear;
            width: ${size}px;
            height: ${size}px;
            top: ${y}px;
            left: ${x}px;
            pointer-events: none;
        `;
        
        button.style.position = 'relative';
        button.style.overflow = 'hidden';
        button.appendChild(ripple);
        
        setTimeout(() => {
            ripple.remove();
        }, 600);
    }
});

// Tambahkan keyframes untuk ripple effect
const rippleStyle = document.createElement('style');
rippleStyle.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(rippleStyle);

// =========================================
// LOADING ANIMATION UNTUK PRODUK
// =========================================

// Modifikasi fungsi loadProducts untuk menambahkan loading animation
async function loadProducts() {
    console.log('🔍 Memulai loadProducts()...');
    
    // Tampilkan loading animation
    productsGrid.innerHTML = `
        <div class="loading-products" style="grid-column: 1/-1;">
            <div style="
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 60px 20px;
            ">
                <div class="loading-spinner" style="
                    width: 50px;
                    height: 50px;
                    border: 5px solid #f3f3f3;
                    border-top: 5px solid var(--primary);
                    border-radius: 50%;
                    animation: spin 1s linear infinite;
                    margin-bottom: 20px;
                "></div>
                <p style="color: #666; font-size: 1.1rem;">Memuat produk...</p>
            </div>
        </div>
    `;
    
    // ... kode loadProducts yang sudah ada tetap dipertahankan ...
}

// Tambahkan keyframes untuk spinner
const spinnerStyle = document.createElement('style');
spinnerStyle.textContent = `
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    /* Animation untuk notification */
    .notification {
        animation: slideInRight 0.3s ease forwards;
    }
    
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    /* Hover effect untuk product cards */
    .product-card {
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    
    /* Pulse animation untuk cart icon ketika ada update */
    .cart-pulse {
        animation: cartPulse 0.6s ease;
    }
    
    @keyframes cartPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }
`;
document.head.appendChild(spinnerStyle);

// =========================================
// UPDATE FUNGSI updateCartCount DENGAN ANIMASI
// =========================================

function updateCartCount() {
    const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
    
    document.querySelectorAll('.cart-count').forEach(element => {
        // Tambahkan animasi jika jumlah berubah
        const oldCount = parseInt(element.textContent) || 0;
        if (totalItems > oldCount) {
            element.classList.add('cart-pulse');
            setTimeout(() => {
                element.classList.remove('cart-pulse');
            }, 600);
        }
        
        element.textContent = totalItems;
    });
}