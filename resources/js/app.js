import './bootstrap';
import Alpine from 'alpinejs';
import { fabric } from 'fabric';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Swal from 'sweetalert2';
import Chart from 'chart.js/auto';
import { jsPDF } from 'jspdf';
import { initHero3D } from './hero-3d.js';
import { initHomeSnow3D } from './snow-3d.js';
import { Customizer3D, READY_THEMES } from './customizer-3d.js';
import { CampusDropEditor } from './editor-2d.js';
import { BulkPersonalization } from './bulk-personalization.js';

gsap.registerPlugin(ScrollTrigger);

// Expose globals for Blade views
window.Alpine = Alpine;
window.fabric = fabric;
window.gsap = gsap;
window.ScrollTrigger = ScrollTrigger;
window.Swal = Swal;
window.Chart = Chart;
window.jsPDF = jsPDF;
window.initHero3D = initHero3D;
window.initHomeSnow3D = initHomeSnow3D;
window.Customizer3D = Customizer3D;
window.READY_THEMES = READY_THEMES;
window.CampusDropEditor = CampusDropEditor;
window.BulkPersonalization = BulkPersonalization;

// Compact Bottom-Right Toast Notification Engine (Whole Website)
window.showToast = (icon, title) => {
    if (!title) return;

    let stack = document.getElementById('cd-toast-stack');
    if (!stack) {
        stack = document.createElement('div');
        stack.id = 'cd-toast-stack';
        stack.className = 'cd-toast-stack';
        stack.setAttribute('aria-live', 'polite');
        document.body.appendChild(stack);
    }

    // Keep stack short (max 3 compact pills)
    while (stack.children.length >= 3) {
        stack.firstElementChild?.remove();
    }

    const palette = {
        success: {
            color: '#10B981',
            svg: '<svg viewBox="0 0 20 20" fill="currentColor" style="width:15px;height:15px;flex-shrink:0"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>',
        },
        error: {
            color: '#F43F5E',
            svg: '<svg viewBox="0 0 20 20" fill="currentColor" style="width:15px;height:15px;flex-shrink:0"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>',
        },
        warning: {
            color: '#F59E0B',
            svg: '<svg viewBox="0 0 20 20" fill="currentColor" style="width:15px;height:15px;flex-shrink:0"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>',
        },
        info: {
            color: '#06B6D4',
            svg: '<svg viewBox="0 0 20 20" fill="currentColor" style="width:15px;height:15px;flex-shrink:0"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>',
        },
    };
    const cfg = palette[icon] || palette.info;

    const pill = document.createElement('div');
    pill.className = 'cd-toast-pill';
    pill.setAttribute('role', 'status');

    const iconWrap = document.createElement('span');
    iconWrap.style.color = cfg.color;
    iconWrap.style.display = 'inline-flex';
    iconWrap.innerHTML = cfg.svg;

    const text = document.createElement('span');
    text.style.flex = '1';
    text.style.minWidth = '0';
    text.style.wordBreak = 'break-word';
    text.textContent = String(title);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.textContent = '×';
    closeBtn.setAttribute('aria-label', 'Dismiss');
    closeBtn.style.cssText = 'opacity:0.55;font-size:14px;line-height:1;padding:0 2px;cursor:pointer;background:transparent;border:0;color:inherit;';

    const dismiss = () => {
        pill.classList.remove('cd-toast-in');
        pill.classList.add('cd-toast-out');
        setTimeout(() => pill.remove(), 200);
    };

    closeBtn.addEventListener('click', dismiss);
    pill.append(iconWrap, text, closeBtn);
    stack.appendChild(pill);

    requestAnimationFrame(() => pill.classList.add('cd-toast-in'));
    const timer = setTimeout(dismiss, 2800);
    pill.addEventListener('mouseenter', () => clearTimeout(timer), { once: true });
};

// Dark / Light Theme Toggle Engine
window.toggleTheme = (targetMode = null) => {
    const html = document.documentElement;
    const isDark = html.classList.contains('dark');
    const nextTheme = targetMode === 'light' || targetMode === 'dark'
        ? targetMode
        : (isDark ? 'light' : 'dark');
    if (nextTheme === 'light') {
        html.classList.remove('dark');
        html.setAttribute('data-theme', 'light');
        localStorage.setItem('theme', 'light');
    } else {
        html.classList.add('dark');
        html.setAttribute('data-theme', 'dark');
        localStorage.setItem('theme', 'dark');
    }
    window.dispatchEvent(new CustomEvent('theme-changed', {
        detail: { theme: nextTheme, isDark: nextTheme === 'dark' }
    }));
    document.dispatchEvent(new CustomEvent('theme-changed', {
        detail: { theme: nextTheme, isDark: nextTheme === 'dark' }
    }));
};

