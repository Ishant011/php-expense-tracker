<?php
// index.php - Main page

require_once 'includes/functions.php';

// Filters
$month    = isset($_GET['month'])    ? (int)$_GET['month']    : (int)date('m');
$year     = isset($_GET['year'])     ? (int)$_GET['year']     : (int)date('Y');
$type     = isset($_GET['type'])     ? $_GET['type']          : '';
$category = isset($_GET['category']) ? $_GET['category']      : '';

// Data
$transactions    = getTransactions($month, $year, $type, $category);
$totals          = getTotals($month, $year);
$categoryData    = getCategoryBreakdown($month, $year);
$monthlyData     = getMonthlySummary();
$allCategories   = getCategories();

// Predefined category options
$expenseCategories = ['Food', 'Transport', 'Entertainment', 'Bills', 'Shopping', 'Health', 'Education', 'Other'];
$incomeCategories  = ['Salary', 'Freelance', 'Investment', 'Gift', 'Other'];

// Message
$msg = $_GET['msg'] ?? '';

// Month names for dropdown
$months = ['1'=>'January','2'=>'February','3'=>'March','4'=>'April','5'=>'May','6'=>'June',
           '7'=>'July','8'=>'August','9'=>'September','10'=>'October','11'=>'November','12'=>'December'];

