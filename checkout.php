<?php
// checkout.php

header("Content-Type: text/html; charset=utf-8");
include("conecta.php");

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!isset($data['itens']) || !is_array($data['itens'])) {
    http_response_code(400);
    echo "Requisição inválida.";
    exit;
}

$itens = $data['itens'];
$data_pedido = date("Y-m-d H:i:s");
$numero_pedido = uniqid("PED");

// Verifica e processa estoque
foreach ($itens as $item) {
    $id = (int)$item['id'];
    $produto = mysqli_real_escape_string($conexao, $item['produto']);
    $preco = (float)$item['preco'];
    $qtd = (int)$item['qtd'];

    // Busca estoque atual
    $estoqueResult = mysqli_query($conexao, "SELECT qtd FROM produtos WHERE id_produto = $id");
    if (!$estoqueResult || mysqli_num_rows($estoqueResult) === 0) {
        http_response_code(400);
        echo "Produto não encontrado: $produto";
        exit;
    }

    $row = mysqli_fetch_assoc($estoqueResult);
    $estoqueAtual = (int)$row['qtd'];

    if ($estoqueAtual < $qtd) {
        http_response_code(400);
        echo "Estoque insuficiente para o produto: $produto";
        exit;
    }

    // Salva pedido
    $query = "INSERT INTO pedidos (id_produto, nome_produto, preco, quantidade, data_pedido, numero_pedido) 
          VALUES ('$id', '$produto', '$preco', '$qtd', '$data_pedido', '$numero_pedido')";

    if (!mysqli_query($conexao, $query)) {
        http_response_code(500);
        echo "Erro ao salvar pedido: " . mysqli_error($conexao);
        exit;
    }

    // Atualiza estoque
    $novoEstoque = $estoqueAtual - $qtd;
    mysqli_query($conexao, "UPDATE produtos SET qtd = $novoEstoque WHERE id_produto = $id");
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <title>Compra Realizada - zTech</title>
    <style>
        /* Reset básico */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            background-color: #0f1117;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #e4e4e4;
            margin: 0;
            padding: 50px 20px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        h1 {
            color: #00ffc3;
            font-size: 2rem;
            font-weight: 700;
            text-shadow: 0 0 8px #00ffc3;
            margin-bottom: 15px;
        }

        p {
            font-size: 1.125rem;
            color: #ccc;
            max-width: 600px;
            margin-bottom: 40px;
        }

        .resumo {
            background-color: #1c1f2b;
            border: 1px solid #00ffc3;
            border-radius: 12px;
            padding: 30px 40px;
            max-width: 700px;
            width: 100%;
            box-shadow: 0 0 20px rgba(0, 255, 195, 0.15);
            animation: fadeIn 0.6s ease-in-out;
            text-align: left;
            color: #e4e4e4;
        }

        .resumo h2 {
            color: #4eff9c;
            font-size: 1.6rem;
            margin-bottom: 25px;
            border-bottom: 1px solid #2a2e3d;
            padding-bottom: 12px;
            font-weight: 600;
        }

        .detalhes-compra {
            font-size: 0.9rem;
            color: #999;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .resumo ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .resumo li {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-left: 4px solid #00ffc3;
            border-radius: 5px;
            font-size: 1.1rem;
            transition: background-color 0.3s ease;
        }

        .resumo li:hover {
            background-color: rgba(0, 255, 195, 0.12);
        }

        .produto-nome {
            font-weight: 700;
            color: #00ffc3;
        }

        .total {
            font-size: 1.4rem;
            font-weight: 700;
            color: #00ffc3;
            margin-top: 35px;
            border-top: 1px solid #2a2e3d;
            padding-top: 18px;
            text-align: right;
            letter-spacing: 0.05em;
        }

        /* Botão principal para retorno */
        .btn-retornar {
            display: inline-block;
            margin-top: 45px;
            padding: 12px 30px;
            font-size: 1rem;
            font-weight: 600;
            color: #00ffc3;
            border: 2px solid #00ffc3;
            border-radius: 8px;
            background-color: transparent;
            cursor: pointer;
            box-shadow: 0 0 12px #00ffc3;
            text-decoration: none;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .btn-retornar:hover,
        .btn-retornar:focus {
            background-color: #00ffc3;
            color: #0f1117;
            outline: none;
        }

        /* Animação */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsividade */
        @media (max-width: 480px) {
            body {
                padding: 30px 15px;
            }

            .resumo {
                padding: 20px 25px;
            }

            .resumo h2 {
                font-size: 1.25rem;
            }

            .total {
                font-size: 1.125rem;
            }

            .btn-retornar {
                width: 100%;
                box-sizing: border-box;
                text-align: center;
            }
        }
    </style>
</head>

<body>

    <h1>✅ Compra realizada com sucesso!</h1>
    <p>Obrigado por comprar na zTech. Aqui está o comprovante da sua compra:</p>

    <div class="resumo">
        <h2>Comprovante da Compra</h2>
        <div class="detalhes-compra">
            <strong>Número do Pedido:</strong> <?= $numero_pedido ?><br>
            <?php
            date_default_timezone_set('America/Sao_Paulo');
            $dataHora = date('d/m/Y H:i:s');
            echo "Data da compra: $dataHora";
            ?>
        </div>

        <ul>
            <?php
            $total = 0;
            foreach ($itens as $item) {
                $subtotal = $item['preco'] * $item['qtd'];
                $total += $subtotal;

                $nome = htmlspecialchars($item['produto']);
                $qtd = (int)$item['qtd'];
                $preco = number_format($subtotal, 2, ',', '.');

                echo "<li>";
                echo "<span class='produto-nome'>{$qtd}x {$nome} — R$ {$preco}</span>";
                echo "</li>";
            }
            ?>
        </ul>
        <div class="total">Valor Total: R$ <?= number_format($total, 2, ',', '.') ?></div>
    </div>

    <a href="index.php" class="btn-retornar">← Retornar</a>

</body>

</html>