<?php include 'config.php'; ?>
<?php
$categories = $connect->query("SELECT * FROM categories ORDER BY name ASC");
$channels = $connect->query("SELECT channels.*, categories.name AS category_name 
                             FROM channels LEFT JOIN categories ON channels.category_id = categories.id
                             WHERE channels.status='active' ORDER BY channels.added_on DESC");
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Live TV</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root {
  --bg: #0d0d0d;
  --card: #1a1a1a;
  --text: #ffffff;
  --glow: #ffcc00;
}
body {
  background: var(--bg);
  color: var(--text);
  font-family: "Segoe UI", Arial, sans-serif;
  transition: background 0.3s, color 0.3s;
}
.header {
  background: linear-gradient(45deg, #ff0000, #ffcc00);
  padding: 12px;
  color: #000;
  font-weight: 700;
  margin-bottom: 10px;
}
.card {
  background: var(--card);
  color: var(--text);
  border-radius: 12px;
  transition: all 0.2s ease-in-out;
}
.card:hover {
  transform: scale(1.03);
  box-shadow: 0 0 12px var(--glow);
}
.card img {
  height: 120px;
  object-fit: contain;
  padding: 10px;
}
#playerContainer {
  display: none;
  margin-top: 20px;
  margin-bottom: 25px;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 0 12px var(--glow);
}
#tvPlayer {
  width: 100%;
  height: 420px;
  border: 0;
}
.filter-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: center;
  margin: 20px 0;
}
.filter-bar button {
  background: #1a1a1a;
  color: #fff;
  border-radius: 25px;
  padding: 8px 15px;
  border: none;
  transition: 0.3s;
}
.filter-bar button.active,
.filter-bar button:hover {
  background: var(--glow);
  color: #000;
}
.search-box input {
  color: var(--text);
  background: var(--card);
  border: 1px solid #444;
}
.search-box input::placeholder {
  color: #aaa;
}
.toggle-dark {
  position: fixed;
  top: 18px;
  right: 18px;
  background: #111;
  border: none;
  color: #fff;
  border-radius: 50%;
  width: 44px;
  height: 44px;
  transition: background 0.3s;
}
.light-mode {
  --bg: #f4f4f4;
  --card: #ffffff;
  --text: #000000;
  --glow: #ff3300;
}
#nowPlaying {
  display: none;
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  background: rgba(255,255,255,0.08);
  backdrop-filter: blur(8px);
  color: var(--text);
  padding: 8px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  z-index: 999;
  transition: color 0.3s, background 0.3s;
}
#nowPlaying img {
  height: 36px;
  border-radius: 4px;
  margin-right: 10px;
}
#nowPlaying button {
  background: var(--glow);
  border: none;
  color: #000;
  border-radius: 8px;
  padding: 5px 12px;
  font-weight: 600;
}
</style>
</head>
<body>
<div class="header text-center">
  📺 Live TV Portal
  <a href="login.php" class="btn btn-sm btn-dark ms-3">Login</a>
</div>
<button class="toggle-dark" id="darkToggle">🌙</button>

<div class="container">

  <!-- PLAYER -->
  <div id="playerContainer"><iframe id="tvPlayer" allowfullscreen></iframe></div>

  <!-- SEARCH -->
  <div class="search-box text-center">
    <input id="searchBox" class="form-control w-75 mx-auto" placeholder="🔍 Search channels..." />
  </div>

  <!-- CATEGORY FILTER -->
  <div class="filter-bar" id="filterBar">
    <button class="active" data-category="all">All</button>
    <?php $categories->data_seek(0); while($cat = $categories->fetch_assoc()): ?>
      <button data-category="<?= strtolower($cat['name']) ?>"><?= $cat['name'] ?></button>
    <?php endwhile; ?>
  </div>

  <!-- CHANNEL GRID -->
  <div class="row" id="channelGrid">
    <?php while($ch = $channels->fetch_assoc()): ?>
      <div class="col-md-3 col-sm-6 mb-4 channel-card" 
           data-category="<?= strtolower($ch['category_name']) ?>" 
           data-name="<?= strtolower($ch['name']) ?>" 
           data-url="<?= $ch['stream_url'] ?>" 
           data-logo="<?= $ch['logo'] ?>">
        <div class="card h-100 text-center">
          <img src="<?= $ch['logo'] ?>" alt="<?= htmlspecialchars($ch['name']) ?>" loading="lazy">
          <div class="card-body">
            <h6 class="card-title"><?= $ch['name'] ?></h6>
            <span class="badge bg-warning text-dark"><?= $ch['category_name'] ?: 'Uncategorized' ?></span>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>

</div>

<!-- Now Playing Bar -->
<div id="nowPlaying">
  <div class="d-flex align-items-center">
    <img id="npLogo" src="" alt="">
    <strong id="npName"></strong>
  </div>
  <div>
    <button onclick="stopChannel()">⏹ Stop</button>
  </div>
</div>

<script>
// play video
document.querySelectorAll('.channel-card').forEach(card=>{
  card.addEventListener('click', ()=>{
    const url = card.dataset.url;
    const logo = card.dataset.logo;
    const name = card.querySelector('.card-title').innerText;
    const playerDiv = document.getElementById('playerContainer');
    const iframe = document.getElementById('tvPlayer');
    playerDiv.style.display = 'block';
    iframe.src = url;
    document.getElementById('nowPlaying').style.display = 'flex';
    document.getElementById('npLogo').src = logo;
    document.getElementById('npName').innerText = name;
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
});

function stopChannel(){
  const iframe = document.getElementById('tvPlayer');
  iframe.src = '';
  document.getElementById('nowPlaying').style.display = 'none';
}

// search
document.getElementById('searchBox').addEventListener('input', function(){
  const q = this.value.toLowerCase();
  document.querySelectorAll('.channel-card').forEach(c=>{
    c.style.display = c.dataset.name.includes(q) ? '' : 'none';
  });
});

// category filter
const buttons = document.querySelectorAll('#filterBar button');
buttons.forEach(btn=>{
  btn.addEventListener('click', ()=>{
    buttons.forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    const cat = btn.dataset.category;
    document.querySelectorAll('.channel-card').forEach(c=>{
      if(cat === 'all' || c.dataset.category === cat) c.style.display = '';
      else c.style.display = 'none';
    });
  });
});

// dark mode toggle
const toggle = document.getElementById('darkToggle');
function setMode(mode){
  if(mode === 'light'){ document.body.classList.add('light-mode'); toggle.textContent='🌞'; }
  else { document.body.classList.remove('light-mode'); toggle.textContent='🌙'; }
  localStorage.setItem('theme', mode);
}
toggle.addEventListener('click', ()=>{
  const mode = document.body.classList.contains('light-mode') ? 'dark' : 'light';
  setMode(mode);
});
window.addEventListener('load', ()=>{
  const saved = localStorage.getItem('theme') || 'dark';
  setMode(saved);
});
</script>
</body>
</html>
