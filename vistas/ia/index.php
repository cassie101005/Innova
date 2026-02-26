<?php
/**
 * InnovaPOS - Agente IA
 */
?>

<div class="container">
    <div class="ia-chat">
        <div class="ia-chat__header">
            <div class="ia-chat__avatar">🤖</div>
            <div class="ia-chat__info">
                <h3>Agente Inteligente</h3>
                <p>Analiza tu negocio con inteligencia artificial</p>
            </div>
        </div>

        <!-- Suggestion chips -->
        <div class="ia-suggestions" id="ia-suggestions">
            <button class="ia-suggestion-chip" onclick="enviarSugerencia(this)" type="button">¿Cómo va mi negocio este
                mes?</button>
            <button class="ia-suggestion-chip" onclick="enviarSugerencia(this)" type="button">¿Qué productos son los
                menos vendidos?</button>
            <button class="ia-suggestion-chip" onclick="enviarSugerencia(this)" type="button">¿Estoy creciendo respecto
                al mes pasado?</button>
            <button class="ia-suggestion-chip" onclick="enviarSugerencia(this)" type="button">¿Qué estrategias puedo
                aplicar?</button>
            <button class="ia-suggestion-chip" onclick="enviarSugerencia(this)" type="button">Dame un reporte
                ejecutivo</button>
            <button class="ia-suggestion-chip" onclick="enviarSugerencia(this)" type="button">¿Qué productos debo
                reabastecer?</button>
        </div>

        <!-- Messages -->
        <div class="ia-chat__messages" id="ia-messages" role="log" aria-live="polite">
            <div class="ia-message ia-message--bot">
                <p>👋 ¡Hola! Soy tu <strong>agente de inteligencia de negocios</strong>. Analizo los datos de tu negocio
                    en tiempo real para darte información estratégica.</p>
                <p style="margin-top:8px;">Puedes preguntarme cosas como:</p>
                <ul>
                    <li>¿Cómo van mis ventas este mes?</li>
                    <li>¿Qué productos se venden más?</li>
                    <li>¿Qué estrategia me recomiendas?</li>
                </ul>
                <p style="margin-top:8px;">💡 <em>Escribe tu pregunta abajo o usa las sugerencias rápidas.</em></p>
            </div>
        </div>

        <!-- Input -->
        <div class="ia-chat__input">
            <input type="text" id="ia-input" placeholder="Escribe tu pregunta sobre el negocio…" autocomplete="off"
                spellcheck="true" aria-label="Escribe tu pregunta al agente IA">
            <button class="btn btn--primary" id="ia-send" onclick="enviarPregunta()" type="button"
                aria-label="Enviar pregunta">
                📤 Enviar
            </button>
        </div>
    </div>
</div>