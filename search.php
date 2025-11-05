<?php
// Simple tracking search page (PHP + Bootstrap)
// Place this file in your XAMPP htdocs/tracking folder and open in browser

function pretty_date($d) {
    if(!$d) return '';
    try {
        $dt = new DateTime($d);
        return $dt->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return $d;
    }
}

$result = null;
$error = null;
$raw = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim($_POST['tracking'] ?? '');
    if ($input === '') {
        $error = 'Vui lòng nhập mã tracking.';
    } else {
        // allow comma or whitespace separated list
        $parts = preg_split('/\s+/', $input, -1, PREG_SPLIT_NO_EMPTY);
        $payload = json_encode(['trackingNumbers' => array_values($parts)]);

        $ch = curl_init('https://prod-dclogistics-api.herokuapp.com/api/v1/buyerTrackingItems/search');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/json',
            'Accept-Language: vi,en-US;q=0.9,en;q=0.8',
            'Origin: https://www.dclogistics.vn',
            'Referer: https://www.dclogistics.vn/',
            'User-Agent: PHP-cURL'
        ]);
        // optional: don't verify SSL for local testing (not recommended in prod)
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);

        $resp = curl_exec($ch);
        if ($resp === false) {
            $error = 'Request failed: ' . curl_error($ch);
        } else {
            $raw = $resp;
            $decoded = json_decode($resp, true);
            if ($decoded === null) {
                $error = 'Không thể giải mã JSON trả về.';
            } else {
                $result = $decoded;
            }
        }
        curl_close($ch);
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tra cứu tracking - THE Logistics</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body style="background: #f8f9fa;">
  <?php include __DIR__ . '/menu.php'; ?>

  <!-- Main Content -->
  <div class="main-content">
    <h2 class="h4 mb-4">Check Tracking</h2>

    <div class="row">
      <div class="col-md-12">
        <form id="searchForm" method="post" class="mb-4">
          <div class="input-group input-group-lg">
            <input type="text" class="form-control" name="tracking" style="border-radius: 8px 0 0 8px; height: 48px;" placeholder="Điền mã tracking (nhiều mã cách nhau bởi dấu space)" value="<?= isset($_POST['tracking']) ? htmlspecialchars($_POST['tracking']) : '' ?>">
            <button class="btn btn-track text-white px-4" style="border-radius: 0 8px 8px 0; height: 48px;" type="submit">Track</button>
          </div>
        </form>
      </div>
    </div>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if ($result !== null): ?>
    <div class="mb-4">
      <h3 class="h5">Kết quả tìm kiếm (<?= count($result) ?>)</h3>
    </div>

    <?php foreach ($result as $item): ?>
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center gap-3">
            <strong><?= htmlspecialchars($item['trackingNumber'] ?? '') ?></strong>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#infoModal<?= htmlspecialchars($item['trackingNumber']) ?>">
              Chi tiết <i class="bi bi-info-circle ms-1"></i>
            </button>
          </div>
          <small class="text-muted">Updated: <?= htmlspecialchars(pretty_date($item['updatedAt'] ?? '')) ?></small>
        </div>

        <!-- Info Modal -->
        <div class="modal fade" id="infoModal<?= htmlspecialchars($item['trackingNumber']) ?>" tabindex="-1">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Thông tin chi tiết - <?= htmlspecialchars($item['trackingNumber'] ?? '') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="row">
                  <div class="col-md-6">
                    <table class="table table-sm">
                      <tr><th>Tracking</th><td><?= htmlspecialchars($item['trackingNumber'] ?? '') ?></td></tr>
                      <tr><th>Customer code</th><td><?= htmlspecialchars($item['customerCode'] ?? '') ?></td></tr>
                      <tr><th>Agent</th><td><?= htmlspecialchars($item['agentCode'] ?? '') ?></td></tr>
                      <tr><th>Product desc</th><td><?= htmlspecialchars($item['productDescription'] ?? '') ?></td></tr>
                      <tr><th>Pieces count</th><td><?= htmlspecialchars($item['piecesCount'] ?? '') ?></td></tr>
                      <tr><th>Registered at</th><td><?= htmlspecialchars(pretty_date($item['registeredAt'] ?? '')) ?></td></tr>
                      <tr><th>Received VN</th><td><?= htmlspecialchars(pretty_date($item['receivedAtVNAt'] ?? '')) ?></td></tr>
                    </table>
                  </div>
                  <div class="col-md-6">
                    <h6>Khách hàng</h6>
                    <?php if (!empty($item['customers'])): ?>
                      <?php foreach ($item['customers'] as $c): ?>
                        <div class="mb-2">
                          <strong><?= htmlspecialchars($c['customerName'] ?? '') ?></strong>
                          <div class="small">Email: <?= htmlspecialchars($c['email'] ?? '') ?> — Phone: <?= htmlspecialchars($c['phoneNumber'] ?? '') ?></div>
                          <div class="small text-muted">GoogleSheet: <?= htmlspecialchars($c['googleLink'] ?? '') ?></div>
                        </div>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <div class="text-muted">Không có thông tin khách hàng</div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="card-body">
          <?php 
          // Determine timeline status
          $status = $item['status'] ?? '';
          $isInUs = !empty($item['receivedAtUSAt']);
          $isOtw = !empty($item['flyingBackAt']);
          $isInVn = !empty($item['receivedAtVNAt']);

          $isDone = false;
          if ($isInUs && $isOtw && $isInVn) {
            $isDone = true;
          }

          ?>
          <div class="row mb-6">
            <div class="col-md-6">
              <div class="timeline">
                <div class="<?= $isDone ? 'timeline-line-full' : 'timeline-line-half' ?>"></div>
                <div class="timeline-points list-points">
                  <div class="timeline-point <?= $isInUs ? 'active' : '' ?>"><span>US</span></div>
                  <div class="timeline-point <?= $isOtw ? 'active' : '' ?>"><span>OTW</span></div>
                  <div class="timeline-point <?= $isInVn ? 'active' : '' ?>"><span>VN</span></div>
                </div>
                <div class="timeline-points">
                  <div class="timeline-label">
                    <?= $isInUs ? htmlspecialchars(date('d/m/Y', strtotime($item['receivedAtUSAt']))) : '' ?>
                  </div>
                  <div class="timeline-label">
                    <?= $isOtw ? htmlspecialchars(date('d/m/Y', strtotime($item['flyingBackAt']))) : '' ?>
                  </div>
                  <div class="timeline-label">
                    <?= $isInVn ? htmlspecialchars(date('d/m/Y', strtotime($item['receivedAtVNAt']))) : '' ?>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <?php if (!empty($item['files'])): ?>
                <div class="product-images-scroll">
                  <div class="d-flex">
                    <?php foreach ($item['files'] as $key => $f): ?>
                      <?php $url = 'https://prod-dclogistics-api.herokuapp.com/api/v1/files/dc/' . urlencode($f); ?>
                      <div class="me-2">
                        <a data-bs-toggle="modal" data-bs-target="#imageModal<?= htmlspecialchars($item['trackingNumber']) . '-' .$key ?>">
                          <img src="<?= htmlspecialchars($url) ?>" class="product-image" alt="file-<?= htmlspecialchars($f) ?>">
                        </a>
                      </div>
                      <div class="modal fade" id="imageModal<?= htmlspecialchars($item['trackingNumber']) . '-' .$key ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Hình ảnh chi tiết cho đơn hàng - <?= htmlspecialchars($item['trackingNumber'] ?? '') ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <center>
                                <img src="<?= htmlspecialchars($url) ?>" class="product-image" style="height: fit-content;width: 100%;max-width: 500px;" alt="file-<?= htmlspecialchars($f) ?>">
                                </center>
                            </div>
                            </div>
                        </div>
                      </div>

                    <?php endforeach; ?>
                  </div>
                </div>
              <?php else: ?>
                <div class="text-muted h-100 d-flex align-items-center justify-content-center">Không có hình ảnh</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="app.js"></script>
</body>
</html>
