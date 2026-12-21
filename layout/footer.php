</main>
</div>

<script>
/* Tombol garis tiga: menyembunyikan atau menampilkan menu samping.
   Pilihannya diingat di peramban masing-masing. */
(function () {
  const tombol = document.getElementById('tombol-garis');
  if (!tombol) return;
  const KUNCI = 'pizzanova_samping';
  function pasang(tersembunyi) {
    document.body.classList.toggle('samping-tutup', tersembunyi);
    tombol.setAttribute('aria-expanded', String(!tersembunyi));
  }
  let awal = false;
  try { awal = localStorage.getItem(KUNCI) === 'tutup'; } catch (e) {}
  // Di layar sempit menu samping mulai dalam keadaan tertutup.
  if (window.matchMedia('(max-width: 860px)').matches) awal = true;
  pasang(awal);
  tombol.addEventListener('click', function () {
    const tutup = !document.body.classList.contains('samping-tutup');
    pasang(tutup);
    try { localStorage.setItem(KUNCI, tutup ? 'tutup' : 'buka'); } catch (e) {}
  });
})();
</script>

<div class="pita pita-hijau"></div>
<footer class="kaki">
  <span>Sistem Manajemen Restoran Pizza <b>PizzaNova</b></span>
  <span>Proyek Basis Data Fase 5 · Kelompok 8 · Paralel Praktikum 7</span>
  <span>PHP + PDO · PostgreSQL · 32 tabel</span>
</footer>

</body>
</html>
