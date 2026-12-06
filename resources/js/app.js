import './bootstrap';


import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

if (document.querySelector('.docs-diagram .mermaid')) {
    import('./documentacion');
}

