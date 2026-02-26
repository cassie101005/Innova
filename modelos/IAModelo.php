<?php
/**
 * InnovaPOS — Modelo del Agente IA (Multi-tenant)
 */
require_once dirname(__DIR__) . '/conexion/database.php';
require_once dirname(__DIR__) . '/config/app.php';

function getResumenNegocio()
{
    $conn = getConnection();
    $t = getTenantId();
    $resumen = [];

    $stmt = $conn->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad FROM ventas WHERE DATE(created_at)=CURDATE() AND estado='completada' AND tenant_id=:t");
    $stmt->execute([':t' => $t]);
    $resumen['ventas_hoy'] = $stmt->fetch();

    $stmt = $conn->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad FROM ventas WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND estado='completada' AND tenant_id=:t");
    $stmt->execute([':t' => $t]);
    $resumen['ventas_mes'] = $stmt->fetch();

    $stmt = $conn->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad FROM ventas WHERE MONTH(created_at)=MONTH(CURDATE()-INTERVAL 1 MONTH) AND YEAR(created_at)=YEAR(CURDATE()-INTERVAL 1 MONTH) AND estado='completada' AND tenant_id=:t");
    $stmt->execute([':t' => $t]);
    $resumen['ventas_mes_anterior'] = $stmt->fetch();

    $stmt = $conn->prepare("SELECT p.nombre, SUM(dv.cantidad) AS vendidos, SUM(dv.subtotal) AS ingresos FROM detalle_ventas dv JOIN productos p ON dv.producto_id=p.id JOIN ventas v ON dv.venta_id=v.id WHERE v.estado='completada' AND v.created_at>=DATE_SUB(CURDATE(),INTERVAL 90 DAY) AND v.tenant_id=:t GROUP BY p.id ORDER BY vendidos DESC LIMIT 10");
    $stmt->execute([':t' => $t]);
    $resumen['top_productos'] = $stmt->fetchAll();

    $stmt = $conn->prepare("SELECT p.nombre, COALESCE(SUM(dv.cantidad),0) AS vendidos FROM productos p LEFT JOIN detalle_ventas dv ON p.id=dv.producto_id LEFT JOIN ventas v ON dv.venta_id=v.id AND v.estado='completada' AND v.created_at>=DATE_SUB(CURDATE(),INTERVAL 90 DAY) WHERE p.activo=1 AND p.tenant_id=:t GROUP BY p.id ORDER BY vendidos ASC LIMIT 10");
    $stmt->execute([':t' => $t]);
    $resumen['productos_menos_vendidos'] = $stmt->fetchAll();

    $stmt = $conn->prepare("SELECT nombre, stock, stock_minimo FROM productos WHERE activo=1 AND stock<=stock_minimo AND tenant_id=:t ORDER BY stock ASC LIMIT 15");
    $stmt->execute([':t' => $t]);
    $resumen['stock_bajo'] = $stmt->fetchAll();

    $stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM productos WHERE activo=1 AND tenant_id=:t1) AS total_productos, (SELECT COUNT(*) FROM clientes WHERE activo=1 AND tenant_id=:t2) AS total_clientes, (SELECT COUNT(*) FROM proveedores WHERE activo=1 AND tenant_id=:t3) AS total_proveedores");
    $stmt->execute([':t1' => $t, ':t2' => $t, ':t3' => $t]);
    $resumen['totales'] = $stmt->fetch();

    $stmt = $conn->prepare("SELECT AVG((precio_venta-precio_compra)/NULLIF(precio_compra,0)*100) AS margen_promedio FROM productos WHERE activo=1 AND precio_compra>0 AND tenant_id=:t");
    $stmt->execute([':t' => $t]);
    $resumen['margen'] = $stmt->fetch();

    $stmt = $conn->prepare("SELECT DATE(created_at) AS fecha, SUM(total) AS total FROM ventas WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) AND estado='completada' AND tenant_id=:t GROUP BY DATE(created_at) ORDER BY fecha");
    $stmt->execute([':t' => $t]);
    $resumen['ventas_7_dias'] = $stmt->fetchAll();

    return $resumen;
}

function buildSystemPrompt($resumen)
{
    $prompt = "Eres un agente de inteligencia de negocios para una PyME mexicana. Analiza datos del negocio y da recomendaciones estratégicas en español.\n\n";
    $prompt .= "DATOS ACTUALES:\n\n";
    $prompt .= "📊 VENTAS HOY: \${$resumen['ventas_hoy']['total']} MXN ({$resumen['ventas_hoy']['cantidad']} tx)\n";
    $prompt .= "📈 VENTAS MES: \${$resumen['ventas_mes']['total']} MXN ({$resumen['ventas_mes']['cantidad']} tx)\n";
    $prompt .= "📉 MES ANTERIOR: \${$resumen['ventas_mes_anterior']['total']} MXN\n\n";

    if (!empty($resumen['top_productos'])) {
        $prompt .= "🏆 TOP PRODUCTOS (90 días):\n";
        foreach ($resumen['top_productos'] as $p)
            $prompt .= "  - {$p['nombre']}: {$p['vendidos']}u (\${$p['ingresos']})\n";
        $prompt .= "\n";
    }
    if (!empty($resumen['stock_bajo'])) {
        $prompt .= "🔴 STOCK BAJO:\n";
        foreach ($resumen['stock_bajo'] as $p)
            $prompt .= "  - {$p['nombre']}: {$p['stock']}/{$p['stock_minimo']}\n";
        $prompt .= "\n";
    }

    $t = $resumen['totales'];
    $margen = round($resumen['margen']['margen_promedio'] ?? 0, 1);
    $prompt .= "📦 {$t['total_productos']} productos | 👥 {$t['total_clientes']} clientes | 💰 Margen: {$margen}%\n\n";
    $prompt .= "Responde en español, usa emojis, sé específico con números. Formato markdown.";
    return $prompt;
}

function consultarIA($pregunta, $usuario_id)
{
    if (empty(IA_API_KEY)) {
        return ['success' => false, 'message' => 'API key de IA no configurada. Edita config/app.php'];
    }

    $resumen = getResumenNegocio();
    $payload = [
        'model' => IA_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => buildSystemPrompt($resumen)],
            ['role' => 'user', 'content' => substr($pregunta, 0, 2000)] // Limitar input
        ],
        'temperature' => 0.7,
        'max_tokens' => 1500
    ];

    $ch = curl_init(IA_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . IA_API_KEY],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        logError("IA API error HTTP $httpCode", ['response' => substr($response, 0, 500)]);
        return ['success' => false, 'message' => 'Error al comunicarse con la IA'];
    }

    $data = json_decode($response, true);
    $respuesta = $data['choices'][0]['message']['content'] ?? 'Sin respuesta';
    $tokens = $data['usage']['total_tokens'] ?? 0;

    $conn = getConnection();
    $conn->prepare("INSERT INTO consultas_ia (tenant_id, usuario_id, pregunta, respuesta, tokens_usados) VALUES (:t, :u, :p, :r, :tok)")
        ->execute([':t' => getTenantId(), ':u' => $usuario_id, ':p' => $pregunta, ':r' => $respuesta, ':tok' => $tokens]);

    return ['success' => true, 'respuesta' => $respuesta, 'tokens' => $tokens];
}

function getHistorialIA($usuario_id, $limit = 20)
{
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM consultas_ia WHERE usuario_id = :u AND tenant_id = :t ORDER BY created_at DESC LIMIT :l");
    $stmt->bindValue(':u', $usuario_id, PDO::PARAM_INT);
    $stmt->bindValue(':t', getTenantId(), PDO::PARAM_INT);
    $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
