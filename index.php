<?php
require 'vendor/autoload.php';
include './Entidades/Conexion.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

ob_start(); // Para capturar salidas dentro del HTML

$mensaje = '';
$contenidoRespuesta = '';

$conexion = new Conexion;
$conexion->obtenerDatosConexion();

// 🔧 Configuración general
$priceListTarget = 4; // Lista de precios mayorista
$currency = "ARS";



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
  $fileTmpPath = $_FILES['excel_file']['tmp_name'];

  $spreadsheet = IOFactory::load($fileTmpPath);
  $worksheet = $spreadsheet->getActiveSheet();

  $arrayItems = [];


  foreach ($worksheet->getRowIterator(2) as $row) {
    $cellIterator = $row->getCellIterator();
    $cellIterator->setIterateOnlyExistingCells(false);

    $itemCode = null;
    $price = null; // ✅ Agregamos esto
    $colIndex = 0;

    foreach ($cellIterator as $cell) {
      $value = $cell->getValue();
      if ($colIndex == 0) $itemCode = trim($value);
      if ($colIndex == 1) $price = floatval($value); // ✅ Cambiamos "discount" por "price"
      $colIndex++;
    }

    if ($itemCode && $price !== null) {
      $arrayItems[] = (object)[
        'ItemCode' => $itemCode,
        'Price' => $price
      ];
    }
  }

  $resultados = [];

  foreach ($arrayItems as $item) {
    $body = json_encode([
      "ItemPrices" => [
        [
          "PriceList" => $priceListTarget,
          "Price" => $item->Price,
          "Currency" => $currency
        ]
      ]
    ]);

    $curl = curl_init();
    curl_setopt_array($curl, array(
      CURLOPT_URL => "https://10.0.0.2:50000/b1s/v2/Items('{$item->ItemCode}')",
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 30,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_CUSTOMREQUEST => 'PATCH',
      CURLOPT_POSTFIELDS => $body,
      CURLOPT_HTTPHEADER => array(
        "Cookie: B1SESSION=$sessionId; ROUTEID=$routeId",
        'Content-Type: application/json'
      ),
    ));

    $response = curl_exec($curl);

    if ($response === false) {
      $resultados[] = "❌ {$item->ItemCode} - Error cURL: " . curl_error($curl);
    } else {
      $status = json_decode($response, true);
      if (isset($status['error'])) {
        $resultados[] = "⚠️ {$item->ItemCode} - " . $status['error']['message']['value'];
      } else {
        $resultados[] = "✅ {$item->ItemCode} - Actualizado a $" . $item->Price;
      }
    }

    curl_close($curl);
  }

  $mensaje = '🟢 Proceso finalizado.';
  $contenidoRespuesta = implode("\n", $resultados);
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title>Actualizar precios</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <div class="container mt-5">
    <div class="card shadow p-4">
      <h2 class="mb-4 text-primary text-center">💰 Cargar precios a lista mayorista</h2>

      <?php if (!empty($mensaje)): ?>
        <div class="alert alert-info"><?= $mensaje ?></div>
      <?php endif; ?>

      <?php if (!empty($contenidoRespuesta)): ?>
        <div class="alert alert-secondary" style="white-space: pre-wrap; font-family: monospace;">
          <?= $contenidoRespuesta ?>
        </div>
        <div class="text-center mt-3">
          <a href="index.php" class="btn btn-outline-primary">🔁 Volver al inicio</a>
        </div>
      <?php else: ?>
        <form action="" method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label for="excel_file" class="form-label">Seleccionar archivo Excel (.xlsx)</label>
            <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-success w-100">🚀 Procesar archivo</button>
        </form>

        <div class="mt-4">
          <h5>📄 Formato esperado:</h5>
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>ItemCode</th>
                <th>Price</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>B1109189-14</td>
                <td>31999.99</td>
              </tr>
              <tr>
                <td>K2331Y5CW-KA07M-S</td>
                <td>27499.50</td>
              </tr>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>

</html>