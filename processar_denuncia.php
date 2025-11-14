<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $denuncia = $_POST['denuncia'] ?? '';

    if (empty($denuncia)) {
        echo "Nenhum texto enviado.";
        exit;
    }

    $denuncia_escapada = escapeshellarg($denuncia);
    $script_path = __DIR__ . "/ia/I.A_modified.py";

    $comando = "python3 $script_path $denuncia_escapada";
    $resultado_json = shell_exec($comando);

    if ($resultado_json) {
        $resultado = json_decode($resultado_json, true);
        echo "<h2>Classificação da Denúncia</h2>";
        echo "<p><strong>Tipo:</strong> " . htmlspecialchars($resultado['tipo']) . "</p>";
        echo "<p><strong>Temas:</strong> " . implode(', ', $resultado['temas']) . "</p>";
        echo "<p><strong>Severidade:</strong> " . htmlspecialchars($resultado['severidade']) . "</p>";
    } else {
        echo "Erro ao executar a IA.";
    }
} else {
    echo "Método inválido.";
}
?>