// Current year range
$currentYear = (int)date('Y');
$years = range($currentYear - 3, $currentYear + 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Expense Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
  /* ── Reset & Variables ── */
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg:        #0d0f14;
    --surface:   #151821;
    --card:      #1c2030;
    --border:    #272c3d;
    --accent:    #6c63ff;
    --green:     #22c55e;
    --red:       #ef4444;
    --yellow:    #f59e0b;
    --text:      #e2e8f0;
    --muted:     #64748b;
    --radius:    14px;
  }

  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
    font-size: 15px;
  }

  /* ── Layout ── */
  .wrapper { max-width: 1280px; margin: 0 auto; padding: 0 24px 60px; }

  /* ── Header ── */
  header {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 20px 0;
    position: sticky; top: 0; z-index: 100;
  }
  header .inner {
    max-width: 1280px; margin: 0 auto; padding: 0 24px;
    display: flex; align-items: center; gap: 12px;
  }
  header .logo {
    font-family: 'Syne', sans-serif;
    font-weight: 800; font-size: 22px;
    background: linear-gradient(135deg, #6c63ff, #a78bfa);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
  }
  header .logo span { font-weight: 400; color: var(--muted); -webkit-text-fill-color: var(--muted); }

  /* ── Alert ── */
  .alert {
    margin: 20px 0 0;
    padding: 12px 18px; border-radius: 10px;
    font-size: 14px; font-weight: 500;
  }
  .alert-success { background: rgba(34,197,94,.15); border: 1px solid rgba(34,197,94,.3); color: var(--green); }
  .alert-error   { background: rgba(239,68,68,.15);  border: 1px solid rgba(239,68,68,.3);  color: var(--red); }

  /* ── Section Title ── */
  .section-title {
    font-family: 'Syne', sans-serif; font-weight: 700; font-size: 18px;
    margin-bottom: 16px; color: var(--text);
  }

  /* ── Summary Cards ── */
  .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin: 28px 0; }
  .card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 24px;
  }
  .card .label { font-size: 13px; color: var(--muted); margin-bottom: 10px; text-transform: uppercase; letter-spacing: .5px; }
  .card .amount {
    font-family: 'Syne', sans-serif; font-weight: 800; font-size: 28px;
  }
  .card.income  .amount { color: var(--green); }
  .card.expense .amount { color: var(--red); }
  .card.balance .amount { color: var(--accent); }
  .card .sub { font-size: 12px; color: var(--muted); margin-top: 6px; }

  /* ── Filter Bar ── */
  .filter-bar {
    background: var(--card); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 18px 20px;
    display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;
    margin-bottom: 28px;
  }
  .filter-group { display: flex; flex-direction: column; gap: 5px; }
  .filter-group label { font-size: 12px; color: var(--muted); }
  select, input[type="text"], input[type="number"], input[type="date"], textarea {
    background: var(--surface); border: 1px solid var(--border);
    color: var(--text); border-radius: 8px; padding: 8px 12px;
    font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none;
    transition: border-color .2s;
  }
  select:focus, input:focus, textarea:focus { border-color: var(--accent); }
  select option { background: var(--surface); }

  /* ── Buttons ── */
  .btn {
    padding: 9px 20px; border-radius: 8px; border: none;
    cursor: pointer; font-family: 'DM Sans', sans-serif; font-weight: 500;
    font-size: 14px; transition: opacity .2s, transform .1s;
  }
  .btn:hover { opacity: .85; transform: translateY(-1px); }
  .btn-primary  { background: var(--accent); color: #fff; }
  .btn-success  { background: var(--green);  color: #fff; }
  .btn-danger   { background: transparent; color: var(--red); border: 1px solid var(--red); padding: 5px 12px; font-size: 13px; }
  .btn-sm       { padding: 6px 14px; font-size: 13px; }

  /* ── Main Grid ── */
  .main-grid { display: grid; grid-template-columns: 1fr 380px; gap: 24px; margin-bottom: 28px; }

  /* ── Add Form ── */
  .add-form { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
  .form-group { display: flex; flex-direction: column; gap: 5px; }
  .form-group label { font-size: 13px; color: var(--muted); }
  .form-group input, .form-group select, .form-group textarea { width: 100%; }
  .form-group textarea { resize: vertical; min-height: 60px; }
  .type-toggle { display: flex; gap: 8px; margin-bottom: 16px; }
  .type-btn {
    flex: 1; padding: 10px; border-radius: 8px; border: 2px solid var(--border);
    background: transparent; color: var(--muted); cursor: pointer;
    font-family: 'Syne', sans-serif; font-weight: 600; font-size: 14px;
    transition: all .2s;
  }
  .type-btn.active-income  { border-color: var(--green); color: var(--green); background: rgba(34,197,94,.1); }
  .type-btn.active-expense { border-color: var(--red);   color: var(--red);   background: rgba(239,68,68,.1); }

  /* ── Charts ── */
  .charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px; }
  .chart-card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 22px;
  }
  .chart-card canvas { max-height: 240px; }

  /* ── Transactions Table ── */
  .transactions-card {
    background: var(--card); border: 1px solid var(--border);
    border-radius: var(--radius); overflow: hidden;
  }
  .tx-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
  .tx-count { font-size: 13px; color: var(--muted); }
  table { width: 100%; border-collapse: collapse; }
  thead { background: var(--surface); }
  th { padding: 12px 18px; text-align: left; font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; font-weight: 500; }
  td { padding: 14px 18px; border-bottom: 1px solid var(--border); font-size: 14px; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(108,99,255,.04); }

  .badge {
    display: inline-block; padding: 3px 10px; border-radius: 20px;
    font-size: 12px; font-weight: 500;
  }
  .badge-income  { background: rgba(34,197,94,.15); color: var(--green); }
  .badge-expense { background: rgba(239,68,68,.15);  color: var(--red); }

  .amount-income  { color: var(--green); font-weight: 600; font-family: 'Syne', sans-serif; }
  .amount-expense { color: var(--red);   font-weight: 600; font-family: 'Syne', sans-serif; }

  .empty { text-align: center; padding: 50px 20px; color: var(--muted); }
  .empty .icon { font-size: 40px; margin-bottom: 12px; }

  /* ── Responsive ── */
  @media (max-width: 900px) {
    .main-grid  { grid-template-columns: 1fr; }
    .charts-row { grid-template-columns: 1fr; }
    .cards      { grid-template-columns: 1fr; }
    .form-row   { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<header>
  <div class="inner">
    <div class="logo">💸 Expense<span>Tracker</span></div>
  </div>
</header>

<div class="wrapper">

<?php if ($msg === 'added'): ?>
  <div class="alert alert-success">✅ Transaction added successfully!</div>
<?php elseif ($msg === 'deleted'): ?>
  <div class="alert alert-success">🗑️ Transaction deleted.</div>
<?php elseif ($msg === 'error'): ?>
  <div class="alert alert-error">❌ Please fill all required fields correctly.</div>
<?php endif; ?>

<!-- ── Summary Cards ── -->
<div class="cards">
  <div class="card income">
    <div class="label">💰 Total Income</div>
    <div class="amount">₹<?= number_format($totals['income'], 2) ?></div>
    <div class="sub"><?= $months[$month] ?> <?= $year ?></div>
  </div>
  <div class="card expense">
    <div class="label">💸 Total Expense</div>
    <div class="amount">₹<?= number_format($totals['expense'], 2) ?></div>
    <div class="sub"><?= $months[$month] ?> <?= $year ?></div>
  </div>
  <div class="card balance">
    <div class="label">🏦 Balance</div>
    <div class="amount">₹<?= number_format($totals['balance'], 2) ?></div>
    <div class="sub"><?= $totals['balance'] >= 0 ? '✅ In the green' : '⚠️ Over budget' ?></div>
  </div>
</div>

<!-- ── Filter + Add Form ── -->
<div class="main-grid">

  <!-- Filter -->
  <div>
    <div class="section-title">Transactions</div>
    <form method="GET" class="filter-bar">
      <div class="filter-group">
        <label>Month</label>
        <select name="month">
          <?php foreach ($months as $num => $name): ?>
            <option value="<?= $num ?>" <?= $month == $num ? 'selected' : '' ?>><?= $name ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-group">
        <label>Year</label>
        <select name="year">
          <?php foreach ($years as $y): ?>
            <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-group">
        <label>Type</label>
        <select name="type">
          <option value="">All</option>
          <option value="income"  <?= $type === 'income'  ? 'selected' : '' ?>>Income</option>
          <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>Expense</option>
        </select>
      </div>
      <div class="filter-group">
        <label>Category</label>
        <select name="category">
          <option value="">All</option>
          <?php foreach ($allCategories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="index.php" class="btn" style="background:var(--surface);color:var(--muted);border:1px solid var(--border);">Reset</a>
    </form>

    <!-- Transactions Table -->
    <div class="transactions-card">
      <div class="tx-header">
        <span class="section-title" style="margin:0">Recent Transactions</span>
        <span class="tx-count"><?= count($transactions) ?> record(s)</span>
      </div>
      <?php if (empty($transactions)): ?>
        <div class="empty">
          <div class="icon">📭</div>
          <div>No transactions found for this filter.</div>
        </div>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Category</th>
            <th>Description</th>
            <th>Amount</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $tx): ?>
          <tr>
            <td><?= date('d M Y', strtotime($tx['transaction_date'])) ?></td>
            <td><span class="badge badge-<?= $tx['type'] ?>"><?= ucfirst($tx['type']) ?></span></td>
            <td><?= htmlspecialchars($tx['category']) ?></td>
            <td style="color:var(--muted)"><?= htmlspecialchars($tx['description'] ?: '—') ?></td>
            <td class="amount-<?= $tx['type'] ?>">
              <?= $tx['type'] === 'income' ? '+' : '-' ?>₹<?= number_format($tx['amount'], 2) ?>
            </td>
            <td>
              <a href="delete.php?id=<?= $tx['id'] ?>"
                 class="btn btn-danger"
                 onclick="return confirm('Delete this transaction?')">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Add Form -->
  <div>
    <div class="section-title">Add Transaction</div>
    <div class="add-form">
      <form method="POST" action="add.php" id="addForm">

        <!-- Type Toggle -->
        <div class="type-toggle">
          <button type="button" class="type-btn active-expense" id="btnExpense" onclick="setType('expense')">
            ➖ Expense
          </button>
          <button type="button" class="type-btn" id="btnIncome" onclick="setType('income')">
            ➕ Income
          </button>
        </div>
        <input type="hidden" name="type" id="typeInput" value="expense">

        <div class="form-row">
          <div class="form-group">
            <label>Amount (₹) *</label>
            <input type="number" name="amount" placeholder="0.00" step="0.01" min="0.01" required>
          </div>
          <div class="form-group">
            <label>Date *</label>
            <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:12px">
          <label>Category *</label>
          <select name="category" id="categorySelect" required>
            <option value="">-- Select Category --</option>
            <?php foreach ($expenseCategories as $cat): ?>
              <option value="<?= $cat ?>"><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label>Description</label>
          <textarea name="description" placeholder="Optional note..."></textarea>
        </div>

        <button type="submit" class="btn btn-success" style="width:100%;padding:12px;font-size:15px">
          + Add Transaction
        </button>
      </form>
    </div>
  </div>
</div>

<!-- ── Charts ── -->
<div class="section-title">Analytics — <?= $months[$month] ?> <?= $year ?></div>
<div class="charts-row">

  <div class="chart-card">
    <div class="section-title" style="font-size:15px;margin-bottom:14px">Expense by Category</div>
    <?php if (empty($categoryData)): ?>
      <div class="empty"><div class="icon">📊</div><div>No expense data this month.</div></div>
    <?php else: ?>
      <canvas id="pieChart"></canvas>
    <?php endif; ?>
  </div>

  <div class="chart-card">
    <div class="section-title" style="font-size:15px;margin-bottom:14px">Monthly Overview (Last 6 Months)</div>
    <canvas id="barChart"></canvas>
  </div>

</div>

</div><!-- /wrapper -->

<script>
// ── Type Toggle ──
const expCats = <?= json_encode($expenseCategories) ?>;
const incCats = <?= json_encode($incomeCategories) ?>;

function setType(type) {
  document.getElementById('typeInput').value = type;
  const sel = document.getElementById('categorySelect');
  sel.innerHTML = '<option value="">-- Select Category --</option>';
  const cats = type === 'expense' ? expCats : incCats;
  cats.forEach(c => sel.innerHTML += `<option value="${c}">${c}</option>`);

  document.getElementById('btnExpense').className = 'type-btn' + (type === 'expense' ? ' active-expense' : '');
  document.getElementById('btnIncome').className  = 'type-btn' + (type === 'income'  ? ' active-income'  : '');
}

// ── Pie Chart ──
<?php if (!empty($categoryData)): ?>
const pieLabels  = <?= json_encode(array_column($categoryData, 'category')) ?>;
const pieValues  = <?= json_encode(array_map('floatval', array_column($categoryData, 'total'))) ?>;
const pieColors  = ['#6c63ff','#ef4444','#f59e0b','#22c55e','#3b82f6','#ec4899','#14b8a6','#a855f7'];

new Chart(document.getElementById('pieChart'), {
  type: 'doughnut',
  data: {
    labels: pieLabels,
    datasets: [{ data: pieValues, backgroundColor: pieColors, borderWidth: 2, borderColor: '#1c2030' }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'bottom', labels: { color: '#e2e8f0', font: { family: 'DM Sans' }, padding: 12 } },
      tooltip: { callbacks: { label: ctx => ` ₹${ctx.parsed.toLocaleString('en-IN')}` } }
    }
  }
});
<?php endif; ?>

// ── Bar Chart ──
const barData    = <?= json_encode($monthlyData) ?>;
const barLabels  = barData.map(r => r.month_label);
const barIncome  = barData.map(r => parseFloat(r.income));
const barExpense = barData.map(r => parseFloat(r.expense));

new Chart(document.getElementById('barChart'), {
  type: 'bar',
  data: {
    labels: barLabels,
    datasets: [
      { label: 'Income',  data: barIncome,  backgroundColor: 'rgba(34,197,94,.75)',  borderRadius: 6 },
      { label: 'Expense', data: barExpense, backgroundColor: 'rgba(239,68,68,.75)',  borderRadius: 6 }
    ]
  },
  options: {
    responsive: true,
    scales: {
      x: { ticks: { color: '#64748b' }, grid: { color: '#272c3d' } },
      y: { ticks: { color: '#64748b', callback: v => '₹' + v.toLocaleString('en-IN') }, grid: { color: '#272c3d' } }
    },
    plugins: {
      legend: { labels: { color: '#e2e8f0', font: { family: 'DM Sans' } } },
      tooltip: { callbacks: { label: ctx => ` ₹${ctx.parsed.y.toLocaleString('en-IN')}` } }
    }
  }
});
</script>

</body>
</html>
