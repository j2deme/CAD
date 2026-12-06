import mermaid from 'mermaid';

mermaid.initialize({ startOnLoad: false, securityLevel: 'strict' });

async function mostrarDiagramas() {
    for (const container of document.querySelectorAll('.docs-diagram')) {
        const diagram = container.querySelector('.mermaid');
        container.hidden = false;

        try {
            await mermaid.run({ nodes: [diagram] });
        } catch (error) {
            // El recorrido textual sigue disponible si no se puede dibujar el diagrama.
            container.hidden = true;
            console.error('No fue posible mostrar un diagrama de documentación.', error);
        }
    }
}

mostrarDiagramas();