// Initialize Theme on Page Load
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark');
        document.documentElement.setAttribute('data-theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        document.documentElement.setAttribute('data-theme', 'light');
    }

    // Top Scroll Progress Bar
    const progressBar = document.getElementById('cd-scroll-progress');
    if (progressBar) {
        const updateProgress = () => {
            const scrollTop = window.scrollY || document.documentElement.scrollTop;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const pct = docHeight > 0 ? Math.min(100, (scrollTop / docHeight) * 100) : 0;
            progressBar.style.width = pct + '%';
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    }

    // Choreographed Hero 3D Entrance
    const heroHeadline = document.getElementById('hero-headline');
    if (heroHeadline) {
        gsap.from('#hero-badge', {
            opacity: 0,
            y: -16,
            duration: 0.7,
            ease: 'power3.out',
        });
        gsap.from('#hero-headline', {
            opacity: 0,
            y: 44,
            rotateX: 16,
            transformPerspective: 900,
            duration: 0.95,
            delay: 0.08,
            ease: 'power3.out',
        });
        gsap.from('#hero-subtext', {
            opacity: 0,
            y: 28,
            duration: 0.85,
            delay: 0.2,
            ease: 'power3.out',
        });
        gsap.from('#hero-controls', {
            opacity: 0,
            y: 22,
            duration: 0.75,
            delay: 0.28,
            ease: 'power3.out',
        });
        gsap.from('#hero-cta-group', {
            opacity: 0,
            y: 20,
            duration: 0.75,
            delay: 0.36,
            ease: 'power3.out',
        });
        gsap.from('#hero-3d-stage', {
            opacity: 0,
            scale: 0.9,
            rotateY: -12,
            transformPerspective: 1100,
            duration: 1.05,
            delay: 0.15,
            ease: 'power3.out',
        });
    }

    // Animated Metrics Rollup Counters
    document.querySelectorAll('[data-count-to]').forEach((el) => {
        const target = parseFloat(el.dataset.countTo || '0');
        const decimals = parseInt(el.dataset.countDecimals || '0', 10);
        const prefix = el.dataset.countPrefix || '';
        const suffix = el.dataset.countSuffix || '';
        const counter = { val: 0 };
        gsap.to(counter, {
            val: target,
            duration: 1.6,
            delay: 0.35,
            ease: 'power2.out',
            onUpdate: () => {
                el.textContent = prefix + counter.val.toFixed(decimals) + suffix;
            },
        });
    });

    // ScrollTrigger Section & Grid Reveals
    document.querySelectorAll('[data-reveal]').forEach((el) => {
        gsap.from(el, {
            opacity: 0,
            y: 34,
            duration: 0.8,
            ease: 'power3.out',
            clearProps: 'transform',
            scrollTrigger: {
                trigger: el,
                start: 'top 86%',
                once: true,
            },
        });
    });

    document.querySelectorAll('[data-reveal-grid]').forEach((grid) => {
        const items = Array.from(grid.children).filter((ch) => ch.tagName !== 'TEMPLATE');
        if (items.length === 0) return;
        gsap.from(items, {
            opacity: 0,
            y: 28,
            scale: 0.97,
            duration: 0.65,
            stagger: { amount: 0.42, from: 'start' },
            ease: 'power2.out',
            clearProps: 'transform',
            scrollTrigger: {
                trigger: grid,
                start: 'top 86%',
                once: true,
            },
        });
    });

    // Delegated Interactive 3D Perspective Tilt + Dynamic Spotlight Glare
    let activeTiltCard = null;
    document.addEventListener('mousemove', (e) => {
        const card = e.target.closest('.tilt-3d, .card-tilt');
        if (activeTiltCard && activeTiltCard !== card) {
            activeTiltCard.style.transform = '';
            activeTiltCard = null;
        }
        if (!card) return;
        activeTiltCard = card;
        const rect = card.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const rotateX = (((y - rect.height / 2) / (rect.height / 2)) * -5.5).toFixed(2);
        const rotateY = (((x - rect.width / 2) / (rect.width / 2)) * 5.5).toFixed(2);
        card.style.setProperty('--gx', `${x}px`);
        card.style.setProperty('--gy', `${y}px`);
        card.style.transform = `perspective(950px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-4px)`;
    }, { passive: true });

    document.addEventListener('mouseleave', () => {
        if (activeTiltCard) {
            activeTiltCard.style.transform = '';
            activeTiltCard = null;
        }
    });

    // Auto-init hero 3D canvas if present
    if (document.getElementById('hero-3d-canvas')) {
        initHero3D('hero-3d-canvas');
    }

    // Auto-init full-page 3D snow atmospheric animation on homepage
    if (document.getElementById('cd-home-snow-canvas')) {
        initHomeSnow3D('cd-home-snow-canvas');
    }

    // Boot bundled Alpine.js after inline scripts have registered window helpers
    if (!window.__cdAlpineStarted) {
        window.__cdAlpineStarted = true;
        Alpine.start();
    }
});
