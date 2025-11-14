<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = $_POST['titulo'] ?? '';
    $texto = $_POST['texto'] ?? '';
    $categoria_user = $_POST['categoria_user'] ?? null;
    $retorno_email = isset($_POST['retorno_email']) ? 1 : 0;
    $email = $_POST['email'] ?? '';

    if (!$titulo || !$texto) {
        echo "<div class='alert error'>Título e texto são obrigatórios.</div>";
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO reports (titulo, texto, categoria_user, retorno_email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$titulo, $texto, $categoria_user, $retorno_email ? $email : null]);
        $report_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("SELECT protocolo FROM reports WHERE id = ?");
        $stmt->execute([$report_id]);
        $protocolo = $stmt->fetchColumn();

        if (!empty($_FILES['anexo']['name'])) {
            $file = $_FILES['anexo'];
            $allowed = ['image/png', 'image/jpeg', 'application/pdf', 'text/plain'];
            if (in_array($file['type'], $allowed) && $file['size'] <= 10 * 1024 * 1024) {
                $filename = basename($file['name']);
                $filepath = 'ia/upload/' . uniqid() . '_' . $filename;
                move_uploaded_file($file['tmp_name'], $filepath);

                $stmt = $pdo->prepare("INSERT INTO report_attachments (report_id, file_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$report_id, $filename, $filepath, $file['type'], $file['size']]);
            }
        }

        header("Location: enviado.html?id=" . urlencode($protocolo));
        exit;

    } catch (Exception $e) {
        echo "<div class='alert error'>Erro ao salvar: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Denúncias e Sugestões Anônimas</title>
    <link rel="stylesheet" href="style.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        .hidden { display: none; }
        .form-group { margin-bottom: 16px; }
    </style>
</head>
<body>
    <main style="max-width:600px; margin:auto; margin-top:60px;">
        <div class="card">
            <h1>Denúncias & Sugestões Anônimas</h1>
            <p>Seu envio é anônimo. Evite incluir dados pessoais no texto.</p>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="titulo">Título *</label>
                    <input type="text" name="titulo" id="titulo" required>
                </div>

                <div class="form-group">
                    <label for="texto">Texto *</label>
                    <textarea name="texto" id="texto" required></textarea>
                </div>

                <div class="form-group">
                    <label for="categoria_user">Categoria (opcional)</label>
                    <select name="categoria_user" id="categoria_user">
                        <option value="">Selecione…</option>
                        <option value="Conduta">Conduta</option>
                        <option value="Financeiro">Financeiro</option>
                        <option value="Infraestrutura">Infraestrutura</option>
                        <option value="Acadêmico">Acadêmico</option>
                        <option value="Outros">Outros</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="anexo">Anexo (opcional)</label>
                    <input type="file" name="anexo" id="anexo" accept=".png,.jpg,.jpeg,.pdf,.txt">
                </div>

                <div class="form-group contact-row">
                    <label class="switch">
                        <input type="checkbox" name="retorno_email" id="retorno_email">
                        Quero retorno por e-mail
                    </label>
                </div>

                <div class="form-group hidden" id="email-group">
                    <label for="email">E-mail para contato</label>
                    <input type="email" name="email" id="email">
                </div>

                <div class="form-group" style="margin-top:24px;">
                    <button type="submit">Enviar</button>
                </div>
            </form>
        </div>

        <footer style="margin-top:20px; text-align:center;">
            <small>
                <a href="anonimato.html">Como protegemos seu anonimato</a> |
                <a href="admin/login.php">Área do administrador</a>
            </small>
        </footer>
    </main>

    <script>
        const checkbox = document.getElementById('retorno_email');
        const emailGroup = document.getElementById('email-group');
        checkbox.addEventListener('change', function() {
            emailGroup.classList.toggle('hidden', !this.checked);
        });
    </script>
</body>
</html>
